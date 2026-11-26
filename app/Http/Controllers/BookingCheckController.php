<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Item;
use App\Services\StockService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Cek booking: pengguna memasukkan kode + email/HP.
 * Jika cocok, kode disimpan di session lalu diarahkan ke halaman kartu pengambilan (pola PRG).
 */
class BookingCheckController extends Controller
{
    public function form(): View
    {
        return view('public.check.form');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:16'],
            'contact' => ['required', 'string', 'max:160'],
        ], [], ['code' => 'kode booking', 'contact' => 'email atau nomor HP']);

        $code = Str::upper(trim($data['code']));
        $contact = Str::lower(trim($data['contact']));
        $phone = str_contains($contact, '@') ? '' : preg_replace('/\D+/', '', $contact);

        $booking = Booking::where('code', $code)->first();
        $matches = $booking && (
            $booking->contact_email === $contact
            || ($phone !== '' && $this->normalizePhone($booking->contact_phone) === $this->normalizePhone($phone))
        );

        if (! $matches) {
            return back()->withInput()->withErrors([
                'code' => 'Kode booking dan email/nomor HP tidak cocok. Periksa lagi email konfirmasi Anda.',
            ]);
        }

        $request->session()->put('verified_booking', $booking->code);

        return redirect()->route('booking-check.show', $booking->code);
    }

    public function show(Request $request, string $code, StockService $stock): View|RedirectResponse
    {
        $booking = Booking::where('code', $code)->with(['lines.package.items', 'lines.item', 'latestCancellation'])->first();

        $allowed = $booking && ($request->session()->get('verified_booking') === $booking->code || $booking->isOwnedBy($request->user()));
        if (! $allowed) {
            return redirect()->route('booking-check.form')->withErrors(['code' => 'Masukkan kode booking dan email/HP untuk melihat detail.']);
        }

        $stock->expireStaleBookings();
        $booking->refresh();

        $qr = null;
        if (in_array($booking->status, [Booking::CONFIRMED, Booking::PICKED_UP], true)) {
            // QR dummy: berisi kode + potongan hash token. Staff cukup mencocokkan kode di dashboard.
            $payload = 'BEWILD|'.$booking->code.'|'.substr(hash('sha256', $booking->access_token), 0, 12);
            $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd));
            $qr = $writer->writeString($payload);
        }

        return view('public.check.show', [
            'booking' => $booking,
            'qr' => $qr,
            'handover' => $this->handoverChecklist($booking, $stock),
        ]);
    }

    /** Daftar serah terima: tiap alat + poin pemeriksaan bersama staff. */
    private function handoverChecklist(Booking $booking, StockService $stock): array
    {
        $usage = $stock->bookingUsage($booking);
        $names = Item::whereIn('id', array_keys($usage))->pluck('name', 'id');

        $rows = [];
        foreach ($usage as $itemId => $qty) {
            $rows[] = ['name' => $names[$itemId] ?? 'Alat', 'qty' => $qty];
        }

        return $rows;
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return preg_replace('/^(62|0)/', '', $digits);
    }
}
