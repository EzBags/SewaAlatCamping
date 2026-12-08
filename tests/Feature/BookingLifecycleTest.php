<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Item;
use App\Models\Package;
use Tests\TestCase;

/** Alur penuh: bayar sandbox, cek booking, pembatalan, serah terima, pengembalian dengan kerusakan. */
class BookingLifecycleTest extends TestCase
{
    private function createPaidBooking(array $overrides = []): Booking
    {
        $tent = Item::where('slug', 'tenda-dome-2-orang')->first();
        $this->post(route('reservation.store'), $this->bookingPayload($overrides + ['items' => [$tent->id => 2]]));
        $booking = Booking::latest('id')->first();

        $this->post(route('payment.pay', $booking->code), ['token' => $booking->access_token, 'method' => 'qris', 'outcome' => 'success'])
            ->assertRedirect(route('booking-check.show', $booking->code));

        return $booking->refresh();
    }

    public function test_sandbox_payment_confirms_booking(): void
    {
        $booking = $this->createPaidBooking();

        $this->assertSame(Booking::CONFIRMED, $booking->status);
        $this->assertSame('paid', $booking->payment_status);
        $this->assertStringStartsWith('SBX-', $booking->payment_ref);
    }

    public function test_payment_page_requires_valid_token(): void
    {
        $tent = Item::first();
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 1]]));
        $booking = Booking::first();

        $this->get(route('payment.show', ['booking' => $booking->code, 'token' => 'salah']))->assertNotFound();
        $this->post(route('payment.pay', $booking->code), ['token' => 'salah', 'method' => 'qris', 'outcome' => 'success'])->assertNotFound();
        $this->assertSame(Booking::PENDING_PAYMENT, $booking->refresh()->status);
    }

    public function test_booking_check_shows_pickup_card_only_with_matching_contact(): void
    {
        $booking = $this->createPaidBooking();
        $this->flushSession();

        $this->post(route('booking-check.verify'), ['code' => strtolower($booking->code), 'contact' => 'orang@lain.test'])
            ->assertSessionHasErrors('code');

        $this->post(route('booking-check.verify'), ['code' => $booking->code, 'contact' => '+62 812-3456-7890'])
            ->assertRedirect(route('booking-check.show', $booking->code));

        $this->get(route('booking-check.show', $booking->code))
            ->assertOk()
            ->assertSee('Kartu pengambilan alat')
            ->assertSee('<svg', false)
            ->assertSee('Checklist serah terima');
    }

    public function test_approved_cancellation_cancels_booking_releases_stock_and_records_refund(): void
    {
        $tent = Item::where('slug', 'tenda-ultralight-1-orang')->first();
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 4]]));
        $booking = Booking::first();
        $this->post(route('payment.pay', $booking->code), ['token' => $booking->access_token, 'method' => 'qris', 'outcome' => 'success']);

        // Pelanggan mengajukan pembatalan dari profil.
        $this->actingAs($this->customer)
            ->post(route('account.booking.cancel', $booking->code), ['reason' => 'Jalur pendakian ditutup karena cuaca.'])
            ->assertSessionHasNoErrors();
        $request = CancellationRequest::first();
        $this->assertSame('pending', $request->status);
        $this->actingAs($this->customer)->get(route('account.index'))->assertSee('Pembatalan menunggu');

        // Staff menyetujui dengan catatan refund.
        $this->actingAs($this->staff)
            ->post(route('dashboard.cancellations.decide', $request), ['decision' => 'approve', 'refund_amount' => $booking->total, 'staff_note' => 'Refund penuh ke rekening pemesan.'])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(Booking::CANCELLED, $booking->status);
        $this->assertSame('refunded', $booking->payment_status);
        $this->assertSame('approved', $request->refresh()->status);
        $this->assertSame($booking->total, $request->refund_amount);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->staff->id, 'action' => 'cancellation.approved']);

        // Stok kembali penuh untuk tanggal yang sama.
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 4]]))->assertSessionHasNoErrors();
    }

    public function test_rejected_cancellation_keeps_booking(): void
    {
        $booking = $this->createPaidBooking();
        $request = $booking->cancellations()->create(['user_id' => $this->customer->id, 'reason' => 'Ingin ganti tanggal saja.', 'status' => 'pending']);

        $this->actingAs($this->staff)
            ->post(route('dashboard.cancellations.decide', $request), ['decision' => 'reject', 'staff_note' => 'Silakan ajukan perubahan tanggal lewat WhatsApp.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $request->refresh()->status);
        $this->assertSame(Booking::CONFIRMED, $booking->refresh()->status);
    }

    public function test_other_user_cannot_cancel_someone_elses_booking(): void
    {
        $booking = $this->createPaidBooking(['contact_email' => 'lain@contoh.id']);

        $this->actingAs($this->customer)
            ->post(route('account.booking.cancel', $booking->code), ['reason' => 'Mencoba membatalkan milik orang lain.'])
            ->assertNotFound();
    }

    public function test_return_with_damage_creates_replacement_obligation(): void
    {
        $booking = $this->createPaidBooking(['start_date' => today()->toDateString(), 'end_date' => today()->addDay()->toDateString()]);
        $tent = Item::where('slug', 'tenda-dome-2-orang')->first();

        // Tanpa konfirmasi KTP, alat tidak boleh diserahkan.
        $this->actingAs($this->staff)->post(route('dashboard.bookings.pickup', $booking->code))->assertSessionHasErrors('id_card');
        $this->assertSame(Booking::CONFIRMED, $booking->refresh()->status);

        $this->actingAs($this->staff)->post(route('dashboard.bookings.pickup', $booking->code), ['id_card' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(Booking::PICKED_UP, $booking->refresh()->status);
        $this->assertTrue($booking->holdsIdCard());

        $this->actingAs($this->staff)->post(route('dashboard.bookings.return', $booking->code), [
            'conditions' => [$tent->id => ['condition' => 'hilang', 'qty' => 1, 'charge' => 650000, 'note' => 'Tertinggal di pos 3', 'remove_from_stock' => '1']],
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(Booking::RETURNED, $booking->status);
        $this->assertSame(650000, $booking->damage_total);
        $this->assertSame(650000, $booking->replacement_due);  // tanpa deposit: seluruh biaya wajib dibayar
        $this->assertSame('unpaid', $booking->replacement_status);
        $this->assertTrue($booking->holdsIdCard());           // KTP ditahan sampai lunas
        $this->assertSame(1, $tent->refresh()->out_of_service);

        // Selama belum lunas, reservasi baru dengan email yang sama ditolak.
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 1]]))->assertSessionHasErrors('items');

        // Pelanggan melihat tagihan dan membayarnya lewat sandbox.
        $this->actingAs($this->customer)->get(route('account.index'))->assertSee('Tagihan penggantian alat');
        $this->actingAs($this->customer)->post(route('account.booking.replacement', $booking->code))->assertSessionHasNoErrors();
        $this->assertSame('paid', $booking->refresh()->replacement_status);
        $this->assertFalse($booking->holdsIdCard());          // lunas = KTP dikembalikan
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 1]]))->assertSessionHasNoErrors();
    }

    public function test_pickup_is_blocked_before_start_date(): void
    {
        $booking = $this->createPaidBooking();

        $this->actingAs($this->staff)->post(route('dashboard.bookings.pickup', $booking->code), ['id_card' => '1'])->assertSessionHasErrors('status');
        $this->assertSame(Booking::CONFIRMED, $booking->refresh()->status);
    }

    public function test_package_booking_lines_store_snapshot(): void
    {
        $package = Package::first();
        $this->post(route('reservation.store'), $this->bookingPayload(['packages' => [$package->id => 1]]));

        $this->assertDatabaseHas('booking_lines', ['package_id' => $package->id, 'name' => $package->name, 'qty' => 1]);
    }
}
