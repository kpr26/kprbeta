<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:fix-admin-verifications', function () {
    $this->info('Memulai verifikasi otomatis untuk data input admin dan backdate...');

    $tables = [
        'meter_readings',
        'public_area_meter_readings',
        'public_area_lvsb_readings',
        'public_area_mvsb_readings',
    ];

    $defaultAdminId = Illuminate\Support\Facades\DB::table('users')
        ->whereIn('role', ['admin', 'superadmin'])
        ->value('id') ?? 1;

    $totalUpdated = 0;

    foreach ($tables as $table) {
        $nonTeknisi = Illuminate\Support\Facades\DB::statement("
            UPDATE {$table} t
            LEFT JOIN users u ON t.user_id = u.id
            SET 
                t.verified_at = COALESCE(t.created_at, NOW()),
                t.verified_by = COALESCE(t.user_id, {$defaultAdminId})
            WHERE t.verified_at IS NULL
              AND (u.role IS NULL OR u.role != 'teknisi')
        ");

        $backdate = Illuminate\Support\Facades\DB::statement("
            UPDATE {$table}
            SET 
                verified_at = COALESCE(created_at, NOW()),
                verified_by = COALESCE(user_id, {$defaultAdminId})
            WHERE verified_at IS NULL
              AND tanggal < DATE(created_at)
        ");

        $this->line("Tabel {$table}: Selesai diperbarui.");
    }

    $this->info('Verifikasi otomatis berhasil diselesaikan.');
})->purpose('Otomatisasi verifikasi untuk pencatatan logsheet yang diinput admin atau backdate');

// ── Heartbeat Pemantauan Cron Job Server ──
Illuminate\Support\Facades\Schedule::call(function () {
    Illuminate\Support\Facades\Cache::forever('last_scheduler_run_at', now('Asia/Jakarta')->toDateTimeString());
})->everyMinute()->name('scheduler-heartbeat');

// ── Jadwal Otomatisasi Notifikasi WhatsApp (Sistem Catch-Up Andal & Eksekusi In-Process) ──
Illuminate\Support\Facades\Schedule::call(function () {
    Illuminate\Support\Facades\Log::info('[Scheduler] Memulai eksekusi in-process whatsapp:send-daily-summary');
    try {
        Illuminate\Support\Facades\Artisan::call('whatsapp:send-daily-summary');
        $output = Illuminate\Support\Facades\Artisan::output();
        Illuminate\Support\Facades\Log::info('[Scheduler] Selesai eksekusi in-process whatsapp:send-daily-summary: ' . trim($output));
    } catch (\Throwable $e) {
        Illuminate\Support\Facades\Log::error('[Scheduler] Error eksekusi in-process whatsapp:send-daily-summary: ' . $e->getMessage());
    }
})
    ->everyMinute()
    ->name('whatsapp-daily-summary')
    ->withoutOverlapping(15)
    ->when(function () {
        try {
            if (! Illuminate\Support\Facades\Schema::hasTable('whatsapp_notification_settings')) {
                return false;
            }

            $setting = \App\Models\WhatsappSetting::getSetting();

            // 1. Jika dinonaktifkan oleh Super Admin
            if (! $setting->is_active) {
                return false;
            }

            // 2. Jika hari ini sudah berhasil dikirim ATAU sedang/pernah diproses secara otomatis
            if ($setting->hasAttemptedOrSentToday()) {
                return false;
            }

            $now = now('Asia/Jakarta');
            $todayStr = $now->toDateString();
            $targetTimeStr = trim($setting->scheduled_time ?: '18:00');

            // 3. Waktu target kirim hari ini
            try {
                $targetCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$todayStr} {$targetTimeStr}", 'Asia/Jakarta');
            } catch (\Throwable $e) {
                $targetCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$todayStr} 18:00", 'Asia/Jakarta');
            }

            // 4. Jendela Jadwal & Toleransi Jitter Cron (15 Menit):
            // Hanya picu pengiriman jika waktu saat ini berada dalam rentang [Jam Jadwal .. Jam Jadwal + 15 menit].
            // Contoh jadwal 13:30 WIB -> aktif hanya pada 13:30 s/d 13:45 WIB (tetap terkirim walau cron hostinger telat beberapa menit),
            // dan tidak akan pernah mengirim nyasar di luar jam tersebut (misal malam hari saat deploy/update).
            $windowEndCarbon = $targetCarbon->copy()->addMinutes(15);

            return $now->betweenIncluded($targetCarbon, $windowEndCarbon);
        } catch (\Throwable $e) {
            Illuminate\Support\Facades\Log::error('[Scheduler Condition] Error mengecek jadwal WhatsApp: ' . $e->getMessage());
            return false;
        }
    })
    ->description("Kirim executive summary harian ke WhatsApp via Fonnte dengan mekanisme Catch-Up otomatis in-process");




