<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog: kategori, alat camping, paket sewa, dan komposisi paket.
 * Semua nominal uang disimpan sebagai integer rupiah (tanpa desimal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('daily_rate');          // tarif harian
            $table->unsignedInteger('deposit')->default(0); // jaminan per unit
            $table->unsignedInteger('replacement_cost')->default(0); // biaya ganti jika hilang
            $table->unsignedInteger('total_stock');         // stok total milik toko
            $table->unsignedInteger('out_of_service')->default(0); // unit rusak/hilang, tidak bisa disewa
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('daily_rate');
            $table->unsignedInteger('deposit')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('item_package', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->unique(['package_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_package');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('items');
        Schema::dropIfExists('categories');
    }
};
