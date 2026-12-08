<x-layout.public>
    {{-- Hero: foto tenda di atas lautan awan, judul di langit berkabut, lalu luruh ke halaman lewat punggung gunung --}}
    <section class="relative isolate -mt-px overflow-hidden" aria-labelledby="hero-judul">
        <img src="{{ asset('images/foto/hero-1280.webp') }}"
             srcset="{{ asset('images/foto/hero-1280.webp') }} 1280w, {{ asset('images/foto/hero-2000.webp') }} 2000w"
             sizes="100vw" width="2000" height="1333" fetchpriority="high"
             alt="Tenda di padang rumput di atas lautan awan saat pagi"
             class="dim-in-dark absolute inset-0 -z-10 h-full w-full object-cover object-[60%_55%]">
        <div class="absolute inset-0 -z-10" style="background: linear-gradient(to bottom var(--in-oklab), color-mix(in oklab, var(--color-mist) 94%, transparent) 0%, color-mix(in oklab, var(--color-mist) 82%, transparent) 36%, transparent 66%)"></div>

        <div class="mx-auto max-w-6xl px-4 pt-14 sm:px-6 md:pt-20">
            <p class="inline-flex items-center gap-2 rounded-full bg-paper/80 px-3 py-1 text-sm font-medium text-pine-soft backdrop-blur">
                <span class="h-2 w-2 rounded-full bg-blaze" aria-hidden="true"></span> Basecamp Kaliurang, buka 06.00–21.00
            </p>
            <h1 id="hero-judul" class="t-hero mt-5 max-w-3xl">Alatnya sudah dicek. Kamu tinggal naik.</h1>
            <p class="mt-5 max-w-xl text-lg text-pine-soft">Sewa tenda, sleeping bag, dan alat masak per hari. Cek stok sesuai tanggalmu, bayar sewa online tanpa deposit, lalu ambil di basecamp dengan jaminan KTP.</p>
        </div>

        <div class="mx-auto max-w-6xl px-4 pb-6 pt-48 sm:px-6 md:pt-64">
            <form action="{{ route('reservation.create') }}" method="get" x-data="{ mulai: '{{ today()->addDay()->toDateString() }}', selesai: '{{ today()->addDays(2)->toDateString() }}' }"
                  class="panel max-w-2xl bg-paper/90 p-5 shadow-[0_1px_2px_rgb(31_58_50/0.06),0_24px_48px_-24px_rgb(31_58_50/0.35)] backdrop-blur sm:p-6">
                <h2 class="text-2xl">Cek stok untuk tanggalmu</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    <div>
                        <label for="hero-mulai" class="field-label">Ambil</label>
                        <input id="hero-mulai" name="mulai" type="date" class="input" x-model="mulai" min="{{ today()->toDateString() }}" required>
                    </div>
                    <div>
                        <label for="hero-selesai" class="field-label">Kembali</label>
                        <input id="hero-selesai" name="selesai" type="date" class="input" x-model="selesai" :min="mulai" required>
                    </div>
                    <button class="btn btn-primary">Lihat alat tersedia</button>
                </div>
                <p class="mt-3 text-sm text-muted">Stok dihitung per hari. Sewa maksimal 14 hari.</p>
            </form>
        </div>
        <x-ridges class="-mt-10 h-16 sm:-mt-16 sm:h-28" />
    </section>

    {{-- Kategori dengan foto + papan harga --}}
    <section class="mx-auto max-w-6xl px-4 pt-14 sm:px-6" aria-labelledby="harga">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 id="harga" class="t-section">Harga sewa per hari</h2>
                <p class="mt-2 max-w-xl text-pine-soft">Semua alat dicuci, dicek, dan siap pakai. Klik nama alat untuk langsung memesan.</p>
            </div>
            <a href="{{ route('catalog') }}" class="link">Lihat katalog lengkap</a>
        </div>
        <div class="mt-10 grid gap-x-8 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <div>
                    <img src="{{ $category->photoUrl() }}" alt="" loading="lazy" width="900" height="600" class="photo aspect-[3/2] w-full">
                    <h3 class="mt-4 text-xl">{{ $category->name }}</h3>
                    <ul class="mt-3 space-y-2">
                        @foreach ($category->items as $item)
                            <li class="price-row">
                                <a href="{{ route('reservation.create', ['alat' => $item->id]) }}" class="hover:text-moss hover:underline">{{ $item->name }}</a>
                                <span class="leader" aria-hidden="true"></span>
                                <span class="tabular font-semibold">{{ rupiah($item->daily_rate) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Paket sewa --}}
    <section class="mx-auto max-w-6xl px-4 pt-24 sm:px-6" aria-labelledby="paket">
        <h2 id="paket" class="t-section">Paket sewa</h2>
        <p class="mt-2 max-w-2xl text-pine-soft">Isi sudah disusun untuk satu jenis perjalanan, dan harganya lebih murah daripada menyewa satu per satu.</p>
        <div class="mt-10 grid gap-6 lg:grid-cols-3">
            @foreach ($packages as $package)
                @php $normal = $package->normalDailyRate(); @endphp
                <article class="panel flex flex-col p-6">
                    <h3 class="text-2xl">{{ $package->name }}</h3>
                    <p class="mt-3 flex items-baseline gap-2">
                        <span class="tabular font-display text-3xl font-semibold">{{ rupiah($package->daily_rate) }}</span>
                        <span class="text-muted">per hari</span>
                    </p>
                    @if ($normal > $package->daily_rate)
                        <p class="mt-2 inline-flex w-fit rounded-full bg-moss-soft px-3 py-1 text-sm font-semibold text-moss">Hemat {{ rupiah($normal - $package->daily_rate) }} per hari</p>
                    @endif
                    <p class="mt-4 text-pine-soft">{{ $package->description }}</p>
                    <ul class="mt-4 flex-1 space-y-1.5 border-t border-line pt-4 text-[0.98rem]">
                        @foreach ($package->items as $item)
                            <li class="flex gap-3"><span class="tabular w-7 shrink-0 font-semibold text-moss">{{ $item->pivot->qty }}×</span>{{ $item->name }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('reservation.create', ['paket' => $package->id]) }}" class="btn btn-ghost mt-6">Pilih {{ Str::lower($package->name) }}</a>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Cara reservasi: urutan nyata, jadi dinomori sebagai pos pendakian --}}
    <section id="cara-sewa" class="mt-24 scroll-mt-20" aria-labelledby="cara">
        <x-ridges base="var(--color-mist-deep)" class="h-14 sm:h-20" />
        <div class="bg-mist-deep pb-20 pt-6">
            <div class="mx-auto grid max-w-6xl gap-12 px-4 sm:px-6 lg:grid-cols-[0.9fr_1.1fr] lg:items-center">
                <img src="{{ asset('images/foto/kabut-tenda.webp') }}" alt="Beberapa tenda di padang berkabut saat matahari terbit" loading="lazy" width="1600" height="900" class="photo aspect-[4/3] w-full lg:aspect-[4/5]">
                <div>
                    <h2 id="cara" class="t-section">Cara sewa, dari rumah sampai puncak</h2>
                    @php
                        $steps = [
                            ['Pilih alat dan tanggal', 'Pilih alat satuan atau paket, tanggal ambil dan kembali. Stok dicek untuk setiap hari di rentang itu.'],
                            ['Bayar dalam 60 menit', 'Selesaikan pembayaran (sandbox) agar stok terkunci. Lewat 60 menit, reservasi otomatis kedaluwarsa.'],
                            ['Ambil di basecamp', 'Tunjukkan kartu pengambilan dan titipkan KTP asli sebagai jaminan. Staff mencocokkan alat bersamamu sesuai checklist.'],
                            ['Kembalikan dan cek kondisi', 'Alat dicek bersama. KTP langsung dikembalikan bila semua baik dan tepat waktu.'],
                        ];
                    @endphp
                    <ol class="relative mt-8 space-y-7 before:absolute before:bottom-3 before:left-[1.05rem] before:top-3 before:border-l-2 before:border-dashed before:border-sage">
                        @foreach ($steps as $i => [$title, $body])
                            <li class="relative pl-14">
                                <span class="absolute left-0 top-0 flex h-9 w-9 items-center justify-center rounded-full border-2 border-moss bg-paper font-semibold text-moss" aria-hidden="true">{{ $i + 1 }}</span>
                                <h3 class="text-xl"><span class="sr-only">Pos {{ $i + 1 }}: </span>{{ $title }}</h3>
                                <p class="mt-1 text-pine-soft">{{ $body }}</p>
                            </li>
                        @endforeach
                    </ol>
                    <a href="{{ route('reservation.create') }}" class="btn btn-primary mt-10">Mulai reservasi</a>
                </div>
            </div>
        </div>
        <x-ridges base="var(--color-mist)" class="h-10 bg-mist-deep sm:h-14" />
    </section>

    {{-- Artikel --}}
    <section class="mx-auto max-w-6xl px-4 pt-16 sm:px-6" aria-labelledby="bacaan">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="bacaan" class="t-section">Bacaan sebelum berangkat</h2>
            <a href="{{ route('articles.index') }}" class="link">Semua artikel</a>
        </div>
        <div class="mt-10 grid gap-8 md:grid-cols-3">
            @foreach ($articles as $article)
                <article class="group">
                    <img src="{{ $article->coverUrl() }}" alt="" loading="lazy" width="1200" height="700" class="photo aspect-[16/10] w-full">
                    <h3 class="mt-4 text-xl"><a href="{{ route('articles.show', $article->slug) }}" class="group-hover:text-moss group-hover:underline">{{ $article->title }}</a></h3>
                    <p class="mt-2 text-pine-soft">{{ $article->excerpt }}</p>
                    <p class="mt-2 text-sm text-muted">{{ $article->reading_minutes }} menit baca</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Kontak --}}
    <section id="kontak" class="mx-auto mt-24 max-w-6xl scroll-mt-20 px-4 sm:px-6" aria-labelledby="kontak-judul">
        <div class="grid overflow-hidden rounded-3xl border border-line bg-paper md:grid-cols-2">
            <div class="p-8 sm:p-10">
                <h2 id="kontak-judul" class="t-section">Mampir ke basecamp</h2>
                <dl class="mt-8 space-y-5">
                    <div><dt class="font-semibold">Alamat</dt><dd class="text-pine-soft">Jl. Kaliurang Km 12,5, Sleman, Yogyakarta 55581</dd></div>
                    <div><dt class="font-semibold">Jam buka</dt><dd class="text-pine-soft">Setiap hari 06.00–21.00. Pengambilan sebelum 06.00 bisa diatur lewat WhatsApp.</dd></div>
                    <div><dt class="font-semibold">WhatsApp</dt><dd><a href="https://wa.me/6281200002026" class="link">0812-0000-2026</a></dd></div>
                    <div><dt class="font-semibold">Email</dt><dd><a href="mailto:halo@bewild.test" class="link">halo@bewild.test</a></dd></div>
                </dl>
            </div>
            <img src="{{ asset('images/foto/basecamp.webp') }}" alt="Pondok kayu dengan hammock di tengah hutan pinus" loading="lazy" width="1000" height="700" class="dim-in-dark h-full min-h-72 w-full object-cover">
        </div>
    </section>
</x-layout.public>
