<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Package;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('public.home', [
            'categories' => Category::withCount(['items' => fn ($q) => $q->active()])
                ->with(['items' => fn ($q) => $q->active()->orderBy('daily_rate')])
                ->orderBy('id')->get(),
            'packages' => Package::active()->with('items')->orderBy('daily_rate')->get(),
            'articles' => Article::published()->latest('published_at')->take(3)->get(),
        ]);
    }
}
