<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perluas presisi stand_meter agar mendukung pembacaan GWh/MWh hingga 7 angka di belakang koma.
     */
    public function up(): void
    {
        Schema::table('public_area_meter_readings', function (Blueprint $table) {
            $table->decimal('stand_meter', 18, 7)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('public_area_meter_readings', function (Blueprint $table) {
            $table->decimal('stand_meter', 14, 2)->change();
        });
    }
};
