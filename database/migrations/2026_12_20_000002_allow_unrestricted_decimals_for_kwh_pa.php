<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perluas presisi stand_meter hingga 12 desimal (DECIMAL 30,12) agar pembacaan aktual bebas angka di belakang koma.
     */
    public function up(): void
    {
        Schema::table('public_area_meter_readings', function (Blueprint $table) {
            $table->decimal('stand_meter', 30, 12)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('public_area_meter_readings', function (Blueprint $table) {
            $table->decimal('stand_meter', 18, 7)->change();
        });
    }
};
