<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BookingLine;
use App\Models\Item;
use App\Models\Package;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        return view('dashboard.packages.index', ['packages' => Package::with('items')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('dashboard.packages.form', ['package' => new Package(['is_active' => true, 'deposit' => 0]), 'items' => Item::orderBy('name')->get(), 'selected' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $components] = $this->validated($request);

        $package = DB::transaction(function () use ($data, $components) {
            $package = Package::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
            $package->items()->sync($components);

            return $package;
        });
        ActivityLogger::log('package.created', "Menambah paket {$package->name}", $package);

        return redirect()->route('dashboard.packages.index')->with('status', "Paket {$package->name} ditambahkan.");
    }

    public function edit(Package $package): View
    {
        return view('dashboard.packages.form', [
            'package' => $package,
            'items' => Item::orderBy('name')->get(),
            'selected' => $package->items->pluck('pivot.qty', 'id')->all(),
        ]);
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        [$data, $components] = $this->validated($request);

        DB::transaction(function () use ($package, $data, $components) {
            $package->update($data);
            $package->items()->sync($components);
        });
        ActivityLogger::log('package.updated', "Mengubah paket {$package->name}", $package);

        return redirect()->route('dashboard.packages.index')->with('status', "Paket {$package->name} disimpan.");
    }

    public function destroy(Package $package): RedirectResponse
    {
        if (BookingLine::where('package_id', $package->id)->exists()) {
            return back()->withErrors(['package' => "Paket {$package->name} punya riwayat transaksi. Nonaktifkan saja agar laporan tetap utuh."]);
        }

        $name = $package->name;
        $package->delete();
        ActivityLogger::log('package.deleted', "Menghapus paket {$name}");

        return back()->with('status', "Paket {$name} dihapus.");
    }

    /** @return array{0: array, 1: array<int, array{qty:int}>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'daily_rate' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'deposit' => ['required', 'integer', 'min:0', 'max:10000000'],
            'components' => ['required', 'array'],
            'components.*' => ['nullable', 'integer', 'min:0', 'max:20'],
        ], [], ['name' => 'nama paket', 'daily_rate' => 'tarif harian', 'components' => 'isi paket']);

        $components = [];
        $validIds = Item::whereIn('id', array_keys($data['components']))->pluck('id')->all();
        foreach ($data['components'] as $itemId => $qty) {
            if ((int) $qty > 0 && in_array((int) $itemId, $validIds, true)) {
                $components[(int) $itemId] = ['qty' => (int) $qty];
            }
        }

        if (! $components) {
            throw ValidationException::withMessages(['components' => 'Isi paket minimal satu alat.']);
        }

        $base = collect($data)->only(['name', 'description', 'daily_rate', 'deposit'])->all();

        return [$base + ['is_active' => $request->boolean('is_active')], $components];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 2;
        while (Package::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
