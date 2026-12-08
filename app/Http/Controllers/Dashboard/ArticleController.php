<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        return view('dashboard.articles.index', ['articles' => Article::with('author')->latest()->paginate(15)]);
    }

    public function create(): View
    {
        return view('dashboard.articles.form', ['article' => new Article(['is_published' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $article = Article::create($data + [
            'slug' => $this->uniqueSlug($data['title']),
            'author_id' => $request->user()->id,
            'cover_path' => $request->file('cover')?->store('articles', 'public'),
        ]);
        ActivityLogger::log('article.created', "Menulis artikel \"{$article->title}\"", $article);

        return redirect()->route('dashboard.articles.index')->with('status', 'Artikel disimpan.');
    }

    public function edit(Article $article): View
    {
        return view('dashboard.articles.form', ['article' => $article]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $data = $this->validated($request, $article);
        if ($request->hasFile('cover')) {
            $this->deleteUploadedCover($article);
            $data['cover_path'] = $request->file('cover')->store('articles', 'public');
        }
        $article->update($data);
        ActivityLogger::log('article.updated', "Mengubah artikel \"{$article->title}\"", $article);

        return redirect()->route('dashboard.articles.index')->with('status', 'Artikel diperbarui.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $title = $article->title;
        $this->deleteUploadedCover($article);
        $article->delete();
        ActivityLogger::log('article.deleted', "Menghapus artikel \"{$title}\"");

        return back()->with('status', 'Artikel dihapus.');
    }

    private function validated(Request $request, ?Article $article = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'min:50'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:min_width=800,min_height=450'],
        ], [
            'cover.dimensions' => 'Foto sampul minimal 800 x 450 piksel.',
            'cover.max' => 'Ukuran foto sampul maksimal 3 MB.',
        ], ['title' => 'judul', 'excerpt' => 'ringkasan', 'body' => 'isi artikel', 'cover' => 'foto sampul']);
        unset($data['cover']);

        $published = $request->boolean('is_published');

        return $data + [
            'is_published' => $published,
            'published_at' => $published ? ($article?->published_at ?? now()) : null,
            'reading_minutes' => Article::estimateReadingMinutes($data['body']),
        ];
    }

    /** Hapus sampul hasil unggahan (aset bawaan di public/images tidak disentuh). */
    private function deleteUploadedCover(Article $article): void
    {
        if ($article->cover_path && ! str_starts_with($article->cover_path, 'images/')) {
            Storage::disk('public')->delete($article->cover_path);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 2;
        while (Article::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
