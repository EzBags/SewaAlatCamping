<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi sewa: booking, baris booking, pengajuan pembatalan, dan laporan kerusakan/kehilangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();             // kode booking, mis. BW-7K2Q9X
            $table->string('access_token', 64);               // token akses halaman pembayaran tamu
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contact_name', 120);
            $table->string('contact_email', 160)->index();
            $table->string('contact_phone', 20)->index();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            // pending_payment | confirmed | picked_up | returned | cancelled | expired
            $table->string('status', 20)->default('pending_payment')->index();
            // unpaid | paid | refunded
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_ref', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('total'); // yang dibayar online (tanpa deposit: jaminannya KTP)
            $table->text('notes')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            // Jaminan: KTP asli dititipkan saat ambil, dikembalikan bila tidak ada tagihan / setelah lunas
            $table->timestamp('id_card_received_at')->nullable();
            $table->timestamp('id_card_returned_at')->nullable();
            // Penyelesaian kondisi alat saat pengembalian
            $table->unsignedInteger('damage_total')->default(0);
            $table->unsignedInteger('replacement_due')->default(0);
            $table->string('replacement_status', 10)->default('none'); // none | unpaid | paid
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });

        Schema::create('booking_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120); // snapshot nama saat booking dibuat
            $table->unsignedInteger('qty');
            $table->unsignedInteger('daily_rate');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });

        Schema::create('cancellation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason');
            $table->string('status', 10)->default('pending')->index(); // pending | approved | rejected
            $table->unsignedInteger('refund_amount')->default(0);
            $table->text('staff_note')->nullable(); // catatan refund atau alasan penolakan
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10); // rusak | hilang
            $table->unsignedInteger('qty');
            $table->text('description')->nullable();
            $table->unsignedInteger('charge_amount');
            $table->boolean('removed_from_stock')->default(false);
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('damage_reports');
        Schema::dropIfExists('cancellation_requests');
        Schema::dropIfExists('booking_lines');
        Schema::dropIfExists('bookings');
    }
};
