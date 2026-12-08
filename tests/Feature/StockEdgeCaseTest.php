<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Item;
use Tests\TestCase;

/** Kasus tepi stok: telat kembali, tidak diambil, perubahan stok, dan pembatalan yang menggantung. */
class StockEdgeCaseTest extends TestCase
{
    private function makeBooking(Item $item, int $qty, string $status, int $startOffset, int $endOffset, string $payment = 'paid'): Booking
    {
        $booking = Booking::create([
            'code' => 'BW-T'.random_int(10000, 99999), 'access_token' => 'token', 'contact_name' => 'Uji',
            'contact_email' => 'uji@contoh.id', 'contact_phone' => '081200000000',
            'start_date' => today()->addDays($startOffset)->toDateString(), 'end_date' => today()->addDays($endOffset)->toDateString(),
            'days' => $endOffset - $startOffset + 1, 'status' => $status, 'payment_status' => $payment,
            'subtotal' => 100000, 'deposit' => 50000, 'total' => 150000,
        ]);
        $booking->lines()->create(['item_id' => $item->id, 'name' => $item->name, 'qty' => $qty, 'daily_rate' => $item->daily_rate, 'deposit' => 0, 'line_total' => 0]);

        return $booking;
    }

    public function test_overdue_rental_still_holds_stock_until_returned(): void
    {
        $tent = Item::where('slug', 'tenda-ultralight-1-orang')->first(); // stok 4
        $this->makeBooking($tent, 4, Booking::PICKED_UP, -5, -3);

        $this->post(route('reservation.store'), $this->bookingPayload([
            'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(), 'items' => [$tent->id => 1],
        ]))->assertSessionHasErrors('items');

        // Besok tidak diblokir: alat diasumsikan kembali hari ini.
        $this->post(route('reservation.store'), $this->bookingPayload([
            'start_date' => today()->addDay()->toDateString(), 'end_date' => today()->addDay()->toDateString(), 'items' => [$tent->id => 1],
        ]))->assertSessionHasNoErrors();
    }

    public function test_confirmed_booking_not_picked_up_becomes_no_show_after_end_date(): void
    {
        $tent = Item::first();
        $booking = $this->makeBooking($tent, 1, Booking::CONFIRMED, -4, -2);
        $booking->cancellations()->create(['reason' => 'Lupa membatalkan sebelumnya.', 'status' => 'pending']);

        $this->artisan('bewild:expire-bookings')->assertSuccessful();

        $booking->refresh();
        $this->assertSame(Booking::NO_SHOW, $booking->status);
        $this->assertSame(50000, $booking->deposit_refund);
        $this->assertSame('rejected', $booking->cancellations()->first()->status);
    }

    public function test_staff_can_mark_no_show_only_after_pickup_date(): void
    {
        $tent = Item::first();
        $future = $this->makeBooking($tent, 1, Booking::CONFIRMED, 2, 3);
        $today = $this->makeBooking($tent, 1, Booking::CONFIRMED, 0, 1);

        $this->actingAs($this->staff)->post(route('dashboard.bookings.no-show', $future->code))->assertSessionHasErrors('status');
        $this->actingAs($this->staff)->post(route('dashboard.bookings.no-show', $today->code))->assertSessionHasNoErrors();

        $this->assertSame(Booking::NO_SHOW, $today->refresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking.no_show', 'user_id' => $this->staff->id]);
    }

    public function test_stock_cannot_be_reduced_below_active_bookings(): void
    {
        $tent = Item::where('slug', 'tenda-ultralight-1-orang')->first(); // stok 4
        $this->makeBooking($tent, 3, Booking::CONFIRMED, 5, 6);

        $payload = fn (int $total, int $broken) => [
            'category_id' => $tent->category_id, 'name' => $tent->name, 'daily_rate' => $tent->daily_rate, 'deposit' => $tent->deposit,
            'replacement_cost' => $tent->replacement_cost, 'total_stock' => $total, 'out_of_service' => $broken, 'is_active' => '1',
        ];

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $tent), $payload(2, 0))->assertSessionHasErrors('total_stock');
        $this->actingAs($this->staff)->put(route('dashboard.items.update', $tent), $payload(4, 2))->assertSessionHasErrors('total_stock');
        $this->actingAs($this->staff)->put(route('dashboard.items.update', $tent), $payload(3, 0))->assertSessionHasNoErrors();

        $this->assertSame(3, $tent->refresh()->total_stock);
    }

    public function test_pending_cancellation_is_closed_when_unpaid_booking_expires(): void
    {
        $tent = Item::first();
        $this->post(route('reservation.store'), $this->bookingPayload(['items' => [$tent->id => 1]]));
        $booking = Booking::first();
        $booking->cancellations()->create(['user_id' => $this->customer->id, 'reason' => 'Tidak jadi berangkat.', 'status' => 'pending']);

        $this->travel(Booking::PAYMENT_WINDOW_MINUTES + 1)->minutes();
        $this->artisan('bewild:expire-bookings')->assertSuccessful();

        $this->assertSame(Booking::EXPIRED, $booking->refresh()->status);
        $this->assertSame(CancellationRequest::APPROVED, $booking->cancellations()->first()->status);
        $this->assertSame(0, CancellationRequest::where('status', 'pending')->count());
    }
}
