<?php

use App\Models\User;
use App\Services\StockService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
 * Setup sekali jalan untuk server baru (dipakai juga sebagai pre-deploy command di Railway):
 * migrasi database, lalu isi data demo hanya jika tabel users masih kosong.
 */
Artisan::command('bewild:setup', function () {
    $this->call('migrate', ['--force' => true]);

    if (! file_exists(public_path('storage'))) {
        $this->call('storage:link');
    }

    if (User::query()->exists()) {
        $this->info('Data sudah ada, seeder dilewati.');
    } else {
        $this->call('db:seed', ['--force' => true]);
        $this->info('Data demo dibuat: admin@demo.test, staff@demo.test, user@demo.test.');
    }
})->purpose('Migrasi database dan isi data demo bila masih kosong');

Artisan::command('bewild:expire-bookings', function (StockService $stock) {
    $this->info($stock->expireStaleBookings().' booking kedaluwarsa dilepas stoknya.');
})->purpose('Lepas stok booking yang tidak dibayar dalam 60 menit');

// Stok juga dilepas otomatis saat halaman dibuka; jadwal ini hanya merapikan status.
Schedule::command('bewild:expire-bookings')->everyFifteenMinutes();
