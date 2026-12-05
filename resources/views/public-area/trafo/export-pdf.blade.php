@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '—';
    $periodeLabel = $startDate->translatedFormat('d M Y') . ' s/d ' . $endDate->translatedFormat('d M Y');

    // Hitung Metrik Statistik Interval
    $tempsA = [];
    $tempsB = [];
    $suhuRuangList = [];
    $chartLabels = [];
    $chartA = [];
    $chartB = [];
    $chartRuang = [];

    $tripCount = 0;
    $alarmCount = 0;
    $fanOnCount = 0;

    foreach ($rows as $r) {
        $maxA = $r->maxSuhuTrafoA();
        $maxB = $r->maxSuhuTrafoB();
        if ($maxA !== null) $tempsA[] = $maxA;
        if ($maxB !== null) $tempsB[] = $maxB;
        if ($r->ac_suhu_ruangan !== null) $suhuRuangList[] = (float)$r->ac_suhu_ruangan;

        $chartLabels[] = $r->tanggal->translatedFormat('d M');
        $chartA[] = $maxA !== null ? round($maxA, 1) : null;
        $chartB[] = $maxB !== null ? round($maxB, 1) : null;
        $chartRuang[] = $r->ac_suhu_ruangan !== null ? round($r->ac_suhu_ruangan, 1) : null;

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
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Logsheet_Trafo_{{ $startDate->format('Ymd') }}_{{ $endDate->format('Ymd') }}</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
    @page { size: A4 landscape; margin: 10mm; }
    * { box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 8pt; margin: 0; line-height: 1.3; }
    .bar { position: sticky; top: 0; background: #0f172a; padding: 10px 18px; display: flex; gap: 10px; justify-content: flex-end; z-index: 99; }
    .bar button { background: #ef4444; color: #fff; border: 0; padding: 7px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 9pt; }
    .page { padding: 14px; }
    h1 { font-size: 13pt; margin: 0; color: #b91c1c; }
    .sub { color: #555; margin: 3px 0 10px; font-size: 8pt; }

    .threshold-banner {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 6px;
        padding: 8px 12px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        font-size: 7.5pt;
    }

    .sum-grid { display: flex; gap: 10px; margin-bottom: 12px; }
    .sum-card { flex: 1; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; background: #f8fafc; }
    .sum-card small { display: block; font-size: 7pt; color: #64748b; text-transform: uppercase; font-weight: 700; }
    .sum-card b { display: block; font-size: 11pt; color: #0f172a; margin-top: 2px; }

    table { width: 100%; border-collapse: collapse; font-size: 7.5pt; margin-top: 6px; margin-bottom: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 4px 6px; }
    th { color: #fff; font-weight: 600; text-align: center; }
    .th-main { background: #991b1b; }
    .th-a { background: #b91c1c; }
    .th-b { background: #c2410c; }
    .th-ac { background: #0369a1; }
    td.n { text-align: right; font-variant-numeric: tabular-nums; }
    td.c { text-align: center; }

    .chart-container { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #ffffff; margin-bottom: 12px; page-break-inside: avoid; }

    .sign { display: flex; justify-content: space-between; margin-top: 24px; text-align: center; font-size: 8pt; page-break-inside: avoid; }
    .sign .sign-box-item { width: 180px; }
    .sign .sign-space { height: 46px; display: flex; align-items: center; justify-content: center; margin-bottom: 4px; }
    .sign .sign-img { max-height: 42px; max-width: 130px; object-fit: contain; display: block; margin: 0 auto; }
    .sign .line { border-top: 1px solid #000; padding-top: 4px; }

    @media print { 
        .bar { display: none; } 
        .page { padding: 0; } 
        th { -webkit-print-color-adjust: exact; print-color-adjust: exact; } 
    }
</style>
</head>
<body>

<div class="bar">
    <button onclick="window.print()">🖨️ Cetak / Unduh PDF</button>
    <button onclick="window.close()" style="background:#64748b;">Tutup</button>
</div>

<div class="page">
    <h1>LOGSHEET REKAPITULASI TRAFO &amp; RUANG PENDINGIN</h1>
    <div class="sub">
        Rentang: <b>{{ $periodeLabel }}</b> · Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB oleh {{ auth()->user()->name }}
    </div>

    {{-- Batas Suhu Banner --}}
    <div class="threshold-banner">
        <span><b>PEDOMAN SUHU TRAFO:</b></span>
        <span><b style="color:#ef4444;">TRIP:</b> ≥ 135°C</span>
        <span><b style="color:#f97316;">ALARM:</b> ≥ 120°C</span>
        <span><b style="color:#eab308;">FAN ON:</b> ≥ 90°C</span>
        <span><b style="color:#10b981;">FAN OFF:</b> ≤ 70°C</span>
    </div>

    {{-- Summary Cards --}}
    <div class="sum-grid">
        <div class="sum-card">
            <small>Avg Suhu Trafo A</small>
            <b style="color:#ef4444;">{{ $n($avgA, 1) }} °C</b>
            <span style="font-size:7pt; color:#64748b;">Max: {{ $n($maxA, 1) }}°C / Min: {{ $n($minA, 1) }}°C</span>
        </div>
        <div class="sum-card">
            <small>Avg Suhu Trafo B</small>
            <b style="color:#f97316;">{{ $n($avgB, 1) }} °C</b>
            <span style="font-size:7pt; color:#64748b;">Max: {{ $n($maxB, 1) }}°C / Min: {{ $n($minB, 1) }}°C</span>
        </div>
        <div class="sum-card">
            <small>Avg Suhu Ruang AC</small>
            <b style="color:#0284c7;">{{ $n($avgRuang, 1) }} °C</b>
            <span style="font-size:7pt; color:#64748b;">Suhu ruangan pendingin trafo</span>
        </div>
        <div class="sum-card">
            <small>Status Peringatan</small>
            <b style="color:{{ $tripCount > 0 ? '#ef4444' : ($alarmCount > 0 ? '#f97316' : '#10b981') }};">
                Trip: {{ $tripCount }} · Alarm: {{ $alarmCount }} · Fan On: {{ $fanOnCount }}
            </b>
            <span style="font-size:7pt; color:#64748b;">Dari {{ $rows->count() }} hari tercatat</span>
        </div>
    </div>

    {{-- Chart Terpisah Trafo A & Trafo B vs Suhu Ruang AC --}}
    @if(count($chartLabels) > 0)
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
            <div class="chart-container" style="margin:0; padding:8px 10px;">
                <div style="font-size:8pt; font-weight:700; color:#b91c1c; margin-bottom:4px;">1. Tren Suhu Trafo A &amp; Suhu Ruang AC (°C)</div>
                <div style="height:145px; width:100%;">
                    <canvas id="pdfTrafoAChart"></canvas>
                </div>
            </div>
            <div class="chart-container" style="margin:0; padding:8px 10px;">
                <div style="font-size:8pt; font-weight:700; color:#c2410c; margin-bottom:4px;">2. Tren Suhu Trafo B &amp; Suhu Ruang AC (°C)</div>
                <div style="height:145px; width:100%;">
                    <canvas id="pdfTrafoBChart"></canvas>
                </div>
            </div>
        </div>
        <script>
            (function () {
                const labels = {!! json_encode($chartLabels) !!};
                const dataRuang = {!! json_encode($chartRuang) !!};

                function makeTrafoPdfChart(canvasId, unitLabel, unitData, unitColor, unitBg) {
                    const el = document.getElementById(canvasId);
                    if (!el || !labels.length) return null;

                    return new Chart(el, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [
                                {
                                    label: unitLabel,
                                    data: unitData,
                                    borderColor: unitColor,
                                    backgroundColor: unitBg,
                                    borderWidth: 2,
                                    tension: 0.2,
                                    pointRadius: labels.length > 35 ? 0 : 2.5
                                },
                                {
                                    label: 'Suhu Ruang AC (°C)',
                                    data: dataRuang,
                                    borderColor: '#0284c7',
                                    backgroundColor: 'rgba(2, 132, 199, 0.1)',
                                    borderWidth: 1.8,
                                    borderDash: [4, 4],
                                    tension: 0.2,
                                    pointRadius: labels.length > 35 ? 0 : 2.5
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: false,
                            plugins: {
                                legend: { position: 'top', labels: { boxWidth: 12, font: { size: 8 } } }
                            },
                            scales: {
                                y: {
                                    ticks: { font: { size: 7.5 } },
                                    title: { display: true, text: 'Suhu (°C)', font: { size: 7.5 } }
                                },
                                x: {
                                    ticks: { font: { size: 7.5 } }
                                }
                            }
                        }
                    });
                }

                makeTrafoPdfChart('pdfTrafoAChart', 'Trafo A Max (°C)', {!! json_encode($chartA) !!}, '#ef4444', 'rgba(239, 68, 68, 0.1)');
                makeTrafoPdfChart('pdfTrafoBChart', 'Trafo B Max (°C)', {!! json_encode($chartB) !!}, '#f97316', 'rgba(249, 115, 22, 0.1)');
            })();
        </script>
    @endif

    {{-- Tabel Data --}}
    <table>
        <thead>
            <tr>
                <th rowspan="2" class="th-main" style="width:25px;">No</th>
                <th rowspan="2" class="th-main" style="width:65px;">Tanggal</th>
                <th colspan="7" class="th-a">TRAFO A</th>
                <th colspan="7" class="th-b">TRAFO B</th>
                <th colspan="5" class="th-ac">SISTEM PENDINGIN (AC)</th>
                <th rowspan="2" class="th-main">Petugas</th>
                <th rowspan="2" class="th-main" style="width:70px;">Verifikasi</th>
            </tr>
            <tr>
                {{-- Trafo A --}}
                <th class="th-a">Ch 1</th>
                <th class="th-a">Ch 2</th>
                <th class="th-a">Ch 3</th>
                <th class="th-a">Status</th>
                <th class="th-a">Noise</th>
                <th class="th-a">VRT Stat</th>
                <th class="th-a">VRT Mode</th>

                {{-- Trafo B --}}
                <th class="th-b">Ch 1</th>
                <th class="th-b">Ch 2</th>
                <th class="th-b">Ch 3</th>
                <th class="th-b">Status</th>
                <th class="th-b">Noise</th>
                <th class="th-b">VRT Stat</th>
                <th class="th-b">VRT Mode</th>

                {{-- AC --}}
                <th class="th-ac">Status</th>
                <th class="th-ac">Mode</th>
                <th class="th-ac">Unit</th>
                <th class="th-ac">Set (°C)</th>
                <th class="th-ac">Ruang (°C)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $r)
                @php
                    $maxAVal = $r->maxSuhuTrafoA();
                    $maxBVal = $r->maxSuhuTrafoB();
                    $bgRow = ($maxAVal >= 135 || $maxBVal >= 135) ? 'background:#fee2e2;' : (($maxAVal >= 120 || $maxBVal >= 120) ? 'background:#ffedd5;' : '');
                @endphp
                <tr style="{{ $bgRow }}">
                    <td class="c">{{ $idx + 1 }}</td>
                    <td class="c">{{ $r->tanggal->format('d/m/Y') }}</td>

                    {{-- Trafo A --}}
                    <td class="n">{{ $n($r->trafo_a_suhu_ch1, 1) }}</td>
                    <td class="n">{{ $n($r->trafo_a_suhu_ch2, 1) }}</td>
                    <td class="n">{{ $n($r->trafo_a_suhu_ch3, 1) }}</td>
                    <td class="c">{{ $r->trafo_a_status }}</td>
                    <td class="c">{{ $r->trafo_a_noise }}</td>
                    <td class="c">{{ $r->trafo_a_vrt_status }}</td>
                    <td class="c">{{ $r->trafo_a_vrt_mode }}</td>

                    {{-- Trafo B --}}
                    <td class="n">{{ $n($r->trafo_b_suhu_ch1, 1) }}</td>
                    <td class="n">{{ $n($r->trafo_b_suhu_ch2, 1) }}</td>
                    <td class="n">{{ $n($r->trafo_b_suhu_ch3, 1) }}</td>
                    <td class="c">{{ $r->trafo_b_status }}</td>
                    <td class="c">{{ $r->trafo_b_noise }}</td>
                    <td class="c">{{ $r->trafo_b_vrt_status }}</td>
                    <td class="c">{{ $r->trafo_b_vrt_mode }}</td>

                    {{-- AC --}}
                    <td class="c">{{ $r->ac_status }}</td>
                    <td class="c">{{ $r->ac_mode }}</td>
                    <td class="c">{{ $r->ac_unit_beroperasi }}</td>
                    <td class="n">{{ $n($r->ac_set_point_suhu, 1) }}</td>
                    <td class="n" style="font-weight:bold;">{{ $n($r->ac_suhu_ruangan, 1) }}</td>

                    <td>{{ $r->user?->name ?? 'User Terhapus' }}</td>
                    <td class="c">{{ $r->isVerified() ? '✓ Terverifikasi' : 'Menunggu' }}</td>
                </tr>
            @empty
                <tr><td colspan="23" class="c" style="padding:14px;">Belum ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    @php
        $lastTeknisiUser = $rows->last()?->user;
        $spvUser = \App\Models\User::where('role', 'eng_spv')->orWhere('role', 'supervisor')->first();
        $bmUser  = \App\Models\User::where('role', 'gm')->orWhere('role', 'building_manager')->first();
    @endphp

    {{-- Tanda Tangan --}}
    <div class="sign">
        <div class="sign-box-item">
            <div>Dibuat Oleh:<br><b>Teknisi Lapangan</b></div>
            <div class="sign-space">
                @if($lastTeknisiUser && $lastTeknisiUser->hasSignature())
                    <img src="{{ $lastTeknisiUser->signature_data_uri ?? $lastTeknisiUser->signature_url }}" alt="Tanda Tangan {{ $lastTeknisiUser->name }}" class="sign-img">
                @endif
            </div>
            <div class="line"><b>{{ $lastTeknisiUser?->name ?? 'Teknisi Lapangan' }}</b></div>
        </div>
        <div class="sign-box-item">
            <div>Diperiksa Oleh:<br><b>Engineering Supervisor</b></div>
            <div class="sign-space">
                @if($spvUser && $spvUser->hasSignature())
                    <img src="{{ $spvUser->signature_data_uri ?? $spvUser->signature_url }}" alt="Tanda Tangan {{ $spvUser->name }}" class="sign-img">
                @endif
            </div>
            <div class="line"><b>{{ $spvUser?->name ?? 'Engineering Supervisor' }}</b></div>
        </div>
        <div class="sign-box-item">
            <div>Diketahui Oleh:<br><b>Building Manager</b></div>
            <div class="sign-space">
                @if($bmUser && $bmUser->hasSignature())
                    <img src="{{ $bmUser->signature_data_uri ?? $bmUser->signature_url }}" alt="Tanda Tangan {{ $bmUser->name }}" class="sign-img">
                @endif
            </div>
            <div class="line"><b>{{ $bmUser?->name ?? 'Building Manager' }}</b></div>
        </div>
    </div>
</div>

</body>
</html>
