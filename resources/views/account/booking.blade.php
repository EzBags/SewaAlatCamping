<x-layout.public title="Booking {{ $booking->code }}">
    <div class="mx-auto max-w-4xl px-4 pt-12 sm:px-6">
        <a href="{{ route('account.index') }}" class="link">Kembali ke akun</a>
        <div class="mt-6"><x-flash /></div>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-muted">Kode booking</p>
                <h1 class="tabular t-page">{{ $booking->code }}</h1>
            </div>
            <x-status :booking="$booking" />
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <div class="panel p-6">
                <h2 class="text-2xl">Rincian sewa</h2>
                <p class="mt-1 text-muted">{{ tanggal($booking->start_date, 'j F Y') }} – {{ tanggal($booking->end_date, 'j F Y') }}, {{ $booking->days }} hari</p>
                <ul class="mt-4 space-y-1">
                    @foreach ($booking->lines as $line)
                        <li class="flex justify-between gap-3"><span>{{ $line->qty }}× {{ $line->name }}</span><span class="tabular">{{ rupiah($line->line_total) }}</span></li>
                    @endforeach
                </ul>
                <dl class="mt-4 space-y-1 border-t border-line pt-3">
                    <div class="flex justify-between"><dt>Deposit</dt><dd class="tabular">{{ rupiah($booking->deposit) }}</dd></div>
                    <div class="flex justify-between font-bold"><dt>Total</dt><dd class="tabular">{{ rupiah($booking->total) }}</dd></div>
                    <div class="flex justify-between text-sm text-muted"><dt>Pembayaran</dt><dd>{{ $booking->payment_status === 'paid' ? 'Lunas' : ($booking->payment_status === 'refunded' ? 'Direfund' : 'Belum dibayar') }}{{ $booking->payment_method ? ', '.$booking->payment_method : '' }}</dd></div>
                </dl>
                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($booking->status === 'pending_payment')
                        <a href="{{ route('payment.show', $booking->code) }}" class="btn btn-primary btn-sm">Bayar sekarang</a>
                    @endif
                    @if (in_array($booking->status, ['confirmed', 'picked_up']))
                        <a href="{{ route('booking-check.show', $booking->code) }}" class="btn btn-dark btn-sm">Kartu pengambilan</a>
                    @endif
                </div>
            </div>

            <div class="panel p-6">
                <h2 class="text-2xl">Kondisi alat</h2>
                @if ($booking->status !== 'returned')
                    <p class="mt-2 text-muted">Kondisi alat diperiksa saat pengembalian.</p>
                @elseif ($booking->damageReports->isEmpty() && $booking->late_fee === 0)
                    <p class="mt-2">Semua alat kembali tepat waktu dalam kondisi baik. Deposit {{ rupiah($booking->deposit_refund) }} dikembalikan.</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @if ($booking->late_days > 0)
                            <li class="border-b border-line pb-3">
                                <div class="flex items-center justify-between gap-3"><strong>Terlambat {{ $booking->late_days }} hari</strong><x-status value="pending_payment" label="Denda telat" /></div>
                                <p class="tabular text-sm font-bold">Denda {{ rupiah($booking->late_fee) }}</p>
                            </li>
                        @endif
                        @foreach ($booking->damageReports as $report)
                            <li class="border-b border-line pb-3">
                                <div class="flex items-center justify-between gap-3"><strong>{{ $report->qty }}× {{ $report->item?->name }}</strong><x-status :value="$report->type" :label="$report->typeLabel()" /></div>
                                <p class="mt-1 text-sm text-pine-soft">{{ $report->description }}</p>
                                <p class="tabular text-sm font-bold">Biaya {{ rupiah($report->charge_amount) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mt-3 space-y-1">
                        <div class="flex justify-between"><dt>Total kerusakan, kehilangan, dan denda</dt><dd class="tabular">{{ rupiah($booking->totalCharges()) }}</dd></div>
                        <div class="flex justify-between"><dt>Dipotong dari deposit</dt><dd class="tabular">{{ rupiah(min($booking->deposit, $booking->totalCharges())) }}</dd></div>
                        <div class="flex justify-between"><dt>Deposit kembali</dt><dd class="tabular">{{ rupiah($booking->deposit_refund) }}</dd></div>
                        <div class="flex justify-between text-lg font-bold"><dt>Wajib diganti</dt><dd class="tabular">{{ rupiah($booking->replacement_due) }}</dd></div>
                    </dl>
                    @if ($booking->replacement_status === 'unpaid')
                        <form method="post" action="{{ route('account.booking.replacement', $booking->code) }}" class="mt-4" data-confirm="Bayar tagihan {{ rupiah($booking->replacement_due) }} lewat sandbox?">
                            @csrf
                            <button class="btn btn-primary w-full">Bayar penggantian {{ rupiah($booking->replacement_due) }} (sandbox)</button>
                        </form>
                    @elseif ($booking->replacement_status === 'paid')
                        <p class="mt-3"><x-status value="paid" label="Penggantian lunas" /></p>
                    @endif
                @endif
            </div>
        </div>

        <section class="mt-10" aria-labelledby="batal">
            <h2 id="batal" class="t-section">Pembatalan</h2>
            @foreach ($booking->cancellations as $cancel)
                <div class="panel mt-4 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3"><x-status :cancellation="$cancel" /><span class="text-sm text-muted">Diajukan {{ tanggal($cancel->created_at, 'j M Y, H.i') }}</span></div>
                    <p class="mt-3">“{{ $cancel->reason }}”</p>
                    @if ($cancel->staff_note)
                        <p class="mt-2 text-sm"><strong>Catatan {{ $cancel->handler?->name ?? 'staff' }}:</strong> {{ $cancel->staff_note }}</p>
                    @endif
                    @if ($cancel->status === 'approved')
                        <p class="tabular mt-1 text-sm font-bold">Refund {{ rupiah($cancel->refund_amount) }}</p>
                    @endif
                </div>
            @endforeach

            @if ($booking->canRequestCancellation())
                <form method="post" action="{{ route('account.booking.cancel', $booking->code) }}" class="panel mt-4 space-y-4 p-6">
                    @csrf
                    <p class="text-pine-soft">Kebijakan refund: batal ≥3 hari sebelum tanggal ambil kembali 100%; 1–2 hari sebelumnya 50% biaya sewa + deposit penuh; di hari H hanya deposit. Staff akan meninjau pengajuanmu.</p>
                    <x-field name="reason" label="Alasan pembatalan" type="textarea" rows="3" required hint="Minimal 10 karakter." />
                    <button class="btn btn-danger">Ajukan pembatalan</button>
                </form>
            @elseif ($booking->cancellations->isEmpty())
                <p class="mt-3 text-muted">Pembatalan hanya bisa diajukan untuk booking yang belum diambil dan sebelum tanggal ambil lewat.</p>
            @endif
        </section>
    </div>
</x-layout.public>
