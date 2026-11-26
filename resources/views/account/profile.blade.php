<x-layout.public title="Data pribadi">
    <div class="mx-auto max-w-4xl px-4 pt-12 sm:px-6">
        <a href="{{ route('account.index') }}" class="link">Kembali ke akun</a>
        <h1 class="mt-6 text-6xl">Data pribadi</h1>
        <div class="mt-6"><x-flash /></div>

        <div class="grid gap-6 md:grid-cols-2">
            <form method="post" action="{{ route('account.profile.update') }}" class="panel space-y-4 p-6">
                @csrf @method('put')
                <h2 class="text-2xl">Profil</h2>
                <x-field name="name" label="Nama lengkap" :value="$user->name" autocomplete="name" required />
                <x-field name="email" label="Email" type="email" :value="$user->email" autocomplete="email" required />
                <x-field name="phone" label="Nomor HP" type="tel" :value="$user->phone" autocomplete="tel" required />
                <x-field name="address" label="Alamat (opsional)" type="textarea" rows="2" :value="$user->address" />
                <button class="btn btn-dark">Simpan profil</button>
            </form>

            <form method="post" action="{{ route('account.password.update') }}" class="panel space-y-4 p-6">
                @csrf @method('put')
                <h2 class="text-2xl">Ganti password</h2>
                <x-field name="current_password" label="Password lama" type="password" autocomplete="current-password" required />
                <x-field name="password" label="Password baru" type="password" autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." required />
                <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
                <button class="btn btn-dark">Ganti password</button>
            </form>
        </div>
    </div>
</x-layout.public>
