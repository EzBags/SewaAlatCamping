<x-layout.dashboard title="Kategori">
    <div class="grid gap-8 lg:grid-cols-[1fr_380px] lg:items-start">
        <div class="panel table-wrap" tabindex="0" role="region" aria-label="Daftar kategori">
            <table class="table min-w-[520px]">
                <thead><tr><th scope="col">Kategori</th><th scope="col">Deskripsi</th><th scope="col" class="text-right">Jumlah alat</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td data-label="Kategori" class="font-bold">{{ $category->name }}</td>
                            <td data-label="Deskripsi" class="text-sm text-pine-soft">{{ $category->description }}</td>
                            <td data-label="Jumlah alat" class="tabular text-right">{{ $category->items_count }}</td>
                            <td data-label="" class="whitespace-nowrap text-right">
                                <a href="{{ route('dashboard.categories.index', ['edit' => $category->id]) }}" class="btn btn-ghost btn-sm">Edit</a>
                                <form method="post" action="{{ route('dashboard.categories.destroy', $category) }}" class="inline" data-confirm="Hapus kategori {{ $category->name }}?" data-confirm-danger>@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-muted">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="post" action="{{ $editing ? route('dashboard.categories.update', $editing) : route('dashboard.categories.store') }}" class="panel space-y-4 p-5">
            @csrf
            @if ($editing) @method('put') @endif
            <h2 class="text-2xl">{{ $editing ? 'Edit kategori' : 'Tambah kategori' }}</h2>
            <x-field name="name" label="Nama kategori" :value="$editing?->name" required />
            @error('slug_check') <p class="field-error">{{ $message }}</p> @enderror
            <x-field name="description" label="Deskripsi singkat" :value="$editing?->description" />
            <div class="flex gap-2">
                <button class="btn btn-dark">{{ $editing ? 'Simpan' : 'Tambah' }}</button>
                @if ($editing)<a href="{{ route('dashboard.categories.index') }}" class="btn btn-ghost">Batal</a>@endif
            </div>
        </form>
    </div>
</x-layout.dashboard>
