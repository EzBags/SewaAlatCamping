@php
    use App\Models\Booking;
    $ready = in_array($booking->status, [Booking::CONFIRMED, Booking::PICKED_UP], true);
    $checks = [
        'Jumlah setiap alat sesuai daftar di samping',
        'Tenda: frame, pasak, tali, dan flysheet lengkap; tidak sobek',
        'Sleeping bag dan matras bersih, ritsleting berfungsi',
        'Kompor menyala normal, nesting tidak penyok',
        'Headlamp/lampu menyala, baterai terisi',
        'Foto kondisi alat bersama staff sebelum berangkat',
    ];
@endphp
<x-layout.public title="Booking {{ $booking->code }}">
    <div class="mx-auto max-w-5xl px-4 pt-12 sm:px-6">
        <x-flash />

        @if ($ready)
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h1 class="t-page">Kartu pengambilan alat</h1>
                <div class="no-print flex flex-wrap gap-2">
                    <button type="button" class="btn btn-ghost btn-sm" x-data="copyText('{{ $booking->code }}')" @click="copy()">
                        <span x-text="copied ? 'Kode tersalin' : 'Salin kode'">Salin kode</span>
                    </button>
                    <button type="button" class="btn btn-dark btn-sm" onclick="window.print()">Cetak / simpan PDF</button>
                </div>
            </div>
            <p class="mt-3 max-w-2xl text-lg text-pine-soft">Tunjukkan kartu ini di basecamp BeWild. Staff akan memindai QR, lalu memeriksa alat bersamamu sesuai checklist serah terima.</p>

            {{-- Kartu berbentuk label alat (gear tag) bernuansa pagi: lubang tali, sobekan, siluet gunung --}}
            <article class="print-avoid-break relative mt-10 grid overflow-hidden rounded-3xl border border-line bg-paper shadow-[0_1px_2px_rgb(31_58_50/0.06),0_30px_60px_-36px_rgb(31_58_50/0.45)] md:grid-cols-[1.15fr_1fr]" aria-label="Kartu pengambilan {{ $booking->code }}">
                <div class="relative p-7 sm:p-9">
                    <span class="absolute left-7 top-7 h-5 w-5 rounded-full border-4 border-mist-deep bg-mist sm:left-9 sm:top-9" aria-hidden="true"></span>
                    <div class="flex items-start justify-between gap-4 pl-10">
                        <x-logo />
                        <x-status :booking="$booking" />
                    </div>

                    <p class="mt-10 text-muted">Kode booking</p>
                    <p class="tabular font-display text-5xl font-semibold tracking-wide text-pine sm:text-6xl">{{ $booking->code }}</p>

                    <dl class="mt-8 grid grid-cols-2 gap-x-6 gap-y-4">
                        <div><dt class="text-sm text-muted">Ambil</dt><dd class="text-lg font-semibold">{{ tanggal($booking->start_date, 'D, j M Y') }}</dd></div>
                        <div><dt class="text-sm text-muted">Kembali</dt><dd class="text-lg font-semibold">{{ tanggal($booking->end_date, 'D, j M Y') }}</dd></div>
                        <div><dt class="text-sm text-muted">Atas nama</dt><dd class="text-lg font-semibold">{{ $booking->contact_name }}</dd></div>
                        <div><dt class="text-sm text-muted">Deposit ditahan</dt><dd class="tabular text-lg font-semibold">{{ rupiah($booking->deposit) }}</dd></div>
                    </dl>

                    <div class="mt-8 flex items-center gap-5">
                        <div class="rounded-2xl border border-line bg-paper p-2 [&_svg]:h-36 [&_svg]:w-36" role="img" aria-label="QR kode booking {{ $booking->code }}">{!! $qr !!}</div>
                        <p class="text-sm text-muted">QR dummy berisi kode booking.<br>Basecamp: Jl. Kaliurang Km 12,5.<br>Datang sesuai tanggal ambil, pukul 06.00–21.00.</p>
                    </div>
                </div>

                {{-- Sobekan: daftar alat untuk serah terima --}}
                <div class="relative flex flex-col border-t-2 border-dashed border-sage bg-mist-deep md:border-l-2 md:border-t-0">
                    <div class="flex-1 p-7 sm:p-9">
                        <h2 class="text-2xl">Alat yang diserahkan</h2>
                        <ul class="mt-4 space-y-2">
                            @foreach ($handover as $row)
                                <li class="flex items-baseline gap-3 border-b border-pine/10 pb-2"><span class="tabular w-8 font-semibold text-moss">{{ $row['qty'] }}×</span><span>{{ $row['name'] }}</span></li>
                            @endforeach
                        </ul>
                        <p class="mt-4 text-sm text-muted">Sesuai pesanan: {{ $booking->lines->map(fn ($l) => $l->qty.'× '.$l->name)->join(', ') }}</p>
                    </div>
                    <x-ridges base="var(--color-paper)" class="h-12" />
                </div>
            </article>

            <section class="mt-12 grid gap-10 md:grid-cols-2" aria-labelledby="checklist">
                <div>
                    <h2 id="checklist" class="t-section">Checklist serah terima</h2>
                    <p class="mt-2 text-pine-soft">Centang bersama staff saat mengambil alat. Centang ini hanya tersimpan di perangkatmu.</p>
                    <ul class="mt-5 space-y-3" x-data="handoverChecklist('{{ $booking->code }}')">
                        @foreach ($checks as $i => $check)
                            <li><label class="flex items-start gap-3"><input type="checkbox" value="{{ $i }}" x-model="done" class="mt-1 h-5 w-5 shrink-0 accent-moss"> <span>{{ $check }}</span></label></li>
                        @endforeach
                    </ul>
                </div>
                <div class="panel p-6">
                    <h2 class="text-3xl">Saat mengembalikan</h2>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-pine-soft">
                        <li>Kembalikan paling lambat {{ tanggal($booking->end_date, 'j F Y') }} pukul 21.00.</li>
                        <li>Alat dicek bersama. Deposit {{ rupiah($booking->deposit) }} kembali utuh bila semua baik.</li>
                        <li>Kerusakan atau kehilangan dipotong dari deposit. Bila biayanya lebih besar, sisanya wajib dibayar sebagai penggantian.</li>
                        <li>Perlu batal? Ajukan dari <a class="link" href="{{ route('account.index') }}">halaman akun</a> sebelum tanggal ambil.</li>
                    </ul>
                </div>
            </section>
        @else
            <p class="text-muted">Kode booking</p>
            <h1 class="tabular t-page">{{ $booking->code }}</h1>
            <div class="mt-3"><x-status :booking="$booking" /></div>

            <div class="panel mt-8 max-w-2xl p-6">
                @switch($booking->status)
                    @case(Booking::PENDING_PAYMENT)
                        <h2 class="text-3xl">Menunggu pembayaran</h2>
                        <p class="mt-2">Kartu pengambilan muncul setelah pembayaran terkonfirmasi. Bayar sebelum {{ tanggal($booking->paymentDeadline(), 'j M Y, H.i') }} WIB.</p>
                        <a href="{{ route('payment.show', ['booking' => $booking->code, 'token' => $booking->access_token]) }}" class="btn btn-primary mt-5">Lanjutkan pembayaran</a>
                        @break
                    @case(Booking::RETURNED)
                        <h2 class="text-3xl">Sewa selesai</h2>
                        <p class="mt-2">Alat dikembalikan pada {{ tanggal($booking->returned_at, 'j F Y, H.i') }}. Deposit kembali {{ rupiah($booking->deposit_refund) }}.</p>
                        @if ($booking->replacement_status === 'unpaid')
                            <p class="mt-2 font-bold text-blaze-ink">Ada tagihan penggantian alat {{ rupiah($booking->replacement_due) }} yang wajib dibayar. Masuk ke akun untuk melunasinya.</p>
                        @endif
                        @break
                    @case(Booking::CANCELLED)
                        <h2 class="text-3xl">Booking dibatalkan</h2>
                        <p class="mt-2">Stok sudah dilepas. @if ($booking->latestCancellation?->status === 'approved') Refund {{ rupiah($booking->latestCancellation->refund_amount) }}: {{ $booking->latestCancellation->staff_note }} @endif</p>
                        @break
                    @case(Booking::NO_SHOW)
                        <h2 class="text-3xl">Alat tidak diambil</h2>
                        <p class="mt-2">Sampai tanggal sewa berakhir alat tidak diambil, jadi stok dilepas. Biaya sewa hangus dan deposit {{ rupiah($booking->deposit_refund) }} dikembalikan.</p>
                        @break
                    @default
                        <h2 class="text-3xl">Reservasi kedaluwarsa</h2>
                        <p class="mt-2">Pembayaran tidak diterima dalam 60 menit sehingga stok dilepas.</p>
                        <a href="{{ route('reservation.create') }}" class="btn btn-primary mt-5">Buat reservasi baru</a>
                @endswitch
            </div>
        @endif
    </div>
</x-layout.public>
