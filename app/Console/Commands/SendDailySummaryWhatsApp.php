<?php

namespace App\Console\Commands;

use App\Models\WhatsappSetting;
use App\Services\ExecutiveSummaryService;
use App\Services\FonnteService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDailySummaryWhatsApp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:send-daily-summary
                            {--date= : Tanggal evaluasi logsheet (format YYYY-MM-DD, default hari ini)}
                            {--target= : Override nomor WhatsApp atau ID grup tujuan}
                            {--dry-run : Tampilkan pesan di console tanpa mengirim ke Fonnte}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim otomatis executive summary dan reminder logsheet ke WhatsApp Grup via Fonnte';

    /**
     * Execute the console command.
     */
    public function handle(ExecutiveSummaryService $summaryService, FonnteService $fonnteService): int
    {
        $dateInput = $this->option('date');
        $date = $dateInput ? Carbon::parse($dateInput)->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');

        $setting = WhatsappSetting::getSetting();
        $isDryRun = (bool) $this->option('dry-run');

        // Jika dipicu secara terjadwal otomatis namun status non-aktif
        if (! $isDryRun && ! $this->option('target') && ! $setting->is_active) {
            $this->warn('Pengiriman notifikasi otomatis harian sedang DINONAKTIFKAN dalam pengaturan sistem.');
            return self::SUCCESS;
        }

        // Tentukan target tujuan
        if ($this->option('target')) {
            $targets = [$this->option('target')];
        } else {
            $targets = $setting->getAllActiveTargets();
            if (empty($targets)) {
                // Ekstra fallback jika getAllActiveTargets masih kosong
                foreach ($setting->getActiveGroups() as $group) {
                    $targets[] = $group['id'];
                }
                foreach ($setting->getActivePhoneNumbers() as $item) {
                    $num = preg_replace('/[^0-9@.a-zA-Z_-]/', '', $item['number']);
                    if (! empty($num) && ! in_array($num, $targets, true)) {
                        $targets[] = $num;
                    }
                }
            }
            if (empty($targets) && $fonnteService->getDefaultTarget()) {
                $targets = [$fonnteService->getDefaultTarget()];
            }
        }

        $this->info("Menyiapkan ringkasan logsheet untuk tanggal: {$date->format('Y-m-d')}...");

        // Format pesan WhatsApp
        $message = $summaryService->formatWhatsAppMessage($date);

        if ($isDryRun) {
            $this->warn("\n[MODE DRY-RUN AKTIF] Pesan TIDAK dikirimkan ke Fonnte API.");
            $this->line("Target Pengiriman: " . (! empty($targets) ? implode(', ', $targets) : '(Belum dikonfigurasi)'));
            $this->line("━━━━━━━━━━━━━━━━ ISI PESAN WHATSAPP ━━━━━━━━━━━━━━━━");
            $this->line($message);
            $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n");
            $this->info("Pemeriksaan pesan selesai. Tidak ada panggilan API keluar.");
            return self::SUCCESS;
        }

        // Cek ketersediaan token (dari database atau .env)
        $activeToken = $setting->getFonnteToken() ?: $fonnteService->getToken();
        if (empty($activeToken)) {
            $this->error("ERROR: Token Fonnte belum dikonfigurasi di pengaturan aplikasi atau .env!");
            $this->warn("Silakan atur token di menu Pengaturan WhatsApp atau variabel FONNTE_TOKEN di .env.");
            return self::FAILURE;
        }

        // Cek target grup / nomor
        if (empty($targets)) {
            $this->error("ERROR: Tidak ada target nomor atau grup WhatsApp yang ditentukan!");
            \Illuminate\Support\Facades\Log::warning('[SendDailySummaryWhatsApp] Eksekusi dibatalkan: Tidak ada target aktif yang ditentukan.');
            return self::FAILURE;
        }

        // Pengaman Ganda Anti-Duplikasi (Atomic DB Lock):
        // Mencegah pengiriman 2x jika ada dua proses cron/web-cron berjalan bersamaan pada detik yang sama.
        $isScheduledRun = ! $this->option('target') && ! $this->option('date');
        if ($isScheduledRun) {
            $acquired = \Illuminate\Support\Facades\DB::transaction(function () use ($setting) {
                $locked = WhatsappSetting::where('id', $setting->id)->lockForUpdate()->first();
                if (! $locked) {
                    return false;
                }

                if ($locked->isSentToday()) {
                    return false;
                }

                $today = now('Asia/Jakarta')->toDateString();
                $dateStr = $locked->last_sent_date
                    ? (is_string($locked->last_sent_date) ? substr($locked->last_sent_date, 0, 10) : $locked->last_sent_date->format('Y-m-d'))
                    : null;

                if ($dateStr === $today && $locked->last_sent_status === 'PROCESSING' && $locked->last_sent_at && $locked->last_sent_at->gt(now('Asia/Jakarta')->subMinutes(2))) {
                    return false;
                }

                $locked->update([
                    'last_sent_date'   => $today,
                    'last_sent_at'     => now('Asia/Jakarta'),
                    'last_sent_status' => 'PROCESSING',
                ]);

                return true;
            });

            if (! $acquired) {
                $this->info('Pengiriman otomatis hari ini sudah selesai atau sedang diproses oleh worker lain. Melewati eksekusi.');
                return self::SUCCESS;
            }
        }

        \Illuminate\Support\Facades\Log::info("[SendDailySummaryWhatsApp] Memulai pengiriman ringkasan harian (" . count($targets) . " target): " . implode(', ', $targets));

        $allSuccess = true;
        $successCount = 0;
        $failCount = 0;

        foreach ($targets as $target) {
            $this->info("Mengirimkan notifikasi ke: {$target} via Fonnte...");
            $result = $fonnteService->sendMessage($target, $message);

            if ($result['success']) {
                $successCount++;
                $this->info("✔ Berhasil dikirim ke {$target}!");
            } else {
                $failCount++;
                $allSuccess = false;
                $this->error("✖ Gagal dikirim ke {$target}: " . ($result['message'] ?? 'Terjadi kesalahan Fonnte.'));
            }
        }

        \Illuminate\Support\Facades\Log::info("[SendDailySummaryWhatsApp] Selesai mengirim. Sukses: {$successCount}, Gagal: {$failCount}");

        // Rekam riwayat pengiriman harian agar sistem catch-up tidak mengirim ulang
        if (! $this->option('target') && ! $this->option('date')) {
            $status = $allSuccess ? 'SUCCESS' : ($successCount > 0 ? 'PARTIAL_SUCCESS' : 'FAILED');
            $setting->markAsSentToday($status);
        }

        return $allSuccess ? self::SUCCESS : self::FAILURE;
    }
}
