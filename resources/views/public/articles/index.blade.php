<x-layout.public title="Artikel">
    <div class="mx-auto max-w-6xl px-4 pt-12 sm:px-6">
        <h1 class="t-page">Artikel</h1>
        <p class="mt-3 max-w-2xl text-lg text-pine-soft">Panduan singkat dari staff basecamp untuk persiapan kemah dan pendakian.</p>

        <div class="mt-12 grid gap-x-8 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($articles as $article)
                <article class="group">
                    <img src="{{ $article->coverUrl() }}" alt="" loading="lazy" width="1200" height="700" class="photo aspect-[16/10] w-full">
                    <p class="mt-4 text-sm text-muted">{{ tanggal($article->published_at, 'j F Y') }}, {{ $article->reading_minutes }} menit baca</p>
                    <h2 class="mt-2 text-2xl"><a href="{{ route('articles.show', $article->slug) }}" class="group-hover:text-moss group-hover:underline">{{ $article->title }}</a></h2>
                    <p class="mt-3 text-pine-soft">{{ $article->excerpt }}</p>
                </article>
            @empty
                <p class="text-muted">Belum ada artikel terbit.</p>
            @endforelse
        </div>
        <div class="mt-12">{{ $articles->links() }}</div>
    </div>
</x-layout.public>
