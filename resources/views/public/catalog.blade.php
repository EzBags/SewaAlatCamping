<x-layout.public title="Katalog alat camping">
    <div class="mx-auto max-w-6xl px-4 pt-12 sm:px-6">
        <div class="grid gap-8 md:grid-cols-[1fr_minmax(0,24rem)] md:items-end">
            <div>
                <h1 class="t-page">{{ $activeCategory ? $activeCategory->name : 'Katalog alat' }}</h1>
                <p class="mt-4 max-w-2xl text-lg text-pine-soft">{{ $activeCategory?->description ?? 'Tarif dihitung per hari, termasuk hari ambil dan hari kembali. Deposit dikembalikan utuh setelah alat dicek dalam kondisi baik.' }}</p>
            </div>
            <img src="{{ $activeCategory ? $activeCategory->photoUrl() : asset('images/foto/kabut-tenda.webp') }}" alt="" width="900" height="600" class="photo aspect-[3/2] w-full">
        </div>

        <nav aria-label="Filter kategori" class="mt-8 flex flex-wrap gap-2">
            <a href="{{ route('catalog') }}" @class(['rounded-full border px-4 py-2 font-bold', 'border-moss bg-moss text-on-moss' => ! $activeCategory, 'border-line bg-paper hover:border-moss' => $activeCategory]) @if (! $activeCategory) aria-current="page" @endif>Semua</a>
            @foreach ($categories as $category)
                @php $on = $activeCategory?->is($category); @endphp
                <a href="{{ route('catalog', ['kategori' => $category->slug]) }}" @class(['rounded-full border px-4 py-2 font-bold', 'border-moss bg-moss text-on-moss' => $on, 'border-line bg-paper hover:border-moss' => ! $on]) @if ($on) aria-current="page" @endif>{{ $category->name }}</a>
            @endforeach
        </nav>

        <ul class="mt-8 divide-y divide-line border-y border-line">
            @forelse ($items as $item)
                <li class="grid gap-4 py-6 sm:grid-cols-[112px_1fr_auto] sm:items-center sm:gap-8">
                    <img src="{{ $item->photoUrl() }}" alt="{{ $item->name }}" loading="lazy" width="112" height="112" class="icon-in-dark h-28 w-28 rounded-2xl object-cover">
                    <div>
                        <p class="text-sm font-bold text-moss">{{ $item->category->name }}</p>
                        <h2 class="mt-0.5 text-3xl">{{ $item->name }}</h2>
                        <p class="mt-2 max-w-2xl text-pine-soft">{{ $item->description }}</p>
                        <p class="mt-2 text-sm text-muted">Deposit {{ rupiah($item->deposit) }} per unit. Biaya ganti bila hilang {{ rupiah($item->replacement_cost) }}.</p>
                    </div>
                    <div class="flex items-center justify-between gap-6 sm:flex-col sm:items-end">
                        <p><span class="tabular font-display text-3xl font-semibold">{{ rupiah($item->daily_rate) }}</span> <span class="text-muted">/hari</span></p>
                        <a href="{{ route('reservation.create', ['alat' => $item->id]) }}" class="btn btn-ghost btn-sm">Sewa {{ Str::lower($item->name) }}</a>
                    </div>
                </li>
            @empty
                <li class="py-10 text-center text-muted">Belum ada alat aktif di kategori ini. <a href="{{ route('catalog') }}" class="link">Lihat semua kategori</a>.</li>
            @endforelse
        </ul>

        @unless ($activeCategory)
            <h2 class="mt-20 t-section">Paket</h2>
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach ($packages as $package)
                    <article class="panel flex flex-col p-6">
                        <h3 class="text-3xl">{{ $package->name }}</h3>
                        <p class="mt-2"><span class="tabular text-2xl font-bold">{{ rupiah($package->daily_rate) }}</span> <span class="text-muted">/hari, deposit {{ rupiah($package->deposit) }}</span></p>
                        <ul class="mt-4 flex-1 space-y-1 text-[0.98rem]">
                            @foreach ($package->items as $item)
                                <li>{{ $item->pivot->qty }}× {{ $item->name }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('reservation.create', ['paket' => $package->id]) }}" class="btn btn-dark mt-6">Pilih paket ini</a>
                    </article>
                @endforeach
            </div>
        @endunless
    </div>
</x-layout.public>
