<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\DamageReport;
use App\Models\Item;
use Illuminate\View\View;

/** Daftar temuan alat rusak/hilang beserta status tagihan penggantian. */
class DamageReportController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard.damages.index', [
            'reports' => DamageReport::with(['booking', 'item', 'reporter'])->latest()->paginate(20),
            'outOfService' => Item::where('out_of_service', '>', 0)->orderByDesc('out_of_service')->get(),
        ]);
    }
}
