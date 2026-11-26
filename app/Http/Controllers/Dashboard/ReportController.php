<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Item;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Laporan grafik: penyewaan per periode, pembatalan, dan tingkat pemakaian stok.
 * Pengelompokan dilakukan di PHP agar sama hasilnya di MySQL maupun SQLite.
 */
class ReportController extends Controller
{
    /** Status booking yang dihitung sebagai penyewaan nyata (sudah dibayar). */
    private const RENTED = [Booking::CONFIRMED, Booking::PICKED_UP, Booking::RETURNED];

    public function __invoke(Request $request, StockService $stock): View
    {
        $period = $request->query('periode') === 'minggu' ? 'minggu' : 'bulan';
        $buckets = $this->buckets($period);
        $from = $buckets[0]['start'];
        $to = end($buckets)['end'];

        $bookings = Booking::whereIn('status', self::RENTED)
            ->whereDate('start_date', '>=', $from->toDateString())
            ->whereDate('start_date', '<=', $to->toDateString())
            ->get(['start_date', 'subtotal']);

        $cancellations = CancellationRequest::whereBetween('created_at', [$from, $to->endOfDay()])->get(['created_at', 'status']);

        $rentals = $revenue = $approved = $rejected = $pending = [];
        foreach ($buckets as $i => $b) {
            $inBucket = fn ($date) => $date->betweenIncluded($b['start'], $b['end']->endOfDay());
            $rented = $bookings->filter(fn ($bk) => $inBucket($bk->start_date));
            $rentals[$i] = $rented->count();
            $revenue[$i] = (int) $rented->sum('subtotal');
            $cancel = $cancellations->filter(fn ($c) => $inBucket($c->created_at));
            $approved[$i] = $cancel->where('status', CancellationRequest::APPROVED)->count();
            $rejected[$i] = $cancel->where('status', CancellationRequest::REJECTED)->count();
            $pending[$i] = $cancel->where('status', CancellationRequest::PENDING)->count();
        }

        $utilStart = CarbonImmutable::parse($request->query('util_mulai', today()->subDays(29)->toDateString()));
        $utilEnd = today()->toImmutable();
        if ($utilStart->gt($utilEnd) || $utilStart->lt($utilEnd->subYear())) {
            $utilStart = $utilEnd->subDays(29);
        }

        return view('dashboard.reports.index', [
            'period' => $period,
            'labels' => array_column($buckets, 'label'),
            'rentals' => $rentals,
            'revenue' => $revenue,
            'approved' => $approved,
            'rejected' => $rejected,
            'pending' => $pending,
            'utilization' => $this->utilization($utilStart, $utilEnd, $stock),
            'utilStart' => $utilStart,
            'utilEnd' => $utilEnd,
            'totals' => [
                'rentals' => array_sum($rentals),
                'revenue' => array_sum($revenue),
                'cancelled' => array_sum($approved),
                'cancel_rate' => array_sum($rentals) + array_sum($approved) > 0
                    ? round(array_sum($approved) / (array_sum($rentals) + array_sum($approved)) * 100, 1) : 0,
            ],
        ]);
    }

    /** 12 periode terakhir (bulan atau minggu ISO). */
    private function buckets(string $period): array
    {
        $buckets = [];
        for ($i = 11; $i >= 0; $i--) {
            if ($period === 'minggu') {
                $start = today()->toImmutable()->startOfWeek()->subWeeks($i);
                $buckets[] = ['start' => $start, 'end' => $start->endOfWeek()->startOfDay(), 'label' => $start->translatedFormat('j M')];
            } else {
                $start = today()->toImmutable()->startOfMonth()->subMonths($i);
                $buckets[] = ['start' => $start, 'end' => $start->endOfMonth()->startOfDay(), 'label' => $start->translatedFormat('M y')];
            }
        }

        return $buckets;
    }

    /**
     * Pemakaian stok = unit-hari tersewa / (unit layak sewa x jumlah hari) per alat.
     *
     * @return list<array{name:string, percent:float, unit_days:int, capacity:int}>
     */
    private function utilization(CarbonImmutable $start, CarbonImmutable $end, StockService $stock): array
    {
        $days = $start->diffInDays($end) + 1;
        $usedUnitDays = [];

        $bookings = Booking::whereIn('status', self::RENTED)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->with('lines.package.items')->get();

        foreach ($bookings as $booking) {
            $from = max($booking->start_date->toDateString(), $start->toDateString());
            $to = min($booking->end_date->toDateString(), $end->toDateString());
            $overlap = count(CarbonPeriod::create($from, $to));
            foreach ($stock->bookingUsage($booking) as $itemId => $qty) {
                $usedUnitDays[$itemId] = ($usedUnitDays[$itemId] ?? 0) + $qty * $overlap;
            }
        }

        return Item::orderBy('name')->get()->map(function (Item $item) use ($usedUnitDays, $days) {
            $capacity = max(1, $item->total_stock) * $days;
            $used = $usedUnitDays[$item->id] ?? 0;

            return [
                'name' => $item->name,
                'percent' => round(min(100, $used / $capacity * 100), 1),
                'unit_days' => $used,
                'capacity' => $capacity,
            ];
        })->sortByDesc('percent')->values()->all();
    }
}
