<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenant_energy_readings', function (Blueprint $table) {
            $table->decimal('stand_awal', 16, 4)->default(0.0000)->change();
            $table->decimal('stand_akhir', 16, 4)->change();
            $table->decimal('pemakaian', 16, 4)->change();
        });

        Schema::table('tenant_water_readings', function (Blueprint $table) {
            $table->decimal('stand_awal', 16, 4)->default(0.0000)->change();
            $table->decimal('stand_akhir', 16, 4)->change();
            $table->decimal('pemakaian', 16, 4)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenant_energy_readings', function (Blueprint $table) {
            $table->decimal('stand_awal', 14, 2)->default(0.00)->change();
            $table->decimal('stand_akhir', 14, 2)->change();
            $table->decimal('pemakaian', 14, 2)->change();
        });

        Schema::table('tenant_water_readings', function (Blueprint $table) {
            $table->decimal('stand_awal', 14, 3)->default(0.000)->change();
            $table->decimal('stand_akhir', 14, 3)->change();
            $table->decimal('pemakaian', 14, 3)->change();
        });
    }
};
