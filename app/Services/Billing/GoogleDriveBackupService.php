<?php

namespace App\Services\Billing;

use App\Models\Tenant;
use App\Models\TenantEnergyReading;
use App\Models\TenantWaterReading;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Layanan unduh arsip ZIP bukti meteran & lembar PDF per unit untuk arsip / upload manual ke Google Drive.
 * Seluruh ZIP di-stream langsung ke browser tanpa menyimpan file ZIP atau cache thumbnail di storage server.
 */
class GoogleDriveBackupService
{
    public function __construct(protected TenantMeterPdfService $pdfService)
    {
    }

    /**
     * Bersihkan sisa berkas temporary backup lama (jika pernah tertinggal) di storage/app/temp.
     */
    public function purgeResidualTempStorage(): void
    {
        $tempDir = storage_path('app/temp');
        if (is_dir($tempDir)) {
            File::cleanDirectory($tempDir);
        }
    }

    /**
     * Stream paket ZIP (PDF bukti + foto meteran teroptimasi + CSV manifest + README)
     * langsung ke output stream HTTP tanpa meninggalkan berkas cadangan di storage server.
     *
     * @param callable(string):void|null $writer
     */
    public function streamBackupZip(int $year, int $month, ?string $lantai = null, ?callable $writer = null): void
    {
        @ini_set('memory_limit', '256M');
        @set_time_limit(300);

        // Pastikan tidak ada sisa file sementara menumpuk di storage/app/temp
        $this->purgeResidualTempStorage();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$month] ?? (string) $month;

        $tenantQuery = Tenant::where('is_active', true);
        if (! empty($lantai) && $lantai !== 'all') {
            $tenantQuery->where('lantai', $lantai);
        }
        $tenants = $tenantQuery->orderByRaw('CAST(lantai AS UNSIGNED), lantai, nomor_unit')->get();

        $energyReadings = TenantEnergyReading::with('user')
            ->where('periode_tahun', $year)
            ->where('periode_bulan', $month)
            ->get()
            ->groupBy('tenant_id');

        $waterReadings = TenantWaterReading::with('user')
            ->where('periode_tahun', $year)
            ->where('periode_bulan', $month)
            ->get()
            ->keyBy('tenant_id');

        $zip = new StreamingZipWriter($writer);
        $rootFolderName = "Periode {$namaBulan} {$year}";

        $manifestRows = [[
            'No',
            'Lantai',
            'Nomor Unit',
            'Nama Tenant',
            'No Seri Meter Listrik',
            'Stand Akhir Listrik (kWh)',
            'Pemakaian Listrik (kWh)',
            'No Seri Meter Air',
            'Stand Akhir Air (m3)',
            'Pemakaian Air (m3)',
            'Petugas Pencatat',
            'Tanggal Catat',
            'File Dokumen PDF Bukti',
            'Ada Foto Listrik',
            'Ada Foto Air',
        ]];

        $no = 1;

        foreach ($tenants as $t) {
            $tEnergies = $energyReadings->get($t->id, collect());
            $regE = $tEnergies->firstWhere('meter_type', 'regular') ?? $tEnergies->where('meter_type', '!=', 'ev')->first() ?? $tEnergies->first();
            $evE  = $t->has_ev_charger
                ? ($tEnergies->firstWhere('meter_type', 'ev') ?? $tEnergies->firstWhere('meter_type', 'ev_charger'))
                : null;
            $w = $waterReadings->get($t->id);

            $unitCode       = trim(($t->lantai ? "{$t->lantai}-" : '') . $t->nomor_unit, '-');
            $unitFolderName = "Unit {$unitCode}";
            $safeUnitFile   = preg_replace('/[^A-Za-z0-9_\-]/', '_', $unitCode);
            $unitFolderPath = "{$rootFolderName}/{$unitFolderName}";

            $pdfFileName = "Bukti_Meteran_Unit_{$safeUnitFile}_{$namaBulan}_{$year}.pdf";

            // 1. Stream PDF Bukti Fisik langsung dari memori (tanpa menyimpan ke disk)
            try {
                $unitPdfData = $this->pdfService->generateUnitPdf($t, $year, $month, $regE, $evE, $w);
                if (! empty($unitPdfData)) {
                    $zip->addFromString("{$unitFolderPath}/{$pdfFileName}", $unitPdfData, true);
                    unset($unitPdfData);
                }
            } catch (\Throwable $e) {
            }

            $hasPhotoListrik = 'Tidak';
            $hasPhotoAir     = 'Tidak';

            // 2. Stream Foto Meteran Listrik Reguler (dioptimasi di RAM bila resolusi foto kamera besar)
            if ($regE && $regE->foto_meter) {
                $phys = $this->resolveFilePath($regE->foto_meter);
                if ($phys && $this->streamOptimizedPhoto($zip, "{$unitFolderPath}/Foto_Listrik_Unit_{$safeUnitFile}", $phys)) {
                    $hasPhotoListrik = 'Ya';
                }
            }

            // 3. Stream Foto Meteran EV Charger jika unit memiliki fasilitas EV
            if ($t->has_ev_charger && $evE && $evE->foto_meter) {
                $phys = $this->resolveFilePath($evE->foto_meter);
                if ($phys) {
                    $this->streamOptimizedPhoto($zip, "{$unitFolderPath}/Foto_EV_Unit_{$safeUnitFile}", $phys);
                }
            }

            // 4. Stream Foto Water Meter (Air)
            if ($w && $w->foto_meter) {
                $phys = $this->resolveFilePath($w->foto_meter);
                if ($phys && $this->streamOptimizedPhoto($zip, "{$unitFolderPath}/Foto_Water_Meter_Unit_{$safeUnitFile}", $phys)) {
                    $hasPhotoAir = 'Ya';
                }
            }

            $petugas = $regE?->user?->name ?? $evE?->user?->name ?? $w?->user?->name ?? 'Teknisi Engineering';
            $tgl     = $regE?->tanggal_catat?->format('d/m/Y') ?? $w?->tanggal_catat?->format('d/m/Y') ?? '-';

            $manifestRows[] = [
                $no++,
                $t->lantai,
                $t->nomor_unit,
                $t->nama_tenant,
                $t->nomor_meter_listrik ?: '-',
                $regE ? number_format($regE->stand_akhir, 2, ',', '.') : '-',
                $regE ? number_format($regE->pemakaian, 2, ',', '.') : '-',
                $t->nomor_meter_air ?: '-',
                $w ? number_format($w->stand_akhir, 3, ',', '.') : '-',
                $w ? number_format($w->pemakaian, 3, ',', '.') : '-',
                $petugas,
                $tgl,
                "{$unitFolderName}/{$pdfFileName}",
                $hasPhotoListrik,
                $hasPhotoAir,
            ];
        }

        // 5. Tambahkan Rekap CSV Manifest
        $csvBuffer = fopen('php://temp', 'r+');
        foreach ($manifestRows as $row) {
            fputcsv($csvBuffer, $row);
        }
        rewind($csvBuffer);
        $manifestContent = stream_get_contents($csvBuffer) ?: '';
        fclose($csvBuffer);

        $zip->addFromString("{$rootFolderName}/MANIFEST_REKAP_{$namaBulan}_{$year}.csv", $manifestContent, true);

        // 6. Tambahkan Petunjuk Arsip
        $readme = "ARSIP UNDUHAN METERAN LISTRIK & AIR TENANT (SIAP UPLOAD MANUAL KE GOOGLE DRIVE)\r\n"
            . "Periode       : {$namaBulan} {$year}\r\n"
            . "Total Unit    : " . count($tenants) . " Unit\r\n"
            . "=========================================================================\r\n"
            . "STRUKTUR FILE DALAM FOLDER:\r\n"
            . "- Folder '{$rootFolderName}' tersusun rapi per unit dalam subfolder tersendiri.\r\n"
            . "- Ekstrak arsip ini di komputer/HP Anda lalu unggah langsung ke Google Drive.\r\n"
            . "- Setiap subfolder unit berisi:\r\n"
            . "  1. Form bukti resmi 'Bukti_Meteran_Unit_[Unit]_[Bulan]_[Tahun].pdf'.\r\n"
            . "  2. Foto fisik meteran listrik (Foto_Listrik_Unit_[Unit].jpg)\r\n"
            . "  3. Foto fisik water meter air (Foto_Water_Meter_Unit_[Unit].jpg)\r\n"
            . "  4. Foto fisik meteran EV Charger (jika unit memiliki fasilitas EV).\r\n"
            . "=========================================================================\r\n";
        $zip->addFromString("{$rootFolderName}/README_BACKUP.txt", $readme, true);

        $zip->finish();
    }

    /**
     * Stream foto ke dalam arsip ZIP secara hemat ukuran dan memori tanpa menulis ke disk.
     * Foto beresolusi besar (>1600px atau >450 KB) diperkecil proporsional ke HD 1600px JPEG
     * di memori agar arsip tetap cepat diunduh dan ringan saat diunggah manual ke Google Drive.
     */
    protected function streamOptimizedPhoto(StreamingZipWriter $zip, string $archiveBasePath, string $physPath): bool
    {
        if (! is_file($physPath) || ! is_readable($physPath)) {
            return false;
        }

        $origSize = @filesize($physPath) ?: 0;
        $origExt  = strtolower(pathinfo($physPath, PATHINFO_EXTENSION)) ?: 'jpg';

        if (! extension_loaded('gd') || $origSize <= 450 * 1024) {
            return $zip->addFromFile("{$archiveBasePath}.{$origExt}", $physPath, false);
        }

        $imgInfo = @getimagesize($physPath);
        if (! $imgInfo) {
            return $zip->addFromFile("{$archiveBasePath}.{$origExt}", $physPath, false);
        }

        [$origW, $origH, $type] = $imgInfo;
        if ($origW <= 1600 && $origH <= 1600 && $origSize <= 650 * 1024) {
            return $zip->addFromFile("{$archiveBasePath}.{$origExt}", $physPath, false);
        }

        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($physPath),
            IMAGETYPE_PNG  => @imagecreatefrompng($physPath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($physPath) : null,
            default        => null,
        };

        if (! $src) {
            return $zip->addFromFile("{$archiveBasePath}.{$origExt}", $physPath, false);
        }

        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            try {
                $exif = @exif_read_data($physPath);
                if (! empty($exif['Orientation'])) {
                    $rotAngle = match ((int) $exif['Orientation']) {
                        3 => 180,
                        6 => -90,
                        8 => 90,
                        default => 0,
                    };
                    if ($rotAngle !== 0) {
                        $rotated = @imagerotate($src, $rotAngle, 0);
                        if ($rotated) {
                            imagedestroy($src);
                            $src = $rotated;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $curW   = imagesx($src);
        $curH   = imagesy($src);
        $maxDim = 1600;
        $scale  = min($maxDim / max(1, $curW), $maxDim / max(1, $curH), 1.0);
        $newW   = max(1, (int) round($curW * $scale));
        $newH   = max(1, (int) round($curH * $scale));

        $dst   = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $curW, $curH);

        ob_start();
        imagejpeg($dst, null, 82);
        $jpegBytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        if (! is_string($jpegBytes) || $jpegBytes === '') {
            return $zip->addFromFile("{$archiveBasePath}.{$origExt}", $physPath, false);
        }

        $zip->addFromString("{$archiveBasePath}.jpg", $jpegBytes, false, @filemtime($physPath) ?: time());
        unset($jpegBytes);

        return true;
    }

    /**
     * Dapatkan path fisik berkas foto (anti-gagal untuk semua format path)
     */
    public function resolveFilePath(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $clean = ltrim(trim($path), '/\\');

        if (Storage::disk('public')->exists($clean)) {
            return Storage::disk('public')->path($clean);
        }

        if (str_starts_with($clean, 'storage/')) {
            $sub = substr($clean, 8);
            if (Storage::disk('public')->exists($sub)) {
                return Storage::disk('public')->path($sub);
            }
        }

        if (str_starts_with($clean, 'public/')) {
            $sub = substr($clean, 7);
            if (Storage::disk('public')->exists($sub)) {
                return Storage::disk('public')->path($sub);
            }
        }

        $pub = public_path('storage/' . $clean);
        if (file_exists($pub)) {
            return $pub;
        }

        $stg = storage_path('app/public/' . $clean);
        if (file_exists($stg)) {
            return $stg;
        }

        if (file_exists($clean)) {
            return $clean;
        }

        return null;
    }
}
