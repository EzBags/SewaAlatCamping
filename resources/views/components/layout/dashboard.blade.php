@props(['title'])
@php
    $user = auth()->user();
    $pending = \App\Models\CancellationRequest::where('status', 'pending')->count();
    $groups = [
        'Operasional' => [
            ['Ringkasan', route('dashboard'), request()->routeIs('dashboard')],
            ['Transaksi', route('dashboard.bookings.index'), request()->routeIs('dashboard.bookings.*')],
            ['Pembatalan', route('dashboard.cancellations.index'), request()->routeIs('dashboard.cancellations.*'), $pending],
            ['Kondisi alat', route('dashboard.damages.index'), request()->routeIs('dashboard.damages.*')],
            ['Laporan', route('dashboard.reports.index'), request()->routeIs('dashboard.reports.*')],
        ],
        'Katalog & konten' => [
            ['Alat camping', route('dashboard.items.index'), request()->routeIs('dashboard.items.*')],
            ['Kategori', route('dashboard.categories.index'), request()->routeIs('dashboard.categories.*')],
            ['Paket sewa', route('dashboard.packages.index'), request()->routeIs('dashboard.packages.*')],
            ['Artikel', route('dashboard.articles.index'), request()->routeIs('dashboard.articles.*')],
        ],
    ];
    if ($user->isAdmin()) {
        $groups['Admin'] = [
            ['Pengguna', route('admin.users.index'), request()->routeIs('admin.users.*')],
            ['Catatan tindakan', route('admin.logs.index'), request()->routeIs('admin.logs.*')],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | Dashboard BeWild</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body x-data="{ nav: false }">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-paper focus:px-4 focus:py-2 focus:font-bold">Lewati ke konten</a>
    <div class="lg:grid lg:min-h-screen lg:grid-cols-[250px_1fr]">
        {{-- Bilah atas seluler --}}
        <div class="flex items-center justify-between bg-pine px-4 py-3 lg:hidden">
            <a href="{{ route('dashboard') }}"><x-logo light /></a>
            <button type="button" class="btn btn-sm border border-mist/30 text-mist" @click="nav = !nav" :aria-expanded="nav.toString()" aria-controls="sidebar">
                <span x-text="nav ? 'Tutup' : 'Menu'">Menu</span>
            </button>
        </div>

        <aside id="sidebar" class="bg-pine text-mist lg:sticky lg:top-0 lg:block lg:h-screen lg:overflow-y-auto" :class="nav ? 'block' : 'hidden'">
            <div class="hidden px-6 pb-2 pt-6 lg:block"><a href="{{ route('dashboard') }}"><x-logo light /></a></div>
            <nav aria-label="Menu dashboard" class="px-3 py-4">
                @foreach ($groups as $label => $links)
                    <p class="mt-4 px-3 text-sm text-mist/55 first:mt-0">{{ $label }}</p>
                    <ul class="mt-1 space-y-0.5">
                        @foreach ($links as $link)
                            <li>
                                <a href="{{ $link[1] }}" @if ($link[2]) aria-current="page" @endif
                                   class="flex items-center justify-between rounded-md px-3 py-2 font-bold {{ $link[2] ? 'bg-mist text-pine' : 'text-mist/85 hover:bg-pine-soft' }}">
                                    {{ $link[0] }}
                                    @if (! empty($link[3]))
                                        <span class="rounded-full bg-blaze px-2 text-sm text-pine" aria-label="{{ $link[3] }} menunggu">{{ $link[3] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>
            <div class="border-t border-mist/15 px-6 py-5 text-sm">
                <p class="font-bold">{{ $user->name }}</p>
                <p class="text-mist/65">{{ $user->roleLabel() }}</p>
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1">
                    <a href="{{ route('home') }}" class="underline decoration-mist/30 hover:decoration-mist">Lihat situs</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="underline decoration-mist/30 hover:decoration-mist">Keluar</button></form>
                </div>
            </div>
        </aside>

        <main id="konten" class="min-w-0 px-4 py-8 sm:px-8 lg:py-10">
            <div class="mx-auto max-w-6xl">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <h1 class="text-5xl sm:text-6xl">{{ $title }}</h1>
                    {{ $actions ?? '' }}
                </div>
                <x-flash />
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
