<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Services\BookingService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Halaman profil pengguna: riwayat sewa, status pembatalan, tagihan penggantian, data pribadi. */
class AccountController extends Controller
{
    public function index(Request $request, StockService $stock): View
    {
        $stock->expireStaleBookings();
        $user = $request->user();

        $bookings = Booking::ownedBy($user)->with(['lines', 'latestCancellation'])->latest()->get();

        return view('account.index', [
            'user' => $user,
            'bookings' => $bookings,
            'cancellations' => CancellationRequest::whereIn('booking_id', $bookings->pluck('id'))->with('booking')->latest()->get(),
            'replacements' => $bookings->where('replacement_status', 'unpaid'),
        ]);
    }

    public function showBooking(Request $request, Booking $booking): View
    {
        abort_unless($booking->isOwnedBy($request->user()), 404);
        $booking->load(['lines', 'cancellations.handler', 'damageReports.item']);

        return view('account.booking', ['booking' => $booking]);
    }

    public function requestCancellation(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        abort_unless($booking->isOwnedBy($request->user()), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [
            'reason.min' => 'Tulis alasan minimal 10 karakter agar staff bisa memprosesnya.',
        ], ['reason' => 'alasan']);

        $service->requestCancellation($booking, $request->user(), $data['reason']);

        return redirect()->route('account.booking', $booking->code)
            ->with('status', 'Pengajuan pembatalan terkirim. Status: menunggu persetujuan staff.');
    }

    /** Simulasi bayar tagihan penggantian alat rusak/hilang lewat sandbox. */
    public function payReplacement(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        abort_unless($booking->isOwnedBy($request->user()), 404);
        $service->markReplacementPaid($booking, byStaff: false);

        return redirect()->route('account.booking', $booking->code)
            ->with('status', 'Pembayaran penggantian '.rupiah($booking->replacement_due).' tercatat (sandbox).');
    }

    public function editProfile(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'address' => ['nullable', 'string', 'max:255'],
        ], ['phone.regex' => 'Gunakan nomor HP Indonesia, mis. 081234567890.'], ['name' => 'nama', 'phone' => 'nomor HP', 'address' => 'alamat']);

        $data['email'] = Str::lower($data['email']);
        $user->update($data);

        return back()->with('status', 'Data pribadi disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['current_password.current_password' => 'Password lama tidak sesuai.'], ['password' => 'password baru']);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password diganti.');
    }
}
