<?php

namespace App\Services\Billing;

require_once app_path('Services/Pdf/fpdf.php');

use App\Models\Tenant;
use App\Models\TenantEnergyReading;
use App\Models\TenantWaterReading;
use Illuminate\Support\Facades\Storage;

class TenantMeterPdfService
{
    protected string $fontPath;

    /** @var array<int, string> File sementara di sys temp yang langsung dihapus setelah PDF selesai */
    protected array $ephemeralTempFiles = [];

    public function __construct()
    {
        $this->fontPath = app_path('Services/Pdf/font/');
        if (!defined('FPDF_FONTPATH')) {
            define('FPDF_FONTPATH', $this->fontPath);
        }
    }

    /**
     * Generate PDF binary string for a single tenant unit
     */
    public function generateUnitPdf(
        Tenant $tenant,
        int $year,
        int $month,
        ?TenantEnergyReading $regE = null,
        ?TenantEnergyReading $evE = null,
        ?TenantWaterReading $w = null
    ): string {
        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$month] ?? (string)$month;

        $hasEv = (bool) $tenant->has_ev_charger;

        // 1. HEADER DOKUMEN
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->SetTextColor(15, 23, 42); // #0f172a
        $pdf->SetXY(15, 14);
        $pdf->Cell(115, 6, 'LEMBAR BUKTI FISIK METERAN TENANT', 0, 1, 'L');

        $pdf->SetFont('Arial', '', 7.5);
        $pdf->SetTextColor(100, 116, 139); // #64748b
        $pdf->SetX(15);
        $pdf->Cell(115, 4, 'Building Management Engineering - Billing System Utility Verification', 0, 0, 'L');

        // Periode badge (Kanan Atas)
        $pdf->SetXY(132, 13);
        $pdf->SetFillColor(239, 246, 255); // #eff6ff
        $pdf->SetDrawColor(191, 219, 254); // #bfdbfe
        $pdf->SetTextColor(29, 78, 216);  // #1d4ed8
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Rect(132, 13, 63, 6.5, 'DF');
        $pdf->Cell(63, 6.5, "Periode: {$namaBulan} {$year}", 0, 1, 'C');

        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(132, 20);
        $pdf->Cell(63, 4, 'Tgl Cetak: ' . now()->format('d/m/Y H:i'), 0, 1, 'R');

        // Garis Pembatas Header
        $pdf->SetDrawColor(15, 23, 42);
        $pdf->SetLineWidth(0.6);
        $pdf->Line(15, 26, 195, 26);

        // 2. KOTAK INFORMASI TENANT
        $pdf->SetLineWidth(0.2);
        $pdf->SetDrawColor(203, 213, 225); // #cbd5e1
        $pdf->SetFillColor(248, 250, 252); // #f8fafc
        $pdf->Rect(15, 29, 180, 16, 'DF');

        // 4 Kolom Identitas
        $colW = 45;
        $infoX = 15;
        $infoY = 30.5;

        // Col 1: Nama Tenant
        $pdf->SetXY($infoX, $infoY);
        $pdf->SetFont('Arial', 'B', 6.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell($colW, 4, 'NAMA TENANT', 0, 1, 'L');
        $pdf->SetX($infoX);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($colW - 3, 5, $this->truncateText($pdf, $tenant->nama_tenant, $colW - 3), 0, 0, 'L');

        // Col 2: Unit / Lokasi
        $infoX += $colW;
        $pdf->SetXY($infoX, $infoY);
        $pdf->SetFont('Arial', 'B', 6.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell($colW, 4, 'UNIT / LOKASI', 0, 1, 'L');
        $pdf->SetX($infoX);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->SetTextColor(37, 99, 235);
        $pdf->Cell($colW - 3, 5, $tenant->unit_label, 0, 0, 'L');

        // Col 3: No Meter Listrik
        $infoX += $colW;
        $pdf->SetXY($infoX, $infoY);
        $pdf->SetFont('Arial', 'B', 6.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell($colW, 4, 'NO. METER LISTRIK', 0, 1, 'L');
        $pdf->SetX($infoX);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($colW - 3, 5, $tenant->nomor_meter_listrik ?: '-', 0, 0, 'L');

        // Col 4: No Meter Air
        $infoX += $colW;
        $pdf->SetXY($infoX, $infoY);
        $pdf->SetFont('Arial', 'B', 6.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell($colW, 4, 'NO. METER AIR', 0, 1, 'L');
        $pdf->SetX($infoX);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell($colW - 3, 5, $tenant->nomor_meter_air ?: '-', 0, 0, 'L');

        // 3. KARTU METERAN (FOTO & DETAIL STAND)
        $cardsY = 48;
        if ($hasEv) {
            $cardW = 57;
            $gap = 4.5;
            $photoH = 76;
        } else {
            $cardW = 87.5;
            $gap = 5;
            $photoH = 92;
        }

        // --- KARTU 1: LISTRIK REGULER ---
        $this->renderMeterCard(
            $pdf,
            15,
            $cardsY,
            $cardW,
            $photoH,
            'Listrik Reguler',
            $tenant->daya_listrik ? number_format($tenant->daya_listrik, 0, ',', '.') . ' kVA' : 'Reguler',
            [254, 252, 232], // bg yellow
            [133, 77, 14],   // text amber
            [254, 240, 138], // border
            $regE ? $regE->foto_meter : null,
            $regE ? $regE->stand_awal : null,
            $regE ? $regE->stand_akhir : null,
            $regE ? $regE->pemakaian : null,
            'kWh',
            $regE?->user?->name,
            $regE?->tanggal_catat?->format('d/m/Y'),
            $regE?->keterangan
        );

        // --- KARTU 2: EV CHARGER (JIKA ADA) ---
        $currentX = 15 + $cardW + $gap;
        if ($hasEv) {
            $this->renderMeterCard(
                $pdf,
                $currentX,
                $cardsY,
                $cardW,
                $photoH,
                'Listrik EV Charger',
                $tenant->daya_ev ? number_format($tenant->daya_ev, 0, ',', '.') . ' kVA' : 'EV',
                [240, 253, 244], // bg green
                [22, 101, 52],   // text green
                [187, 247, 208], // border
                $evE ? $evE->foto_meter : null,
                $evE ? $evE->stand_awal : null,
                $evE ? $evE->stand_akhir : null,
                $evE ? $evE->pemakaian : null,
                'kWh',
                $evE?->user?->name,
                $evE?->tanggal_catat?->format('d/m/Y'),
                $evE?->keterangan
            );
            $currentX += $cardW + $gap;
        }

        // --- KARTU 3: WATER METER (AIR) ---
        $this->renderMeterCard(
            $pdf,
            $currentX,
            $cardsY,
            $cardW,
            $photoH,
            'Water Meter (Air)',
            $tenant->nomor_meter_air ? 'No: ' . $tenant->nomor_meter_air : 'm3',
            [236, 254, 255], // bg cyan
            [21, 94, 117],   // text cyan
            [165, 243, 252], // border
            $w ? $w->foto_meter : null,
            $w ? $w->stand_awal : null,
            $w ? $w->stand_akhir : null,
            $w ? $w->pemakaian : null,
            'm3',
            $w?->user?->name,
            $w?->tanggal_catat?->format('d/m/Y'),
            $w?->keterangan,
            3 // desimal air 3 digit
        );

        // 4. BAGIAN TANDA TANGAN (SIGNATURE SECTION)
        $signY = 246;
        $pdf->SetDrawColor(203, 213, 225);
        $pdf->SetLineWidth(0.2);
        $pdf->Line(15, $signY - 4, 195, $signY - 4);

        $signColW = 60;
        $signX = 15;

        // Kolom 1: Dibuat Oleh (Teknisi)
        $petugasUser   = $regE?->user ?? $evE?->user ?? $w?->user;
        $petugas       = $petugasUser?->name ?? 'Teknisi Engineering';
        $signaturePath = $petugasUser?->signature_path ?? ($petugasUser?->tanda_tangan ? $this->resolveImagePath($petugasUser->tanda_tangan) : null);
        $this->renderSignBox($pdf, $signX, $signY, $signColW, 'Dibuat Oleh (Pencatat),', $petugas, 'Teknisi Engineering', $signaturePath);

        // Kolom 2: Diperiksa Oleh (Supervisor)
        $signX += $signColW;
        $this->renderSignBox($pdf, $signX, $signY, $signColW, 'Diperiksa Oleh,', 'Supervisor ME', 'Building Maintenance');

        // Kolom 3: Mengetahui (Chief/BM)
        $signX += $signColW;
        $this->renderSignBox($pdf, $signX, $signY, $signColW, 'Mengetahui,', 'Chief Engineering', 'Building Management');

        try {
            return $pdf->Output('S');
        } finally {
            $this->cleanupEphemeralFiles();
        }
    }

    /**
     * Render satu kartu meteran lengkap dengan foto fisik dan data stand
     */
    protected function renderMeterCard(
        \FPDF $pdf,
        float $x,
        float $y,
        float $w,
        float $photoH,
        string $title,
        string $badge,
        array $headerBg,
        array $headerText,
        array $headerBorder,
        ?string $fotoMeter,
        ?float $standAwal,
        ?float $standAkhir,
        ?float $pemakaian,
        string $unit,
        ?string $petugas,
        ?string $tglCatat,
        ?string $catatan,
        int $decimals = 2
    ): void {
        $totalH = $photoH + 54; // Tinggi total kartu

        // Outer Card Border
        $pdf->SetDrawColor(203, 213, 225);
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetLineWidth(0.2);
        $pdf->Rect($x, $y, $w, $totalH, 'DF');

        // Header Kartu
        $pdf->SetFillColor($headerBg[0], $headerBg[1], $headerBg[2]);
        $pdf->SetDrawColor($headerBorder[0], $headerBorder[1], $headerBorder[2]);
        $pdf->Rect($x, $y, $w, 8, 'DF');

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetTextColor($headerText[0], $headerText[1], $headerText[2]);
        $pdf->SetXY($x + 2.5, $y + 1.8);
        $pdf->Cell($w - 5, 4.5, $title, 0, 0, 'L');

        $pdf->SetFont('Arial', '', 7);
        $pdf->SetXY($x + 2.5, $y + 1.8);
        $pdf->Cell($w - 5, 4.5, $badge, 0, 0, 'R');

        // Area Foto Fisik
        $photoBoxX = $x + 2;
        $photoBoxY = $y + 9;
        $photoBoxW = $w - 4;
        $pdf->SetFillColor(241, 245, 249); // #f1f5f9
        $pdf->SetDrawColor(226, 232, 240);
        $pdf->Rect($photoBoxX, $photoBoxY, $photoBoxW, $photoH - 2, 'DF');

        // Load Foto Fisik jika ada (dioptimasi ringan agar hemat RAM dan cepat)
        $imageRendered = false;
        if ($fotoMeter) {
            $rawImagePath = $this->resolveImagePath($fotoMeter);
            if ($rawImagePath && file_exists($rawImagePath)) {
                $imagePath = $this->getOptimizedImageForPdf($rawImagePath);
                if ($imagePath && file_exists($imagePath)) {
                    try {
                        $imgInfo = @getimagesize($imagePath);
                        if ($imgInfo && in_array($imgInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG])) {
                            $origW = $imgInfo[0];
                            $origH = $imgInfo[1];
                            $maxW  = $photoBoxW - 2;
                            $maxH  = $photoH - 4;

                            // Hitung aspect ratio pas di dalam kotak foto
                            $scale = min($maxW / $origW, $maxH / $origH);
                            $renderW = $origW * $scale;
                            $renderH = $origH * $scale;
                            $renderX = $photoBoxX + ($photoBoxW - $renderW) / 2;
                            $renderY = $photoBoxY + ($photoH - 2 - $renderH) / 2;

                            $pdf->Image($imagePath, $renderX, $renderY, $renderW, $renderH);
                            $imageRendered = true;
                        }
                    } catch (\Throwable $e) {
                        $imageRendered = false;
                    }
                }
            }
        }

        if (!$imageRendered) {
            $pdf->SetFont('Arial', 'I', 7.5);
            $pdf->SetTextColor(148, 163, 184); // #94a3b8
            $pdf->SetXY($photoBoxX, $photoBoxY + ($photoH / 2) - 3);
            $pdf->Cell($photoBoxW, 5, 'Tidak ada foto fisik meteran', 0, 0, 'C');
        }

        // Tabel Data Stand & Pemakaian (di bawah foto)
        $tableY = $photoBoxY + $photoH + 1;
        $rowH = 6;

        $rows = [
            ['Stand Awal', $standAwal !== null ? number_format($standAwal, $decimals, ',', '.') : '-', false],
            ['Stand Akhir', $standAkhir !== null ? number_format($standAkhir, $decimals, ',', '.') : '-', true],
            ['Pemakaian', $pemakaian !== null ? number_format($pemakaian, $decimals, ',', '.') . ' ' . $unit : '-', true, [234, 179, 8]],
            ['Petugas/Tgl', ($petugas ?: '-') . ' (' . ($tglCatat ?: '-') . ')', false],
        ];

        $pdf->SetDrawColor(241, 245, 249);
        foreach ($rows as $r) {
            $pdf->SetFont('Arial', '', 7.2);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->SetXY($x + 3, $tableY);
            $pdf->Cell(($w / 2) - 3, $rowH, $r[0], 'B', 0, 'L');

            $pdf->SetFont('Arial', $r[2] ? 'B' : '', 7.5);
            if (!empty($r[3])) {
                $pdf->SetTextColor($r[3][0], $r[3][1], $r[3][2]);
            } elseif ($r[2]) {
                $pdf->SetTextColor(37, 99, 235); // #2563eb
            } else {
                $pdf->SetTextColor(15, 23, 42);
            }
            $pdf->Cell(($w / 2) - 3, $rowH, $r[1], 'B', 1, 'R');

            $tableY += $rowH;
        }

        // Catatan Khusus / Alert (jika ada)
        if ($catatan) {
            $pdf->SetFillColor(254, 242, 242); // #fef2f2
            $pdf->SetDrawColor(254, 205, 211); // #fecdd3
            $pdf->SetTextColor(159, 18, 57);   // #9f1239
            $pdf->SetFont('Arial', 'B', 6.5);
            $pdf->Rect($x + 2, $tableY + 1.5, $w - 4, 6.5, 'DF');
            $pdf->SetXY($x + 3, $tableY + 1.5);
            $pdf->Cell($w - 6, 6.5, '! Catatan: ' . $this->truncateText($pdf, $catatan, $w - 10), 0, 0, 'L');
        }
    }

    /**
     * Render kotak tanda tangan
     */
    protected function renderSignBox(
        \FPDF $pdf,
        float $x,
        float $y,
        float $w,
        string $roleTitle,
        string $personName,
        string $jobTitle,
        ?string $signaturePath = null
    ): void {
        $pdf->SetFont('Arial', '', 7.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, 4, $roleTitle, 0, 1, 'C');

        $lineY = $y + 22;

        // Render digital signature jika ada dan file fisiknya valid
        if ($signaturePath && file_exists($signaturePath)) {
            $this->renderSignatureImage($pdf, $signaturePath, $x, $y + 4.5, $w, 16.5);
        }

        // Garis tanda tangan
        $pdf->SetDrawColor(15, 23, 42);
        $pdf->SetLineWidth(0.3);
        $pdf->Line($x + 10, $lineY, $x + $w - 10, $lineY);

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetXY($x, $lineY + 1);
        $pdf->Cell($w, 4, $personName, 0, 1, 'C');

        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetX($x);
        $pdf->Cell($w, 3.5, $jobTitle, 0, 1, 'C');
    }

    /**
     * Render gambar tanda tangan digital pada area box tanda tangan FPDF
     */
    protected function renderSignatureImage(\FPDF $pdf, string $path, float $boxX, float $boxY, float $boxW, float $boxH): void
    {
        try {
            $imgInfo = @getimagesize($path);
            if (!$imgInfo) {
                return;
            }

            $type = $imgInfo[2];
            $renderPath = $path;

            // Jika format WebP, konversi ke file PNG temporary di sys temp (langsung dihapus usai render)
            if ($type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
                $tempPng = @tempnam(sys_get_temp_dir(), 'kpr_sig_');
                if ($tempPng) {
                    $tempPngFile = $tempPng . '.png';
                    @unlink($tempPng);
                    $im = @imagecreatefromwebp($path);
                    if ($im) {
                        imagepng($im, $tempPngFile);
                        imagedestroy($im);
                    }
                    if (file_exists($tempPngFile)) {
                        $this->ephemeralTempFiles[] = $tempPngFile;
                        $renderPath = $tempPngFile;
                        $imgInfo = @getimagesize($renderPath);
                    }
                }
            }

            if (!in_array($imgInfo[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG])) {
                return;
            }

            $origW = $imgInfo[0];
            $origH = $imgInfo[1];
            if ($origW <= 0 || $origH <= 0) {
                return;
            }

            $maxW = $boxW - 16; // margin kiri-kanan
            $maxH = $boxH;
            $scale = min($maxW / $origW, $maxH / $origH, 1.0);
            $renderW = $origW * $scale;
            $renderH = $origH * $scale;

            $renderX = $boxX + ($boxW - $renderW) / 2;
            $renderY = $boxY + ($boxH - $renderH) / 2;

            $pdf->Image($renderPath, $renderX, $renderY, $renderW, $renderH);
        } catch (\Throwable $e) {
            // Abaikan error agar dokumen tetap dapat digenerate
        }
    }

    /**
     * Dapatkan path fisik file foto dari berbagai kemungkinan disk/path
     */
    public function resolveImagePath(?string $path): ?string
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

        $publicStorage = public_path('storage/' . $clean);
        if (file_exists($publicStorage)) {
            return $publicStorage;
        }

        $rawStorage = storage_path('app/public/' . $clean);
        if (file_exists($rawStorage)) {
            return $rawStorage;
        }

        if (file_exists($clean)) {
            return $clean;
        }

        return null;
    }

    /**
     * Optimasi ukuran gambar khusus untuk embed PDF (Downsample max 800px, 78% JPEG).
     * Mencegah "Allowed memory size exhausted" ketika memproses ratusan foto kamera ponsel beresolusi tinggi.
     */
    protected function getOptimizedImageForPdf(string $originalPath): string
    {
        if (!extension_loaded('gd') || !file_exists($originalPath)) {
            return $originalPath;
        }

        $imgInfo = @getimagesize($originalPath);
        if (!$imgInfo) {
            return $originalPath;
        }

        $origW = $imgInfo[0];
        $origH = $imgInfo[1];
        $type  = $imgInfo[2];

        // Jika resolusi dan ukuran berkas sudah cukup ringkas, gunakan langsung
        if ($origW <= 800 && $origH <= 800 && filesize($originalPath) < 250 * 1024) {
            return $originalPath;
        }

        $tmpBase = @tempnam(sys_get_temp_dir(), 'kpr_pdf_');
        if (! $tmpBase) {
            return $originalPath;
        }
        $thumbPath = $tmpBase . '.jpg';
        @unlink($tmpBase);

        $maxDim = 800;
        $scale = min($maxDim / $origW, $maxDim / $origH, 1.0);
        $newW = max(1, (int) round($origW * $scale));
        $newH = max(1, (int) round($origH * $scale));

        $src = null;
        if ($type === IMAGETYPE_JPEG) {
            $src = @imagecreatefromjpeg($originalPath);
        } elseif ($type === IMAGETYPE_PNG) {
            $src = @imagecreatefrompng($originalPath);
        }

        if (!$src) {
            return $originalPath;
        }

        // Koreksi orientasi EXIF jika foto diambil vertikal/portrait dari kamera HP
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            try {
                $exif = @exif_read_data($originalPath);
                if (!empty($exif['Orientation'])) {
                    switch ($exif['Orientation']) {
                        case 3:
                            $rotated = @imagerotate($src, 180, 0);
                            if ($rotated) { imagedestroy($src); $src = $rotated; }
                            break;
                        case 6:
                            $rotated = @imagerotate($src, -90, 0);
                            if ($rotated) {
                                imagedestroy($src);
                                $src = $rotated;
                                $tmpW = $newW; $newW = $newH; $newH = $tmpW;
                                $tmpO = $origW; $origW = $origH; $origH = $tmpO;
                            }
                            break;
                        case 8:
                            $rotated = @imagerotate($src, 90, 0);
                            if ($rotated) {
                                imagedestroy($src);
                                $src = $rotated;
                                $tmpW = $newW; $newW = $newH; $newH = $tmpW;
                                $tmpO = $origW; $origW = $origH; $origH = $tmpO;
                            }
                            break;
                    }
                }
            } catch (\Throwable $e) {}
        }

        $dst = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, imagesx($src), imagesy($src));
        imagejpeg($dst, $thumbPath, 78);

        imagedestroy($src);
        imagedestroy($dst);

        if (file_exists($thumbPath)) {
            $this->ephemeralTempFiles[] = $thumbPath;
            return $thumbPath;
        }

        return $originalPath;
    }

    /**
     * Hapus semua file sementara yang dibuat selama merender PDF agar storage server tetap 0 byte sisa.
     */
    protected function cleanupEphemeralFiles(): void
    {
        foreach ($this->ephemeralTempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->ephemeralTempFiles = [];
    }

    /**
     * Potong string jika melebihi lebar cell agar tidak overflow
     */
    protected function truncateText(\FPDF $pdf, string $text, float $maxWidth): string
    {
        if ($pdf->GetStringWidth($text) <= $maxWidth) {
            return $text;
        }
        while ($pdf->GetStringWidth($text . '...') > $maxWidth && mb_strlen($text) > 0) {
            $text = mb_substr($text, 0, -1);
        }
        return $text . '...';
    }
}
