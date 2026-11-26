@props(['title' => null, 'description' => 'Sewa tenda, sleeping bag, dan alat camping dengan cek stok per tanggal. Ambil di basecamp BeWild Outdoor, Yogyakarta.'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#15302a">
    <title>{{ $title ? $title.' | ' : '' }}BeWild Outdoor</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-paper focus:px-4 focus:py-2 focus:font-bold">Lewati ke konten</a>

    <header x-data="{ open: false }" class="relative z-30 border-b border-pine/10 bg-mist/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="rounded-md" aria-label="BeWild Outdoor, beranda"><x-logo /></a>

            @php
                $nav = [
                    ['Katalog', route('catalog'), request()->routeIs('catalog')],
                    ['Cara sewa', route('home').'#cara-sewa', false],
                    ['Artikel', route('articles.index'), request()->routeIs('articles.*')],
                    ['Cek booking', route('booking-check.form'), request()->routeIs('booking-check.*')],
                    ['Kontak', route('home').'#kontak', false],
                ];
            @endphp

            <nav aria-label="Navigasi utama" class="hidden items-center gap-1 lg:flex">
                @foreach ($nav as [$label, $url, $active])
                    <a href="{{ $url }}" @if ($active) aria-current="page" @endif
                       class="rounded-md px-3 py-2 font-bold hover:bg-paper {{ $active ? 'text-pine underline decoration-blaze decoration-[3px] underline-offset-8' : 'text-pine/80' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 lg:flex">
                @auth
                    <a href="{{ auth()->user()->isStaff() ? route('dashboard') : route('account.index') }}" class="btn btn-ghost btn-sm">
                        {{ auth()->user()->isStaff() ? 'Dashboard' : 'Akun saya' }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-md px-3 py-2 font-bold text-pine/80 hover:bg-paper">Masuk</a>
                @endauth
                <a href="{{ route('reservation.create') }}" class="btn btn-primary btn-sm">Reservasi</a>
            </div>

            <button type="button" class="btn btn-ghost btn-sm lg:hidden" @click="open = !open" :aria-expanded="open.toString()" aria-controls="menu-mobile">
                <span x-text="open ? 'Tutup' : 'Menu'">Menu</span>
            </button>
        </div>

        <nav id="menu-mobile" x-cloak x-show="open" x-transition.opacity aria-label="Navigasi utama (seluler)" class="border-t border-pine/10 bg-paper lg:hidden">
            <ul class="mx-auto max-w-6xl px-4 py-3">
                @foreach ($nav as [$label, $url, $active])
                    <li><a href="{{ $url }}" class="block rounded-md px-2 py-3 text-lg font-bold" @click="open = false" @if ($active) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
                <li class="mt-2 flex gap-2 border-t border-line pt-4">
                    @auth
                        <a href="{{ auth()->user()->isStaff() ? route('dashboard') : route('account.index') }}" class="btn btn-ghost flex-1">{{ auth()->user()->isStaff() ? 'Dashboard' : 'Akun saya' }}</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-ghost flex-1">Masuk</a>
                    @endauth
                    <a href="{{ route('reservation.create') }}" class="btn btn-primary flex-1">Reservasi</a>
                </li>
            </ul>
        </nav>
    </header>

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-20 bg-pine text-mist">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr]">
            <div>
                <x-logo light />
                <p class="mt-4 max-w-sm text-mist/80">Persewaan alat camping di kaki Merapi. Setiap alat dicek ulang sebelum dan sesudah disewa.</p>
            </div>
            <div>
                <h2 class="text-xl text-mist">Basecamp</h2>
                <address class="mt-3 not-italic text-mist/80">Jl. Kaliurang Km 12,5<br>Sleman, Yogyakarta 55581<br>Buka setiap hari 06.00–21.00</address>
            </div>
            <div>
                <h2 class="text-xl text-mist">Bantuan</h2>
                <ul class="mt-3 space-y-1 text-mist/80">
                    <li><a class="underline decoration-mist/30 hover:decoration-mist" href="https://wa.me/6281200002026">WhatsApp 0812-0000-2026</a></li>
                    <li><a class="underline decoration-mist/30 hover:decoration-mist" href="mailto:halo@bewild.test">halo@bewild.test</a></li>
                    <li><a class="underline decoration-mist/30 hover:decoration-mist" href="{{ route('booking-check.form') }}">Cek status booking</a></li>
                </ul>
            </div>
        </div>
        <p class="border-t border-mist/15 px-4 py-4 text-center text-sm text-mist/60">© {{ date('Y') }} BeWild Outdoor. Pembayaran di situs ini adalah simulasi sandbox.</p>
    </footer>
</body>
</html>
