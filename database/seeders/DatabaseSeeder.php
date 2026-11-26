<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun demo wajib + data contoh. Jalankan: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        User::create(['name' => 'Admin BeWild', 'email' => 'admin@demo.test', 'phone' => '081200000001', 'password' => 'Admin#2026', 'role' => User::ROLE_ADMIN]);
        User::create(['name' => 'Sari Staff Basecamp', 'email' => 'staff@demo.test', 'phone' => '081200000002', 'password' => 'Staff#2026', 'role' => User::ROLE_STAFF]);
        User::create(['name' => 'Bima Pendaki', 'email' => 'user@demo.test', 'phone' => '081234567890', 'address' => 'Jl. Kaliurang Km 7, Sleman, Yogyakarta', 'password' => 'User#2026', 'role' => User::ROLE_USER]);

        $this->call([
            CatalogSeeder::class,
            ArticleSeeder::class,
            BookingSeeder::class,
        ]);
    }
}
