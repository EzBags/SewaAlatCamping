<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $categories = Category::orderBy('id')->get();
        $active = $categories->firstWhere('slug', $request->query('kategori'));

        $items = Item::active()->with('category')
            ->when($active, fn ($q) => $q->where('category_id', $active->id))
            ->orderBy('category_id')->orderBy('daily_rate')->get();

        return view('public.catalog', [
            'categories' => $categories,
            'activeCategory' => $active,
            'items' => $items,
            'packages' => Package::active()->with('items')->orderBy('daily_rate')->get(),
        ]);
    }
}
