<x-layout.public>
    {{-- Hero: peta kontur dengan jalur menuju puncak + cek stok cepat --}}
    <section class="relative overflow-hidden border-b border-pine/10">
        <x-contours trail class="pointer-events-none absolute inset-0 h-full w-full text-pine/70" />
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-mist via-mist/85 to-mist/10 md:via-mist/70"></div>

        <div class="relative mx-auto grid max-w-6xl gap-10 px-4 pb-16 pt-14 sm:px-6 md:pb-24 md:pt-20 lg:grid-cols-[1.25fr_1fr] lg:items-end">
            <div>
                <h1 class="text-[3.4rem] sm:text-7xl lg:text-[6.2rem]" style="font-stretch: 64%">Alatnya sudah dicek. Kamu tinggal naik.</h1>
                <p class="mt-6 max-w-xl text-lg text-pine/85">Sewa tenda, sleeping bag, dan alat masak per hari. Cek stok sesuai tanggalmu, bayar online, lalu ambil di basecamp BeWild di Jl. Kaliurang.</p>
            </div>

            <form action="{{ route('reservation.create') }}" method="get" class="panel p-5 shadow-[0_1px_0_var(--color-line),0_18px_40px_-24px_rgba(21,48,42,.45)] sm:p-6" x-data="{ mulai: '{{ today()->addDay()->toDateString() }}', selesai: '{{ today()->addDays(2)->toDateString() }}' }">
                <h2 class="text-3xl">Cek stok untuk tanggalmu</h2>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div>
                        <label for="hero-mulai" class="field-label">Ambil</label>
                        <input id="hero-mulai" name="mulai" type="date" class="input" x-model="mulai" min="{{ today()->toDateString() }}" required>
                    </div>
                    <div>
                        <label for="hero-selesai" class="field-label">Kembali</label>
                        <input id="hero-selesai" name="selesai" type="date" class="input" x-model="selesai" :min="mulai" required>
                    </div>
                </div>
                <button class="btn btn-primary mt-4 w-full">Lihat alat yang tersedia</button>
                <p class="mt-3 text-sm text-muted">Stok dihitung per hari. Sewa maksimal 14 hari.</p>
            </form>
        </div>
    </section>

    {{-- Daftar harga ala papan basecamp --}}
    <section class="mx-auto max-w-6xl px-4 pt-20 sm:px-6" aria-labelledby="harga">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="harga" class="text-5xl sm:text-6xl">Harga sewa per hari</h2>
            <a href="{{ route('catalog') }}" class="link">Lihat katalog lengkap</a>
        </div>
        <div class="mt-10 grid gap-x-12 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <div>
                    <h3 class="border-b-2 border-pine pb-2 text-2xl">{{ $category->name }}</h3>
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($category->items as $item)
                            <li class="price-row">
                                <a href="{{ route('reservation.create', ['alat' => $item->id]) }}" class="hover:underline">{{ $item->name }}</a>
                                <span class="leader" aria-hidden="true"></span>
                                <span class="tabular font-bold">{{ rupiah($item->daily_rate) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Paket sewa --}}
    <section class="mx-auto max-w-6xl px-4 pt-24 sm:px-6" aria-labelledby="paket">
        <h2 id="paket" class="text-5xl sm:text-6xl">Paket sewa</h2>
        <p class="mt-3 max-w-2xl text-pine/80">Isi sudah disusun untuk satu jenis perjalanan, dan harganya lebih murah daripada menyewa satu per satu.</p>
        <div class="mt-10 grid gap-6 lg:grid-cols-3">
            @foreach ($packages as $package)
                @php $normal = $package->normalDailyRate(); @endphp
                <article class="panel flex flex-col p-6">
                    <h3 class="text-3xl">{{ $package->name }}</h3>
                    <p class="mt-3 flex items-baseline gap-2">
                        <span class="tabular font-display text-4xl font-extrabold" style="font-stretch: 75%">{{ rupiah($package->daily_rate) }}</span>
                        <span class="text-muted">per hari</span>
                    </p>
                    @if ($normal > $package->daily_rate)
                        <p class="mt-1 text-sm font-bold text-moss">Hemat {{ rupiah($normal - $package->daily_rate) }} per hari dibanding sewa satuan</p>
                    @endif
                    <p class="mt-4 text-pine/80">{{ $package->description }}</p>
                    <ul class="mt-4 flex-1 space-y-1 border-t border-line pt-4 text-[0.98rem]">
                        @foreach ($package->items as $item)
                            <li class="flex gap-3"><span class="tabular w-7 shrink-0 font-bold">{{ $item->pivot->qty }}×</span>{{ $item->name }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('reservation.create', ['paket' => $package->id]) }}" class="btn btn-dark mt-6">Pilih {{ Str::lower($package->name) }}</a>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Cara reservasi: urutan nyata, jadi dinomori sebagai pos pendakian --}}
    <section id="cara-sewa" class="mt-24 scroll-mt-20 bg-paper py-20" aria-labelledby="cara">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 id="cara" class="text-5xl sm:text-6xl">Cara sewa, dari rumah sampai puncak</h2>
            @php
                $steps = [
                    ['Pilih alat dan tanggal', 'Pilih alat satuan atau paket, tanggal ambil dan kembali. Stok langsung dicek untuk setiap hari di rentang itu.'],
                    ['Bayar dalam 60 menit', 'Selesaikan pembayaran (sandbox) agar stok terkunci. Lewat 60 menit, reservasi otomatis kedaluwarsa.'],
                    ['Ambil di basecamp', 'Tunjukkan kartu pengambilan dari menu Cek booking. Staff mencocokkan alat bersamamu sesuai checklist serah terima.'],
                    ['Kembalikan dan cek kondisi', 'Alat dicek bersama. Deposit kembali utuh bila semua baik; kerusakan atau kehilangan dipotong dari deposit.'],
                ];
            @endphp
            <div class="relative mt-14">
            <div class="absolute bottom-0 left-[19px] top-0 border-l-[3px] border-dashed border-blaze md:bottom-auto md:left-0 md:right-0 md:top-[19px] md:border-l-0 md:border-t-[3px]" aria-hidden="true"></div>
            <ol class="relative grid gap-10 md:grid-cols-4 md:gap-6">
                @foreach ($steps as $i => [$title, $body])
                    <li class="relative pl-14 md:pl-0">
                        <span class="absolute left-0 top-0 flex h-10 w-10 items-center justify-center rounded-full border-[3px] border-blaze bg-paper font-display text-lg font-extrabold md:relative" aria-hidden="true">{{ $i + 1 }}</span>
                        <p class="text-sm font-bold text-blaze-ink md:mt-5">Pos {{ $i + 1 }}</p>
                        <h3 class="mt-1 text-2xl">{{ $title }}</h3>
                        <p class="mt-2 text-pine/80">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
            </div>
            <a href="{{ route('reservation.create') }}" class="btn btn-primary mt-12">Mulai reservasi</a>
        </div>
    </section>

    {{-- Artikel --}}
    <section class="mx-auto max-w-6xl px-4 pt-24 sm:px-6" aria-labelledby="bacaan">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="bacaan" class="text-5xl sm:text-6xl">Bacaan sebelum berangkat</h2>
            <a href="{{ route('articles.index') }}" class="link">Semua artikel</a>
        </div>
        <div class="mt-10 grid gap-x-8 gap-y-10 md:grid-cols-3">
            @foreach ($articles as $article)
                <article class="border-t-2 border-pine pt-4">
                    <h3 class="text-[1.9rem]"><a href="{{ route('articles.show', $article->slug) }}" class="hover:underline">{{ $article->title }}</a></h3>
                    <p class="mt-3 text-pine/80">{{ $article->excerpt }}</p>
                    <p class="mt-3 text-sm text-muted">{{ $article->reading_minutes }} menit baca</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Kontak --}}
    <section id="kontak" class="mx-auto mt-24 max-w-6xl scroll-mt-20 px-4 sm:px-6" aria-labelledby="kontak-judul">
        <div class="grid overflow-hidden rounded-lg border border-line bg-paper md:grid-cols-2">
            <div class="p-8 sm:p-10">
                <h2 id="kontak-judul" class="text-5xl">Mampir ke basecamp</h2>
                <dl class="mt-8 space-y-5">
                    <div><dt class="font-bold">Alamat</dt><dd class="text-pine/80">Jl. Kaliurang Km 12,5, Sleman, Yogyakarta 55581</dd></div>
                    <div><dt class="font-bold">Jam buka</dt><dd class="text-pine/80">Setiap hari 06.00–21.00. Pengambilan sebelum 06.00 bisa diatur lewat WhatsApp.</dd></div>
                    <div><dt class="font-bold">WhatsApp</dt><dd><a href="https://wa.me/6281200002026" class="link">0812-0000-2026</a></dd></div>
                    <div><dt class="font-bold">Email</dt><dd><a href="mailto:halo@bewild.test" class="link">halo@bewild.test</a></dd></div>
                </dl>
            </div>
            <div class="relative min-h-64 bg-mist text-moss">
                <x-contours class="absolute inset-0 h-full w-full" />
                <div class="absolute left-[38%] top-[46%] flex items-center gap-2">
                    <span class="block h-4 w-4 rounded-full border-[3px] border-paper bg-blaze shadow" aria-hidden="true"></span>
                    <span class="rounded bg-pine px-2 py-1 text-sm font-bold text-mist">Basecamp BeWild</span>
                </div>
            </div>
        </div>
    </section>
</x-layout.public>
