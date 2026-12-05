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
        if (Schema::hasTable('equipments') && ! Schema::hasColumn('equipments', 'klasifikasi_equipment')) {
            Schema::table('equipments', function (Blueprint $table) {
                $table->string('klasifikasi_equipment', 120)->nullable()->after('kategori')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('equipments') && Schema::hasColumn('equipments', 'klasifikasi_equipment')) {
            Schema::table('equipments', function (Blueprint $table) {
                $table->dropIndex(['klasifikasi_equipment']);
                $table->dropColumn('klasifikasi_equipment');
            });
        }
    }
};
