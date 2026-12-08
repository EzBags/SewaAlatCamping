<x-layout.dashboard title="Laporan">
    <x-slot:head>@vite('resources/js/charts.js')</x-slot:head>
    <x-slot:actions>
        <nav aria-label="Periode" class="flex rounded-md border border-line bg-paper p-1">
            @foreach (['bulan' => '12 bulan', 'minggu' => '12 minggu'] as $value => $label)
                <a href="{{ route('dashboard.reports.index', ['periode' => $value]) }}" @if ($period === $value) aria-current="page" @endif
                   @class(['rounded px-3 py-1.5 font-bold', 'bg-moss text-on-moss' => $period === $value, 'text-pine-soft hover:bg-mist' => $period !== $value])>{{ $label }}</a>
            @endforeach
        </nav>
    </x-slot:actions>

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Penyewaan', $totals['rentals'].' booking'],
            ['Pendapatan sewa (dummy)', rupiah($totals['revenue'])],
            ['Pembatalan disetujui', $totals['cancelled'].' booking'],
            ['Tingkat pembatalan', str_replace('.', ',', $totals['cancel_rate']).'%'],
        ] as [$label, $value])
            <div class="panel p-5"><dt class="text-muted">{{ $label }}</dt><dd class="tabular mt-1 font-display text-3xl font-semibold">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <section class="panel mt-8 p-5" aria-labelledby="g-sewa">
        <h2 id="g-sewa" class="text-2xl">Penyewaan per {{ $period }}</h2>
        <p class="text-sm text-muted">Booking terbayar dikelompokkan menurut tanggal ambil. Garis menunjukkan pendapatan sewa.</p>
        <div class="mt-4 h-80"><canvas id="chart-rentals" role="img" aria-label="Grafik jumlah penyewaan dan pendapatan per {{ $period }}"></canvas></div>
    </section>

    <div class="mt-8 grid gap-8 xl:grid-cols-2">
        <section class="panel p-5" aria-labelledby="g-batal">
            <h2 id="g-batal" class="text-2xl">Pembatalan per {{ $period }}</h2>
            <p class="text-sm text-muted">Dikelompokkan menurut tanggal pengajuan.</p>
            <div class="mt-4 h-72"><canvas id="chart-cancellations" role="img" aria-label="Grafik pembatalan disetujui, ditolak, dan menunggu"></canvas></div>
        </section>

        <section class="panel p-5" aria-labelledby="g-stok">
            <h2 id="g-stok" class="text-2xl">Tingkat pemakaian stok</h2>
            <p class="text-sm text-muted">{{ tanggal($utilStart) }} – {{ tanggal($utilEnd) }}: unit-hari tersewa dibagi stok total × jumlah hari. Merah = di atas 70%, pertimbangkan tambah stok.</p>
            <div class="mt-4" style="height: {{ max(280, count($utilization) * 26) }}px"><canvas id="chart-utilization" role="img" aria-label="Grafik persentase pemakaian stok per alat"></canvas></div>
        </section>
    </div>

    {{-- Tabel cadangan untuk pembaca layar dan jika JavaScript mati --}}
    <details class="panel mt-8 p-5">
        <summary class="cursor-pointer font-bold">Lihat data dalam tabel</summary>
        <div class="mt-4 table-wrap" tabindex="0" role="region" aria-label="Data laporan">
            <table class="table min-w-[560px]">
                <thead><tr><th scope="col">Periode</th><th scope="col" class="text-right">Penyewaan</th><th scope="col" class="text-right">Pendapatan</th><th scope="col" class="text-right">Batal disetujui</th><th scope="col" class="text-right">Batal ditolak</th></tr></thead>
                <tbody>
                    @foreach ($labels as $i => $label)
                        <tr><td data-label="Periode">{{ $label }}</td><td data-label="Penyewaan" class="tabular text-right">{{ $rentals[$i] }}</td><td data-label="Pendapatan" class="tabular text-right">{{ rupiah($revenue[$i]) }}</td><td data-label="Batal disetujui" class="tabular text-right">{{ $approved[$i] }}</td><td data-label="Batal ditolak" class="tabular text-right">{{ $rejected[$i] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    <script type="application/json" id="report-data">{!! json_encode(compact('labels', 'rentals', 'revenue', 'approved', 'rejected', 'pending', 'utilization'), JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
</x-layout.dashboard>
