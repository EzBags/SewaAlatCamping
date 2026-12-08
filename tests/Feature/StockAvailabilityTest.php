<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Item;
use App\Models\Package;
use Tests\TestCase;

/** Validasi stok per rentang tanggal: inti dari proses reservasi. */
class StockAvailabilityTest extends TestCase
{
    public function test_booking_within_stock_is_created_and_redirects_to_payment(): void
    {
        $tent = Item::where('slug', 'tenda-dome-2-orang')->first(); // stok 10

        $response = $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 3]]));

        $booking = Booking::first();
        $response->assertRedirect(route('payment.show', ['booking' => $booking->code, 'token' => $booking->access_token]));
        $this->assertSame(Booking::PENDING_PAYMENT, $booking->status);
        $this->assertSame(2, $booking->days);
        $this->assertSame(35000 * 3 * 2, $booking->subtotal);
        $this->assertSame($booking->subtotal, $booking->total); // tanpa deposit, jaminannya KTP
    }

    public function test_booking_exceeding_stock_is_rejected(): void
    {
        $tent = Item::where('slug', 'tenda-ultralight-1-orang')->first(); // stok 4

        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 5]]))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_overlapping_bookings_share_stock_but_separate_dates_do_not(): void
    {
        $tent = Item::where('slug', 'tenda-ultralight-1-orang')->first(); // stok 4
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 3]]));

        // Bertumpuk 1 hari (hari ke-4): hanya sisa 1 unit.
        $overlap = $this->bookingPayload([
            'start_date' => today()->addDays(4)->toDateString(),
            'end_date' => today()->addDays(6)->toDateString(),
            'items' => [$tent->id => 2],
        ]);
        $this->post(route('reservation.store'), $overlap)->assertSessionHasErrors('items');

        // Tidak bertumpuk: stok penuh lagi.
        $later = $this->bookingPayload([
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(11)->toDateString(),
            'items' => [$tent->id => 4],
        ]);
        $this->post(route('reservation.store'), $later)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_package_consumes_component_stock(): void
    {
        $family = Package::where('slug', 'paket-kemah-keluarga')->first(); // 1 tenda 4 orang per paket
        $tent4 = Item::where('slug', 'tenda-dome-4-orang')->first();       // stok 8

        $this->post(route('reservation.store'), $this->bookingPayload(['packages' => [$family->id => 3]]))->assertSessionHasNoErrors();

        // Sisa tenda 4 orang = 5, jadi 6 unit satuan harus ditolak.
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent4->id => 6]]))->assertSessionHasErrors('items');

        $this->getJson(route('reservation.availability', ['start' => today()->addDays(3)->toDateString(), 'end' => today()->addDays(4)->toDateString()]))
            ->assertOk()
            ->assertJsonPath("items.{$tent4->id}", 5);
    }

    public function test_out_of_service_units_are_not_rentable(): void
    {
        $tent = Item::where('slug', 'tenda-ultralight-1-orang')->first();
        $tent->update(['out_of_service' => 3]); // tinggal 1 layak sewa

        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 2]]))->assertSessionHasErrors('items');
    }

    public function test_expired_unpaid_booking_releases_stock(): void
    {
        $tent = Item::where('slug', 'tenda-ultralight-1-orang')->first();
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 4]]));

        $this->travel(Booking::PAYMENT_WINDOW_MINUTES + 1)->minutes();

        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 4]]))->assertSessionHasNoErrors();
        $this->assertSame(Booking::EXPIRED, Booking::oldest('id')->first()->status);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $tent = Item::first();

        $this->post(route('reservation.store'), $this->bookingPayload([
            'start_date' => today()->subDay()->toDateString(),
            'contact_phone' => '12345',
            'contact_email' => 'bukan-email',
            'agree' => null,
            'items' => [$tent->id => 1],
        ]))->assertSessionHasErrors(['start_date', 'contact_phone', 'contact_email', 'agree']);

        $this->post(route('reservation.store'), $this->bookingPayload([
            'end_date' => today()->addDays(30)->toDateString(),
            'items' => [$tent->id => 1],
        ]))->assertSessionHasErrors('end_date');

        $this->post(route('reservation.store'), $this->bookingPayload())->assertSessionHasErrors('items');
    }
}
