<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_area_trafo_readings', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();

            // ── TRAFO A ──
            $table->decimal('trafo_a_suhu_ch1', 5, 2)->nullable();
            $table->decimal('trafo_a_suhu_ch2', 5, 2)->nullable();
            $table->decimal('trafo_a_suhu_ch3', 5, 2)->nullable();
            $table->string('trafo_a_status', 20)->default('Aktif'); // Aktif / Non aktif
            $table->string('trafo_a_noise', 20)->default('Normal'); // Normal / Abnormal
            $table->string('trafo_a_vrt_status', 20)->default('Normal'); // Normal / Abnormal
            $table->string('trafo_a_vrt_mode', 20)->default('Auto'); // Auto / Manual
            $table->string('trafo_a_foto_tcu')->nullable(); // Foto TCU (Temperatur Control Unit) Trafo A
            $table->text('trafo_a_others')->nullable(); // Kondisi lampu / kebersihan area sekitar

            // ── TRAFO B ──
            $table->decimal('trafo_b_suhu_ch1', 5, 2)->nullable();
            $table->decimal('trafo_b_suhu_ch2', 5, 2)->nullable();
            $table->decimal('trafo_b_suhu_ch3', 5, 2)->nullable();
            $table->string('trafo_b_status', 20)->default('Aktif'); // Aktif / Non aktif
            $table->string('trafo_b_noise', 20)->default('Normal'); // Normal / Abnormal
            $table->string('trafo_b_vrt_status', 20)->default('Normal'); // Normal / Abnormal
            $table->string('trafo_b_vrt_mode', 20)->default('Auto'); // Auto / Manual
            $table->string('trafo_b_foto_tcu')->nullable(); // Foto TCU (Temperatur Control Unit) Trafo B
            $table->text('trafo_b_others')->nullable(); // Kondisi lampu / kebersihan area sekitar

            // ── SYSTEM PENDINGIN RUANGAN (AC) ──
            $table->string('ac_status', 20)->default('On'); // On / Off
            $table->string('ac_mode', 20)->default('Cool'); // Auto / Cool / Dry / Fan
            $table->unsignedTinyInteger('ac_unit_beroperasi')->default(2); // 1, 2, 3, 4 Unit
            $table->decimal('ac_set_point_suhu', 5, 2)->nullable(); // Set point temperature AC (°C)
            $table->decimal('ac_suhu_ruangan', 5, 2)->nullable(); // Suhu Ruangan (°C)
            $table->string('ac_foto_remote')->nullable(); // Foto Remote AC
            $table->text('ac_others')->nullable(); // Kondisi lampu / kebersihan area sekitar

            // ── Catatan & Verifikasi ──
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_area_trafo_readings');
    }
};
