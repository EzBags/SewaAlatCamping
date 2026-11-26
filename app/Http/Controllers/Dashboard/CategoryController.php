<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('dashboard.categories.index', [
            'categories' => Category::withCount('items')->orderBy('name')->get(),
            'editing' => request('edit') ? Category::find(request('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $category = Category::create($data + ['slug' => Str::slug($data['name'])]);
        ActivityLogger::log('category.created', "Menambah kategori {$category->name}", $category);

        return back()->with('status', "Kategori {$category->name} ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        $category->update($data + ['slug' => Str::slug($data['name'])]);
        ActivityLogger::log('category.updated', "Mengubah kategori {$category->name}", $category);

        return redirect()->route('dashboard.categories.index')->with('status', "Kategori {$category->name} disimpan.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->withErrors(['category' => "Kategori {$category->name} masih berisi alat. Pindahkan alatnya dulu."]);
        }

        $category->delete();
        ActivityLogger::log('category.deleted', "Menghapus kategori {$category->name}");

        return back()->with('status', "Kategori {$category->name} dihapus.");
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug_check' => Str::slug((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug_check' => [Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['slug_check.unique' => 'Nama kategori sudah dipakai.'], ['name' => 'nama kategori']);
        unset($data['slug_check']);

        return $data;
    }
}
