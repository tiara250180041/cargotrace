<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            // AIR (plane) | SEA (ship) | LAND (truck / motorbike). Existing shipments default to SEA.
            $table->string('transport_mode', 10)->default('SEA')->after('carrier_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex(['transport_mode']);
            $table->dropColumn('transport_mode');
        });
    }
};
