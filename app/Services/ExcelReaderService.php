<?php

namespace App\Services;

use Carbon\Carbon;
use ZipArchive;

class ExcelReaderService
{
    /**
     * Parse file Excel (.xlsx, .xls, .csv) menjadi array baris [ [col0, col1, ...], ... ]
     */
    public function parse(string $filePath, ?string $originalName = null): array
    {
        $ext = strtolower(pathinfo($originalName ?? $filePath, PATHINFO_EXTENSION));

        // Cek apakah file merupakan file ZIP (format standar .xlsx)
        $fh = @fopen($filePath, 'rb');
        $magic = $fh ? fread($fh, 4) : '';
        if ($fh) fclose($fh);

        $isZip = ($magic === "PK\x03\x04");

        if ($isZip || $ext === 'xlsx') {
            return $this->parseXlsx($filePath);
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            return $this->parseCsv($filePath);
        }

        // Cek apakah .xls berbasis HTML/XML
        $content = @file_get_contents($filePath, false, null, 0, 4096);
        if ($content && (stripos($content, '<table') !== false || stripos($content, '<html') !== false || stripos($content, '<?xml') !== false)) {
            return $this->parseHtmlOrXml($filePath);
        }

        // Fallback: coba CSV parser
        return $this->parseCsv($filePath);
    }

    /**
     * Parse native OpenXML (.xlsx) menggunakan ZipArchive bawaan PHP
     */
    public function parseXlsx(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException("Gagal membuka arsip file Excel (.xlsx).");
        }

        // 1. Ekstrak Shared Strings
        $sharedStrings = [];
        $sstContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($sstContent !== false) {
            $xml = @simplexml_load_string($sstContent);
            if ($xml) {
                foreach ($xml->si as $si) {
                    $text = '';
                    if (isset($si->t)) {
                        $text .= (string)$si->t;
                    } elseif (isset($si->r)) {
                        foreach ($si->r as $r) {
                            $text .= (string)$r->t;
                        }
                    }
                    $sharedStrings[] = $text;
                }
            }
        }

        // 2. Temukan lembar kerja utama (sheet 1)
        $sheetXmlContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXmlContent === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                    $sheetXmlContent = $zip->getFromIndex($i);
                    break;
                }
            }
        }

        if ($sheetXmlContent === false) {
            $zip->close();
            throw new \RuntimeException("Lembar kerja Excel (worksheet) tidak ditemukan di dalam file.");
        }

        $xml = @simplexml_load_string($sheetXmlContent);
        $rows = [];

        if ($xml && isset($xml->sheetData->row)) {
            foreach ($xml->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $c) {
                    $ref = (string)$c['r'];
                    $colIndex = $this->colLetterToIndex($ref);

                    $type = (string)$c['t'];
                    $val = '';
                    if ($type === 's') {
                        $idx = (int)$c->v;
                        $val = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = (string)$c->is->t;
                    } else {
                        $val = (string)$c->v;
                    }

                    $cells[$colIndex] = trim((string)$val);
                }

                if (!empty($cells)) {
                    $maxKey = max(array_keys($cells));
                    $rowArr = [];
                    for ($k = 0; $k <= $maxKey; $k++) {
                        $rowArr[$k] = $cells[$k] ?? '';
                    }
                    $rows[] = $rowArr;
                }
            }
        }

        $zip->close();
        return $rows;
    }

    /**
     * Parse file CSV (Otomatis mendeteksi delimiter: koma, titik koma, atau tab)
     */
    public function parseCsv(string $filePath): array
    {
        $rows = [];
        $fh = @fopen($filePath, 'r');
        if (! $fh) {
            return $rows;
        }

        // Deteksi delimiter dari baris pertama
        $firstLine = fgets($fh);
        rewind($fh);

        $delimiter = ',';
        if ($firstLine !== false) {
            $countComma = substr_count($firstLine, ',');
            $countSemi = substr_count($firstLine, ';');
            $countTab = substr_count($firstLine, "\t");

            if ($countSemi > $countComma && $countSemi >= $countTab) {
                $delimiter = ';';
            } elseif ($countTab > $countComma && $countTab > $countSemi) {
                $delimiter = "\t";
            }
        }

        while (($data = fgetcsv($fh, 0, $delimiter)) !== false) {
            // Bersihkan BOM jika ada di sel pertama
            if (!empty($data) && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
            }
            $cleanRow = array_map(fn($v) => trim((string)$v), $data);
            if (!empty(array_filter($cleanRow, fn($v) => $v !== ''))) {
                $rows[] = $cleanRow;
            }
        }
        fclose($fh);

        return $rows;
    }

    /**
     * Parse file HTML/XML yang disimpan dengan ekstensi .xls
     */
    public function parseHtmlOrXml(string $filePath): array
    {
        $content = file_get_contents($filePath);
        $rows = [];

        // Coba ekstrak tabel HTML
        if (preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $content, $trMatches)) {
            foreach ($trMatches[1] as $tr) {
                if (preg_match_all('/<(?:td|th)[^>]*>(.*?)<\/(?:td|th)>/is', $tr, $tdMatches)) {
                    $row = [];
                    foreach ($tdMatches[1] as $cell) {
                        $cellClean = html_entity_decode(strip_tags($cell), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $row[] = trim($cellClean);
                    }
                    if (!empty(array_filter($row, fn($v) => $v !== ''))) {
                        $rows[] = $row;
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * Konversi koordinat cell (misal 'A1' -> 0, 'B1' -> 1, 'AA1' -> 26)
     */
    protected function colLetterToIndex(string $cellRef): int
    {
        if (preg_match('/^([A-Z]+)\d+$/i', $cellRef, $m)) {
            $col = strtoupper($m[1]);
            $len = strlen($col);
            $num = 0;
            for ($i = 0; $i < $len; $i++) {
                $num = $num * 26 + (ord($col[$i]) - ord('A') + 1);
            }
            return $num - 1;
        }
        return 0;
    }

    /**
     * Parser Tanggal Cerdas (Mendukung Excel serial date, m/d/Y, d/m/Y, Y-m-d)
     */
    public static function parseDate(mixed $val, string $fallbackFormat = 'm/d/Y'): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }

        // 1. Cek Excel Serial Date (e.g. 46054 untuk 2026-02-01)
        if (is_numeric($val) && (float)$val > 20000 && (float)$val < 80000) {
            $unix = ((float)$val - 25569) * 86400;
            return gmdate('Y-m-d', (int)round($unix));
        }

        $str = trim((string)$val);
        if ($str === '') {
            return null;
        }

        // 2. Format YYYY-MM-DD atau YYYY/MM/DD
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $str, $m)) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }

        // 3. Format D/M/Y atau M/D/Y (misal 2/1/2026 atau 2/13/2026)
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $str, $m)) {
            $p1 = (int)$m[1];
            $p2 = (int)$m[2];
            $year = (int)$m[3];

            if ($p1 > 12 && $p2 <= 12) {
                // p1 adalah Hari, p2 adalah Bulan (e.g. 23/02/2026)
                return sprintf('%04d-%02d-%02d', $year, $p2, $p1);
            }
            if ($p2 > 12 && $p1 <= 12) {
                // p1 adalah Bulan, p2 adalah Hari (e.g. 02/23/2026)
                return sprintf('%04d-%02d-%02d', $year, $p1, $p2);
            }

            // Keduanya <= 12: gunakan fallbackFormat (default M/D/Y sesuai gambar contoh 2/1/2026)
            if ($fallbackFormat === 'd/m/Y') {
                return sprintf('%04d-%02d-%02d', $year, $p2, $p1);
            } else {
                return sprintf('%04d-%02d-%02d', $year, $p1, $p2);
            }
        }

        // 4. Fallback dengan Carbon
        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Parser Angka Stand Meter (Toleran terhadap koma, titik ribuan, atau spasi)
     */
    public static function parseDecimal(mixed $val): ?float
    {
        if ($val === null || $val === '') {
            return null;
        }
        if (is_numeric($val)) {
            return (float)$val;
        }

        $str = trim((string)$val);
        // Hapus karakter non angka, titik, koma
        $str = preg_replace('/[^\d.,+-]/', '', $str);
        if ($str === '' || $str === '-' || $str === '+') {
            return null;
        }

        $lastDot = strrpos($str, '.');
        $lastComma = strrpos($str, ',');
        if ($lastDot !== false && $lastComma !== false) {
            if ($lastComma > $lastDot) {
                // Titik adalah ribuan, koma adalah desimal (misal 10.271,856)
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                // Koma adalah ribuan, titik adalah desimal (misal 10,271.856)
                $str = str_replace(',', '', $str);
            }
        } elseif ($lastComma !== false) {
            // Koma sebagai desimal (misal 10271,86)
            $str = str_replace(',', '.', $str);
        }

        return is_numeric($str) ? (float)$str : null;
    }

    /**
     * Generate file template Excel (.xlsx) siap pakai untuk Water Meter Public Area
     */
    public function generateWaterTemplateXlsx(?int $year = null, ?int $month = null): string
    {
        $year = $year ?? (int)date('Y');
        $month = $month ?? (int)date('n');

        $tempFile = tempnam(sys_get_temp_dir(), 'kpr_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        // [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStringItem+xml"/>' .
            '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        // xl/_rels/workbook.xml.rels
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>' .
            '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        // xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<sheets><sheet name="Water Meter PA" sheetId="1" r:id="rId1" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/></sheets>' .
            '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Header string (Persis sesuai gambar lampiran pengguna)
        $sharedStrings = [
            'Tanggal',
            'Water meter Cooling Tower 12A',
            'Water Meter Toilet Sky Lobby 11 & Musholla 12',
            'Water meter Pantry office',
        ];

        // Buat baris tanggal sesuai jumlah hari dalam bulan terpilih
        $daysInMonth = (int)date('t', strtotime(sprintf('%04d-%02d-01', $year, $month)));
        $dateStrings = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = sprintf('%d/%d/%d', $month, $d, $year); // Format M/d/YYYY persis lampiran
            $sharedStrings[] = $dateStr;
            $dateStrings[$d] = count($sharedStrings) - 1;
        }

        // Shared strings XML
        $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($sharedStrings) . '" uniqueCount="' . count($sharedStrings) . '">';
        foreach ($sharedStrings as $str) {
            $sstXml .= '<si><t>' . htmlspecialchars($str, ENT_XML1) . '</t></si>';
        }
        $sstXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sstXml);

        // Sheet1 XML
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        // Header
        $sheetXml .= '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c></row>';

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $rowNum = $d + 1;
            $sIdx = $dateStrings[$d];
            $sheetXml .= "<row r=\"{$rowNum}\"><c r=\"A{$rowNum}\" t=\"s\"><v>{$sIdx}</v></c><c r=\"B{$rowNum}\"/><c r=\"C{$rowNum}\"/><c r=\"D{$rowNum}\"/></row>";
        }
        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();
        $content = file_get_contents($tempFile);
        @unlink($tempFile);

        return $content;
    }

    /**
     * Generate file template Excel (.xlsx) siap pakai untuk Main Water Meter Gedung
     */
    public function generateMainWaterTemplateXlsx(?int $year = null, ?int $month = null): string
    {
        $year = $year ?? (int)date('Y');
        $month = $month ?? (int)date('n');

        $tempFile = tempnam(sys_get_temp_dir(), 'kpr_mainwater_');
        $zip = new ZipArchive();
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStringItem+xml"/>' .
            '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>' .
            '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<sheets><sheet name="Water Meter" sheetId="1" r:id="rId1" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/></sheets>' .
            '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Header string (Persis sesuai gambar lampiran 2: Tanggal | Main Water meter Transfer Pump  Lt B1)
        $sharedStrings = [
            'Tanggal',
            'Main Water meter Transfer Pump  Lt B1',
        ];

        $daysInMonth = (int)date('t', strtotime(sprintf('%04d-%02d-01', $year, $month)));
        $dateStrings = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = sprintf('%d/%d/%d', $month, $d, $year);
            $sharedStrings[] = $dateStr;
            $dateStrings[$d] = count($sharedStrings) - 1;
        }

        $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($sharedStrings) . '" uniqueCount="' . count($sharedStrings) . '">';
        foreach ($sharedStrings as $str) {
            $sstXml .= '<si><t>' . htmlspecialchars($str, ENT_XML1) . '</t></si>';
        }
        $sstXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sstXml);

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $sheetXml .= '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row>';

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $rowNum = $d + 1;
            $sIdx = $dateStrings[$d];
            $sheetXml .= "<row r=\"{$rowNum}\"><c r=\"A{$rowNum}\" t=\"s\"><v>{$sIdx}</v></c><c r=\"B{$rowNum}\"/></row>";
        }
        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();
        $content = file_get_contents($tempFile);
        @unlink($tempFile);

        return $content;
    }

    /**
     * Parser Jam Cerdas (Mendukung Excel decimal fraction 0.6667, format '16.00', '18:42', atau '18:42:00').
     */
    public static function parseTime(mixed $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }

        // Excel fractional time (0.0 <= t < 1.0)
        if (is_numeric($val)) {
            $num = (float) $val;
            if ($num >= 0 && $num < 1) {
                $totalMinutes = (int) round($num * 1440);
                $hours = intdiv($totalMinutes, 60) % 24;
                $mins = $totalMinutes % 60;

                return sprintf('%02d:%02d', $hours, $mins);
            }
        }

        $str = trim((string) $val);
        if ($str === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[:.](\d{2})(?:[:.]\d{2})?/', $str, $m)) {
            $h = (int) $m[1];
            $i = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $i >= 0 && $i <= 59) {
                return sprintf('%02d:%02d', $h, $i);
            }
        }

        return null;
    }

    /**
     * Parser tanggal fleksibel untuk laporan bulanan Elevator (mendukung angka tanggal 1..31 maupun tanggal penuh).
     */
    public static function parseCallbackDate(mixed $val, int $defaultYear, int $defaultMonth): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }

        $str = trim((string) $val);
        if ($str === '') {
            return null;
        }

        // Jika berisi angka hari bulan saja (contoh template Excel: "11", "16", "17")
        if (preg_match('/^\d{1,2}$/', $str)) {
            $day = (int) $str;
            if ($day >= 1 && $day <= 31) {
                $maxDay = (int) date('t', strtotime(sprintf('%04d-%02d-01', $defaultYear, $defaultMonth)));
                $day = min($day, $maxDay);

                return sprintf('%04d-%02d-%02d', $defaultYear, $defaultMonth, $day);
            }
        }

        return static::parseDate($str, 'd/m/Y');
    }

    /**
     * Deteksi periode Bulan & Tahun dari header dokumen Excel (contoh: "NOVEMBER 2026" pada sel E5).
     */
    public static function detectMonthYearFromRows(array $rows): ?array
    {
        $monthMap = [
            'januari' => 1, 'january' => 1, 'jan' => 1,
            'februari' => 2, 'february' => 2, 'pebruari' => 2, 'feb' => 2,
            'maret' => 3, 'march' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'june' => 6, 'jun' => 6,
            'juli' => 7, 'july' => 7, 'jul' => 7,
            'agustus' => 8, 'august' => 8, 'aug' => 8, 'agt' => 8,
            'september' => 9, 'sep' => 9, 'sept' => 9,
            'oktober' => 10, 'october' => 10, 'okt' => 10, 'oct' => 10,
            'november' => 11, 'nopember' => 11, 'nov' => 11,
            'desember' => 12, 'december' => 12, 'des' => 12, 'dec' => 12,
        ];

        $scanLimit = min(count($rows), 15);
        for ($r = 0; $r < $scanLimit; $r++) {
            foreach ($rows[$r] ?? [] as $cell) {
                $text = strtolower(trim((string) $cell));
                if ($text === '') {
                    continue;
                }

                // Cek format "NOVEMBER 2026"
                if (preg_match('/([a-z]+)\s+(\d{4})/', $text, $m)) {
                    $mon = $monthMap[$m[1]] ?? null;
                    $yr = (int) $m[2];
                    if ($mon && $yr >= 2000 && $yr <= 2100) {
                        return ['year' => $yr, 'month' => $mon];
                    }
                }

                // Cek format Excel serial date pada sel header bulan (e.g., E5 bertipe date formatted "MMMM YYYY")
                if (is_numeric($text) && (float) $text > 40000 && (float) $text < 80000) {
                    $iso = static::parseDate($text);
                    if ($iso && preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $iso, $dm)) {
                        return ['year' => (int) $dm[1], 'month' => (int) $dm[2]];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Generate file template Excel (.xlsx) Call Back Report sesuai struktur lampiran Corrective Maintenance Log.
     */
    public function generateCallbackTemplateXlsx(string $brand, int $year, int $month): string
    {
        $brandUpper = strtoupper($brand);
        $monthName = strtoupper(Carbon::createFromDate($year, $month, 1)->locale('en')->translatedFormat('F Y'));
        $lastDayDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();
        $lastDayLabel = 'Jakarta, ' . $lastDayDate->day . ' ' . $lastDayDate->locale('en')->format('F Y');
        $sampleDay = min(11, (int) $lastDayDate->day);
        $brandUnits = \App\Models\ElevatorCallback::allowedUnits($brand);
        $sampleUnit1 = $brandUnits[0] ?? ($brand === 'hyundai' ? 'BRP 01' : 'BRS');
        $sampleUnit2 = $brandUnits[1] ?? $sampleUnit1;
        $validUnitsHint = 'Unit ' . ucfirst($brand) . ': ' . implode(', ', $brandUnits);

        $tempFile = tempnam(sys_get_temp_dir(), 'kpr_cb_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
            '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>' .
            '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
            '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets><sheet name="Elevator" sheetId="1" r:id="rId1"/></sheets>' .
            '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Styles OOXML lengkap sesuai ECMA-376 agar Microsoft Excel membuka file tanpa repair prompt
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<fonts count="3">' .
            '<font><sz val="11"/><name val="Calibri"/></font>' .
            '<font><b/><sz val="11"/><name val="Calibri"/></font>' .
            '<font><b/><sz val="12"/><name val="Calibri"/></font>' .
            '</fonts>' .
            '<fills count="4">' .
            '<fill><patternFill patternType="none"/></fill>' .
            '<fill><patternFill patternType="gray125"/></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FFC5E0B4"/></patternFill></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FFE2EFDA"/></patternFill></fill>' .
            '</fills>' .
            '<borders count="2">' .
            '<border><left/><right/><top/><bottom/><diagonal/></border>' .
            '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>' .
            '</borders>' .
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
            '<cellXfs count="7">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' .
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' .
            '<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>' .
            '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' .
            '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .
            '</cellXfs>' .
            '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>' .
            '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        $strings = [];
        $refCount = 0;
        $strCell = function (string $col, int $rowNum, string $val, int $style = 3) use (&$strings, &$refCount): string {
            if ($val === '') {
                return "<c r=\"{$col}{$rowNum}\" s=\"{$style}\"/>";
            }
            $pos = array_search($val, $strings, true);
            if ($pos === false) {
                $strings[] = $val;
                $pos = count($strings) - 1;
            }
            $refCount++;

            return "<c r=\"{$col}{$rowNum}\" t=\"s\" s=\"{$style}\"><v>{$pos}</v></c>";
        };

        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P'];
        $blankBorderedRow = function (int $rowNum) use ($cols): string {
            $xml = '';
            foreach ($cols as $col) {
                $xml .= "<c r=\"{$col}{$rowNum}\" s=\"3\"/>";
            }

            return "<row r=\"{$rowNum}\">{$xml}</row>";
        };

        $sectionRow = function (int $rowNum, string $title) use ($cols, $strCell): string {
            $xml = $strCell('A', $rowNum, $title, 2);
            foreach (array_slice($cols, 1) as $col) {
                $xml .= "<c r=\"{$col}{$rowNum}\" s=\"2\"/>";
            }

            return "<row r=\"{$rowNum}\">{$xml}</row>";
        };

        $dataRow = function (int $rowNum, int $no, string $ticket, int $dayDown, string $unit, string $desc, string $indicator, string $errorCode, string $timeOut, string $timeReturn, int $dayRepair, string $action, string $picKpr, string $picBsl) use ($strCell): string {
            return "<row r=\"{$rowNum}\">" .
                "<c r=\"A{$rowNum}\" s=\"4\"><v>{$no}</v></c>" .
                $strCell('B', $rowNum, $ticket, 4) .
                "<c r=\"C{$rowNum}\" s=\"4\"><v>{$dayDown}</v></c>" .
                $strCell('D', $rowNum, $unit, 4) .
                $strCell('E', $rowNum, $desc, 3) .
                $strCell('F', $rowNum, $indicator, 3) .
                $strCell('G', $rowNum, $errorCode, 4) .
                $strCell('H', $rowNum, $timeOut, 4) .
                $strCell('I', $rowNum, $timeReturn, 4) .
                "<c r=\"J{$rowNum}\" s=\"4\"><v>{$dayRepair}</v></c>" .
                $strCell('K', $rowNum, $action, 3) .
                $strCell('L', $rowNum, $picKpr, 3) .
                $strCell('M', $rowNum, $picBsl, 3) .
                "<c r=\"N{$rowNum}\" s=\"4\"/>" .
                "<c r=\"O{$rowNum}\" s=\"4\"/>" .
                "<c r=\"P{$rowNum}\" s=\"4\"/>" .
                '</row>';
        };

        $rowsXml = [];

        // Row 3-5 Kop Laporan
        $rowsXml[] = '<row r="3">' . $strCell('E', 3, 'CORRECTIVE MAINTENANCE LOG', 5) . '</row>';
        $rowsXml[] = '<row r="4">' .
            $strCell('A', 4, 'Division: Kempinski Private Residences', 6) .
            $strCell('E', 4, "WORKS : ELEVATOR {$brandUpper} KEMPINSKI RESIDENCE", 5) .
            '</row>';
        $rowsXml[] = '<row r="5">' .
            $strCell('A', 5, 'Dept : E&M', 6) .
            $strCell('E', 5, $monthName, 5) .
            $strCell('L', 5, $validUnitsHint, 0) .
            '</row>';

        $vendorPicCol = $brand === 'hyundai' ? 'PIC Hyundai' : 'PIC BSL';

        // Row 6 Header 16 Kolom A..P
        $headers = [
            'A' => 'No',
            'B' => 'No. Ticket',
            'C' => 'Date of Breakdown',
            'D' => 'Elevator',
            'E' => 'Description of Malfunction',
            'F' => 'Indicator At Panel',
            'G' => 'Error Code',
            'H' => 'Time Out of Service',
            'I' => 'Time of Return to Service',
            'J' => 'Date of Repair Completion',
            'K' => 'Type of Corrective Action',
            'L' => 'PIC KPR',
            'M' => $vendorPicCol,
            'N' => 'Picture 1',
            'O' => 'Picture 2',
            'P' => 'Picture 3',
        ];
        $hdrCells = '';
        foreach ($headers as $col => $text) {
            $hdrCells .= $strCell($col, 6, $text, 1);
        }
        $rowsXml[] = '<row r="6" ht="30" customHeight="1">' . $hdrCells . '</row>';

        // Section 1: BREAKDOWNS + contoh baris
        $rowsXml[] = $sectionRow(7, 'BREAKDOWNS');
        $rowsXml[] = $dataRow(
            8,
            1,
            'TCK-001',
            $sampleDay,
            $sampleUnit1,
            'Contoh: Pintu tidak mau menutup di lantai 26',
            'Normal',
            '',
            '16:00',
            '17:30',
            $sampleDay,
            'Contoh: Cleaning sensor pintu dan rail pintu oleh tim teknisi, kondisi unit kembali normal.',
            'KPR Eng',
            'Tim Vendor'
        );

        // Section 2: INCONVENIENCES + contoh baris
        $rowsXml[] = $sectionRow(9, 'INCONVENIENCES');
        $rowsXml[] = $dataRow(
            10,
            1,
            '',
            $sampleDay,
            $sampleUnit2,
            'Contoh: Display lantai error / lift shaking',
            'Normal',
            '',
            '14:10',
            '14:25',
            $sampleDay,
            'Contoh: Penggantian modul display oleh teknisi vendor, test fungsi normal.',
            'KPR Eng',
            'Tim Vendor'
        );

        // Section 3 & 4 dengan baris siap isi
        $rowsXml[] = $sectionRow(11, 'ENTRAPMENTS');
        $rowsXml[] = $blankBorderedRow(12);
        $rowsXml[] = $sectionRow(13, 'Internal Problem');
        $rowsXml[] = $blankBorderedRow(14);

        // Footer tanda tangan
        $rowsXml[] = '<row r="17">' . $strCell('D', 17, $lastDayLabel, 0) . '</row>';
        $rowsXml[] = '<row r="18">' . $strCell('D', 18, 'Prepared by,', 0) . $strCell('G', 18, 'Acknowledge by,', 0) . '</row>';
        $rowsXml[] = '<row r="22">' . $strCell('D', 22, 'Spv Engineering', 6) . $strCell('G', 22, 'Chief Engineering', 6) . $strCell('J', 22, 'Asst. Manager Engineering', 6) . '</row>';

        $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $refCount . '" uniqueCount="' . count($strings) . '">';
        foreach ($strings as $str) {
            $sstXml .= '<si><t xml:space="preserve">' . htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></si>';
        }
        $sstXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sstXml);

        $colsXml = '<cols>' .
            '<col min="1" max="1" width="6" customWidth="1"/>' .
            '<col min="2" max="2" width="14" customWidth="1"/>' .
            '<col min="3" max="3" width="16" customWidth="1"/>' .
            '<col min="4" max="4" width="13" customWidth="1"/>' .
            '<col min="5" max="5" width="38" customWidth="1"/>' .
            '<col min="6" max="6" width="24" customWidth="1"/>' .
            '<col min="7" max="7" width="13" customWidth="1"/>' .
            '<col min="8" max="8" width="16" customWidth="1"/>' .
            '<col min="9" max="9" width="17" customWidth="1"/>' .
            '<col min="10" max="10" width="18" customWidth="1"/>' .
            '<col min="11" max="11" width="48" customWidth="1"/>' .
            '<col min="12" max="12" width="15" customWidth="1"/>' .
            '<col min="13" max="13" width="15" customWidth="1"/>' .
            '<col min="14" max="16" width="13" customWidth="1"/>' .
            '</cols>';

        $mergesXml = '<mergeCells count="9">' .
            '<mergeCell ref="E3:K3"/>' .
            '<mergeCell ref="A4:D4"/>' .
            '<mergeCell ref="E4:K4"/>' .
            '<mergeCell ref="E5:K5"/>' .
            '<mergeCell ref="A7:C7"/>' .
            '<mergeCell ref="A9:C9"/>' .
            '<mergeCell ref="A11:C11"/>' .
            '<mergeCell ref="A13:C13"/>' .
            '<mergeCell ref="G18:J18"/>' .
            '</mergeCells>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            $colsXml .
            '<sheetData>' . implode('', $rowsXml) . '</sheetData>' .
            $mergesXml .
            '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();
        $content = file_get_contents($tempFile);
        @unlink($tempFile);

        return $content;
    }

    /**
     * Generate file Excel (.xlsx) kWh Meter PA sesuai template ELECTRICITY PUBLIC AREA terlampir.
     */
    public function generateKwhPaExportXlsx(Carbon $startDate, Carbon $endDate, $readings, array $usageSummary = []): string
    {
        $meters = \App\Models\PublicAreaMeterReading::kwhPaMeters();
        $byDateAndKey = [];
        foreach ($readings as $r) {
            $dKey = $r->tanggal instanceof Carbon ? $r->tanggal->format('Y-m-d') : substr((string) $r->tanggal, 0, 10);
            $byDateAndKey[$dKey][$r->meter_key] = $r;
        }

        $indoMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $fmtIndoDate = function (Carbon $dt) use ($indoMonths): string {
            return sprintf('%02d %s %04d', $dt->day, $indoMonths[$dt->month] ?? $dt->format('F'), $dt->year);
        };

        $tempFile = tempnam(sys_get_temp_dir(), 'kpr_kwhpa_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
            '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>' .
            '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>' .
            '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
            '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets>' .
            '<sheet name="Sheet1" sheetId="1" r:id="rId1"/>' .
            '<sheet name="Rekap Pemakaian" sheetId="2" r:id="rId2"/>' .
            '</sheets>' .
            '</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);

        // Style indexes:
        // 0: default
        // 1: Yellow top banner ELECTRICITY PUBLIC AREA (#FFFF00, bold 12pt center border)
        // 2: Column header wrapped center border bold
        // 3: Date column B center border
        // 4: Numeric 7 decimals (0.0000000) right border
        // 5: Numeric 1 decimal (0.0) right border
        // 6: Left text border (Rekap sheet)
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<numFmts count="2">' .
            '<numFmt numFmtId="164" formatCode="0.0000000"/>' .
            '<numFmt numFmtId="165" formatCode="0.0"/>' .
            '</numFmts>' .
            '<fonts count="3">' .
            '<font><sz val="10"/><name val="Calibri"/></font>' .
            '<font><b/><sz val="10"/><name val="Calibri"/></font>' .
            '<font><b/><sz val="12"/><name val="Calibri"/></font>' .
            '</fonts>' .
            '<fills count="4">' .
            '<fill><patternFill patternType="none"/></fill>' .
            '<fill><patternFill patternType="gray125"/></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFF00"/></patternFill></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>' .
            '</fills>' .
            '<borders count="2">' .
            '<border><left/><right/><top/><bottom/><diagonal/></border>' .
            '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>' .
            '</borders>' .
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
            '<cellXfs count="7">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' .
            '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' .
            '<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>' .
            '</cellXfs>' .
            '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>' .
            '</styleSheet>';
        $zip->addFromString('xl/styles.xml', $styles);

        $strings = [];
        $refCount = 0;
        $strCell = function (string $col, int $rowNum, string $val, int $style) use (&$strings, &$refCount): string {
            if ($val === '') {
                return "<c r=\"{$col}{$rowNum}\" s=\"{$style}\"/>";
            }
            $pos = array_search($val, $strings, true);
            if ($pos === false) {
                $strings[] = $val;
                $pos = count($strings) - 1;
            }
            $refCount++;

            return "<c r=\"{$col}{$rowNum}\" t=\"s\" s=\"{$style}\"><v>{$pos}</v></c>";
        };

        $allCols = array_merge(['B'], array_values(array_map(fn ($m) => $m['col'], $meters)));

        // === SHEET 1: EXACT ELECTRICITY PUBLIC AREA MATRIX ===
        $rows1 = [];

        // Row 3: B3:B5 Tanggal, C3:M3 ELECTRICITY PUBLIC AREA (#FFFF00)
        $r3 = $strCell('B', 3, 'Tanggal', 2) . $strCell('C', 3, 'ELECTRICITY PUBLIC AREA', 1);
        foreach (['D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'] as $col) {
            $r3 .= "<c r=\"{$col}3\" s=\"1\"/>";
        }
        $rows1[] = '<row r="3" ht="24" customHeight="1">' . $r3 . '</row>';

        // Row 4: B4 empty border (part of B3:B5), C4..M4 headers
        $r4 = '<c r="B4" s="2"/>';
        foreach ($meters as $meta) {
            $r4 .= $strCell($meta['col'], 4, $meta['excel_header'], 2);
        }
        $rows1[] = '<row r="4" ht="28" customHeight="1">' . $r4 . '</row>';

        // Row 5: B5..M5 empty bordered cells for merged headers
        $r5 = '';
        foreach ($allCols as $col) {
            $r5 .= "<c r=\"{$col}5\" s=\"2\"/>";
        }
        $rows1[] = '<row r="5" ht="22" customHeight="1">' . $r5 . '</row>';

        // Rows 6+: Each calendar date from startDate to endDate
        $cursor = $startDate->copy()->startOfDay();
        $endDay = $endDate->copy()->startOfDay();
        $rowNum = 6;
        while ($cursor->lte($endDay)) {
            $dKey = $cursor->format('Y-m-d');
            $dayEntries = $byDateAndKey[$dKey] ?? [];
            $cellsXml = $strCell('B', $rowNum, $fmtIndoDate($cursor), 3);

            foreach ($meters as $mKey => $meta) {
                $col = $meta['col'];
                $styleIdx = (($meta['decimals'] ?? 1) >= 7) ? 4 : 5;
                $rec = $dayEntries[$mKey] ?? null;

                if ($rec && $rec->exactStandValue() !== null) {
                    $numFormatted = \App\Models\PublicAreaMeterReading::formatActualValue($rec->exactStandValue(), true);
                    $cellsXml .= "<c r=\"{$col}{$rowNum}\" s=\"{$styleIdx}\"><v>{$numFormatted}</v></c>";
                } else {
                    $cellsXml .= "<c r=\"{$col}{$rowNum}\" s=\"{$styleIdx}\"/>";
                }
            }

            $rows1[] = '<row r="' . $rowNum . '" ht="18" customHeight="1">' . $cellsXml . '</row>';
            $cursor->addDay();
            $rowNum++;
        }

        $cols1Xml = '<cols>' .
            '<col min="1" max="1" width="3" customWidth="1"/>' .
            '<col min="2" max="2" width="19" customWidth="1"/>' .
            '<col min="3" max="13" width="21" customWidth="1"/>' .
            '</cols>';

        $merges1 = ['<mergeCell ref="B3:B5"/>', '<mergeCell ref="C3:M3"/>'];
        foreach ($meters as $meta) {
            $c = $meta['col'];
            $merges1[] = "<mergeCell ref=\"{$c}4:{$c}5\"/>";
        }

        $sheet1Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            $cols1Xml .
            '<sheetData>' . implode('', $rows1) . '</sheetData>' .
            '<mergeCells count="' . count($merges1) . '">' . implode('', $merges1) . '</mergeCells>' .
            '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);

        // === SHEET 2: REKAP PEMAKAIAN & STATISTIK PER PANEL ===
        $rows2 = [];
        $rows2[] = '<row r="1" ht="24" customHeight="1">' . $strCell('A', 1, 'REKAP PEMAKAIAN KWH METER PA (' . $fmtIndoDate($startDate) . ' s/d ' . $fmtIndoDate($endDate) . ')', 1) . '<c r="B1" s="1"/><c r="C1" s="1"/><c r="D1" s="1"/><c r="E1" s="1"/><c r="F1" s="1"/><c r="G1" s="1"/></row>';
        $hdr2 = [
            'A' => 'No',
            'B' => 'Nama Panel / Meter',
            'C' => 'Lokasi',
            'D' => 'Satuan',
            'E' => 'Stand Awal',
            'F' => 'Stand Akhir',
            'G' => 'Total Pemakaian',
        ];
        $hdr2Xml = '';
        foreach ($hdr2 as $col => $lbl) {
            $hdr2Xml .= $strCell($col, 2, $lbl, 2);
        }
        $rows2[] = '<row r="2" ht="24" customHeight="1">' . $hdr2Xml . '</row>';

        $rIdx = 3;
        $no = 1;
        foreach ($meters as $mKey => $meta) {
            $sum = $usageSummary[$mKey] ?? [];
            $styleIdx = 4;
            $firstVal = ($sum['first'] ?? null)?->exactStandValue();
            $lastVal = ($sum['last'] ?? null)?->exactStandValue();
            $totUsage = $sum['totalUsage'] ?? null;
            $fmtActual = fn ($v) => \App\Models\PublicAreaMeterReading::formatActualValue($v, true);

            $cXml = "<c r=\"A{$rIdx}\" s=\"3\"><v>{$no}</v></c>" .
                $strCell('B', $rIdx, $meta['name'], 6) .
                $strCell('C', $rIdx, $meta['location'], 3) .
                $strCell('D', $rIdx, $meta['unit'], 3) .
                ($firstVal !== null ? "<c r=\"E{$rIdx}\" s=\"{$styleIdx}\"><v>" . $fmtActual($firstVal) . '</v></c>' : "<c r=\"E{$rIdx}\" s=\"{$styleIdx}\"/>") .
                ($lastVal !== null ? "<c r=\"F{$rIdx}\" s=\"{$styleIdx}\"><v>" . $fmtActual($lastVal) . '</v></c>' : "<c r=\"F{$rIdx}\" s=\"{$styleIdx}\"/>") .
                ($totUsage !== null ? "<c r=\"G{$rIdx}\" s=\"{$styleIdx}\"><v>" . $fmtActual($totUsage) . '</v></c>' : "<c r=\"G{$rIdx}\" s=\"{$styleIdx}\"/>");

            $rows2[] = "<row r=\"{$rIdx}\" ht=\"18\" customHeight=\"1\">{$cXml}</row>";
            $rIdx++;
            $no++;
        }

        $cols2Xml = '<cols>' .
            '<col min="1" max="1" width="6" customWidth="1"/>' .
            '<col min="2" max="2" width="34" customWidth="1"/>' .
            '<col min="3" max="3" width="20" customWidth="1"/>' .
            '<col min="4" max="4" width="11" customWidth="1"/>' .
            '<col min="5" max="7" width="18" customWidth="1"/>' .
            '</cols>';
        $sheet2Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            $cols2Xml .
            '<sheetData>' . implode('', $rows2) . '</sheetData>' .
            '<mergeCells count="1"><mergeCell ref="A1:G1"/></mergeCells>' .
            '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2Xml);

        $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $refCount . '" uniqueCount="' . count($strings) . '">';
        foreach ($strings as $str) {
            $sstXml .= '<si><t xml:space="preserve">' . htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></si>';
        }
        $sstXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sstXml);

        $zip->close();
        $content = file_get_contents($tempFile);
        @unlink($tempFile);

        return $content;
    }
}
