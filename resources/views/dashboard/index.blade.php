<x-layout.dashboard title="Ringkasan hari ini">
    <x-slot:actions><p class="text-muted">{{ tanggal(today(), 'l, j F Y') }}</p></x-slot:actions>

    <form method="get" action="{{ route('dashboard.bookings.find') }}" role="search" class="panel mb-6 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label for="kode" class="field-label">Buka booking dari kode atau scan QR</label>
            <input id="kode" name="kode" class="input tabular uppercase" placeholder="BW-XXXXXX" autocomplete="off" autofocus required>
        </div>
        <button class="btn btn-dark">Buka booking</button>
    </form>

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Menunggu diambil', $pickupsToday->count().' booking', route('dashboard.bookings.index', ['status' => 'confirmed'])],
            ['Sedang disewa', $activeRentals.' booking', route('dashboard.bookings.index', ['status' => 'picked_up'])],
            ['Pembatalan menunggu', $pendingCancellations->count().' pengajuan', route('dashboard.cancellations.index')],
            ['Pendapatan sewa bulan ini', rupiah($revenueMonth), route('dashboard.reports.index')],
        ] as [$label, $value, $url])
            <a href="{{ $url }}" class="panel block p-5 hover:border-pine">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="tabular mt-1 font-display text-3xl font-extrabold" style="font-stretch: 80%">{{ $value }}</dd>
            </a>
        @endforeach
    </dl>
    <p class="mt-3 text-sm text-muted">Pendapatan dummy dari pembayaran sandbox. Total sepanjang waktu {{ rupiah($revenueTotal) }}. Tagihan penggantian belum lunas {{ rupiah($unpaidReplacements) }}.</p>

    <div class="mt-10 grid gap-8 xl:grid-cols-2">
        <section aria-labelledby="ambil">
            <h2 id="ambil" class="text-3xl">Sewa hari ini: pengambilan</h2>
            <div class="panel mt-4 divide-y divide-line">
                @forelse ($pickupsToday as $booking)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <a href="{{ route('dashboard.bookings.show', $booking->code) }}" class="tabular link">{{ $booking->code }}</a>
                            <span class="ml-2">{{ $booking->contact_name }}</span>
                            @if ($booking->start_date->lt(today()))
                                <x-status value="pending_payment" label="Belum datang sejak {{ tanggal($booking->start_date, 'j M') }}" class="ml-2" />
                            @endif
                            <p class="text-sm text-muted">{{ $booking->lines->map(fn ($l) => $l->qty.'× '.$l->name)->join(', ') }}</p>
                        </div>
                        <form method="post" action="{{ route('dashboard.bookings.pickup', $booking->code) }}">@csrf<button class="btn btn-dark btn-sm">Serahkan alat</button></form>
                    </div>
                @empty
                    <p class="p-5 text-muted">Tidak ada jadwal pengambilan hari ini.</p>
                @endforelse
            </div>
        </section>

        <section aria-labelledby="kembali">
            <h2 id="kembali" class="text-3xl">Sewa hari ini: pengembalian</h2>
            <div class="panel mt-4 divide-y divide-line">
                @forelse ($returnsToday as $booking)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <a href="{{ route('dashboard.bookings.show', $booking->code) }}" class="tabular link">{{ $booking->code }}</a>
                            <span class="ml-2">{{ $booking->contact_name }}</span>
                            @if ($booking->end_date->lt(today()))
                                <x-status value="cancelled" label="Terlambat {{ (int) $booking->end_date->diffInDays(today()) }} hari" class="ml-2" />
                            @endif
                        </div>
                        <a href="{{ route('dashboard.bookings.show', $booking->code) }}#pengembalian" class="btn btn-ghost btn-sm">Cek kondisi</a>
                    </div>
                @empty
                    <p class="p-5 text-muted">Tidak ada alat yang jatuh tempo kembali hari ini.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="mt-10" aria-labelledby="batal">
        <div class="flex items-end justify-between gap-3">
            <h2 id="batal" class="text-3xl">Pembatalan menunggu</h2>
            <a href="{{ route('dashboard.cancellations.index') }}" class="link">Proses pembatalan</a>
        </div>
        <div class="panel mt-4 divide-y divide-line">
            @forelse ($pendingCancellations as $cancel)
                <div class="grid gap-2 p-4 sm:grid-cols-[140px_1fr_auto] sm:items-center">
                    <span class="tabular font-bold">{{ $cancel->booking->code }}</span>
                    <span class="text-pine/85">“{{ Str::limit($cancel->reason, 90) }}”</span>
                    <span class="text-sm text-muted">{{ $cancel->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <p class="p-5 text-muted">Tidak ada pengajuan yang menunggu.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-10" aria-labelledby="transaksi">
        <div class="flex items-end justify-between gap-3">
            <h2 id="transaksi" class="text-3xl">Transaksi terbaru</h2>
            <a href="{{ route('dashboard.bookings.index') }}" class="link">Semua transaksi</a>
        </div>
        @include('dashboard.bookings.table', ['bookings' => $latest])
    </section>
</x-layout.dashboard>
