@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '';
    $periodeLabel = $startDate->translatedFormat('d M Y') . ' s/d ' . $endDate->translatedFormat('d M Y');
    $judul = 'LOGSHEET TRAFO A, TRAFO B & SISTEM PENDINGIN RUANGAN (AC) — ' . strtoupper($periodeLabel);

    // Hitung Metrik Statistik Interval
    $tempsA = [];
    $tempsB = [];
    $suhuRuangList = [];
    $tripCount = 0;
    $alarmCount = 0;
    $fanOnCount = 0;

    foreach ($rows as $r) {
        $maxA = $r->maxSuhuTrafoA();
        $maxB = $r->maxSuhuTrafoB();
        if ($maxA !== null) $tempsA[] = $maxA;
        if ($maxB !== null) $tempsB[] = $maxB;
        if ($r->ac_suhu_ruangan !== null) $suhuRuangList[] = (float)$r->ac_suhu_ruangan;

        $highest = max($maxA ?? 0, $maxB ?? 0);
        if ($highest >= 135.0) $tripCount++;
        elseif ($highest >= 120.0) $alarmCount++;
        elseif ($highest >= 90.0) $fanOnCount++;
    }

    $avgA = count($tempsA) ? round(array_sum($tempsA) / count($tempsA), 1) : null;
    $maxA = count($tempsA) ? max($tempsA) : null;
    $minA = count($tempsA) ? min($tempsA) : null;

    $avgB = count($tempsB) ? round(array_sum($tempsB) / count($tempsB), 1) : null;
    $maxB = count($tempsB) ? max($tempsB) : null;
    $minB = count($tempsB) ? min($tempsB) : null;

    $avgRuang = count($suhuRuangList) ? round(array_sum($suhuRuangList) / count($suhuRuangList), 1) : null;
    $maxRuang = count($suhuRuangList) ? max($suhuRuangList) : null;
    $minRuang = count($suhuRuangList) ? min($suhuRuangList) : null;
@endphp
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="UTF-8">
<style>
    th, td { border: 1px solid #000; padding: 6px 8px; font-family: Calibri, Arial; font-size: 9pt; }
    th { background: #b91c1c; color: #fff; font-weight: bold; text-align: center; }
    .hdr-a { background: #ef4444; color: #ffffff; font-weight: bold; }
    .hdr-b { background: #f97316; color: #ffffff; font-weight: bold; }
    .hdr-ac { background: #0284c7; color: #ffffff; font-weight: bold; }
    .kpi-hdr { background: #991b1b; color: #ffffff; font-weight: bold; }
    .num { mso-number-format: "\#\,\#\#0\.0"; text-align: right; }
    .num0 { mso-number-format: "\#\,\#\#0"; text-align: right; }
</style>
</head>
<body>
<table>
    <tr><td colspan="23" style="border:0;font-size:14pt;font-weight:bold">{{ $judul }}</td></tr>
    <tr><td colspan="23" style="border:0;font-size:10pt;">Rentang Interval: {{ $periodeLabel }} (Maks. 12 Bulan)</td></tr>
    <tr><td colspan="23" style="border:0;font-size:10pt;">Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB oleh {{ auth()->user()->name }}</td></tr>
    <tr><td colspan="23" style="border:0;font-size:9.5pt;color:#b91c1c;font-weight:bold;">
        Pedoman Batas Suhu: TRIP ≥ 135°C (Kritis) · ALARM ≥ 120°C (Peringatan) · FAN ON ≥ 90°C (Kipas Nyala) · FAN OFF ≤ 70°C (Normal)
    </td></tr>
    <tr><td colspan="23" style="border:0"></td></tr>

    {{-- TABEL 1: RANGKUMAN STATISTIK --}}
    <tr><td colspan="23" class="kpi-hdr" style="font-size:11pt;">I. TABEL RANGKUMAN STATISTIK OPERASIONAL (INTERVAL {{ $periodeLabel }})</td></tr>
    <tr>
        <th>No</th>
        <th colspan="7">Parameter</th>
        <th colspan="3">Satuan</th>
        <th colspan="4">Rata-rata</th>
        <th colspan="4">Nilai Tertinggi (Max)</th>
        <th colspan="4">Nilai Terendah (Min)</th>
    </tr>
    <tr>
        <td style="text-align:center;">1</td>
        <td colspan="7" style="font-weight:bold;">Suhu Maksimum Trafo A</td>
        <td colspan="3" style="text-align:center;">°C</td>
        <td colspan="4" class="num" style="font-weight:bold;">{{ $avgA }}</td>
        <td colspan="4" class="num">{{ $maxA }}</td>
        <td colspan="4" class="num">{{ $minA }}</td>
    </tr>
    <tr>
        <td style="text-align:center;">2</td>
        <td colspan="7" style="font-weight:bold;">Suhu Maksimum Trafo B</td>
        <td colspan="3" style="text-align:center;">°C</td>
        <td colspan="4" class="num" style="font-weight:bold;">{{ $avgB }}</td>
        <td colspan="4" class="num">{{ $maxB }}</td>
        <td colspan="4" class="num">{{ $minB }}</td>
    </tr>
    <tr>
        <td style="text-align:center;">3</td>
        <td colspan="7" style="font-weight:bold;">Suhu Aktual Ruangan Trafo (AC)</td>
        <td colspan="3" style="text-align:center;">°C</td>
        <td colspan="4" class="num" style="font-weight:bold;">{{ $avgRuang }}</td>
        <td colspan="4" class="num">{{ $maxRuang }}</td>
        <td colspan="4" class="num">{{ $minRuang }}</td>
    </tr>
    <tr style="background:#fef3c7;font-weight:bold;">
        <td colspan="8" style="text-align:center;">STATUS PERINGATAN INTERVAL INI</td>
        <td colspan="15" style="text-align:left;padding-left:12px;">
            TRIP (≥135°C): <b>{{ $tripCount }}</b> kejadian ·
            ALARM (≥120°C): <b>{{ $alarmCount }}</b> kejadian ·
            FAN ON (≥90°C): <b>{{ $fanOnCount }}</b> kejadian ·
            Total: <b>{{ $rows->count() }}</b> hari logsheet
        </td>
    </tr>
    <tr><td colspan="23" style="border:0"></td></tr>

    {{-- TABEL 2: DETAIL HARIAN --}}
    <tr><td colspan="23" class="kpi-hdr" style="font-size:11pt;">II. DATA HARIAN LOGSHEET TRAFO &amp; AC</td></tr>
    <tr>
        <th rowspan="2">No</th>
        <th rowspan="2">Tanggal</th>
        <th colspan="7" class="hdr-a">TRAFO A</th>
        <th colspan="7" class="hdr-b">TRAFO B</th>
        <th colspan="5" class="hdr-ac">SYSTEM PENDINGIN RUANGAN (AC)</th>
        <th rowspan="2">Petugas</th>
        <th rowspan="2">Status Verifikasi</th>
    </tr>
    <tr>
        {{-- Trafo A --}}
        <th>Ch 1 (°C)</th>
        <th>Ch 2 (°C)</th>
        <th>Ch 3 (°C)</th>
        <th>Status</th>
        <th>Noise</th>
        <th>VRT Status</th>
        <th>VRT Mode</th>

        {{-- Trafo B --}}
        <th>Ch 1 (°C)</th>
        <th>Ch 2 (°C)</th>
        <th>Ch 3 (°C)</th>
        <th>Status</th>
        <th>Noise</th>
        <th>VRT Status</th>
        <th>VRT Mode</th>

        {{-- AC --}}
        <th>Status AC</th>
        <th>Mode</th>
        <th>Unit Operasi</th>
        <th>Set Point (°C)</th>
        <th>Suhu Ruang (°C)</th>
    </tr>

    @forelse($rows as $idx => $r)
        @php
            $maxAVal = $r->maxSuhuTrafoA();
            $maxBVal = $r->maxSuhuTrafoB();
            $bgRow = ($maxAVal >= 135 || $maxBVal >= 135) ? 'background:#fee2e2;' : (($maxAVal >= 120 || $maxBVal >= 120) ? 'background:#ffedd5;' : '');
        @endphp
        <tr style="{{ $bgRow }}">
            <td style="text-align:center;">{{ $idx + 1 }}</td>
            <td style="text-align:center;">{{ $r->tanggal->format('d/m/Y') }}</td>

            {{-- Trafo A --}}
            <td class="num">{{ $n($r->trafo_a_suhu_ch1, 1) }}</td>
            <td class="num">{{ $n($r->trafo_a_suhu_ch2, 1) }}</td>
            <td class="num">{{ $n($r->trafo_a_suhu_ch3, 1) }}</td>
            <td style="text-align:center;">{{ $r->trafo_a_status }}</td>
            <td style="text-align:center;">{{ $r->trafo_a_noise }}</td>
            <td style="text-align:center;">{{ $r->trafo_a_vrt_status }}</td>
            <td style="text-align:center;">{{ $r->trafo_a_vrt_mode }}</td>

            {{-- Trafo B --}}
            <td class="num">{{ $n($r->trafo_b_suhu_ch1, 1) }}</td>
            <td class="num">{{ $n($r->trafo_b_suhu_ch2, 1) }}</td>
            <td class="num">{{ $n($r->trafo_b_suhu_ch3, 1) }}</td>
            <td style="text-align:center;">{{ $r->trafo_b_status }}</td>
            <td style="text-align:center;">{{ $r->trafo_b_noise }}</td>
            <td style="text-align:center;">{{ $r->trafo_b_vrt_status }}</td>
            <td style="text-align:center;">{{ $r->trafo_b_vrt_mode }}</td>

            {{-- AC --}}
            <td style="text-align:center;">{{ $r->ac_status }}</td>
            <td style="text-align:center;">{{ $r->ac_mode }}</td>
            <td style="text-align:center;">{{ $r->ac_unit_beroperasi }} Unit</td>
            <td class="num">{{ $n($r->ac_set_point_suhu, 1) }}</td>
            <td class="num" style="font-weight:bold;">{{ $n($r->ac_suhu_ruangan, 1) }}</td>

            <td>{{ $r->user?->name ?? 'User Terhapus' }}</td>
            <td style="text-align:center;">
                {{ $r->isVerified() ? 'Terverifikasi' : 'Menunggu' }}
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="23" style="text-align:center;padding:12px;">Belum ada data pencatatan pada periode ini.</td>
        </tr>
    @endforelse
</table>
</body>
</html>
