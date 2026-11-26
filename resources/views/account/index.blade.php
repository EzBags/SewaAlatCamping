<x-layout.public title="Akun saya">
    <div class="mx-auto max-w-6xl px-4 pt-12 sm:px-6">
        <x-flash />
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-muted">Halo,</p>
                <h1 class="text-5xl sm:text-6xl">{{ $user->name }}</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('account.profile') }}" class="btn btn-ghost btn-sm">Edit data pribadi</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm">Keluar</button></form>
            </div>
        </div>

        @if ($replacements->isNotEmpty())
            <section class="mt-8 rounded-lg border-2 border-blaze-ink/50 bg-blaze-soft p-6" aria-labelledby="tagihan">
                <h2 id="tagihan" class="text-3xl">Tagihan penggantian alat</h2>
                <p class="mt-2 max-w-2xl">Ada alat yang kembali dalam kondisi rusak atau hilang dan biayanya melebihi deposit. Penggantian ini wajib dilunasi. Selama belum lunas, reservasi baru dengan akun atau email ini tidak bisa dibuat.</p>
                <ul class="mt-4 space-y-2">
                    @foreach ($replacements as $booking)
                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-md bg-paper px-4 py-3">
                            <span><strong class="tabular">{{ $booking->code }}</strong>, sisa tagihan <strong class="tabular">{{ rupiah($booking->replacement_due) }}</strong></span>
                            <a href="{{ route('account.booking', $booking->code) }}" class="btn btn-dark btn-sm">Lihat rincian dan bayar</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="mt-12" aria-labelledby="riwayat">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="riwayat" class="text-4xl">Riwayat sewa</h2>
                <a href="{{ route('reservation.create') }}" class="btn btn-primary btn-sm">Reservasi baru</a>
            </div>
            @if ($bookings->isEmpty())
                <div class="panel mt-6 p-8 text-center">
                    <p class="text-lg">Belum ada reservasi di akun ini.</p>
                    <a href="{{ route('catalog') }}" class="btn btn-dark mt-4">Lihat katalog</a>
                </div>
            @else
                <div class="panel mt-6 overflow-x-auto">
                    <table class="table min-w-[720px]">
                        <thead><tr><th scope="col">Kode</th><th scope="col">Tanggal</th><th scope="col">Isi</th><th scope="col" class="text-right">Total</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($bookings as $booking)
                                <tr>
                                    <td class="tabular font-bold">{{ $booking->code }}</td>
                                    <td class="whitespace-nowrap">{{ tanggal($booking->start_date, 'j M') }} – {{ tanggal($booking->end_date, 'j M Y') }}</td>
                                    <td class="max-w-64 text-sm">{{ $booking->lines->map(fn ($l) => $l->qty.'× '.$l->name)->join(', ') }}</td>
                                    <td class="tabular text-right">{{ rupiah($booking->total) }}</td>
                                    <td class="space-y-1">
                                        <x-status :booking="$booking" />
                                        @if ($booking->latestCancellation)
                                            <div><x-status :cancellation="$booking->latestCancellation" /></div>
                                        @endif
                                    </td>
                                    <td><a href="{{ route('account.booking', $booking->code) }}" class="link">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="mt-12" aria-labelledby="pembatalan">
            <h2 id="pembatalan" class="text-4xl">Status pembatalan</h2>
            @forelse ($cancellations as $cancel)
                <div class="panel mt-4 grid gap-3 p-5 sm:grid-cols-[160px_1fr_auto]">
                    <p class="tabular font-bold">{{ $cancel->booking->code }}</p>
                    <div>
                        <p class="text-pine/85">“{{ $cancel->reason }}”</p>
                        <p class="mt-1 text-sm text-muted">Diajukan {{ tanggal($cancel->created_at, 'j M Y, H.i') }}</p>
                        @if ($cancel->staff_note)
                            <p class="mt-2 text-sm"><strong>Catatan staff:</strong> {{ $cancel->staff_note }} @if ($cancel->status === 'approved') (refund {{ rupiah($cancel->refund_amount) }}) @endif</p>
                        @endif
                    </div>
                    <div><x-status :cancellation="$cancel" /></div>
                </div>
            @empty
                <p class="mt-3 text-muted">Belum ada pengajuan pembatalan.</p>
            @endforelse
        </section>
    </div>
</x-layout.public>
