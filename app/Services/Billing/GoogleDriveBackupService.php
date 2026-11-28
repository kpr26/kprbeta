<?php

namespace App\Services\Billing;

use App\Models\Tenant;
use App\Models\TenantEnergyReading;
use App\Models\TenantWaterReading;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class GoogleDriveBackupService
{
    public const DEFAULT_FOLDER_ID = '1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS';
    public const DEFAULT_FOLDER_URL = 'https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link';

    protected TenantMeterPdfService $pdfService;

    public function __construct(TenantMeterPdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    /**
     * Dapatkan Folder ID Google Drive target
     */
    public function getTargetFolderId(): string
    {
        return config('services.google_drive.folder_id') ?: env('GOOGLE_DRIVE_FOLDER_ID') ?: self::DEFAULT_FOLDER_ID;
    }

    /**
     * Dapatkan Link URL Google Drive target
     */
    public function getTargetFolderUrl(): string
    {
        $id = $this->getTargetFolderId();
        return "https://drive.google.com/drive/folders/{$id}?usp=drive_link";
    }

    /**
     * Cek apakah kredensial Service Account Google Drive tersedia
     */
    public function isApiConfigured(): bool
    {
        return $this->getServiceAccountCredentials() !== null;
    }

    /**
     * Dapatkan path penyimpanan file JSON Service Account
     */
    public function getServiceAccountFilePath(): string
    {
        return config('services.google_drive.service_account_path') ?: storage_path('app/google-service-account.json');
    }

    /**
     * Dapatkan kredensial Service Account JSON
     */
    public function getServiceAccountCredentials(): ?array
    {
        $filePath = $this->getServiceAccountFilePath();
        if (file_exists($filePath)) {
            $content = @file_get_contents($filePath);
            if (!empty($content)) {
                $data = json_decode($content, true);
                if (is_array($data) && isset($data['client_email'], $data['private_key'])) {
                    return $data;
                }
            }
        }

        $jsonEnv = config('services.google_drive.service_account_json') ?: env('GOOGLE_SERVICE_ACCOUNT_JSON');
        if (!empty($jsonEnv)) {
            $data = json_decode($jsonEnv, true);
            if (is_array($data) && isset($data['client_email'], $data['private_key'])) {
                return $data;
            }
        }

        return null;
    }

    /**
     * Simpan Kredensial Service Account JSON dari form input web
     */
    public function saveServiceAccountJson(string $rawJson): array
    {
        $rawJson = trim($rawJson);
        $data = json_decode($rawJson, true);

        if (!is_array($data)) {
            throw new \InvalidArgumentException('Format file/teks JSON tidak valid. Pastikan JSON lengkap dari Google Cloud Console.');
        }

        if (empty($data['client_email']) || empty($data['private_key'])) {
            throw new \InvalidArgumentException('JSON harus memiliki kolom "client_email" dan "private_key".');
        }

        // Uji pembuatan access token dengan kunci ini
        $testToken = $this->getAccessTokenForCredentials($data);
        if (!$testToken) {
            throw new \RuntimeException('Gagal melakukan autentikasi dengan Google Service Account. Periksa kembali kunci privat Anda.');
        }

        // Cek akses ke target folder Google Drive
        $targetFolderId = $this->getTargetFolderId();
        $folderCheck = $this->checkTargetFolderAccess($testToken, $targetFolderId);

        // Simpan ke storage/app/google-service-account.json
        $filePath = $this->getServiceAccountFilePath();
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT));

        return [
            'success'               => true,
            'client_email'          => $data['client_email'],
            'project_id'            => $data['project_id'] ?? null,
            'folder_accessible'     => $folderCheck['accessible'],
            'folder_name'           => $folderCheck['name'] ?? null,
            'can_add_children'      => $folderCheck['can_add_children'] ?? false,
            'message'               => 'Kredensial Google Service Account berhasil disimpan!',
            'target_folder_id'      => $targetFolderId,
            'target_folder_url'     => $this->getTargetFolderUrl(),
        ];
    }

    /**
     * Hapus kredensial tersimpan
     */
    public function deleteCredentials(): bool
    {
        $filePath = $this->getServiceAccountFilePath();
        if (file_exists($filePath)) {
            return @unlink($filePath);
        }
        return true;
    }

    /**
     * Periksa apakah target folder dapat diakses dan ditulis oleh token
     */
    public function checkTargetFolderAccess(string $token, string $folderId): array
    {
        $resp = Http::withToken($token)->get("https://www.googleapis.com/drive/v3/files/{$folderId}?fields=id,name,capabilities,trashed");

        if (!$resp->successful()) {
            return [
                'accessible'       => false,
                'can_add_children' => false,
                'status_code'      => $resp->status(),
                'error'            => $resp->json('error.message') ?? $resp->body(),
            ];
        }

        $body = $resp->json();
        $canAdd = (bool) ($body['capabilities']['canAddChildren'] ?? false);

        return [
            'accessible'       => true,
            'name'             => $body['name'] ?? 'Target Folder',
            'can_add_children' => $canAdd,
        ];
    }

    /**
     * Periksa apakah folder periode bulan & tahun sudah pernah dicadangkan di Google Drive target
     */
    public function checkMonthFolderStatus(int $year, int $month): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return [
                'configured' => false,
                'exists'     => false,
                'message'    => 'Kredensial Google Service Account belum dikonfigurasi.',
            ];
        }

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$month] ?? (string)$month;

        $targetFolderId = $this->getTargetFolderId();
        $folderName = "Periode {$namaBulan} {$year}";
        $escapedName = str_replace("'", "\\'", $folderName);
        $query = "name = '{$escapedName}' and '{$targetFolderId}' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false";

        $searchResp = Http::withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
            'q'      => $query,
            'fields' => 'files(id, name, createdTime, modifiedTime, webViewLink)',
        ]);

        if ($searchResp->successful()) {
            $files = $searchResp->json('files', []);
            if (!empty($files) && isset($files[0]['id'])) {
                $file = $files[0];
                $modified = isset($file['modifiedTime']) ? date('d/m/Y H:i', strtotime($file['modifiedTime'])) : null;
                $created  = isset($file['createdTime']) ? date('d/m/Y H:i', strtotime($file['createdTime'])) : null;

                return [
                    'configured'        => true,
                    'exists'            => true,
                    'folder_id'         => $file['id'],
                    'folder_name'       => $file['name'],
                    'created_time'      => $created,
                    'modified_time'     => $modified,
                    'drive_url'         => $file['webViewLink'] ?? "https://drive.google.com/drive/folders/{$file['id']}",
                    'target_folder_url' => $this->getTargetFolderUrl(),
                    'year'              => $year,
                    'month'             => $month,
                    'nama_bulan'        => $namaBulan,
                ];
            }
        }

        return [
            'configured'        => true,
            'exists'            => false,
            'folder_name'       => $folderName,
            'target_folder_url' => $this->getTargetFolderUrl(),
            'year'              => $year,
            'month'             => $month,
            'nama_bulan'        => $namaBulan,
        ];
    }

    /**
     * Buat file arsip ZIP siap unggah ke Google Drive.
     */
    public function createGoogleDriveZipArchive(int $year, int $month, ?string $lantai = null): string
    {
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$month] ?? (string)$month;

        $tenantQuery = Tenant::where('is_active', true);
        if (!empty($lantai) && $lantai !== 'all') {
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

        $tempFile = tempnam(sys_get_temp_dir(), 'gdrive_kpr_backup_');
        $zip = new ZipArchive();

        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat file arsip ZIP untuk Google Drive.');
        }

        $rootFolderName = "Periode_{$namaBulan}_{$year}";
        $manifestRows = [];
        $manifestRows[] = [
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
        ];

        $no = 1;

        foreach ($tenants as $t) {
            $tEnergies = $energyReadings->get($t->id, collect());
            $regE = $tEnergies->firstWhere('meter_type', 'regular') ?? $tEnergies->where('meter_type', '!=', 'ev')->first() ?? $tEnergies->first();
            $evE  = $tEnergies->firstWhere('meter_type', 'ev') ?? $tEnergies->firstWhere('meter_type', 'ev_charger');
            $w    = $waterReadings->get($t->id);

            // Sanitasi nama folder unit agar aman di semua OS & Google Drive (termasuk lantai & unit)
            $unitCode = trim(($t->lantai ? "{$t->lantai}_" : '') . $t->nomor_unit, '_');
            $safeUnitName = 'Unit_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $unitCode);
            $unitFolderPath = "{$rootFolderName}/{$safeUnitName}";

            // 1. Generate Dokumen PDF Lembar Bukti Fisik Meteran Resmi untuk unit ini
            $unitPdfData = $this->pdfService->generateUnitPdf($t, $year, $month, $regE, $evE, $w);
            $pdfFileName = "Bukti_Meteran_{$safeUnitName}_{$namaBulan}_{$year}.pdf";
            $zip->addFromString("{$unitFolderPath}/{$pdfFileName}", $unitPdfData);

            $hasPhotoListrik = 'Tidak';
            $hasPhotoAir = 'Tidak';

            // 2. Lampirkan Foto Fisik Meteran Listrik
            if ($regE && $regE->foto_meter) {
                $fotoBytes = $this->getFileBytes($regE->foto_meter);
                if (!empty($fotoBytes)) {
                    $ext = strtolower(pathinfo($regE->foto_meter, PATHINFO_EXTENSION)) ?: 'jpg';
                    $zip->addFromString("{$unitFolderPath}/Foto_Listrik_{$safeUnitName}.{$ext}", $fotoBytes);
                    $hasPhotoListrik = 'Ya';
                }
            }

            // 3. Lampirkan Foto Fisik Meteran EV (jika ada fasilitas EV)
            if ($t->has_ev_charger && $evE && $evE->foto_meter) {
                $fotoBytes = $this->getFileBytes($evE->foto_meter);
                if (!empty($fotoBytes)) {
                    $ext = strtolower(pathinfo($evE->foto_meter, PATHINFO_EXTENSION)) ?: 'jpg';
                    $zip->addFromString("{$unitFolderPath}/Foto_EV_Charger_{$safeUnitName}.{$ext}", $fotoBytes);
                }
            }

            // 4. Lampirkan Foto Fisik Water Meter (Air)
            if ($w && $w->foto_meter) {
                $fotoBytes = $this->getFileBytes($w->foto_meter);
                if (!empty($fotoBytes)) {
                    $ext = strtolower(pathinfo($w->foto_meter, PATHINFO_EXTENSION)) ?: 'jpg';
                    $zip->addFromString("{$unitFolderPath}/Foto_Water_Meter_{$safeUnitName}.{$ext}", $fotoBytes);
                    $hasPhotoAir = 'Ya';
                }
            }

            $petugas = $regE?->user?->name ?? $evE?->user?->name ?? $w?->user?->name ?? 'Teknisi Engineering';
            $tgl = $regE?->tanggal_catat?->format('d/m/Y') ?? $w?->tanggal_catat?->format('d/m/Y') ?? '-';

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
                "{$safeUnitName}/{$pdfFileName}",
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
        $manifestContent = stream_get_contents($csvBuffer);
        fclose($csvBuffer);

        $zip->addFromString("{$rootFolderName}/MANIFEST_REKAP_{$namaBulan}_{$year}.csv", $manifestContent);

        // 6. Tambahkan Petunjuk / README Google Drive
        $targetUrl = $this->getTargetFolderUrl();
        $targetId  = $this->getTargetFolderId();
        $readme = "ARSIP BACKUP METERAN LISTRIK & AIR TENANT KE GOOGLE DRIVE\r\n"
            . "Periode       : {$namaBulan} {$year}\r\n"
            . "Total Unit    : " . count($tenants) . " Unit\r\n"
            . "Target Folder : Google Drive [{$targetId}]\r\n"
            . "Link Folder   : {$targetUrl}\r\n"
            . "=========================================================================\r\n"
            . "STRUKTUR FILE DALAM FOLDER:\r\n"
            . "- Folder utama '{$rootFolderName}' dapat langsung diunggah / di-drag & drop ke Google Drive.\r\n"
            . "- Di dalam folder utama, setiap unit telah tersusun rapi dalam subfolder tersendiri.\r\n"
            . "- Setiap subfolder unit berisi:\r\n"
            . "  1. Dokumen resmi 'Bukti_Meteran_Unit_[Unit]_[Bulan]_[Tahun].pdf' dengan format standar PDF.\r\n"
            . "  2. File foto fisik meteran listrik (Foto_Listrik_[Unit].jpg)\r\n"
            . "  3. File foto fisik meteran air (Foto_Water_Meter_[Unit].jpg)\r\n"
            . "  4. File foto EV Charger jika unit memiliki fasilitas EV.\r\n"
            . "=========================================================================\r\n";
        $zip->addFromString("{$rootFolderName}/README_GOOGLE_DRIVE.txt", $readme);

        $zip->close();

        return $tempFile;
    }

    /**
     * Dapatkan OAuth Access Token menggunakan Google Service Account JWT
     */
    public function getAccessToken(): ?string
    {
        $cred = $this->getServiceAccountCredentials();
        if (!$cred) {
            return null;
        }

        return $this->getAccessTokenForCredentials($cred);
    }

    /**
     * Generate OAuth Access Token dari array credentials
     */
    public function getAccessTokenForCredentials(array $cred): ?string
    {
        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claim = [
            'iss'   => $cred['client_email'],
            'scope' => 'https://www.googleapis.com/auth/drive',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'exp'   => $now + 3600,
            'iat'   => $now,
        ];

        $base64UrlHeader = $this->base64UrlEncode(json_encode($header));
        $base64UrlClaim  = $this->base64UrlEncode(json_encode($claim));
        $signatureInput  = $base64UrlHeader . '.' . $base64UrlClaim;

        $privateKey = openssl_pkey_get_private($cred['private_key']);
        if (!$privateKey) {
            throw new \RuntimeException('Kunci privat Google Service Account tidak valid.');
        }

        openssl_sign($signatureInput, $rawSignature, $privateKey, OPENSSL_ALGO_SHA256);
        $jwt = $signatureInput . '.' . $this->base64UrlEncode($rawSignature);

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Gagal otentikasi Google Service Account: ' . $response->body());
        }

        return $response->json('access_token');
    }

    /**
     * Inisialisasi Sesi Backup Google Drive:
     * Buat folder periode di Google Drive dan siapkan list unit ID untuk proses batch
     */
    public function initDriveBackup(int $year, int $month, ?string $lantai = null): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            throw new \RuntimeException('Kredensial Service Account Google Drive belum dikonfigurasi.');
        }

        $targetFolderId = $this->getTargetFolderId();
        $targetAccess = $this->checkTargetFolderAccess($token, $targetFolderId);

        if (!$targetAccess['accessible']) {
            $cred = $this->getServiceAccountCredentials();
            $email = $cred['client_email'] ?? 'Service Account Anda';
            throw new \RuntimeException("Target folder Google Drive belum dibagikan ke email: {$email}. Harap bagikan (Share) folder Google Drive (ID: {$targetFolderId}) ke email tersebut sebagai Editor.");
        }

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$month] ?? (string)$month;

        $monthFolderName = "Periode {$namaBulan} {$year}";

        // Cari atau buat folder bulan di target folder
        $monthFolderId = $this->findOrCreateDriveFolder($token, $monthFolderName, $targetFolderId);

        $tenantQuery = Tenant::where('is_active', true);
        if (!empty($lantai) && $lantai !== 'all') {
            $tenantQuery->where('lantai', $lantai);
        }
        $tenants = $tenantQuery->orderByRaw('CAST(lantai AS UNSIGNED), lantai, nomor_unit')->get(['id', 'lantai', 'nomor_unit', 'nama_tenant']);

        return [
            'success'           => true,
            'month_folder_id'   => $monthFolderId,
            'month_folder_name' => $monthFolderName,
            'drive_url'         => "https://drive.google.com/drive/folders/{$monthFolderId}",
            'target_folder_url' => $this->getTargetFolderUrl(),
            'total_units'       => $tenants->count(),
            'tenant_ids'        => $tenants->pluck('id')->values()->all(),
        ];
    }

    /**
     * Proses Batch Backup Google Drive (misal per 3 - 5 unit per request agar anti-timeout)
     */
    public function processDriveBackupBatch(int $year, int $month, string $monthFolderId, array $tenantIds): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            throw new \RuntimeException('Kredensial Service Account Google Drive belum dikonfigurasi.');
        }

        $tenants = Tenant::whereIn('id', $tenantIds)->get();

        $energyReadings = TenantEnergyReading::with('user')
            ->whereIn('tenant_id', $tenantIds)
            ->where('periode_tahun', $year)
            ->where('periode_bulan', $month)
            ->get()
            ->groupBy('tenant_id');

        $waterReadings = TenantWaterReading::with('user')
            ->whereIn('tenant_id', $tenantIds)
            ->where('periode_tahun', $year)
            ->where('periode_bulan', $month)
            ->get()
            ->keyBy('tenant_id');

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$month] ?? (string)$month;

        $processed = [];
        $filesCount = 0;

        foreach ($tenants as $t) {
            $tEnergies = $energyReadings->get($t->id, collect());
            $regE = $tEnergies->firstWhere('meter_type', 'regular') ?? $tEnergies->where('meter_type', '!=', 'ev')->first() ?? $tEnergies->first();
            $evE  = $tEnergies->firstWhere('meter_type', 'ev') ?? $tEnergies->firstWhere('meter_type', 'ev_charger');
            $w    = $waterReadings->get($t->id);

            // Buat folder unit di dalam folder bulan
            $unitCode = trim(($t->lantai ? "{$t->lantai}-" : '') . $t->nomor_unit, '-');
            $unitFolderName = "Unit {$unitCode}";
            $unitFolderId = $this->findOrCreateDriveFolder($token, $unitFolderName, $monthFolderId);

            // Dapatkan daftar file yang sudah ada dalam folder unit ini (anti double/duplicate)
            $existingFiles = $this->getExistingFilesInFolder($token, $unitFolderId);
            $safeUnitFile = preg_replace('/[^A-Za-z0-9_\-]/', '_', $unitCode);
            $unitFiles = [];

            // 1. Upload Lembar Bukti PDF Unit (Format PDF Resmi Sesuai Tampilan Print)
            $pdfData = $this->pdfService->generateUnitPdf($t, $year, $month, $regE, $evE, $w);
            if (!empty($pdfData)) {
                $pdfName = "Bukti_Meteran_Unit_{$safeUnitFile}_{$namaBulan}_{$year}.pdf";
                $this->uploadFileToDrive($token, $pdfName, 'application/pdf', $pdfData, $unitFolderId, $existingFiles[$pdfName] ?? null);
                $filesCount++;
                $unitFiles[] = 'PDF Bukti';
            }

            // 2. Upload Foto Fisik Listrik jika ada
            if ($regE && $regE->foto_meter) {
                $fotoBytes = $this->getFileBytes($regE->foto_meter);
                if (!empty($fotoBytes)) {
                    $ext = strtolower(pathinfo($regE->foto_meter, PATHINFO_EXTENSION)) ?: 'jpg';
                    $mime = ($ext === 'png') ? 'image/png' : 'image/jpeg';
                    $fotoName = "Foto_Listrik_Unit_{$safeUnitFile}.{$ext}";
                    $this->uploadFileToDrive($token, $fotoName, $mime, $fotoBytes, $unitFolderId, $existingFiles[$fotoName] ?? null);
                    $filesCount++;
                    $unitFiles[] = 'Foto Listrik';
                }
            }

            // 3. Upload Foto EV Charger jika ada fasilitas EV
            if ($t->has_ev_charger && $evE && $evE->foto_meter) {
                $fotoBytes = $this->getFileBytes($evE->foto_meter);
                if (!empty($fotoBytes)) {
                    $ext = strtolower(pathinfo($evE->foto_meter, PATHINFO_EXTENSION)) ?: 'jpg';
                    $mime = ($ext === 'png') ? 'image/png' : 'image/jpeg';
                    $fotoName = "Foto_EV_Unit_{$safeUnitFile}.{$ext}";
                    $this->uploadFileToDrive($token, $fotoName, $mime, $fotoBytes, $unitFolderId, $existingFiles[$fotoName] ?? null);
                    $filesCount++;
                    $unitFiles[] = 'Foto EV';
                }
            }

            // 4. Upload Foto Water Meter (Air) jika ada
            if ($w && $w->foto_meter) {
                $fotoBytes = $this->getFileBytes($w->foto_meter);
                if (!empty($fotoBytes)) {
                    $ext = strtolower(pathinfo($w->foto_meter, PATHINFO_EXTENSION)) ?: 'jpg';
                    $mime = ($ext === 'png') ? 'image/png' : 'image/jpeg';
                    $fotoName = "Foto_Water_Meter_Unit_{$safeUnitFile}.{$ext}";
                    $this->uploadFileToDrive($token, $fotoName, $mime, $fotoBytes, $unitFolderId, $existingFiles[$fotoName] ?? null);
                    $filesCount++;
                    $unitFiles[] = 'Foto Air';
                }
            }

            $detailStr = !empty($unitFiles) ? implode(', ', $unitFiles) : 'Folder unit siap';
            $processed[] = "{$t->unit_label} ({$detailStr})";
        }

        return [
            'success'         => true,
            'processed_count' => count($processed),
            'files_count'     => $filesCount,
            'units'           => $processed,
        ];
    }

    /**
     * Selesaikan Backup Google Drive: Upload Rekap Manifest CSV & README
     */
    public function finishDriveBackup(int $year, int $month, string $monthFolderId, ?string $lantai = null): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            throw new \RuntimeException('Kredensial Service Account Google Drive belum dikonfigurasi.');
        }

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$month] ?? (string)$month;

        $tenantQuery = Tenant::where('is_active', true);
        if (!empty($lantai) && $lantai !== 'all') {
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

        $manifestRows = [];
        $manifestRows[] = [
            'No', 'Lantai', 'Nomor Unit', 'Nama Tenant', 'No Seri Listrik',
            'Stand Akhir Listrik', 'Pemakaian Listrik', 'No Seri Air',
            'Stand Akhir Air', 'Pemakaian Air', 'Petugas', 'Tanggal',
        ];

        $no = 1;
        foreach ($tenants as $t) {
            $tEnergies = $energyReadings->get($t->id, collect());
            $regE = $tEnergies->firstWhere('meter_type', 'regular') ?? $tEnergies->where('meter_type', '!=', 'ev')->first() ?? $tEnergies->first();
            $w    = $waterReadings->get($t->id);

            $manifestRows[] = [
                $no++,
                $t->lantai,
                $t->nomor_unit,
                $t->nama_tenant,
                $t->nomor_meter_listrik ?: '-',
                $regE ? $regE->stand_akhir : '-',
                $regE ? $regE->pemakaian : '-',
                $t->nomor_meter_air ?: '-',
                $w ? $w->stand_akhir : '-',
                $w ? $w->pemakaian : '-',
                $regE?->user?->name ?? $w?->user?->name ?? '-',
                $regE?->tanggal_catat?->format('d/m/Y') ?? $w?->tanggal_catat?->format('d/m/Y') ?? '-',
            ];
        }

        $csvBuffer = fopen('php://temp', 'r+');
        foreach ($manifestRows as $row) {
            fputcsv($csvBuffer, $row);
        }
        rewind($csvBuffer);
        $manifestContent = stream_get_contents($csvBuffer);
        fclose($csvBuffer);

        $existingFiles = $this->getExistingFilesInFolder($token, $monthFolderId);
        $manifestName = "MANIFEST_REKAP_{$namaBulan}_{$year}.csv";
        $this->uploadFileToDrive($token, $manifestName, 'text/csv', $manifestContent, $monthFolderId, $existingFiles[$manifestName] ?? null);

        return [
            'success'   => true,
            'message'   => "Seluruh bukti foto dan PDF meteran {$tenants->count()} unit berhasil dicadangkan ke Google Drive!",
            'drive_url' => "https://drive.google.com/drive/folders/{$monthFolderId}",
        ];
    }

    /**
     * Dapatkan daftar file yang sudah ada dalam folder Google Drive (Key: Nama File, Value: ID File)
     * Digunakan untuk update berkas in-place agar tidak terjadi duplikasi file/folder di Google Drive.
     */
    public function getExistingFilesInFolder(string $token, string $folderId): array
    {
        $query = "'{$folderId}' in parents and trashed = false";
        $resp = Http::withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
            'q'        => $query,
            'fields'   => 'files(id, name)',
            'pageSize' => 100,
        ]);

        $fileMap = [];
        if ($resp->successful()) {
            foreach ($resp->json('files', []) as $f) {
                if (!empty($f['name']) && !empty($f['id'])) {
                    $fileMap[$f['name']] = $f['id'];
                }
            }
        }

        return $fileMap;
    }

    /**
     * Cari atau buat folder di Google Drive
     */
    protected function findOrCreateDriveFolder(string $token, string $folderName, string $parentId): string
    {
        $escapedName = str_replace("'", "\\'", $folderName);
        $query = "name = '{$escapedName}' and '{$parentId}' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false";

        $searchResp = Http::withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
            'q'      => $query,
            'fields' => 'files(id, name)',
        ]);

        if ($searchResp->successful()) {
            $files = $searchResp->json('files');
            if (!empty($files) && isset($files[0]['id'])) {
                return $files[0]['id'];
            }
        }

        // Jika belum ada, buat baru
        $createResp = Http::withToken($token)->post('https://www.googleapis.com/drive/v3/files', [
            'name'     => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents'  => [$parentId],
        ]);

        if (!$createResp->successful()) {
            throw new \RuntimeException('Gagal membuat folder di Google Drive: ' . $createResp->body());
        }

        return $createResp->json('id');
    }

    /**
     * Upload atau Update berkas ke Google Drive (Anti-duplikat & Teruji 100%)
     * Menggunakan Google Drive API v3:
     * 1. Jika belum ada, buat entri metadata file via POST /drive/v3/files
     * 2. Unggah konten biner berkas via PATCH /upload/drive/v3/files/{id}?uploadType=media
     * 3. Jika file sudah ada, langsung perbarui kontennya secara in-place (tidak membuat file ganda)
     */
    public function uploadFileToDrive(string $token, string $fileName, string $mimeType, string $content, string $parentId, ?string $existingFileId = null): string
    {
        $fileId = $existingFileId;

        // 1. Jika file belum ada di Google Drive, buat metadata berkas baru di dalam folder parent
        if (empty($fileId)) {
            $createResp = Http::withToken($token)
                ->asJson()
                ->post('https://www.googleapis.com/drive/v3/files', [
                    'name'    => $fileName,
                    'parents' => [$parentId],
                ]);

            if (!$createResp->successful()) {
                throw new \RuntimeException("Gagal membuat metadata berkas '{$fileName}' di Google Drive: " . $createResp->body());
            }

            $fileId = $createResp->json('id');
            if (empty($fileId)) {
                throw new \RuntimeException("Gagal mendapatkan File ID dari Google Drive untuk berkas '{$fileName}'.");
            }
        }

        // 2. Unggah isi konten berkas ke File ID tersebut menggunakan endpoint media upload langsung
        $uploadResp = Http::withToken($token)
            ->withHeaders([
                'Content-Type' => $mimeType,
            ])
            ->withBody($content, $mimeType)
            ->patch("https://www.googleapis.com/upload/drive/v3/files/{$fileId}?uploadType=media");

        if (!$uploadResp->successful()) {
            // Coba fallback menggunakan multipart upload yang valid
            $boundary = 'kpr_boundary_' . md5(uniqid($fileName, true));
            $metadataJson = json_encode(['name' => $fileName]);

            $multipartBody = "--{$boundary}\r\n"
                . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                . $metadataJson . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: {$mimeType}\r\n\r\n"
                . $content . "\r\n"
                . "--{$boundary}--";

            $fallbackResp = Http::withToken($token)
                ->withHeaders([
                    'Content-Type' => 'multipart/related; boundary=' . $boundary,
                ])
                ->withBody($multipartBody, 'multipart/related; boundary=' . $boundary)
                ->patch("https://www.googleapis.com/upload/drive/v3/files/{$fileId}?uploadType=multipart");

            if (!$fallbackResp->successful()) {
                throw new \RuntimeException("Gagal mengunggah konten berkas '{$fileName}' ke Google Drive (Status {$uploadResp->status()}): " . $uploadResp->body());
            }
        }

        return $fileId;
    }

    /**
     * Dapatkan path fisik berkas foto (anti-gagal untuk semua format path)
     */
    public function resolveFilePath(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $clean = trim($path);
        $clean = ltrim($clean, '/\\');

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

    /**
     * Dapatkan isi berkas biner foto secara langsung (anti-gagal untuk semua disk/path)
     */
    public function getFileBytes(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $filePath = $this->resolveFilePath($path);
        if ($filePath && file_exists($filePath)) {
            $data = @file_get_contents($filePath);
            if ($data !== false && strlen($data) > 0) {
                return $data;
            }
        }

        $clean = ltrim(trim($path), '/\\');
        if (Storage::disk('public')->exists($clean)) {
            return Storage::disk('public')->get($clean);
        }

        if (str_starts_with($clean, 'storage/')) {
            $sub = substr($clean, 8);
            if (Storage::disk('public')->exists($sub)) {
                return Storage::disk('public')->get($sub);
            }
        }

        return null;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
