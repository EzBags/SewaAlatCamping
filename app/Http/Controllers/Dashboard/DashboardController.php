<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Services\StockService;
use Illuminate\View\View;

/** Ringkasan operasional harian untuk staff & admin. */
class DashboardController extends Controller
{
    public function __invoke(StockService $stock): View
    {
        $stock->expireStaleBookings();
        $today = today()->toDateString();

        $paid = Booking::where('payment_status', 'paid');

        return view('dashboard.index', [
            // Termasuk yang tanggal ambilnya sudah lewat tapi belum datang (masih dalam masa sewa).
            'pickupsToday' => Booking::with('lines')->where('status', Booking::CONFIRMED)->whereDate('start_date', '<=', $today)->orderBy('start_date')->get(),
            'returnsToday' => Booking::with('lines')->where('status', Booking::PICKED_UP)->whereDate('end_date', '<=', $today)->orderBy('end_date')->get(),
            'activeRentals' => Booking::where('status', Booking::PICKED_UP)->count(),
            'pendingCancellations' => CancellationRequest::with('booking')->where('status', CancellationRequest::PENDING)->oldest()->get(),
            'revenueMonth' => (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('subtotal'),
            'revenueTotal' => (clone $paid)->sum('subtotal'),
            'unpaidReplacements' => Booking::where('replacement_status', 'unpaid')->sum('replacement_due'),
            'latest' => Booking::latest()->take(10)->get(),
        ]);
    }
}
