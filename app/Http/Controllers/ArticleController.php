<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        return view('public.articles.index', [
            'articles' => Article::published()->latest('published_at')->paginate(9),
        ]);
    }

    public function show(string $slug): View
    {
        $article = Article::published()->where('slug', $slug)->with('author')->firstOrFail();

        return view('public.articles.show', [
            'article' => $article,
            'others' => Article::published()->whereKeyNot($article->id)->latest('published_at')->take(2)->get(),
        ]);
    }
}
