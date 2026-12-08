<x-layout.public title="Masuk">
    <div class="mx-auto grid max-w-5xl gap-12 px-4 pt-12 sm:px-6 md:grid-cols-[1fr_420px]">
        <div>
            <h1 class="t-page">Masuk</h1>
            <p class="mt-4 max-w-md text-lg text-pine-soft">Lihat riwayat sewa, ajukan pembatalan, dan bayar tagihan penggantian dari satu halaman.</p>
            @if (config('app.demo'))
            <div class="mt-8 max-w-md rounded-md border border-dusk/30 bg-dusk-soft p-4 text-sm">
                <p class="font-bold">Akun demo</p>
                <ul class="tabular mt-2 space-y-1">
                    <li>Admin: admin@demo.test / Admin#2026</li>
                    <li>Staff: staff@demo.test / Staff#2026</li>
                    <li>Pelanggan: user@demo.test / User#2026</li>
                </ul>
            </div>
            @endif
            <img src="{{ asset('images/foto/carrier.webp') }}" alt="Pendaki membawa carrier di padang rumput pegunungan" width="900" height="600" class="photo mt-8 hidden aspect-[3/2] w-full max-w-md md:block">
        </div>
        <form method="post" action="{{ route('login.attempt') }}" class="panel space-y-4 self-start p-6">
            @csrf
            <x-flash />
            <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <p class="-mt-2 text-right text-sm"><a href="{{ route('password.request') }}" class="link">Lupa password?</a></p>
            <label class="flex items-center gap-3"><input type="checkbox" name="remember" value="1" class="h-5 w-5 accent-pine"> Ingat saya di perangkat ini</label>
            <button class="btn btn-primary w-full">Masuk</button>
            <p class="text-center text-sm">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar</a></p>
        </form>
    </div>
</x-layout.public>
