<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Gerbang pembayaran SANDBOX. Tidak ada uang sungguhan yang berpindah;
 * tombol "Bayar" hanya mensimulasikan callback sukses dari payment gateway.
 * Akses dilindungi token acak per booking (atau pemilik akun yang login).
 */
class PaymentController extends Controller
{
    public const METHODS = [
        'va_bca' => 'Virtual Account BCA',
        'va_bri' => 'Virtual Account BRI',
        'qris' => 'QRIS',
        'ewallet' => 'E-wallet (GoPay/OVO/DANA)',
    ];

    public function show(Request $request, Booking $booking): View
    {
        $this->authorizeAccess($request, $booking);
        $booking->load('lines');

        return view('public.payment', [
            'booking' => $booking,
            'methods' => self::METHODS,
            'token' => $request->query('token'),
        ]);
    }

    public function pay(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $this->authorizeAccess($request, $booking);
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(self::METHODS))],
            'outcome' => ['required', Rule::in(['success', 'failed'])],
        ]);

        $back = ['booking' => $booking->code, 'token' => $request->input('token')];

        if ($data['outcome'] === 'failed') {
            return redirect()->route('payment.show', $back)
                ->withErrors(['payment' => 'Simulasi: pembayaran ditolak bank. Coba lagi atau pilih metode lain.']);
        }

        $service->markPaid($booking, self::METHODS[$data['method']]);

        // Simpan izin melihat kartu pengambilan tanpa perlu input ulang.
        $request->session()->put('verified_booking', $booking->code);

        return redirect()->route('booking-check.show', $booking->code)
            ->with('status', 'Pembayaran berhasil. Tunjukkan kartu pengambilan ini di basecamp.');
    }

    private function authorizeAccess(Request $request, Booking $booking): void
    {
        $token = (string) $request->input('token', $request->query('token', ''));
        $ok = ($token !== '' && hash_equals($booking->access_token, $token)) || $booking->isOwnedBy($request->user());

        abort_unless($ok, 404);
    }
}
