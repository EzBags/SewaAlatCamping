<x-layout.dashboard title="Artikel">
    <x-slot:actions><a href="{{ route('dashboard.articles.create') }}" class="btn btn-primary">Tulis artikel</a></x-slot:actions>

    <div class="panel table-wrap" tabindex="0" role="region" aria-label="Daftar artikel">
        <table class="table min-w-[720px]">
            <thead><tr><th scope="col">Judul</th><th scope="col">Penulis</th><th scope="col">Status</th><th scope="col">Terbit</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
                @forelse ($articles as $article)
                    <tr>
                        <td data-label="Judul" class="font-bold">{{ $article->title }}</td>
                        <td data-label="Penulis">{{ $article->author?->name ?? '–' }}</td>
                        <td data-label="Status">@if ($article->is_published) <x-status value="active" label="Terbit" /> @else <x-status value="expired" label="Draf" /> @endif</td>
                        <td data-label="Terbit" class="whitespace-nowrap text-sm">{{ $article->published_at ? tanggal($article->published_at) : '–' }}</td>
                        <td data-label="" class="whitespace-nowrap text-right">
                            @if ($article->is_published)<a href="{{ route('articles.show', $article->slug) }}" class="btn btn-ghost btn-sm">Lihat</a>@endif
                            <a href="{{ route('dashboard.articles.edit', $article) }}" class="btn btn-ghost btn-sm">Edit</a>
                            <form method="post" action="{{ route('dashboard.articles.destroy', $article) }}" class="inline" data-confirm="Hapus artikel ini?" data-confirm-danger>@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-muted">Belum ada artikel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $articles->links() }}</div>
</x-layout.dashboard>
