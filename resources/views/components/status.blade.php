{{--
    Status bergaya penanda jalur pendakian (cat di pohon/batu), bukan pill.
    Bentuk penanda membedakan status selain warna (WCAG 1.4.1):
      solid   = beres/aman          (terkonfirmasi, lunas, disetujui, aktif)
      double  = sedang berjalan     (sedang disewa)
      outline = menunggu tindakan   (menunggu bayar/keputusan, tagihan)
      broken  = berhenti/bermasalah (dibatalkan, ditolak, rusak, hilang)
      dot     = selesai/tidak aktif (selesai, kedaluwarsa, tidak diambil)
--}}
@props(['booking' => null, 'cancellation' => null, 'value' => null, 'label' => null])
@php
    if ($booking) {
        $value = $booking->status;
        $label = $booking->statusLabel();
    } elseif ($cancellation) {
        $value = 'c_'.$cancellation->status;
        $label = 'Pembatalan '.strtolower($cancellation->statusLabel());
    }
    [$tone, $shape] = match ($value) {
        'confirmed', 'c_approved', 'paid', 'active' => ['text-moss', 'solid'],
        'picked_up' => ['text-dusk', 'double'],
        'pending_payment', 'c_pending', 'unpaid' => ['text-amber', 'outline'],
        'cancelled', 'c_rejected', 'rusak', 'hilang' => ['text-blaze-ink', 'broken'],
        default => ['text-muted', 'dot'],
    };
@endphp
<span {{ $attributes->merge(['class' => "status $tone"]) }}>
    <span class="blaze blaze--{{ $shape }}" aria-hidden="true"></span><span>{{ $label ?? $slot }}</span>
</span>
