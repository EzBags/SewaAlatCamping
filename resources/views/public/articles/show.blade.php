<x-layout.public :title="$article->title" :description="$article->excerpt">
    <article class="mx-auto max-w-[44rem] px-4 pt-12 sm:px-6">
        <a href="{{ route('articles.index') }}" class="link">Semua artikel</a>
        <h1 class="mt-6 t-page">{{ $article->title }}</h1>
        <p class="mt-4 text-xl text-pine-soft">{{ $article->excerpt }}</p>
        <p class="mt-4 border-b border-line pb-6 text-sm text-muted">
            {{ $article->author?->name ?? 'Tim BeWild' }}, {{ tanggal($article->published_at, 'j F Y') }}. {{ $article->reading_minutes }} menit baca.
        </p>
        <img src="{{ $article->coverUrl() }}" alt="" width="1200" height="700" fetchpriority="high" class="photo mt-8 aspect-[16/9] w-full">
        <div class="prose-trail mt-8">{!! $article->bodyHtml() !!}</div>

        <div class="panel mt-14 flex flex-wrap items-center justify-between gap-4 p-6">
            <p class="text-lg font-bold">Siap berangkat? Cek stok alat untuk tanggalmu.</p>
            <a href="{{ route('reservation.create') }}" class="btn btn-primary">Mulai reservasi</a>
        </div>
    </article>

    @if ($others->isNotEmpty())
        <aside class="mx-auto mt-16 max-w-[44rem] px-4 sm:px-6" aria-labelledby="lainnya">
            <h2 id="lainnya" class="text-3xl">Baca juga</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($others as $other)
                    <li><a href="{{ route('articles.show', $other->slug) }}" class="link text-lg">{{ $other->title }}</a></li>
                @endforeach
            </ul>
        </aside>
    @endif
</x-layout.public>
