<x-layout.public title="Artikel">
    <div class="mx-auto max-w-6xl px-4 pt-12 sm:px-6">
        <h1 class="text-6xl sm:text-7xl">Artikel</h1>
        <p class="mt-3 max-w-2xl text-lg text-pine/80">Panduan singkat dari staff basecamp untuk persiapan kemah dan pendakian.</p>

        <div class="mt-12 grid gap-x-8 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($articles as $article)
                <article class="border-t-2 border-pine pt-4">
                    <p class="text-sm text-muted">{{ tanggal($article->published_at, 'j F Y') }}, {{ $article->reading_minutes }} menit baca</p>
                    <h2 class="mt-2 text-[2rem]"><a href="{{ route('articles.show', $article->slug) }}" class="hover:underline">{{ $article->title }}</a></h2>
                    <p class="mt-3 text-pine/80">{{ $article->excerpt }}</p>
                </article>
            @empty
                <p class="text-muted">Belum ada artikel terbit.</p>
            @endforelse
        </div>
        <div class="mt-12">{{ $articles->links() }}</div>
    </div>
</x-layout.public>
