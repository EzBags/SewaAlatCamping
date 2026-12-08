<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Item;
use App\Services\BookingService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Tabel transaksi + aksi serah terima, pengembalian, dan pelunasan penggantian. */
class BookingController extends Controller
{
    public function index(Request $request, StockService $stock): View
    {
        $stock->expireStaleBookings();
        $status = $request->query('status');
        $search = trim((string) $request->query('q'));

        $bookings = Booking::query()
            ->when(array_key_exists($status, Booking::STATUS_LABELS), fn ($q) => $q->where('status', $status))
            ->when($request->query('tagihan') === '1', fn ($q) => $q->where('replacement_status', 'unpaid'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$search}%")
                ->orWhere('contact_name', 'like', "%{$search}%")
                ->orWhere('contact_email', 'like', "%{$search}%")
                ->orWhere('contact_phone', 'like', "%{$search}%")))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.bookings.index', compact('bookings', 'status', 'search'));
    }

    /**
     * Buka booking langsung dari kode. Menerima kode yang diketik (dengan/tanpa "BW-")
     * atau isi QR kartu pengambilan ("BEWILD|BW-XXXXXX|...") dari pemindai.
     */
    public function find(Request $request): RedirectResponse
    {
        $input = strtoupper(trim((string) $request->query('kode')));
        $parts = explode('|', $input);
        $code = count($parts) >= 2 ? $parts[1] : $parts[0];
        $code = preg_replace('/[^A-Z0-9-]/', '', $code);
        if ($code !== '' && ! str_starts_with($code, 'BW-')) {
            $code = 'BW-'.$code;
        }

        if ($code !== '' && Booking::where('code', $code)->exists()) {
            return redirect()->route('dashboard.bookings.show', $code);
        }

        return redirect()->route('dashboard.bookings.index', ['q' => $input])
            ->withErrors(['status' => "Kode {$code} tidak ditemukan. Periksa lagi atau cari dengan nama/HP pemesan."]);
    }

    public function show(Booking $booking, StockService $stock): View
    {
        $booking->load(['lines.package.items', 'cancellations.handler', 'damageReports.item', 'damageReports.reporter', 'user']);
        $usage = $stock->bookingUsage($booking);

        return view('dashboard.bookings.show', [
            'booking' => $booking,
            'usageItems' => Item::whereIn('id', array_keys($usage))->get()->map(fn (Item $item) => [
                'item' => $item,
                'qty' => $usage[$item->id],
            ]),
        ]);
    }

    public function pickup(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $service->markPickedUp($booking, $request->boolean('id_card'));

        return back()->with('status', "Alat booking {$booking->code} ditandai sudah diambil.");
    }

    public function noShow(Booking $booking, BookingService $service): RedirectResponse
    {
        $service->markNoShow($booking);

        return back()->with('status', "Booking {$booking->code} ditandai tidak diambil. Stok dilepas.");
    }

    public function return(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $data = $request->validate([
            'conditions' => ['required', 'array'],
            'conditions.*.condition' => ['required', Rule::in(['baik', 'rusak', 'hilang'])],
            'conditions.*.qty' => ['nullable', 'integer', 'min:1', 'max:100'],
            'conditions.*.charge' => ['nullable', 'integer', 'min:0', 'max:50000000'],
            'conditions.*.note' => ['nullable', 'string', 'max:300'],
            'conditions.*.remove_from_stock' => ['nullable', 'boolean'],
            'late_fee' => ['nullable', 'integer', 'min:0', 'max:50000000'],
        ], [], ['late_fee' => 'denda keterlambatan']);

        foreach ($data['conditions'] as $itemId => $row) {
            if ($row['condition'] !== 'baik' && empty($row['note'])) {
                return back()->withInput()->withErrors(["conditions.$itemId.note" => 'Jelaskan kondisi alat yang rusak/hilang.']);
            }
        }

        $service->processReturn($booking, array_map(fn ($row) => [
            'condition' => $row['condition'],
            'qty' => (int) ($row['qty'] ?? 1),
            'charge' => (int) ($row['charge'] ?? 0),
            'note' => $row['note'] ?? null,
            'remove_from_stock' => (bool) ($row['remove_from_stock'] ?? false),
        ], $data['conditions']), isset($data['late_fee']) ? (int) $data['late_fee'] : null);

        return back()->with('status', "Pengembalian booking {$booking->code} dicatat.");
    }

    public function replacementPaid(Booking $booking, BookingService $service): RedirectResponse
    {
        $service->markReplacementPaid($booking, byStaff: true);

        return back()->with('status', 'Tagihan penggantian ditandai lunas.');
    }
}
