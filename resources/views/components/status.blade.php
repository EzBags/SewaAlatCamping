{{-- Lencana status: warna + teks (tidak bergantung warna saja). --}}
@props(['booking' => null, 'cancellation' => null, 'value' => null, 'label' => null])
@php
    if ($booking) {
        $value = $booking->status;
        $label = $booking->statusLabel();
    } elseif ($cancellation) {
        $value = 'c_'.$cancellation->status;
        $label = 'Pembatalan '.strtolower($cancellation->statusLabel());
    }
    $tone = match ($value) {
        'confirmed', 'c_approved', 'paid', 'active' => 'bg-moss-soft text-moss border-moss/30',
        'picked_up' => 'bg-dusk-soft text-dusk border-dusk/30',
        'pending_payment', 'c_pending', 'unpaid' => 'bg-amber-soft text-amber border-amber/30',
        'cancelled', 'c_rejected', 'rusak', 'hilang' => 'bg-blaze-soft text-blaze-ink border-blaze-ink/30',
        default => 'bg-mist text-muted border-line',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-sm font-bold $tone"]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $label ?? $slot }}
</span>
