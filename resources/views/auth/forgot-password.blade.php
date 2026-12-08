<x-layout.public title="Lupa password">
    <div class="mx-auto grid max-w-5xl gap-12 px-4 pt-12 sm:px-6 md:grid-cols-[1fr_420px]">
        <div>
            <h1 class="text-6xl sm:text-7xl">Lupa password</h1>
            <p class="mt-4 max-w-md text-lg text-pine/80">Masukkan email akunmu. Kami kirim link untuk membuat password baru, berlaku 60 menit.</p>
        </div>
        <form method="post" action="{{ route('password.email') }}" class="panel space-y-4 p-6">
            @csrf
            <x-flash />
            @if (session('demo_reset_url'))
                <div class="rounded-md border border-dusk/30 bg-dusk-soft p-4 text-sm">
                    <p class="font-bold">Mode demo: email tidak dikirim sungguhan.</p>
                    <p class="mt-1">Buka link ini untuk melanjutkan:</p>
                    <a href="{{ session('demo_reset_url') }}" class="link mt-1 inline-block break-all">Buat password baru</a>
                </div>
            @endif
            <x-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
            <button class="btn btn-primary w-full">Kirim link reset</button>
            <p class="text-center text-sm"><a href="{{ route('login') }}" class="link">Kembali ke halaman masuk</a></p>
        </form>
    </div>
</x-layout.public>
