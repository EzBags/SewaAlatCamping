<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // Data minimum: akun demo + katalog (tanpa riwayat acak agar hasil tes pasti).
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@demo.test', 'phone' => '081200000001', 'password' => 'Admin#2026', 'role' => 'admin']);
        $this->staff = User::create(['name' => 'Staff', 'email' => 'staff@demo.test', 'phone' => '081200000002', 'password' => 'Staff#2026', 'role' => 'staff']);
        $this->customer = User::create(['name' => 'Pelanggan', 'email' => 'user@demo.test', 'phone' => '081234567890', 'password' => 'User#2026', 'role' => 'user']);
        $this->seed(CatalogSeeder::class);
    }

    /** Payload reservasi valid; tinggal timpa bagian yang ingin diuji. */
    protected function bookingPayload(array $overrides = []): array
    {
        return array_replace([
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(4)->toDateString(),
            'items' => [],
            'packages' => [],
            'contact_name' => 'Pelanggan Uji',
            'contact_email' => 'user@demo.test',
            'contact_phone' => '081234567890',
            'agree' => '1',
        ], $overrides);
    }
}
