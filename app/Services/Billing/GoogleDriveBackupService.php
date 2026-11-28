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
     * Cek apakah API Google Drive sudah dikonfigurasi (baik via OAuth User atau Service Account)
     */
    public function isApiConfigured(): bool
    {
        return $this->isOAuthConnected() || ($this->getServiceAccountCredentials() !== null);
    }

    // =========================================================================
    // 1. MANAJEMEN KREDENSIAL SERVICE ACCOUNT GOOGLE CLOUD
    // =========================================================================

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
            'is_shared_drive'       => $folderCheck['is_shared_drive'] ?? false,
            'message'               => 'Kredensial Google Service Account berhasil disimpan!',
            'target_folder_id'      => $targetFolderId,
            'target_folder_url'     => $this->getTargetFolderUrl(),
        ];
    }

    /**
     * Hapus kredensial Service Account tersimpan
     */
    public function deleteCredentials(): bool
    {
        $filePath = $this->getServiceAccountFilePath();
        if (file_exists($filePath)) {
            return @unlink($filePath);
        }
        return true;
    }

    // =========================================================================
    // 2. MANAJEMEN OAUTH 2.0 USER (UNTUK AKUN PRIBADI @GMAIL.COM / KUOTA 15 GB)
    // =========================================================================

    public function getOAuthTokenFilePath(): string
    {
        return storage_path('app/google-oauth-token.json');
    }

    public function getOAuthCredentialsFilePath(): string
    {
        return storage_path('app/google-oauth-client.json');
    }

    public function isOAuthConnected(): bool
    {
        $tokenFile = $this->getOAuthTokenFilePath();
        if (!file_exists($tokenFile)) {
            return false;
        }
        $data = json_decode(@file_get_contents($tokenFile), true);
        return is_array($data) && (!empty($data['access_token']) || !empty($data['refresh_token']));
    }

    public function getOAuthUser(): ?array
    {
        $tokenFile = $this->getOAuthTokenFilePath();
        if (!file_exists($tokenFile)) {
            return null;
        }
        $data = json_decode(@file_get_contents($tokenFile), true);
        if (is_array($data) && !empty($data['user_email'])) {
            return [
                'email'        => $data['user_email'],
                'name'         => $data['user_name'] ?? $data['user_email'],
                'connected_at' => $data['connected_at'] ?? null,
            ];
        }
        return null;
    }

    public function getOAuthClientCredentials(): array
    {
        $filePath = $this->getOAuthCredentialsFilePath();
        if (file_exists($filePath)) {
            $data = json_decode(@file_get_contents($filePath), true);
            if (is_array($data) && !empty($data['client_id'])) {
                return [
                    'client_id'     => $data['client_id'] ?? '',
                    'client_secret' => $data['client_secret'] ?? '',
                ];
            }
        }

        return [
            'client_id'     => config('services.google_drive.oauth_client_id') ?: env('GOOGLE_OAUTH_CLIENT_ID', ''),
            'client_secret' => config('services.google_drive.oauth_client_secret') ?: env('GOOGLE_OAUTH_CLIENT_SECRET', ''),
        ];
    }

    public function saveOAuthClientCredentials(string $clientId, string $clientSecret): bool
    {
        $filePath = $this->getOAuthCredentialsFilePath();
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $data = [
            'client_id'     => trim($clientId),
            'client_secret' => trim($clientSecret),
        ];
        return (bool) file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function getOAuthAuthUrl(string $redirectUri): string
    {
        $client = $this->getOAuthClientCredentials();
        if (empty($client['client_id'])) {
            throw new \RuntimeException('OAuth Client ID belum diatur. Masukkan Client ID & Secret Google terlebih dahulu.');
        }

        $params = [
            'client_id'              => $client['client_id'],
            'redirect_uri'           => $redirectUri,
            'response_type'          => 'code',
            'scope'                  => 'https://www.googleapis.com/auth/drive https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile',
            'access_type'            => 'offline',
            'prompt'                 => 'consent',
            'include_granted_scopes' => 'true',
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    public function exchangeOAuthCode(string $code, string $redirectUri): array
    {
        $clientCred = $this->getOAuthClientCredentials();
        if (empty($clientCred['client_id']) || empty($clientCred['client_secret'])) {
            throw new \RuntimeException('Kredensial OAuth Client ID & Secret belum dikonfigurasi.');
        }

        $resp = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => $clientCred['client_id'],
            'client_secret' => $clientCred['client_secret'],
            'code'          => $code,
            'grant_type'    => 'authorization_code',
            'redirect_uri'  => $redirectUri,
        ]);

        if (!$resp->successful()) {
            throw new \RuntimeException('Gagal menukarkan kode OAuth dengan token: ' . $resp->body());
        }

        $tokenData = $resp->json();
        $accessToken = $tokenData['access_token'] ?? null;
        $refreshToken = $tokenData['refresh_token'] ?? null;
        $expiresIn = $tokenData['expires_in'] ?? 3600;

        if (empty($accessToken)) {
            throw new \RuntimeException('Token akses tidak ditemukan dalam respons Google.');
        }

        // Ambil info profil Google pengguna
        $userEmail = null;
        $userName = null;
        $userResp = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v2/userinfo');
        if ($userResp->successful()) {
            $userEmail = $userResp->json('email');
            $userName  = $userResp->json('name');
        }

        $saveData = [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at'    => time() + $expiresIn,
            'user_email'    => $userEmail,
            'user_name'     => $userName,
            'connected_at'  => date('Y-m-d H:i:s'),
        ];

        $tokenFile = $this->getOAuthTokenFilePath();
        $dir = dirname($tokenFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents($tokenFile, json_encode($saveData, JSON_PRETTY_PRINT));

        return [
            'success'    => true,
            'user_email' => $userEmail,
            'user_name'  => $userName,
            'message'    => "Akun Google ({$userEmail}) berhasil terhubung dengan KPR Beta!",
        ];
    }

    public function disconnectOAuth(): bool
    {
        $tokenFile = $this->getOAuthTokenFilePath();
        if (file_exists($tokenFile)) {
            return @unlink($tokenFile);
        }
        return true;
    }

    public function refreshOAuthAccessToken(array $tokenData): ?string
    {
        $clientCred = $this->getOAuthClientCredentials();
        if (empty($clientCred['client_id']) || empty($clientCred['client_secret']) || empty($tokenData['refresh_token'])) {
            return null;
        }

        $resp = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => $clientCred['client_id'],
            'client_secret' => $clientCred['client_secret'],
            'refresh_token' => $tokenData['refresh_token'],
            'grant_type'    => 'refresh_token',
        ]);

        if ($resp->successful()) {
            $newData = $resp->json();
            $tokenData['access_token'] = $newData['access_token'];
            $tokenData['expires_at'] = time() + ($newData['expires_in'] ?? 3600);
            if (!empty($newData['refresh_token'])) {
                $tokenData['refresh_token'] = $newData['refresh_token'];
            }
            file_put_contents($this->getOAuthTokenFilePath(), json_encode($tokenData, JSON_PRETTY_PRINT));
            return $tokenData['access_token'];
        }

        return null;
    }

    public function getOAuthAccessToken(): ?string
    {
        $tokenFile = $this->getOAuthTokenFilePath();
        if (!file_exists($tokenFile)) {
            return null;
        }

        $content = @file_get_contents($tokenFile);
        if (empty($content)) {
            return null;
        }

        $data = json_decode($content, true);
        if (!is_array($data) || empty($data['access_token'])) {
            return null;
        }

        // Jika token masih berlaku (dengan buffer 60 detik)
        $expiresAt = $data['expires_at'] ?? 0;
        if (time() < ($expiresAt - 60)) {
            return $data['access_token'];
        }

        // Jika token kedaluwarsa tapi ada refresh_token, refresh otomatis
        if (!empty($data['refresh_token'])) {
            return $this->refreshOAuthAccessToken($data);
        }

        return null;
    }

    /**
     * Dapatkan Access Token yang siap dipakai (Prioritas 1: OAuth User Token, Prioritas 2: Service Account JWT)
     */
    public function getAccessToken(): ?string
    {
        // 1. Cek otorisasi Akun Google Pribadi (OAuth 2.0 User Token)
        $userToken = $this->getOAuthAccessToken();
        if ($userToken) {
            return $userToken;
        }

        // 2. Fallback ke Google Service Account JWT
        $cred = $this->getServiceAccountCredentials();
        if (!$cred) {
            return null;
        }

        return $this->getAccessTokenForCredentials($cred);
    }

    /**
     * Generate OAuth Access Token dari array Service Account credentials via JWT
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

    // =========================================================================
    // 3. API OPERASIONAL GOOGLE DRIVE DENGAN DUKUNGAN SHARED DRIVE (supportsAllDrives)
    // =========================================================================

    /**
     * Periksa apakah target folder dapat diakses dan ditulis oleh token
     */
    public function checkTargetFolderAccess(string $token, string $folderId): array
    {
        $resp = Http::withToken($token)->get("https://www.googleapis.com/drive/v3/files/{$folderId}?supportsAllDrives=true&fields=id,name,capabilities,trashed,driveId,shared");

        if (!$resp->successful()) {
            return [
                'accessible'       => false,
                'can_add_children' => false,
                'status_code'      => $resp->status(),
                'error'            => $resp->json('error.message') ?? $resp->body(),
                'is_shared_drive'  => false,
            ];
        }

        $body = $resp->json();
        $canAdd = (bool) ($body['capabilities']['canAddChildren'] ?? false);
        $isSharedDrive = !empty($body['driveId']);

        return [
            'accessible'       => true,
            'name'             => $body['name'] ?? 'Target Folder',
            'can_add_children' => $canAdd,
            'is_shared_drive'  => $isSharedDrive,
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
                'message'    => 'Kredensial Google Service Account atau OAuth belum dikonfigurasi.',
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
            'q'                         => $query,
            'supportsAllDrives'         => 'true',
            'includeItemsFromAllDrives' => 'true',
            'corpora'                   => 'allDrives',
            'fields'                    => 'files(id, name, createdTime, modifiedTime, webViewLink)',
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
     * Buat file arsip ZIP siap unggah ke Google Drive (Tersusun rapi per unit dan lembar bukti PDF resmi).
     */
    public function createGoogleDriveZipArchive(int $year, int $month, ?string $lantai = null): string
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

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

        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $pdfTempDir = $tempDir . '/batch_pdf_' . uniqid();
        @mkdir($pdfTempDir, 0755, true);

        $tempFile = $tempDir . '/gdrive_kpr_backup_' . uniqid('', true) . '.zip';
        $zip = new ZipArchive();

        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat file arsip ZIP untuk Google Drive.');
        }

        $rootFolderName = "Periode {$namaBulan} {$year}";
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

            // Nama subfolder unit yang rapi dan konsisten dengan Google Drive
            $unitCode = trim(($t->lantai ? "{$t->lantai}-" : '') . $t->nomor_unit, '-');
            $unitFolderName = "Unit {$unitCode}";
            $safeUnitFile = preg_replace('/[^A-Za-z0-9_\-]/', '_', $unitCode);
            $unitFolderPath = "{$rootFolderName}/{$unitFolderName}";

            $pdfFileName = "Bukti_Meteran_Unit_{$safeUnitFile}_{$namaBulan}_{$year}.pdf";

            // 1. Generate Dokumen PDF Lembar Bukti Fisik Meteran Resmi untuk unit ini
            try {
                $unitPdfData = $this->pdfService->generateUnitPdf($t, $year, $month, $regE, $evE, $w);
                if (!empty($unitPdfData)) {
                    $unitPdfTemp = $pdfTempDir . "/{$safeUnitFile}.pdf";
                    file_put_contents($unitPdfTemp, $unitPdfData);
                    $zip->addFile($unitPdfTemp, "{$unitFolderPath}/{$pdfFileName}");
                    unset($unitPdfData);
                }
            } catch (\Throwable $e) {}

            $hasPhotoListrik = 'Tidak';
            $hasPhotoAir = 'Tidak';

            // 2. Lampirkan Foto Fisik Meteran Listrik (Gunakan addFile dari disk agar hemat memori)
            if ($regE && $regE->foto_meter) {
                try {
                    $phys = $this->resolveFilePath($regE->foto_meter);
                    if ($phys && file_exists($phys)) {
                        $ext = strtolower(pathinfo($phys, PATHINFO_EXTENSION)) ?: 'jpg';
                        $zip->addFile($phys, "{$unitFolderPath}/Foto_Listrik_Unit_{$safeUnitFile}.{$ext}");
                        $hasPhotoListrik = 'Ya';
                    }
                } catch (\Throwable $e) {}
            }

            // 3. Lampirkan Foto Fisik Meteran EV (jika ada fasilitas EV)
            if ($t->has_ev_charger && $evE && $evE->foto_meter) {
                try {
                    $phys = $this->resolveFilePath($evE->foto_meter);
                    if ($phys && file_exists($phys)) {
                        $ext = strtolower(pathinfo($phys, PATHINFO_EXTENSION)) ?: 'jpg';
                        $zip->addFile($phys, "{$unitFolderPath}/Foto_EV_Unit_{$safeUnitFile}.{$ext}");
                    }
                } catch (\Throwable $e) {}
            }

            // 4. Lampirkan Foto Fisik Water Meter (Air)
            if ($w && $w->foto_meter) {
                try {
                    $phys = $this->resolveFilePath($w->foto_meter);
                    if ($phys && file_exists($phys)) {
                        $ext = strtolower(pathinfo($phys, PATHINFO_EXTENSION)) ?: 'jpg';
                        $zip->addFile($phys, "{$unitFolderPath}/Foto_Water_Meter_Unit_{$safeUnitFile}.{$ext}");
                        $hasPhotoAir = 'Ya';
                    }
                } catch (\Throwable $e) {}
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
            . "  2. File foto fisik meteran listrik (Foto_Listrik_Unit_[Unit].jpg)\r\n"
            . "  3. File foto fisik meteran air (Foto_Water_Meter_Unit_[Unit].jpg)\r\n"
            . "  4. File foto EV Charger jika unit memiliki fasilitas EV.\r\n"
            . "=========================================================================\r\n";
        $zip->addFromString("{$rootFolderName}/README_GOOGLE_DRIVE.txt", $readme);

        $zip->close();

        // Bersihkan direktori berkas PDF sementara
        if (is_dir($pdfTempDir)) {
            $files = glob($pdfTempDir . '/*');
            if ($files) {
                foreach ($files as $f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }
            }
            @rmdir($pdfTempDir);
        }

        return $tempFile;
    }

    /**
     * Inisialisasi Sesi Backup Google Drive:
     * Buat folder periode di Google Drive dan siapkan list unit ID untuk proses batch
     */
    public function initDriveBackup(int $year, int $month, ?string $lantai = null): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            throw new \RuntimeException('Kredensial Google Service Account atau OAuth belum dikonfigurasi.');
        }

        $targetFolderId = $this->getTargetFolderId();
        $targetAccess = $this->checkTargetFolderAccess($token, $targetFolderId);

        if (!$targetAccess['accessible']) {
            $oauthUser = $this->getOAuthUser();
            if ($oauthUser) {
                throw new \RuntimeException("Target folder Google Drive (ID: {$targetFolderId}) tidak dapat diakses oleh akun Google Anda ({$oauthUser['email']}). Pastikan akun Anda memiliki akses ke folder tersebut.");
            }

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
            'is_shared_drive'   => $targetAccess['is_shared_drive'] ?? false,
        ];
    }

    /**
     * Proses Batch Backup Google Drive (per 5 unit per request agar anti-timeout)
     */
    public function processDriveBackupBatch(int $year, int $month, string $monthFolderId, array $tenantIds): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            throw new \RuntimeException('Kredensial Service Account Google Drive atau OAuth belum dikonfigurasi.');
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
            throw new \RuntimeException('Kredensial Service Account Google Drive atau OAuth belum dikonfigurasi.');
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
            'q'                         => $query,
            'supportsAllDrives'         => 'true',
            'includeItemsFromAllDrives' => 'true',
            'corpora'                   => 'allDrives',
            'fields'                    => 'files(id, name)',
            'pageSize'                  => 100,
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
     * Cari atau buat folder di Google Drive (Mendukung Shared Drive & My Drive)
     */
    protected function findOrCreateDriveFolder(string $token, string $folderName, string $parentId): string
    {
        $escapedName = str_replace("'", "\\'", $folderName);
        $query = "name = '{$escapedName}' and '{$parentId}' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false";

        $searchResp = Http::withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
            'q'                         => $query,
            'supportsAllDrives'         => 'true',
            'includeItemsFromAllDrives' => 'true',
            'corpora'                   => 'allDrives',
            'fields'                    => 'files(id, name)',
        ]);

        if ($searchResp->successful()) {
            $files = $searchResp->json('files');
            if (!empty($files) && isset($files[0]['id'])) {
                return $files[0]['id'];
            }
        }

        // Jika belum ada, buat baru
        $createResp = Http::withToken($token)
            ->asJson()
            ->post('https://www.googleapis.com/drive/v3/files?supportsAllDrives=true', [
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
     * Upload atau Update berkas ke Google Drive (Anti-duplikat & Mendukung Shared Drive)
     * Menggunakan Google Drive API v3:
     * - Jika file sudah ada: langsung perbarui via PATCH /upload/drive/v3/files/{id}?uploadType=media&supportsAllDrives=true
     * - Jika file baru: buat dan unggah via POST /upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true
     */
    public function uploadFileToDrive(string $token, string $fileName, string $mimeType, string $content, string $parentId, ?string $existingFileId = null): string
    {
        $fileId = $existingFileId;

        // 1. Jika file sudah ada di Google Drive, perbarui kontennya secara in-place (PATCH)
        if (!empty($fileId)) {
            $updateResp = Http::withToken($token)
                ->withHeaders([
                    'Content-Type' => $mimeType,
                ])
                ->withBody($content, $mimeType)
                ->patch("https://www.googleapis.com/upload/drive/v3/files/{$fileId}?uploadType=media&supportsAllDrives=true");

            if ($updateResp->successful()) {
                return $fileId;
            }

            // Jika error 404 (file sebelumnya terhapus di Drive), buat ulang di bawah
            if ($updateResp->status() === 404) {
                $fileId = null;
            } else {
                $errBody = $updateResp->body();
                if (str_contains($errBody, 'storageQuotaExceeded') || str_contains($errBody, 'Service Accounts do not have storage quota')) {
                    throw new \RuntimeException("Google Drive Quota Limit (403): Service Accounts tidak memiliki kuota di Google Drive personal (@gmail.com). Silakan gunakan Google Shared Drive (Drive Bersama), atau Hubungkan Akun Google Pribadi (OAuth), atau gunakan tombol 'Unduh Folder Periode (.zip)'.");
                }
                throw new \RuntimeException("Gagal memperbarui berkas '{$fileName}' ke Google Drive (Status {$updateResp->status()}): " . $errBody);
            }
        }

        // 2. Buat berkas baru via single-step Multipart Upload
        $boundary = 'kpr_boundary_' . md5(uniqid($fileName, true));
        $metadataJson = json_encode([
            'name'    => $fileName,
            'parents' => [$parentId],
        ]);

        $multipartBody = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . $metadataJson . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$mimeType}\r\n\r\n"
            . $content . "\r\n"
            . "--{$boundary}--";

        $uploadResp = Http::withToken($token)
            ->withHeaders([
                'Content-Type' => 'multipart/related; boundary=' . $boundary,
            ])
            ->withBody($multipartBody, 'multipart/related; boundary=' . $boundary)
            ->post("https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true");

        if (!$uploadResp->successful()) {
            $errBody = $uploadResp->body();
            if (str_contains($errBody, 'storageQuotaExceeded') || str_contains($errBody, 'Service Accounts do not have storage quota')) {
                throw new \RuntimeException("Google Drive Quota Limit (403): Service Accounts tidak memiliki kuota di Google Drive personal (@gmail.com). Silakan gunakan Google Shared Drive (Drive Bersama), atau Hubungkan Akun Google Pribadi (OAuth), atau gunakan tombol 'Unduh Folder Periode (.zip)'.");
            }
            throw new \RuntimeException("Gagal mengunggah berkas '{$fileName}' ke Google Drive (Status {$uploadResp->status()}): " . $errBody);
        }

        return $uploadResp->json('id') ?: '';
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
