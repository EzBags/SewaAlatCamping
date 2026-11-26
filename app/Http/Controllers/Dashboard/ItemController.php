<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\ItemRequest;
use App\Models\BookingLine;
use App\Models\Category;
use App\Models\Item;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(): View
    {
        return view('dashboard.items.index', [
            'items' => Item::with('category')->orderBy('category_id')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.items.form', ['item' => new Item(['is_active' => true, 'out_of_service' => 0, 'deposit' => 0, 'replacement_cost' => 0]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $item = Item::create($request->validated() + ['slug' => $this->uniqueSlug($request->name), 'is_active' => $request->boolean('is_active')]);
        ActivityLogger::log('item.created', "Menambah alat {$item->name} (stok {$item->total_stock})", $item);

        return redirect()->route('dashboard.items.index')->with('status', "Alat {$item->name} ditambahkan.");
    }

    public function edit(Item $item): View
    {
        return view('dashboard.items.form', ['item' => $item, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $before = "stok {$item->total_stock}, rusak {$item->out_of_service}, tarif ".rupiah($item->daily_rate);
        $item->update($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $after = "stok {$item->total_stock}, rusak {$item->out_of_service}, tarif ".rupiah($item->daily_rate);
        ActivityLogger::log('item.updated', "Mengubah alat {$item->name}: {$before} menjadi {$after}", $item);

        return redirect()->route('dashboard.items.index')->with('status', "Alat {$item->name} disimpan.");
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->packages()->exists()) {
            return back()->withErrors(['item' => "{$item->name} masih dipakai di paket. Keluarkan dari paket dulu, atau nonaktifkan saja."]);
        }
        if (BookingLine::where('item_id', $item->id)->exists()) {
            return back()->withErrors(['item' => "{$item->name} punya riwayat transaksi. Nonaktifkan saja agar laporan tetap utuh."]);
        }

        $name = $item->name;
        $item->delete();
        ActivityLogger::log('item.deleted', "Menghapus alat {$name}");

        return redirect()->route('dashboard.items.index')->with('status', "Alat {$name} dihapus.");
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 2;
        while (Item::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
