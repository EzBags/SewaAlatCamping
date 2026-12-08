<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\ItemRequest;
use App\Models\BookingLine;
use App\Models\Category;
use App\Models\Item;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
        $item = Item::create($this->attributes($request) + [
            'slug' => $this->uniqueSlug($request->name),
            'photo_path' => $request->file('photo')?->store('items', 'public'),
        ]);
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
        $data = $this->attributes($request);

        if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
            if ($item->photo_path) {
                Storage::disk('public')->delete($item->photo_path);
            }
            $data['photo_path'] = $request->file('photo')?->store('items', 'public');
        }

        $item->update($data);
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
        if ($item->photo_path) {
            Storage::disk('public')->delete($item->photo_path);
        }
        $item->delete();
        ActivityLogger::log('item.deleted', "Menghapus alat {$name}");

        return redirect()->route('dashboard.items.index')->with('status', "Alat {$name} dihapus.");
    }

    /** Data alat dari form, tanpa field berkas. */
    private function attributes(ItemRequest $request): array
    {
        return collect($request->validated())->except(['photo', 'remove_photo'])->all()
            + ['is_active' => $request->boolean('is_active')];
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
