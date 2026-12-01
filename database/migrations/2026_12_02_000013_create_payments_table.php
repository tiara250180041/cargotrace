<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi pembayaran (SIMULASI). Nomor kartu penuh dan CVV TIDAK PERNAH disimpan:
 * hanya merek, 4 digit terakhir, nama pemegang, dan masa berlaku.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 30)->unique();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20)->index();      // CARD | BANK_TRANSFER | QRIS
            $table->decimal('amount', 16, 2);
            $table->string('status', 10)->default('PENDING')->index(); // SUCCESS | PENDING | FAILED
            $table->string('card_brand', 20)->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->string('card_holder', 100)->nullable();
            $table->string('card_expiry', 5)->nullable();
            $table->string('bank_name', 30)->nullable();
            $table->string('va_number', 30)->nullable();
            $table->string('qris_ref', 40)->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
