<x-layout.dashboard :title="'Booking '.$booking->code">
    <x-slot:actions><a href="{{ route('dashboard.bookings.index') }}" class="link">Semua transaksi</a></x-slot:actions>

    <div class="flex flex-wrap items-center gap-3">
        <x-status :booking="$booking" />
        @if ($booking->replacement_status === 'unpaid') <x-status value="unpaid" label="Tagihan ganti {{ rupiah($booking->replacement_due) }}" /> @endif
        @if ($booking->replacement_status === 'paid') <x-status value="paid" label="Penggantian lunas" /> @endif
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="panel p-5" aria-labelledby="pemesan">
            <h2 id="pemesan" class="text-2xl">Pemesan</h2>
            <dl class="mt-3 space-y-2">
                <div><dt class="text-sm text-muted">Nama</dt><dd class="font-bold">{{ $booking->contact_name }} @if ($booking->user) <span class="text-sm font-normal text-muted">(akun terdaftar)</span> @endif</dd></div>
                <div><dt class="text-sm text-muted">Email</dt><dd>{{ $booking->contact_email }}</dd></div>
                <div><dt class="text-sm text-muted">HP</dt><dd><a class="link" href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $booking->contact_phone)) }}">{{ $booking->contact_phone }}</a></dd></div>
                @if ($booking->notes)<div><dt class="text-sm text-muted">Catatan</dt><dd>{{ $booking->notes }}</dd></div>@endif
            </dl>
        </section>

        <section class="panel p-5" aria-labelledby="jadwal">
            <h2 id="jadwal" class="text-2xl">Jadwal</h2>
            <dl class="mt-3 space-y-2">
                <div><dt class="text-sm text-muted">Ambil</dt><dd class="font-bold">{{ tanggal($booking->start_date, 'l, j F Y') }}</dd></div>
                <div><dt class="text-sm text-muted">Kembali</dt><dd class="font-bold">{{ tanggal($booking->end_date, 'l, j F Y') }} ({{ $booking->days }} hari)</dd></div>
                <div><dt class="text-sm text-muted">Diserahkan</dt><dd>{{ $booking->picked_up_at ? tanggal($booking->picked_up_at, 'j M Y, H.i') : '–' }}</dd></div>
                <div><dt class="text-sm text-muted">Dikembalikan</dt><dd>{{ $booking->returned_at ? tanggal($booking->returned_at, 'j M Y, H.i') : '–' }}</dd></div>
            </dl>
        </section>

        <section class="panel p-5" aria-labelledby="bayar">
            <h2 id="bayar" class="text-2xl">Pembayaran</h2>
            <dl class="mt-3 space-y-1">
                <div class="flex justify-between"><dt>Sewa</dt><dd class="tabular">{{ rupiah($booking->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt>Deposit</dt><dd class="tabular">{{ rupiah($booking->deposit) }}</dd></div>
                <div class="flex justify-between font-bold"><dt>Total</dt><dd class="tabular">{{ rupiah($booking->total) }}</dd></div>
                <div class="flex justify-between text-sm text-muted"><dt>Status</dt><dd>{{ ['paid' => 'Lunas', 'unpaid' => 'Belum dibayar', 'refunded' => 'Direfund'][$booking->payment_status] ?? $booking->payment_status }}</dd></div>
                @if ($booking->payment_ref)
                    <div class="flex justify-between text-sm text-muted"><dt>Ref. sandbox</dt><dd class="tabular">{{ $booking->payment_ref }}</dd></div>
                @endif
                @if ($booking->status === 'returned')
                    <div class="flex justify-between border-t border-line pt-1"><dt>Deposit kembali</dt><dd class="tabular">{{ rupiah($booking->deposit_refund) }}</dd></div>
                @endif
            </dl>
        </section>
    </div>

    <section class="mt-8" aria-labelledby="isi">
        <h2 id="isi" class="text-3xl">Isi pesanan</h2>
        <div class="panel mt-4 overflow-x-auto">
            <table class="table min-w-[560px]">
                <thead><tr><th scope="col">Alat/paket</th><th scope="col" class="text-right">Jumlah</th><th scope="col" class="text-right">Tarif/hari</th><th scope="col" class="text-right">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($booking->lines as $line)
                        <tr>
                            <td>{{ $line->name }}@if ($line->package) <br><span class="text-sm text-muted">{{ $line->package->items->map(fn ($i) => $i->pivot->qty * $line->qty.'× '.$i->name)->join(', ') }}</span>@endif</td>
                            <td class="tabular text-right">{{ $line->qty }}</td>
                            <td class="tabular text-right">{{ rupiah($line->daily_rate) }}</td>
                            <td class="tabular text-right">{{ rupiah($line->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Aksi sesuai status --}}
    @if ($booking->status === 'confirmed')
        <section class="panel mt-8 p-6" aria-labelledby="serah">
            <h2 id="serah" class="text-3xl">Serah terima</h2>
            <p class="mt-2 text-pine-soft">Cocokkan kartu pengambilan (kode {{ $booking->code }}), cek identitas pemesan, lalu periksa alat bersama sesuai checklist.</p>
            @if ($booking->start_date->isFuture())
                <p class="mt-3 font-bold text-amber">Alat baru bisa diserahkan mulai {{ tanggal($booking->start_date, 'j F Y') }}.</p>
            @else
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="post" action="{{ route('dashboard.bookings.pickup', $booking->code) }}">@csrf<button class="btn btn-dark">Tandai alat sudah diambil</button></form>
                    <form method="post" action="{{ route('dashboard.bookings.no-show', $booking->code) }}" data-confirm="Tandai {{ $booking->code }} tidak diambil? Stok dilepas, biaya sewa hangus, deposit dikembalikan." data-confirm-danger>@csrf<button class="btn btn-danger">Pelanggan tidak datang</button></form>
                </div>
                <p class="mt-2 text-sm text-muted">Jika sampai {{ tanggal($booking->end_date, 'j F Y') }} alat tidak diambil, sistem otomatis menandainya tidak diambil.</p>
            @endif
        </section>
    @endif

    @if ($booking->status === 'picked_up')
        <section id="pengembalian" class="panel mt-8 scroll-mt-6 p-6" aria-labelledby="kembali">
            <h2 id="kembali" class="text-3xl">Pengembalian dan cek kondisi</h2>
            <p class="mt-2 max-w-3xl text-pine-soft">Periksa setiap alat. Untuk alat rusak/hilang, biaya ganti terisi otomatis (hilang = biaya ganti penuh, rusak = 50%) dan bisa diubah. Total biaya dan denda telat dipotong dari deposit {{ rupiah($booking->deposit) }}; kelebihannya menjadi tagihan wajib bagi pelanggan.</p>
            <form method="post" action="{{ route('dashboard.bookings.return', $booking->code) }}" class="mt-5 space-y-4" data-confirm="Simpan hasil pemeriksaan dan tutup sewa {{ $booking->code }}?">
                @csrf
                @foreach ($usageItems as $row)
                    @php $item = $row['item']; $base = 'conditions['.$item->id.']'; @endphp
                    <fieldset class="rounded-md border border-line p-4" x-data="returnRow({{ $item->replacement_cost }}, {{ $row['qty'] }})">
                        <legend class="px-1 font-bold">{{ $row['qty'] }}× {{ $item->name }}</legend>
                        <div class="grid gap-3 md:grid-cols-[180px_100px_160px_1fr]">
                            <div>
                                <label class="field-label" for="c-{{ $item->id }}">Kondisi</label>
                                <select id="c-{{ $item->id }}" name="{{ $base }}[condition]" class="input" x-model="condition" @change="suggest()">
                                    <option value="baik">Baik semua</option>
                                    <option value="rusak">Ada yang rusak</option>
                                    <option value="hilang">Ada yang hilang</option>
                                </select>
                            </div>
                            <div x-show="condition !== 'baik'" x-cloak>
                                <label class="field-label" for="q-{{ $item->id }}">Jumlah</label>
                                <input id="q-{{ $item->id }}" type="number" name="{{ $base }}[qty]" min="1" max="{{ $row['qty'] }}" class="input tabular" x-model.number="qty" @input="suggest()">
                            </div>
                            <div x-show="condition !== 'baik'" x-cloak>
                                <label class="field-label" for="b-{{ $item->id }}">Biaya (Rp)</label>
                                <input id="b-{{ $item->id }}" type="number" name="{{ $base }}[charge]" min="0" step="1000" class="input tabular" x-model.number="charge">
                            </div>
                            <div x-show="condition !== 'baik'" x-cloak>
                                <label class="field-label" for="n-{{ $item->id }}">Keterangan kondisi</label>
                                <input id="n-{{ $item->id }}" name="{{ $base }}[note]" class="input" placeholder="Mis. frame patah satu ruas" value="{{ old('conditions.'.$item->id.'.note') }}">
                                @error('conditions.'.$item->id.'.note') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <label class="mt-3 flex items-center gap-2 text-sm" x-show="condition !== 'baik'" x-cloak>
                            <input type="hidden" name="{{ $base }}[remove_from_stock]" value="0">
                            <input type="checkbox" name="{{ $base }}[remove_from_stock]" value="1" class="h-5 w-5 accent-pine" checked>
                            Tarik unit ini dari stok sewa (biaya ganti {{ rupiah($item->replacement_cost) }} per unit)
                        </label>
                    </fieldset>
                @endforeach

                @php $late = $booking->lateDays(); @endphp
                @if ($late > 0)
                    <div class="rounded-md border border-amber/40 bg-amber-soft p-4">
                        <p class="font-bold">Terlambat {{ $late }} hari dari jadwal kembali {{ tanggal($booking->end_date, 'j F Y') }}.</p>
                        <p class="mt-1 text-sm">Saran denda: tarif sewa harian {{ rupiah(round($booking->subtotal / max(1, $booking->days))) }} × {{ $late }} hari. Isi 0 jika denda dibebaskan.</p>
                        <label for="late_fee" class="field-label mt-3">Denda keterlambatan (Rp)</label>
                        <input id="late_fee" name="late_fee" type="number" min="0" step="1000" value="{{ old('late_fee', $booking->suggestedLateFee()) }}" class="input tabular max-w-xs">
                        @error('late_fee') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif
                <button class="btn btn-dark">Simpan pengembalian</button>
            </form>
        </section>
    @endif

    @if ($booking->status === 'no_show')
        <section class="panel mt-8 p-6" aria-labelledby="noshow">
            <h2 id="noshow" class="text-3xl">Tidak diambil</h2>
            <p class="mt-2">Pelanggan tidak datang mengambil alat. Biaya sewa {{ rupiah($booking->subtotal) }} hangus, deposit {{ rupiah($booking->deposit_refund) }} dikembalikan.</p>
        </section>
    @endif

    @if ($booking->status === 'returned')
        <section class="panel mt-8 p-6" aria-labelledby="kondisi">
            <h2 id="kondisi" class="text-3xl">Hasil cek kondisi</h2>
            @if ($booking->damageReports->isEmpty() && $booking->late_fee === 0)
                <p class="mt-2">Semua alat kembali tepat waktu dalam kondisi baik. Deposit {{ rupiah($booking->deposit_refund) }} dikembalikan.</p>
            @else
                <ul class="mt-3 divide-y divide-line">
                    @if ($booking->late_days > 0)
                        <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                            <div><strong>Terlambat {{ $booking->late_days }} hari</strong> <x-status value="pending_payment" label="Denda telat" /></div>
                            <span class="tabular font-bold">{{ rupiah($booking->late_fee) }}</span>
                        </li>
                    @endif
                    @foreach ($booking->damageReports as $report)
                        <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                            <div><strong>{{ $report->qty }}× {{ $report->item?->name }}</strong> <x-status :value="$report->type" :label="$report->typeLabel()" /><p class="text-sm text-pine-soft">{{ $report->description }}</p><p class="text-sm text-muted">Dicatat {{ $report->reporter?->name ?? 'staff' }}{{ $report->removed_from_stock ? ', unit ditarik dari stok' : '' }}</p></div>
                            <span class="tabular font-bold">{{ rupiah($report->charge_amount) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-3 max-w-md space-y-1 border-t border-line pt-3">
                    <div class="flex justify-between"><dt>Total biaya</dt><dd class="tabular">{{ rupiah($booking->totalCharges()) }}</dd></div>
                    <div class="flex justify-between"><dt>Deposit kembali</dt><dd class="tabular">{{ rupiah($booking->deposit_refund) }}</dd></div>
                    <div class="flex justify-between font-bold"><dt>Tagihan wajib bayar</dt><dd class="tabular">{{ rupiah($booking->replacement_due) }}</dd></div>
                </dl>
                @if ($booking->replacement_status === 'unpaid')
                    <form method="post" action="{{ route('dashboard.bookings.replacement', $booking->code) }}" class="mt-4" data-confirm="Tandai tagihan {{ rupiah($booking->replacement_due) }} sudah dibayar tunai/transfer?">@csrf<button class="btn btn-dark">Tandai penggantian lunas</button></form>
                @endif
            @endif
        </section>
    @endif

    @if ($booking->cancellations->isNotEmpty())
        <section class="mt-8" aria-labelledby="riwayat-batal">
            <h2 id="riwayat-batal" class="text-3xl">Pengajuan pembatalan</h2>
            @foreach ($booking->cancellations as $cancel)
                <div class="panel mt-3 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3"><x-status :cancellation="$cancel" /><span class="text-sm text-muted">{{ tanggal($cancel->created_at, 'j M Y, H.i') }}</span></div>
                    <p class="mt-2">“{{ $cancel->reason }}”</p>
                    @if ($cancel->staff_note)<p class="mt-1 text-sm"><strong>{{ $cancel->handler?->name ?? 'Staff' }}:</strong> {{ $cancel->staff_note }}</p>@endif
                    @if ($cancel->status === 'pending')<a href="{{ route('dashboard.cancellations.index') }}" class="link mt-2 inline-block">Proses di menu Pembatalan</a>@endif
                </div>
            @endforeach
        </section>
    @endif
</x-layout.dashboard>
