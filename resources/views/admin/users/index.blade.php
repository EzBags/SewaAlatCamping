<x-layout.dashboard title="Pengguna">
    <x-slot:actions><a href="{{ route('admin.users.create') }}" class="btn btn-primary">Tambah akun</a></x-slot:actions>

    <form method="get" class="panel flex flex-wrap items-end gap-3 p-4" role="search">
        <div class="min-w-56 flex-1">
            <label for="q" class="field-label">Cari nama atau email</label>
            <input id="q" name="q" value="{{ $search }}" class="input">
        </div>
        <div>
            <label for="peran" class="field-label">Peran</label>
            <select id="peran" name="peran" class="input">
                <option value="">Semua ({{ $counts->sum() }})</option>
                @foreach (\App\Models\User::ROLE_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected($role === $value)>{{ $label }} ({{ $counts[$value] ?? 0 }})</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-dark">Terapkan</button>
    </form>

    <div class="panel mt-4 table-wrap" tabindex="0" role="region" aria-label="Daftar pengguna">
        <table class="table min-w-[760px]">
            <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">HP</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td data-label="Nama" class="font-bold">{{ $user->name }} @if ($user->is(auth()->user())) <span class="text-sm font-normal text-muted">(Anda)</span> @endif</td>
                        <td data-label="Email">{{ $user->email }}</td>
                        <td data-label="HP">{{ $user->phone ?? '–' }}</td>
                        <td data-label="Peran">{{ $user->roleLabel() }}</td>
                        <td data-label="Status">@if ($user->is_active) <x-status value="active" label="Aktif" /> @else <x-status value="cancelled" label="Nonaktif" /> @endif</td>
                        <td data-label="" class="whitespace-nowrap text-right">
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-ghost btn-sm">Edit</a>
                            @unless ($user->is(auth()->user()))
                                <form method="post" action="{{ route('admin.users.destroy', $user) }}" class="inline" data-confirm="Hapus akun {{ $user->email }}? Riwayat booking tetap tersimpan." data-confirm-danger>@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus</button></form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-muted">Tidak ada akun yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $users->links() }}</div>
</x-layout.dashboard>
