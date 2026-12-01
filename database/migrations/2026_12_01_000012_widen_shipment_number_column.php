<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor pengiriman kini berformat pendek "CT-000407" (maks. 15 karakter).
 * Kolom dilebarkan ke VARCHAR(50) agar tidak pernah lagi "Data too long".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('shipment_number', 50)->change();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('shipment_number', 40)->change();
        });
    }
};
