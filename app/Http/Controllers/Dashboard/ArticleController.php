<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $article->update($this->validated($request, $article));
        ActivityLogger::log('article.updated', "Mengubah artikel \"{$article->title}\"", $article);

        return redirect()->route('dashboard.articles.index')->with('status', 'Artikel diperbarui.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $title = $article->title;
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
        ], [], ['title' => 'judul', 'excerpt' => 'ringkasan', 'body' => 'isi artikel']);

        $published = $request->boolean('is_published');

        return $data + [
            'is_published' => $published,
            'published_at' => $published ? ($article?->published_at ?? now()) : null,
            'reading_minutes' => Article::estimateReadingMinutes($data['body']),
        ];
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
