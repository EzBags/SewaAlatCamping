<x-layout.public title="Pembayaran {{ $booking->code }}">
    <div class="mx-auto max-w-3xl px-4 pt-12 sm:px-6">
        <x-flash />

        <p class="text-muted">Kode booking</p>
        <h1 class="tabular text-6xl tracking-wide sm:text-7xl">{{ $booking->code }}</h1>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <x-status :booking="$booking" />
            <button type="button" class="btn btn-ghost btn-sm" x-data="copyText('{{ $booking->code }}')" @click="copy()">
                <span x-text="copied ? 'Kode tersalin' : 'Salin kode'">Salin kode</span>
            </button>
        </div>

        <div class="panel mt-8 p-6">
            <h2 class="text-3xl">Rincian</h2>
            <p class="mt-1 text-muted">{{ tanggal($booking->start_date, 'l, j F Y') }} sampai {{ tanggal($booking->end_date, 'l, j F Y') }} ({{ $booking->days }} hari)</p>
            <table class="table mt-4">
                <thead><tr><th scope="col">Alat/paket</th><th scope="col" class="text-right">Jumlah</th><th scope="col" class="text-right">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($booking->lines as $line)
                        <tr><td>{{ $line->name }}<br><span class="text-sm text-muted">{{ rupiah($line->daily_rate) }}/hari</span></td><td class="tabular text-right">{{ $line->qty }}</td><td class="tabular text-right">{{ rupiah($line->line_total) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td colspan="2" class="text-right">Sewa</td><td class="tabular text-right">{{ rupiah($booking->subtotal) }}</td></tr>
                    <tr><td colspan="2" class="text-right">Deposit (dikembalikan setelah cek kondisi)</td><td class="tabular text-right">{{ rupiah($booking->deposit) }}</td></tr>
                    <tr><td colspan="2" class="text-right text-xl font-bold">Total</td><td class="tabular text-right text-xl font-bold">{{ rupiah($booking->total) }}</td></tr>
                </tfoot>
            </table>
        </div>

        @if ($booking->status === \App\Models\Booking::PENDING_PAYMENT)
            <form method="post" action="{{ route('payment.pay', $booking->code) }}" class="panel mt-6 p-6" x-data="countdown('{{ $booking->paymentDeadline()->toIso8601String() }}')">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <h2 class="text-3xl">Pilih metode bayar</h2>
                <p class="mt-1 text-muted">Bayar sebelum <strong class="text-pine">{{ tanggal($booking->paymentDeadline(), 'j M Y, H.i') }} WIB</strong> agar stok tetap ditahan.</p>
                <p class="mt-3 flex items-center gap-3" role="timer" aria-live="off">
                    <span class="text-muted">Sisa waktu</span>
                    <span class="tabular font-display text-3xl font-extrabold" style="font-stretch: 80%" :class="left < 300 && 'text-blaze-ink'" x-text="label"></span>
                </p>
                <p x-show="expired" x-cloak role="alert" class="mt-2 font-bold text-blaze-ink">Waktu bayar habis dan stok sudah dilepas. <a href="{{ route('reservation.create') }}" class="link">Buat reservasi baru</a>.</p>
                <div class="mt-3 rounded-md border border-dusk/30 bg-dusk-soft px-4 py-3 text-sm">
                    <strong>Mode sandbox.</strong> Tidak ada uang yang ditarik. Pilih hasil simulasi untuk mencoba alur sukses atau gagal.
                </div>

                <fieldset class="mt-5">
                    <legend class="field-label">Metode</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($methods as $value => $label)
                            <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line bg-paper px-4 py-3 has-[:checked]:border-pine has-[:checked]:bg-mist">
                                <input type="radio" name="method" value="{{ $value }}" class="h-5 w-5 accent-pine" @checked(old('method', 'va_bca') === $value) required>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="mt-6 flex flex-wrap gap-3">
                    <button name="outcome" value="success" class="btn btn-primary" :disabled="expired">Bayar {{ rupiah($booking->total) }}</button>
                    <button name="outcome" value="failed" class="btn btn-ghost" :disabled="expired">Simulasikan pembayaran gagal</button>
                </div>
            </form>
        @else
            <div class="panel mt-6 p-6">
                <p>Booking ini berstatus <strong>{{ $booking->statusLabel() }}</strong>.</p>
                @if (in_array($booking->status, ['confirmed', 'picked_up']))
                    <a href="{{ route('booking-check.form') }}" class="btn btn-dark mt-4">Buka kartu pengambilan</a>
                @elseif ($booking->status === 'expired')
                    <a href="{{ route('reservation.create') }}" class="btn btn-primary mt-4">Buat reservasi baru</a>
                @endif
            </div>
        @endif

        <p class="mt-6 text-sm text-muted">Simpan kode booking ini. Kamu bisa membuka halaman ini lagi lewat menu <a href="{{ route('booking-check.form') }}" class="link">Cek booking</a> dengan kode dan email {{ Str::mask($booking->contact_email, '*', 2, max(1, strpos($booking->contact_email, '@') - 2)) }}.</p>
    </div>
</x-layout.public>
