<x-layout.dashboard title="Pembatalan">
    <nav aria-label="Filter status" class="flex flex-wrap gap-2">
        @foreach (\App\Models\CancellationRequest::STATUS_LABELS as $value => $label)
            <a href="{{ route('dashboard.cancellations.index', ['status' => $value]) }}" @if ($status === $value) aria-current="page" @endif
               @class(['rounded-full border px-4 py-2 font-bold', 'border-pine bg-pine text-mist' => $status === $value, 'border-line bg-paper hover:border-pine' => $status !== $value])>
                {{ $label }} <span class="tabular">({{ $counts[$value] ?? 0 }})</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-6 space-y-4">
        @forelse ($requests as $cancel)
            @php $booking = $cancel->booking; $suggest = $service->suggestedRefund($booking); @endphp
            <article class="panel p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <a href="{{ route('dashboard.bookings.show', $booking->code) }}" class="tabular link text-lg">{{ $booking->code }}</a>
                        <span class="ml-2 font-bold">{{ $booking->contact_name }}</span>
                        <p class="text-sm text-muted">Sewa {{ tanggal($booking->start_date, 'j M') }} – {{ tanggal($booking->end_date, 'j M Y') }}. Diajukan {{ tanggal($cancel->created_at, 'j M Y, H.i') }}.</p>
                    </div>
                    <div class="flex gap-2"><x-status :booking="$booking" /><x-status :cancellation="$cancel" /></div>
                </div>
                <blockquote class="mt-4 border-l-4 border-line pl-4 text-pine/90">{{ $cancel->reason }}</blockquote>

                @if ($cancel->status === 'pending')
                    <form method="post" action="{{ route('dashboard.cancellations.decide', $cancel) }}" class="mt-5 grid gap-4 border-t border-line pt-5 md:grid-cols-[220px_1fr]">
                        @csrf
                        <div>
                            <label class="field-label" for="r-{{ $cancel->id }}">Nominal refund (Rp)</label>
                            <input id="r-{{ $cancel->id }}" type="number" name="refund_amount" min="0" max="{{ $booking->total }}" step="1000" value="{{ old('refund_amount', $suggest) }}" class="input tabular" @disabled($booking->payment_status !== 'paid')>
                            <p class="field-hint">
                                @if ($booking->payment_status === 'paid')
                                    Saran kebijakan: {{ rupiah($suggest) }} dari total {{ rupiah($booking->total) }} (termasuk deposit {{ rupiah($booking->deposit) }}).
                                @else
                                    Belum dibayar, tidak ada refund.
                                    <input type="hidden" name="refund_amount" value="0">
                                @endif
                            </p>
                        </div>
                        <div>
                            <label class="field-label" for="n-{{ $cancel->id }}">Catatan refund/deposit atau alasan menolak</label>
                            <textarea id="n-{{ $cancel->id }}" name="staff_note" rows="2" class="input" required placeholder="Mis. Refund 100% termasuk deposit, transfer ke BCA a.n. pemesan (sandbox)."></textarea>
                            @error('staff_note') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex flex-wrap gap-2 md:col-span-2">
                            <button name="decision" value="approve" class="btn btn-dark" onclick="return confirm('Setujui? Booking akan dibatalkan dan stok dilepas.')">Setujui pembatalan</button>
                            <button name="decision" value="reject" class="btn btn-danger">Tolak pengajuan</button>
                        </div>
                    </form>
                @else
                    <p class="mt-4 text-sm"><strong>{{ $cancel->handler?->name ?? 'Staff' }}</strong>, {{ tanggal($cancel->handled_at, 'j M Y, H.i') }}: {{ $cancel->staff_note }}
                        @if ($cancel->status === 'approved') <span class="tabular font-bold">Refund {{ rupiah($cancel->refund_amount) }}.</span> @endif</p>
                @endif
            </article>
        @empty
            <div class="panel p-8 text-center text-muted">Tidak ada pengajuan dengan status ini.</div>
        @endforelse
    </div>
    <div class="mt-6">{{ $requests->links() }}</div>
</x-layout.dashboard>
