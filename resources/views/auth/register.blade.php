<x-layout.public title="Daftar">
    <div class="mx-auto grid max-w-5xl gap-12 px-4 pt-12 sm:px-6 md:grid-cols-[1fr_460px]">
        <div>
            <h1 class="text-6xl sm:text-7xl">Daftar akun</h1>
            <p class="mt-4 max-w-md text-lg text-pine/80">Pernah reservasi tanpa akun? Daftar dengan email yang sama, riwayat sewamu otomatis tersambung.</p>
        </div>
        <form method="post" action="{{ route('register.store') }}" class="panel space-y-4 p-6">
            @csrf
            <x-field name="name" label="Nama lengkap" autocomplete="name" required />
            <x-field name="email" label="Email" type="email" autocomplete="email" required />
            <x-field name="phone" label="Nomor HP (WhatsApp)" type="tel" autocomplete="tel" placeholder="081234567890" required />
            <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." required />
            <x-field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" required />
            <button class="btn btn-primary w-full">Buat akun</button>
            <p class="text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
        </form>
    </div>
</x-layout.public>
