<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Package;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Kategori, alat, dan paket sewa BeWild Outdoor. Harga dalam rupiah. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['Tenda', 'Tenda dome, ultralight, dan flysheet.', [
                // nama, tarif/hari, stok, biaya ganti, deskripsi
                ['Tenda Dome 2 Orang', 35000, 10, 650000, 'Double layer, frame fiberglass, waterproof 2000 mm. Berdiri sendiri dalam 10 menit. Muat 2 orang + 2 carrier di teras.'],
                ['Tenda Dome 4 Orang', 55000, 8, 1200000, 'Double layer dengan dua pintu dan dua teras. Cocok untuk keluarga kecil atau kemah ceria di bumi perkemahan.'],
                ['Tenda Ultralight 1 Orang', 45000, 4, 1800000, 'Berat 1,3 kg, frame aluminium. Untuk pendaki solo yang menghitung setiap gram.'],
                ['Flysheet 3x4 m', 20000, 10, 250000, 'Atap tambahan untuk area masak atau berteduh. Sudah termasuk tali dan pasak.'],
            ]],
            ['Perlengkapan Tidur', 'Sleeping bag dan matras.', [
                ['Sleeping Bag Polar', 12000, 20, 200000, 'Nyaman untuk suhu 15–20 °C. Pilihan aman untuk bumi perkemahan dan gunung rendah.'],
                ['Sleeping Bag Down -5 °C', 30000, 6, 900000, 'Isian bulu angsa, comfort limit 0 °C. Untuk Semeru, Rinjani, atau pendakian musim kemarau.'],
                ['Matras Spons', 5000, 25, 50000, 'Matras gulung ringan yang menahan dingin dari tanah.'],
                ['Matras Angin', 15000, 10, 350000, 'Tebal 5 cm, dipompa dengan kantong. Lebih empuk dan lebih hangat daripada matras spons.'],
            ]],
            ['Peralatan Masak', 'Kompor dan nesting.', [
                ['Kompor Portable', 12000, 12, 250000, 'Kompor lipat untuk gas kaleng 230 g (gas tidak termasuk, tersedia di basecamp).'],
                ['Nesting Cooking Set', 12000, 12, 200000, 'Panci, wajan, dan mangkuk aluminium untuk 2–3 orang.'],
            ]],
            ['Carrier & Ransel', 'Ransel pendakian berbagai ukuran.', [
                ['Carrier 60 L', 30000, 10, 1100000, 'Backsystem bisa diatur, sudah termasuk raincover.'],
                ['Daypack 30 L', 15000, 8, 400000, 'Untuk summit attack atau trekking satu hari.'],
            ]],
            ['Penerangan & Navigasi', 'Headlamp, lampu tenda, trekking pole.', [
                ['Headlamp', 8000, 20, 120000, '200 lumen, baterai AAA (3 buah sudah termasuk).'],
                ['Lampu Tenda LED', 8000, 15, 90000, 'Lampu gantung isi ulang USB, tahan 8 jam.'],
                ['Trekking Pole (sepasang)', 15000, 10, 300000, 'Aluminium, bisa dilipat 3 bagian. Mengurangi beban lutut saat turun.'],
            ]],
            ['Perabot Kemah', 'Kursi, meja, dan hammock ringkas untuk area camp.', [
                ['Kursi Lipat', 10000, 16, 180000, 'Kursi lipat sandaran tinggi, kapasitas 120 kg.'],
                ['Meja Lipat', 15000, 6, 300000, 'Meja aluminium 90 x 60 cm, dilipat seukuran tas laptop.'],
                ['Hammock', 12000, 8, 200000, 'Parasut double layer, termasuk webbing pengikat pohon.'],
            ]],
        ];

        $items = [];
        foreach ($catalog as [$categoryName, $categoryDesc, $rows]) {
            $category = Category::create(['name' => $categoryName, 'slug' => Str::slug($categoryName), 'description' => $categoryDesc]);
            foreach ($rows as [$name, $rate, $stock, $replace, $desc]) {
                $items[$name] = Item::create([
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'description' => $desc,
                    'daily_rate' => $rate,
                    'total_stock' => $stock,
                    'replacement_cost' => $replace,
                ]);
            }
        }

        $packages = [
            ['Paket Pendaki Berdua', 89000, 'Semua yang dibutuhkan dua orang untuk pendakian 2 hari 1 malam: tenda, alat tidur, alat masak, dan penerangan.', [
                'Tenda Dome 2 Orang' => 1, 'Sleeping Bag Polar' => 2, 'Matras Spons' => 2, 'Kompor Portable' => 1, 'Nesting Cooking Set' => 1, 'Headlamp' => 2,
            ]],
            ['Paket Kemah Keluarga', 159000, 'Untuk empat orang di bumi perkemahan: tenda besar, alat tidur, alat masak, lampu, dan kursi santai.', [
                'Tenda Dome 4 Orang' => 1, 'Sleeping Bag Polar' => 4, 'Matras Spons' => 4, 'Kompor Portable' => 1, 'Nesting Cooking Set' => 1, 'Lampu Tenda LED' => 1, 'Kursi Lipat' => 4,
            ]],
            ['Paket Pendaki Solo', 109000, 'Untuk pendakian sendiri ke gunung tinggi: tenda ultralight, sleeping bag down, matras angin, alat masak, headlamp, dan trekking pole.', [
                'Tenda Ultralight 1 Orang' => 1, 'Sleeping Bag Down -5 °C' => 1, 'Matras Angin' => 1, 'Kompor Portable' => 1, 'Nesting Cooking Set' => 1, 'Headlamp' => 1, 'Trekking Pole (sepasang)' => 1,
            ]],
        ];

        foreach ($packages as [$name, $rate, $desc, $components]) {
            $package = Package::create(['name' => $name, 'slug' => Str::slug($name), 'daily_rate' => $rate, 'description' => $desc]);
            $package->items()->sync(collect($components)->mapWithKeys(fn ($qty, $itemName) => [$items[$itemName]->id => ['qty' => $qty]])->all());
        }
    }
}
