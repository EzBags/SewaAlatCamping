<x-layout.dashboard :title="$user->exists ? 'Edit akun' : 'Tambah akun'">
    <x-slot:actions><a href="{{ route('admin.users.index') }}" class="link">Daftar pengguna</a></x-slot:actions>

    <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="panel max-w-3xl space-y-5 p-6">
        @csrf
        @if ($user->exists) @method('put') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="name" label="Nama" :value="$user->name" required />
            <x-field name="email" label="Email" type="email" :value="$user->email" required />
            <x-field name="phone" label="Nomor HP (opsional)" type="tel" :value="$user->phone" />
            <x-field name="role" label="Peran" :custom="true">
                <select id="f-role" name="role" class="input" required>
                    @foreach (\App\Models\User::ROLE_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        <p class="text-sm text-muted">Admin: semua menu termasuk pengguna dan catatan tindakan. Staff: operasional, katalog, artikel. Pelanggan: hanya halaman akun.</p>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="password" label="{{ $user->exists ? 'Password baru (kosongkan jika tetap)' : 'Password' }}" type="password" autocomplete="new-password" hint="Minimal 8 karakter, berisi huruf dan angka." :required="! $user->exists" />
            <x-field name="password_confirmation" label="Ulangi password" type="password" autocomplete="new-password" :required="! $user->exists" />
        </div>

        <label class="flex items-center gap-3">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-pine" @checked(old('is_active', $user->is_active))>
            Akun aktif (bisa masuk)
        </label>
        <div class="flex gap-2">
            <button class="btn btn-dark">{{ $user->exists ? 'Simpan akun' : 'Buat akun' }}</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</x-layout.dashboard>
