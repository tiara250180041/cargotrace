<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 40)->unique();
            $table->string('reference_number', 50)->nullable()->unique();

            // restrictOnDelete: a carrier/location/customer with shipments cannot be removed.
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->restrictOnDelete();
            $table->foreignId('origin_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('cargo_type', 30);
            $table->decimal('weight_kg', 12, 2);
            $table->decimal('volume_cbm', 10, 2)->nullable();

            $table->dateTime('expected_departure_at');
            $table->dateTime('expected_arrival_at');
            $table->dateTime('estimated_arrival_at')->nullable(); // current ETA
            $table->dateTime('actual_arrival_at')->nullable();

            $table->string('current_status', 20)->default('CREATED');

            // Denormalised delay result (recalculated by EtaService) so it can be filtered/sorted in SQL.
            $table->boolean('is_delayed')->default(false);
            $table->unsignedInteger('delay_minutes')->default(0);
            $table->string('delay_severity', 10)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('current_status');
            $table->index('is_delayed');
            $table->index('expected_departure_at');
            $table->index('expected_arrival_at');
            $table->index(['customer_id', 'current_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
