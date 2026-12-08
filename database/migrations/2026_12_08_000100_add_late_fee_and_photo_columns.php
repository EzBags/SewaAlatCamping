<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Denda keterlambatan pengembalian dan foto alat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedSmallInteger('late_days')->default(0)->after('returned_at');
            $table->unsignedInteger('late_fee')->default(0)->after('late_days');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->string('photo_path', 255)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['late_days', 'late_fee']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};
