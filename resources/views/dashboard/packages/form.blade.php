<x-layout.dashboard :title="$package->exists ? 'Edit '.$package->name : 'Tambah paket'">
    <x-slot:actions><a href="{{ route('dashboard.packages.index') }}" class="link">Daftar paket</a></x-slot:actions>

    <form method="post" action="{{ $package->exists ? route('dashboard.packages.update', $package) : route('dashboard.packages.store') }}" class="panel max-w-3xl space-y-5 p-6">
        @csrf
        @if ($package->exists) @method('put') @endif
        <x-field name="name" label="Nama paket" :value="$package->name" required />
        <x-field name="description" label="Deskripsi" type="textarea" rows="3" :value="$package->description" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="daily_rate" label="Tarif harian paket (Rp)" type="number" min="1000" step="500" :value="$package->daily_rate" required />
            <x-field name="deposit" label="Deposit per paket (Rp)" type="number" min="0" step="500" :value="$package->deposit" required />
        </div>

        <fieldset>
            <legend class="field-label">Isi paket (jumlah per paket)</legend>
            @error('components') <p class="field-error mb-2">{{ $message }}</p> @enderror
            <div class="grid gap-x-6 gap-y-2 sm:grid-cols-2">
                @foreach ($items as $item)
                    <label class="flex items-center justify-between gap-3 border-b border-line py-1.5">
                        <span>{{ $item->name }} <span class="text-sm text-muted">{{ rupiah($item->daily_rate) }}</span></span>
                        <input type="number" name="components[{{ $item->id }}]" min="0" max="20" value="{{ old('components.'.$item->id, $selected[$item->id] ?? 0) }}" class="input tabular w-20 text-center">
                    </label>
                @endforeach
            </div>
        </fieldset>

        <label class="flex items-center gap-3">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-pine" @checked(old('is_active', $package->is_active))>
            Tampilkan di situs dan bisa dipesan
        </label>
        <p class="text-sm text-muted">Mengubah isi paket memengaruhi perhitungan stok booking aktif yang memakai paket ini.</p>
        <div class="flex gap-2">
            <button class="btn btn-dark">{{ $package->exists ? 'Simpan perubahan' : 'Tambah paket' }}</button>
            <a href="{{ route('dashboard.packages.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</x-layout.dashboard>
