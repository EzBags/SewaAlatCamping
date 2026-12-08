<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Category;
use App\Models\Package;
use App\Services\BookingService;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function create(Request $request, BookingService $bookings): View
    {
        $start = $this->safeDate($request->query('mulai')) ?? today()->addDay();
        $end = $this->safeDate($request->query('selesai')) ?? $start->copy()->addDay();

        return view('public.reservation', [
            'categories' => Category::with(['items' => fn ($q) => $q->active()->with('category')->orderBy('daily_rate')])->orderBy('id')->get(),
            'packages' => Package::active()->with('items')->orderBy('daily_rate')->get(),
            'preselectItem' => (int) $request->query('alat'),
            'preselectPackage' => (int) $request->query('paket'),
            'start' => $start->toDateString(),
            'end' => $end->lt($start) ? $start->toDateString() : $end->toDateString(),
            'user' => $request->user(),
            'maxDays' => BookingService::MAX_DAYS,
            'replacementBlocked' => $request->user() && $bookings->hasUnpaidReplacement($request->user(), $request->user()->email),
        ]);
    }

    /** Endpoint JSON untuk menampilkan sisa stok saat pengguna mengganti tanggal. */
    public function availability(Request $request, StockService $stock): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'],
        ]);

        $start = CarbonImmutable::parse($data['start']);
        $end = CarbonImmutable::parse($data['end']);

        if ($start->diffInDays($end) + 1 > BookingService::MAX_DAYS) {
            return response()->json(['message' => 'Lama sewa maksimal '.BookingService::MAX_DAYS.' hari.'], 422);
        }

        $stock->expireStaleBookings();
        $items = $stock->availableItems($start, $end);

        return response()->json([
            'days' => $start->diffInDays($end) + 1,
            'items' => $items,
            'packages' => $stock->availablePackages($items),
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $booking = $bookings->create($request->validated(), $request->user());

        return redirect()
            ->route('payment.show', ['booking' => $booking->code, 'token' => $booking->access_token])
            ->with('status', 'Reservasi '.$booking->code.' dibuat. Selesaikan pembayaran agar stok tidak dilepas.');
    }

    private function safeDate(?string $value): ?Carbon
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = Carbon::parse($value);

        return $date->lt(today()) ? null : $date;
    }
}
