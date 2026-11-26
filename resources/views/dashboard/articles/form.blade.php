<x-layout.dashboard :title="$article->exists ? 'Edit artikel' : 'Tulis artikel'">
    <x-slot:actions><a href="{{ route('dashboard.articles.index') }}" class="link">Daftar artikel</a></x-slot:actions>

    <form method="post" action="{{ $article->exists ? route('dashboard.articles.update', $article) : route('dashboard.articles.store') }}" class="panel max-w-4xl space-y-5 p-6">
        @csrf
        @if ($article->exists) @method('put') @endif
        <x-field name="title" label="Judul" :value="$article->title" required />
        <x-field name="excerpt" label="Ringkasan" type="textarea" rows="2" :value="$article->excerpt" hint="Tampil di daftar artikel, maksimal 300 karakter." required />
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
