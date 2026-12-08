<x-layout.dashboard :title="$item->exists ? 'Edit '.$item->name : 'Tambah alat'">
    <x-slot:actions><a href="{{ route('dashboard.items.index') }}" class="link">Daftar alat</a></x-slot:actions>

    <form method="post" action="{{ $item->exists ? route('dashboard.items.update', $item) : route('dashboard.items.store') }}" class="panel max-w-3xl space-y-5 p-6" enctype="multipart/form-data">
        @csrf
        @if ($item->exists) @method('put') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="name" label="Nama alat" :value="$item->name" required />
            <x-field name="category_id" label="Kategori" :custom="true">
                <select id="f-category_id" name="category_id" class="input" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        <x-field name="description" label="Deskripsi" type="textarea" rows="3" :value="$item->description" />

        <div class="flex flex-wrap items-start gap-5" x-data="{ preview: null }">
            <img :src="preview || '{{ $item->exists ? $item->photoUrl() : asset('images/kategori/umum.svg') }}'" alt="Foto {{ $item->name ?: 'alat' }}" class="h-32 w-32 rounded-md border border-line object-cover">
            <div class="min-w-56 flex-1">
                <label for="f-photo" class="field-label">Foto alat (opsional)</label>
                <input id="f-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="input py-2"
                    @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                    @error('photo') aria-invalid="true" aria-describedby="f-photo-error" @enderror>
                <p class="field-hint">JPG, PNG, atau WebP, maks. 2 MB, minimal 200 x 200 piksel. Tanpa foto, dipakai ilustrasi kategori.</p>
                @error('photo') <p id="f-photo-error" class="field-error">{{ $message }}</p> @enderror
                @if ($item->photo_path)
                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1" class="h-5 w-5 accent-pine"> Hapus foto, kembali ke ilustrasi</label>
                @endif
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-field name="daily_rate" label="Tarif harian (Rp)" type="number" min="1000" step="500" :value="$item->daily_rate" required />
            <x-field name="deposit" label="Deposit per unit (Rp)" type="number" min="0" step="500" :value="$item->deposit" required />
            <x-field name="replacement_cost" label="Biaya ganti bila hilang (Rp)" type="number" min="0" step="1000" :value="$item->replacement_cost" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="total_stock" label="Stok total (unit)" type="number" min="0" :value="$item->total_stock" required />
            <x-field name="out_of_service" label="Unit rusak/hilang" type="number" min="0" :value="$item->out_of_service" hint="Tidak ikut disewakan sampai diperbaiki." required />
        </div>

        <label class="flex items-center gap-3">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="h-5 w-5 accent-pine" @checked(old('is_active', $item->is_active))>
            Tampilkan di katalog dan bisa dipesan
        </label>

        <div class="flex gap-2">
            <button class="btn btn-dark">{{ $item->exists ? 'Simpan perubahan' : 'Tambah alat' }}</button>
            <a href="{{ route('dashboard.items.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</x-layout.dashboard>
