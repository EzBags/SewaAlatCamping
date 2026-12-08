<x-layout.public title="Buat password baru">
    <div class="mx-auto grid max-w-5xl gap-12 px-4 pt-12 sm:px-6 md:grid-cols-[1fr_420px]">
        <div>
            <h1 class="text-6xl sm:text-7xl">Password baru</h1>
            <p class="mt-4 max-w-md text-lg text-pine/80">Setelah disimpan, semua sesi lama di perangkat lain otomatis keluar.</p>
        </div>
        <form method="post" action="{{ route('password.update') }}" class="panel space-y-4 p-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="Email" type="email" :value="$email" autocomplete="email" required />
            <x-field name="password" label="Password baru" type="password" autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." required />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
            <button class="btn btn-primary w-full">Simpan password</button>
        </form>
    </div>
</x-layout.public>
