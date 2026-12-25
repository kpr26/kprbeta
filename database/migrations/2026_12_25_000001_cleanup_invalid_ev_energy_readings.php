<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bersihkan record tenant_energy_readings bertipe 'ev' yang nyasar pada tenant
     * yang tidak memiliki fasilitas EV Charger (has_ev_charger = false),
     * akibat bug carry-over modal quick-input / and_next.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tenant_energy_readings') || ! Schema::hasTable('tenants')) {
            return;
        }

        $nonEvTenantIds = DB::table('tenants')
            ->where('has_ev_charger', false)
            ->pluck('id')
            ->all();

        if (! empty($nonEvTenantIds)) {
            DB::table('tenant_energy_readings')
                ->where('meter_type', 'ev')
                ->whereIn('tenant_id', $nonEvTenantIds)
                ->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pembersihan data korup tidak perlu dikembalikan
    }
};
