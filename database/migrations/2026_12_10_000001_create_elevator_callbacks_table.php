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
        if (! Schema::hasTable('elevator_callbacks')) {
            Schema::create('elevator_callbacks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

                // Sub-grup Merk Lift & Klasifikasi Kejadian (Persis Template Excel)
                $table->string('brand', 30)->index(); // schindler | hyundai
                $table->string('category', 40)->default('BREAKDOWNS')->index(); // BREAKDOWNS | INCONVENIENCES | ENTRAPMENTS | Internal Problem

                // Kolom B - M sesuai Excel Corrective Maintenance Log
                $table->string('no_ticket', 100)->nullable()->index();
                $table->date('date_of_breakdown')->index();
                $table->string('elevator_unit', 120)->index();
                $table->text('description_of_malfunction');
                $table->string('indicator_at_panel', 255)->nullable();
                $table->string('error_code', 150)->nullable();
                $table->string('time_out_of_service', 20)->nullable();
                $table->string('time_of_return_to_service', 20)->nullable();
                $table->date('date_of_repair_completion')->nullable();
                $table->text('type_of_corrective_action')->nullable();
                $table->string('pic_kpr', 150)->nullable();
                $table->string('pic_bsl', 150)->nullable();

                // Kolom N - P (Picture 1, Picture 2, Picture 3)
                $table->string('picture_1')->nullable();
                $table->string('picture_2')->nullable();
                $table->string('picture_3')->nullable();

                // Metadata Kop & Audit Input Terlewat
                $table->string('division', 120)->default('Menara BCA');
                $table->string('dept', 80)->default('E&M');
                $table->boolean('is_manual_backdate')->default(false);

                $table->timestamps();

                $table->index(['brand', 'date_of_breakdown']);
                $table->index(['brand', 'category']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('elevator_callbacks');
    }
};
