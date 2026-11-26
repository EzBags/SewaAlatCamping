<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CancellationRequest;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CancellationController extends Controller
{
    public function index(Request $request, BookingService $service): View
    {
        $status = $request->query('status', CancellationRequest::PENDING);
        if (! array_key_exists($status, CancellationRequest::STATUS_LABELS)) {
            $status = CancellationRequest::PENDING;
        }

        $requests = CancellationRequest::with(['booking', 'user', 'handler'])
            ->where('status', $status)
            ->orderBy($status === CancellationRequest::PENDING ? 'created_at' : 'handled_at', $status === CancellationRequest::PENDING ? 'asc' : 'desc')
            ->paginate(15)->withQueryString();

        return view('dashboard.cancellations.index', [
            'requests' => $requests,
            'status' => $status,
            'counts' => CancellationRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'service' => $service,
        ]);
    }

    public function decide(Request $request, CancellationRequest $cancellation, BookingService $service): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'refund_amount' => ['nullable', 'required_if:decision,approve', 'integer', 'min:0'],
            'staff_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'staff_note.required' => 'Tulis catatan refund/deposit atau alasan penolakan.',
        ], ['refund_amount' => 'nominal refund', 'staff_note' => 'catatan']);

        if ($data['decision'] === 'approve') {
            $service->approveCancellation($cancellation, (int) $data['refund_amount'], $data['staff_note']);
            $message = "Pembatalan {$cancellation->booking->code} disetujui. Booking dibatalkan dan stok dilepas.";
        } else {
            $service->rejectCancellation($cancellation, $data['staff_note']);
            $message = "Pembatalan {$cancellation->booking->code} ditolak.";
        }

        return back()->with('status', $message);
    }
}
