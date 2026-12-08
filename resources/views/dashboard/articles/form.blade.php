<x-layout.dashboard :title="$article->exists ? 'Edit artikel' : 'Tulis artikel'">
    <x-slot:actions><a href="{{ route('dashboard.articles.index') }}" class="link">Daftar artikel</a></x-slot:actions>

    <form method="post" action="{{ $article->exists ? route('dashboard.articles.update', $article) : route('dashboard.articles.store') }}" class="panel max-w-4xl space-y-5 p-6" enctype="multipart/form-data">
        @csrf
        @if ($article->exists) @method('put') @endif
        <x-field name="title" label="Judul" :value="$article->title" required />
        <x-field name="excerpt" label="Ringkasan" type="textarea" rows="2" :value="$article->excerpt" hint="Tampil di daftar artikel, maksimal 300 karakter." required />
        <div class="flex flex-wrap items-start gap-5" x-data="{ preview: null }">
            <img :src="preview || '{{ $article->exists ? $article->coverUrl() : asset('images/foto/kabut-tenda.webp') }}'" alt="Sampul artikel" class="photo aspect-[16/10] w-48">
            <div class="min-w-56 flex-1">
                <label for="f-cover" class="field-label">Foto sampul (opsional)</label>
                <input id="f-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="input py-2"
                    @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                    @error('cover') aria-invalid="true" aria-describedby="f-cover-error" @enderror>
                <p class="field-hint">JPG, PNG, atau WebP, maks. 3 MB, minimal 800 x 450 piksel.</p>
                @error('cover') <p id="f-cover-error" class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <x-field name="body" label="Isi artikel (Markdown)" type="textarea" rows="18" :value="$article->body" hint="Gunakan ## untuk subjudul, - untuk daftar, **tebal**. HTML mentah tidak diproses." required class="[&_textarea]:font-mono [&_textarea]:text-[0.95rem]" />
        <label class="flex items-center gap-3">
            <input type="hidden" name="is_published" value="0">
            <input type="checkbox" name="is_published" value="1" class="h-5 w-5 accent-pine" @checked(old('is_published', $article->is_published))>
            Terbitkan sekarang
        </label>
        <div class="flex gap-2">
            <button class="btn btn-dark">Simpan artikel</button>
            <a href="{{ route('dashboard.articles.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</x-layout.dashboard>
