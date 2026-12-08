@props(['title' => null, 'description' => 'Sewa tenda, sleeping bag, dan alat camping dengan cek stok per tanggal. Ambil di basecamp BeWild Outdoor, Yogyakarta.'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <x-color-scheme-head />
    <title>{{ $title ? $title.' | ' : '' }}BeWild Outdoor</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-paper focus:px-4 focus:py-2 focus:font-semibold">Lewati ke konten</a>

    <header x-data="{ open: false }" class="sticky top-0 z-30 border-b border-pine/5 bg-mist/85 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="rounded-full" aria-label="BeWild Outdoor, beranda"><x-logo /></a>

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
                       class="rounded-full px-3.5 py-2 font-medium hover:bg-paper {{ $active ? 'bg-paper text-pine shadow-[0_1px_2px_rgb(31_58_50/0.08)]' : 'text-pine-soft' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 lg:flex">
                <x-theme-toggle />
                @auth
                    <a href="{{ auth()->user()->isStaff() ? route('dashboard') : route('account.index') }}" class="btn btn-ghost btn-sm">
                        {{ auth()->user()->isStaff() ? 'Dashboard' : 'Akun saya' }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full px-3.5 py-2 font-medium text-pine-soft hover:bg-paper">Masuk</a>
                @endauth
                <a href="{{ route('reservation.create') }}" class="btn btn-primary btn-sm">Reservasi</a>
            </div>

            <div class="flex items-center gap-2 lg:hidden">
            <x-theme-toggle />
            <button type="button" class="btn btn-ghost btn-sm" @click="open = !open" :aria-expanded="open.toString()" aria-controls="menu-mobile">
                <span x-text="open ? 'Tutup' : 'Menu'">Menu</span>
            </button>
            </div>
        </div>

        <nav id="menu-mobile" x-cloak x-show="open" x-transition.opacity aria-label="Navigasi utama (seluler)" class="border-t border-line bg-paper lg:hidden">
            <ul class="mx-auto max-w-6xl px-4 py-3">
                @foreach ($nav as [$label, $url, $active])
                    <li><a href="{{ $url }}" class="block rounded-xl px-3 py-3 text-lg font-medium hover:bg-mist" @click="open = false" @if ($active) aria-current="page" @endif>{{ $label }}</a></li>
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

    <footer class="mt-24 text-pine">
        <x-ridges base="var(--color-mist-deep)" class="h-16 sm:h-24" />
        <div class="bg-mist-deep">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 pb-10 pt-4 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <x-logo />
                    <p class="mt-4 max-w-sm text-pine-soft">Persewaan alat camping di kaki Merapi. Setiap alat dicek ulang sebelum dan sesudah disewa.</p>
                </div>
                <div>
                    <h2 class="text-xl">Basecamp</h2>
                    <address class="mt-3 not-italic text-pine-soft">Jl. Kaliurang Km 12,5<br>Sleman, Yogyakarta 55581<br>Buka setiap hari 06.00–21.00</address>
                </div>
                <div>
                    <h2 class="text-xl">Bantuan</h2>
                    <ul class="mt-3 space-y-1 text-pine-soft">
                        <li><a class="underline decoration-pine/25 hover:decoration-pine" href="https://wa.me/6281200002026">WhatsApp 0812-0000-2026</a></li>
                        <li><a class="underline decoration-pine/25 hover:decoration-pine" href="mailto:halo@bewild.test">halo@bewild.test</a></li>
                        <li><a class="underline decoration-pine/25 hover:decoration-pine" href="{{ route('booking-check.form') }}">Cek status booking</a></li>
                    </ul>
                </div>
            </div>
            <p class="border-t border-pine/10 px-4 py-4 text-center text-sm text-muted">© {{ date('Y') }} BeWild Outdoor. Pembayaran di situs ini adalah simulasi sandbox. Foto: Unsplash.</p>
        </div>
    </footer>
</body>
</html>
