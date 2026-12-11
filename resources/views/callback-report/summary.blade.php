@extends('layouts.panel')

@php
    $exportParams = array_filter([
        'periode' => $filters['periode'] ?? null,
    ], fn ($v) => $v !== null && $v !== '');

    $periodDisplay = ($filters['periode'] ?? '') === 'all'
        ? 'Semua Periode (Histori)'
        : \Carbon\Carbon::createFromFormat('Y-m', $filters['periode'])->translatedFormat('F Y');
@endphp

@section('title', 'Summary Executive Call Back Report')
@section('page-title', 'Summary Executive — Call Back Report Elevator')
@section('page-subtitle', 'Analisis Grafik & Rekapitulasi Call Back per Merk (Schindler & Hyundai) serta per Unit Lift')

@push('styles')
<style>
.cb-exec-brand-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 16px;
}
@media (max-width: 780px) {
    .cb-exec-brand-grid { grid-template-columns: 1fr; }
}
.cb-exec-brand-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    transition: all var(--transition);
}
.cb-exec-brand-card:hover {
    border-color: var(--border-focus);
}
.cb-exec-brand-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.cb-exec-brand-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}
@media (max-width: 520px) {
    .cb-exec-brand-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.cb-exec-mini-stat {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 8px 10px;
}
.cb-exec-mini-stat small {
    display: block;
    font-size: 0.67rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-muted);
    font-weight: 700;
}
.cb-exec-mini-stat b {
    display: block;
    font-size: 1.05rem;
    margin-top: 2px;
    color: var(--text-primary);
}
.cb-exec-kpi-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 18px;
}
@media (max-width: 1120px) {
    .cb-exec-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    .cb-exec-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.cb-exec-kpi {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 12px 14px;
}
.cb-exec-kpi-lbl {
    font-size: 0.69rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-muted);
    font-weight: 700;
}
.cb-exec-kpi-val {
    font-size: 1.35rem;
    font-weight: 800;
    color: var(--text-primary);
    margin-top: 4px;
}
.cb-period-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 12px 16px;
    margin-bottom: 18px;
}
.cb-period-pills {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}
.cb-period-pill {
    padding: 6px 12px;
    border-radius: 99px;
    border: 1px solid var(--border);
    background: var(--bg-card);
    color: var(--text-secondary);
    font-size: 0.78rem;
    font-weight: 600;
    text-decoration: none;
    transition: all var(--transition);
}
.cb-period-pill:hover {
    border-color: var(--accent);
    color: var(--accent);
}
.cb-period-pill.is-active {
    background: var(--accent);
    border-color: var(--accent);
    color: var(--text-on-accent, #0f172a);
    font-weight: 800;
}
.cb-charts-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}
@media (max-width: 960px) {
    .cb-charts-grid { grid-template-columns: 1fr; }
}
.cb-chart-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 16px 18px;
}
.cb-chart-card--full {
    grid-column: 1 / -1;
}
.cb-chart-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
}
.cb-chart-title {
    font-size: 0.94rem;
    font-weight: 800;
    color: var(--text-primary);
    margin: 0;
}
.cb-chart-sub {
    font-size: 0.76rem;
    color: var(--text-muted);
    margin: 2px 0 0;
}
.cb-chart-canvas-wrap {
    position: relative;
    height: 270px;
    width: 100%;
}
.cb-chart-canvas-wrap--tall {
    height: 300px;
}
.cb-tables-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.cb-unit-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    overflow: hidden;
}
.cb-unit-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 18px;
    border-bottom: 1px solid var(--border);
    background: var(--bg-card);
}
.cb-unit-table-wrap {
    overflow-x: auto;
}
.cb-unit-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.81rem;
    min-width: 780px;
}
.cb-unit-table th {
    padding: 10px 12px;
    text-align: center;
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-muted);
    border-bottom: 1px solid var(--border);
    background: rgba(148, 163, 184, 0.06);
    font-weight: 700;
}
.cb-unit-table th:first-child,
.cb-unit-table td:first-child {
    text-align: left;
}
.cb-unit-table td {
    padding: 10px 12px;
    border-bottom: 1px solid var(--border);
    text-align: center;
    vertical-align: middle;
}
.cb-unit-table tbody tr:hover {
    background: rgba(212, 175, 55, 0.05);
}
.cb-unit-table tfoot td {
    padding: 10px 12px;
    font-weight: 800;
    background: rgba(148, 163, 184, 0.08);
    border-top: 2px solid var(--border);
    color: var(--text-primary);
}
.cb-share-bar {
    height: 6px;
    width: 100%;
    min-width: 70px;
    border-radius: 99px;
    background: rgba(148, 163, 184, 0.18);
    overflow: hidden;
    margin-top: 4px;
}
.cb-share-fill {
    height: 100%;
    border-radius: 99px;
}
.cb-cat-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 26px;
    padding: 2px 7px;
    border-radius: 6px;
    font-weight: 700;
    font-size: 0.76rem;
}
</style>
@endpush

@section('panel')
<div class="panel">
    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span class="badge" style="background:rgba(212,175,55,0.14); color:var(--accent); border:1px solid var(--border-focus); font-size:0.74rem; padding:4px 9px;">
                    Summary Executive
                </span>
                <h2 style="margin:0;">Dashboard Call Back Elevator — {{ $periodDisplay }}</h2>
            </div>
            <p>Division: <b>Kempinski Private Residences</b> &middot; Dept: <b>E&amp;M</b> &middot; Perbandingan visual dan rekapitulasi terpisah per merk &amp; per unit lift.</p>
        </div>

        <div class="btn-group">
            @if($canInput)
                <a href="{{ route('callback-report.create') }}" class="btn btn-primary btn-sm">
                    + Input Call Back
                </a>
            @endif
            @if($isSuperAdmin)
                <a href="{{ route('callback-report.manual') }}" class="btn btn-sm" style="border-color:var(--warning-border); color:var(--warning);">
                    Manual Terlewat
                </a>
                <a href="{{ route('callback-report.bulk') }}" class="btn btn-sm" style="border-color:var(--info-border); color:var(--info);">
                    Bulk Input Excel
                </a>
            @endif
            <a href="{{ route('callback-report.excel', $exportParams) }}" class="btn btn-excel btn-sm">
                Ekspor XLS
            </a>
            <a href="{{ route('callback-report.pdf', $exportParams) }}" target="_blank" class="btn btn-pdf btn-sm">
                Ekspor PDF
            </a>
        </div>
    </div>

    {{-- NAVIGASI PERIODE CEPAT --}}
    <div class="cb-period-bar">
        <div style="font-size:0.8rem; font-weight:700; color:var(--text-secondary);">
            Filter Periode Data:
        </div>
        <div class="cb-period-pills">
            <a href="{{ route('callback-report.index', ['periode' => 'all']) }}"
               class="cb-period-pill {{ ($filters['periode'] ?? '') === 'all' ? 'is-active' : '' }}">
                Semua Periode (Histori)
            </a>
            @foreach($availablePeriods as $per)
                @php $perLbl = \Carbon\Carbon::createFromFormat('Y-m', $per)->translatedFormat('M Y'); @endphp
                <a href="{{ route('callback-report.index', ['periode' => $per]) }}"
                   class="cb-period-pill {{ ($filters['periode'] ?? '') === $per ? 'is-active' : '' }}">
                    {{ $perLbl }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- KARTU RINGKASAN PER MERK LIFT (SCHINDLER VS HYUNDAI) --}}
    <div class="cb-exec-brand-grid">
        @foreach($brandSummaries as $bKey => $bs)
            @php $bMeta = $bs['meta']; @endphp
            <div class="cb-exec-brand-card" style="border-top: 3px solid {{ $bMeta['color'] }};">
                <div class="cb-exec-brand-top">
                    <div style="display:flex; align-items:center; gap:10px;">
                        @include('callback-report._brand_logo', ['brand' => $bKey, 'size' => 28])
                        <div>
                            <h3 style="margin:0; font-size:1rem; font-weight:800; color:var(--text-primary);">{{ $bMeta['full_label'] }}</h3>
                            <div style="font-size:0.75rem; color:var(--text-muted);">{{ count($bs['unit_rows']) }} Unit Lift &middot; {{ $bMeta['vendor_pic'] }}</div>
                        </div>
                    </div>
                    <a href="{{ route('callback-report.brand', ['brand' => $bKey, 'periode' => $filters['periode']]) }}"
                       class="btn btn-sm" style="border-color:{{ $bMeta['color'] }}66; color:{{ $bMeta['color'] }};">
                        Buka Detail Log &rarr;
                    </a>
                </div>

                <div class="cb-exec-brand-metrics">
                    <div class="cb-exec-mini-stat">
                        <small>Total Call Back</small>
                        <b style="color:{{ $bMeta['color'] }};">{{ $bs['total'] }}</b>
                    </div>
                    <div class="cb-exec-mini-stat">
                        <small>Breakdowns</small>
                        <b style="color:#ef4444;">{{ $bs['breakdowns'] }}</b>
                    </div>
                    <div class="cb-exec-mini-stat">
                        <small>Total Downtime</small>
                        <b>{{ $bs['total_downtime_label'] }}</b>
                    </div>
                    <div class="cb-exec-mini-stat">
                        <small>Unit Tertinggi</small>
                        <b>{{ $bs['top_unit'] }}@if($bs['top_unit_count'] > 0) <span style="font-size:0.75rem; color:var(--text-muted);">({{ $bs['top_unit_count'] }}x)</span>@endif</b>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- KPI RINGKAS GLOBAL --}}
    <div class="cb-exec-kpi-grid">
        <div class="cb-exec-kpi">
            <div class="cb-exec-kpi-lbl">Total Semua Lift</div>
            <div class="cb-exec-kpi-val">{{ $summary['total'] }}</div>
        </div>
        <div class="cb-exec-kpi">
            <div class="cb-exec-kpi-lbl">Breakdowns</div>
            <div class="cb-exec-kpi-val" style="color:#ef4444;">{{ $summary['breakdowns'] }}</div>
        </div>
        <div class="cb-exec-kpi">
            <div class="cb-exec-kpi-lbl">Inconveniences</div>
            <div class="cb-exec-kpi-val" style="color:#f59e0b;">{{ $summary['inconveniences'] }}</div>
        </div>
        <div class="cb-exec-kpi">
            <div class="cb-exec-kpi-lbl">Entrapments</div>
            <div class="cb-exec-kpi-val" style="color:#c084fc;">{{ $summary['entrapments'] }}</div>
        </div>
        <div class="cb-exec-kpi">
            <div class="cb-exec-kpi-lbl">Internal Problem</div>
            <div class="cb-exec-kpi-val" style="color:#38bdf8;">{{ $summary['internal'] }}</div>
        </div>
        <div class="cb-exec-kpi">
            <div class="cb-exec-kpi-lbl">Total / Avg Downtime</div>
            <div class="cb-exec-kpi-val" style="font-size:1.05rem; margin-top:7px;">
                {{ $summary['total_downtime_label'] }}
                <span style="display:block; font-size:0.72rem; font-weight:600; color:var(--text-muted);">Rata-rata: {{ $summary['avg_duration'] }}</span>
            </div>
        </div>
    </div>

    {{-- SECTION GRAFIK VISUAL --}}
    <div class="cb-charts-grid">
        {{-- Chart 1: Tren Bulanan Schindler vs Hyundai --}}
        <div class="cb-chart-card cb-chart-card--full">
            <div class="cb-chart-head">
                <div>
                    <h3 class="cb-chart-title">1. Tren Bulanan Call Back: Schindler vs Hyundai</h3>
                    <p class="cb-chart-sub">Perbandingan jumlah kejadian call back per bulan antara Elevator Schindler &amp; Hyundai (hingga 12 bulan terakhir)</p>
                </div>
            </div>
            <div class="cb-chart-canvas-wrap">
                <canvas id="cbMonthlyTrendChart"></canvas>
            </div>
        </div>

        {{-- Chart 2: Grafik per Unit Elevator Schindler --}}
        <div class="cb-chart-card">
            <div class="cb-chart-head">
                <div style="display:flex; align-items:center; gap:8px;">
                    @include('callback-report._brand_logo', ['brand' => 'schindler', 'size' => 22])
                    <div>
                        <h3 class="cb-chart-title">2. Call Back per Unit — Elevator Schindler</h3>
                        <p class="cb-chart-sub">Unit BRS, BRP-A, BRP-B, BRP-D, BRP-E, BRP-F berdasarkan kategori</p>
                    </div>
                </div>
            </div>
            <div class="cb-chart-canvas-wrap">
                <canvas id="cbSchindlerUnitChart"></canvas>
            </div>
        </div>

        {{-- Chart 3: Grafik per Unit Elevator Hyundai --}}
        <div class="cb-chart-card">
            <div class="cb-chart-head">
                <div style="display:flex; align-items:center; gap:8px;">
                    @include('callback-report._brand_logo', ['brand' => 'hyundai', 'size' => 22])
                    <div>
                        <h3 class="cb-chart-title">3. Call Back per Unit — Elevator Hyundai</h3>
                        <p class="cb-chart-sub">Unit BRP 01, BRP 02, BRP 03 berdasarkan kategori</p>
                    </div>
                </div>
            </div>
            <div class="cb-chart-canvas-wrap">
                <canvas id="cbHyundaiUnitChart"></canvas>
            </div>
        </div>

        {{-- Chart 4: Peringkat Downtime per Unit --}}
        <div class="cb-chart-card">
            <div class="cb-chart-head">
                <div>
                    <h3 class="cb-chart-title">4. Total Downtime per Unit Lift (Menit)</h3>
                    <p class="cb-chart-sub">Akumulasi lama gangguan tiap unit lift pada periode {{ $periodDisplay }}</p>
                </div>
            </div>
            <div class="cb-chart-canvas-wrap cb-chart-canvas-wrap--tall">
                <canvas id="cbDowntimeRankingChart"></canvas>
            </div>
        </div>

        {{-- Chart 5: Proporsi Kategori Kejadian --}}
        <div class="cb-chart-card">
            <div class="cb-chart-head">
                <div>
                    <h3 class="cb-chart-title">5. Distribusi Kategori Kejadian</h3>
                    <p class="cb-chart-sub">Komposisi Breakdowns, Inconveniences, Entrapments &amp; Internal Problem</p>
                </div>
            </div>
            <div class="cb-chart-canvas-wrap cb-chart-canvas-wrap--tall">
                <canvas id="cbCategoryDoughnutChart"></canvas>
            </div>
        </div>
    </div>

    {{-- SECTION TABEL TERPISAH PER MERK & UNIT LIFT --}}
    <div class="cb-tables-stack">
        @foreach($brandSummaries as $bKey => $bs)
            @php $bMeta = $bs['meta']; @endphp
            <div class="cb-unit-card" id="table-{{ $bKey }}">
                <div class="cb-unit-card-head">
                    <div style="display:flex; align-items:center; gap:10px;">
                        @include('callback-report._brand_logo', ['brand' => $bKey, 'size' => 26])
                        <div>
                            <h3 style="margin:0; font-size:1rem; font-weight:800; color:var(--text-primary);">
                                Tabel Rekap Call Back per Unit — {{ $bMeta['full_label'] }}
                            </h3>
                            <div style="font-size:0.76rem; color:var(--text-muted);">
                                Periode: <b>{{ $periodDisplay }}</b> &middot; Total: <b>{{ $bs['total'] }} kejadian</b> &middot; Total Downtime: <b>{{ $bs['total_downtime_label'] }}</b>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <a href="{{ route('callback-report.brand', ['brand' => $bKey, 'periode' => $filters['periode']]) }}" class="btn btn-sm">
                            Lihat Semua Log {{ $bMeta['label'] }}
                        </a>
                        <a href="{{ route('callback-report.excel', ['brand' => $bKey, 'periode' => $filters['periode']]) }}" class="btn btn-excel btn-sm">
                            XLS {{ $bMeta['label'] }}
                        </a>
                        <a href="{{ route('callback-report.pdf', ['brand' => $bKey, 'periode' => $filters['periode']]) }}" target="_blank" class="btn btn-pdf btn-sm">
                            PDF {{ $bMeta['label'] }}
                        </a>
                    </div>
                </div>

                <div class="cb-unit-table-wrap">
                    <table class="cb-unit-table">
                        <thead>
                            <tr>
                                <th style="min-width:110px;">Unit Lift</th>
                                <th style="min-width:110px;">Porsi (%)</th>
                                <th>Breakdowns</th>
                                <th>Inconveniences</th>
                                <th>Entrapments</th>
                                <th>Internal Problem</th>
                                <th>Total Call Back</th>
                                <th>Total Downtime</th>
                                <th>Rata-rata Downtime</th>
                                <th style="min-width:170px;">Kejadian Terakhir</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bs['unit_rows'] as $uRow)
                                <tr>
                                    <td>
                                        <span style="font-weight:800; font-size:0.88rem; color:var(--text-primary);">{{ $uRow['unit'] }}</span>
                                    </td>
                                    <td>
                                        <div style="font-size:0.75rem; font-weight:700; color:var(--text-secondary);">{{ $uRow['share_pct'] }}%</div>
                                        <div class="cb-share-bar">
                                            <div class="cb-share-fill" style="width:{{ min(100, $uRow['share_pct']) }}%; background:{{ $bMeta['color'] }};"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="cb-cat-num" style="background:{{ $uRow['breakdowns'] > 0 ? 'rgba(239,68,68,0.16)' : 'transparent' }}; color:{{ $uRow['breakdowns'] > 0 ? '#ef4444' : 'var(--text-muted)' }};">
                                            {{ $uRow['breakdowns'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="cb-cat-num" style="background:{{ $uRow['inconveniences'] > 0 ? 'rgba(245,158,11,0.16)' : 'transparent' }}; color:{{ $uRow['inconveniences'] > 0 ? '#f59e0b' : 'var(--text-muted)' }};">
                                            {{ $uRow['inconveniences'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="cb-cat-num" style="background:{{ $uRow['entrapments'] > 0 ? 'rgba(192,132,252,0.16)' : 'transparent' }}; color:{{ $uRow['entrapments'] > 0 ? '#c084fc' : 'var(--text-muted)' }};">
                                            {{ $uRow['entrapments'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="cb-cat-num" style="background:{{ $uRow['internal'] > 0 ? 'rgba(56,189,248,0.16)' : 'transparent' }}; color:{{ $uRow['internal'] > 0 ? '#38bdf8' : 'var(--text-muted)' }};">
                                            {{ $uRow['internal'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span style="font-weight:800; font-size:0.95rem; color:{{ $uRow['total'] > 0 ? $bMeta['color'] : 'var(--text-muted)' }};">
                                            {{ $uRow['total'] }}
                                        </span>
                                    </td>
                                    <td style="font-weight:700; white-space:nowrap;">{{ $uRow['total_downtime_label'] }}</td>
                                    <td style="white-space:nowrap; color:var(--text-secondary);">{{ $uRow['avg_downtime_label'] }}</td>
                                    <td style="text-align:left; font-size:0.75rem;">
                                        @if($uRow['last_incident_date'])
                                            <div style="font-weight:700; color:var(--text-primary);">{{ $uRow['last_incident_date'] }}</div>
                                            <div style="color:var(--text-muted);">{{ $uRow['last_malfunction'] }}</div>
                                        @else
                                            <span style="color:var(--text-muted);">Belum ada kejadian</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('callback-report.brand', ['brand' => $bKey, 'elevator_unit' => $uRow['unit'], 'periode' => $filters['periode']]) }}"
                                           class="btn btn-sm" style="padding:4px 9px; font-size:0.72rem; white-space:nowrap;">
                                            Log &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>TOTAL {{ strtoupper($bMeta['label']) }}</td>
                                <td>100%</td>
                                <td style="color:#ef4444;">{{ $bs['breakdowns'] }}</td>
                                <td style="color:#f59e0b;">{{ $bs['inconveniences'] }}</td>
                                <td style="color:#c084fc;">{{ $bs['entrapments'] }}</td>
                                <td style="color:#38bdf8;">{{ $bs['internal'] }}</td>
                                <td style="color:{{ $bMeta['color'] }}; font-size:1rem;">{{ $bs['total'] }}</td>
                                <td>{{ $bs['total_downtime_label'] }}</td>
                                <td>{{ $bs['avg_downtime_label'] }}</td>
                                <td colspan="2" style="text-align:right; font-size:0.75rem; color:var(--text-muted);">
                                    Unit tertinggi: {{ $bs['top_unit'] }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endforeach

        {{-- TABEL REKAP TREN BULANAN HISTORIS --}}
        <div class="cb-unit-card">
            <div class="cb-unit-card-head">
                <div>
                    <h3 style="margin:0; font-size:1rem; font-weight:800; color:var(--text-primary);">
                        Tabel Rekapitulasi Tren Bulanan (Schindler vs Hyundai)
                    </h3>
                    <div style="font-size:0.76rem; color:var(--text-muted);">
                        Histori perbandingan per bulan untuk memantau tren penurunan atau kenaikan kejadian call back.
                    </div>
                </div>
            </div>
            <div class="cb-unit-table-wrap">
                <table class="cb-unit-table" style="min-width:680px;">
                    <thead>
                        <tr>
                            <th>Bulan / Tahun</th>
                            <th style="color:#dc2626;">Schindler</th>
                            <th style="color:#3b82f6;">Hyundai</th>
                            <th>Breakdowns</th>
                            <th>Inconveniences</th>
                            <th>Entrapments</th>
                            <th>Internal Problem</th>
                            <th>Total Call Back</th>
                            <th>Total Downtime</th>
                            <th>Buka Periode</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($monthlyTrend as $mRow)
                            <tr>
                                <td style="font-weight:700;">{{ $mRow['full_label'] }}</td>
                                <td style="font-weight:800; color:#dc2626;">{{ $mRow['schindler'] }}</td>
                                <td style="font-weight:800; color:#3b82f6;">{{ $mRow['hyundai'] }}</td>
                                <td>{{ $mRow['breakdowns'] }}</td>
                                <td>{{ $mRow['inconveniences'] }}</td>
                                <td>{{ $mRow['entrapments'] }}</td>
                                <td>{{ $mRow['internal'] }}</td>
                                <td style="font-weight:800;">{{ $mRow['total'] }}</td>
                                <td>{{ $mRow['total_downtime_label'] }}</td>
                                <td>
                                    <a href="{{ route('callback-report.index', ['periode' => $mRow['ym']]) }}" class="btn btn-sm" style="padding:4px 9px; font-size:0.72rem;">
                                        Tampilkan
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="padding:20px; color:var(--text-muted);">Belum ada data Call Back tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    const chartData = @json($chartData);
    const styles = getComputedStyle(document.documentElement);
    const textColor = (styles.getPropertyValue('--text-secondary') || '#cbd5e1').trim() || '#cbd5e1';
    const gridColor = 'rgba(148, 163, 184, 0.14)';

    Chart.defaults.color = textColor;
    Chart.defaults.font.family = "'Inter', 'Segoe UI', system-ui, sans-serif";

    const stackedUnitOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
            tooltip: {
                callbacks: {
                    footer: (items) => {
                        const sum = items.reduce((acc, it) => acc + (Number(it.parsed.y) || 0), 0);
                        return 'Total Unit: ' + sum + ' kejadian';
                    }
                }
            }
        },
        scales: {
            x: { stacked: true, grid: { display: false } },
            y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor } }
        }
    };

    const buildCategoryDatasets = (uData) => [
        { label: 'Breakdowns', data: uData.breakdowns || [], backgroundColor: '#ef4444', borderRadius: 4 },
        { label: 'Inconveniences', data: uData.inconveniences || [], backgroundColor: '#f59e0b', borderRadius: 4 },
        { label: 'Entrapments', data: uData.entrapments || [], backgroundColor: '#a855f7', borderRadius: 4 },
        { label: 'Internal Problem', data: uData.internal || [], backgroundColor: '#38bdf8', borderRadius: 4 }
    ];

    // 1. Tren Bulanan Schindler vs Hyundai
    const trendCtx = document.getElementById('cbMonthlyTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: chartData.monthlyTrend.labels.length ? chartData.monthlyTrend.labels : ['Belum ada data'],
                datasets: [
                    {
                        label: 'Elevator Schindler',
                        data: chartData.monthlyTrend.schindler.length ? chartData.monthlyTrend.schindler : [0],
                        backgroundColor: 'rgba(220, 38, 38, 0.82)',
                        borderRadius: 6
                    },
                    {
                        label: 'Elevator Hyundai',
                        data: chartData.monthlyTrend.hyundai.length ? chartData.monthlyTrend.hyundai : [0],
                        backgroundColor: 'rgba(37, 99, 235, 0.82)',
                        borderRadius: 6
                    },
                    {
                        type: 'line',
                        label: 'Total Gabungan',
                        data: chartData.monthlyTrend.total.length ? chartData.monthlyTrend.total : [0],
                        borderColor: '#eab308',
                        backgroundColor: '#eab308',
                        borderWidth: 2.5,
                        tension: 0.3,
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14, font: { size: 11 } } }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: gridColor } }
                }
            }
        });
    }

    // 2. Call Back per Unit Schindler
    const schCtx = document.getElementById('cbSchindlerUnitChart');
    if (schCtx) {
        new Chart(schCtx, {
            type: 'bar',
            data: {
                labels: chartData.schindlerUnits.labels,
                datasets: buildCategoryDatasets(chartData.schindlerUnits)
            },
            options: stackedUnitOptions
        });
    }

    // 3. Call Back per Unit Hyundai
    const hyCtx = document.getElementById('cbHyundaiUnitChart');
    if (hyCtx) {
        new Chart(hyCtx, {
            type: 'bar',
            data: {
                labels: chartData.hyundaiUnits.labels,
                datasets: buildCategoryDatasets(chartData.hyundaiUnits)
            },
            options: stackedUnitOptions
        });
    }

    // 4. Peringkat Total Downtime per Unit
    const dtCtx = document.getElementById('cbDowntimeRankingChart');
    if (dtCtx) {
        new Chart(dtCtx, {
            type: 'bar',
            data: {
                labels: chartData.downtimeRanking.labels,
                datasets: [{
                    label: 'Total Downtime (Menit)',
                    data: chartData.downtimeRanking.minutes,
                    backgroundColor: chartData.downtimeRanking.colors,
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const mins = Number(ctx.parsed.x) || 0;
                                const h = Math.floor(mins / 60);
                                const m = mins % 60;
                                const cnt = chartData.downtimeRanking.counts[ctx.dataIndex] || 0;
                                const dur = h > 0 ? `${h} jam ${m} mnt (${mins} mnt)` : `${mins} mnt`;
                                return `Downtime: ${dur} · ${cnt} kejadian`;
                            }
                        }
                    }
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: gridColor } },
                    y: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
                }
            }
        });
    }

    // 5. Proporsi Kategori Kejadian
    const catCtx = document.getElementById('cbCategoryDoughnutChart');
    if (catCtx) {
        const totalCat = chartData.categoryDoughnut.counts.reduce((a, b) => a + b, 0);
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: chartData.categoryDoughnut.labels,
                datasets: [{
                    data: totalCat > 0 ? chartData.categoryDoughnut.counts : [1, 0, 0, 0],
                    backgroundColor: totalCat > 0 ? chartData.categoryDoughnut.colors : ['rgba(148,163,184,0.2)'],
                    borderWidth: 2,
                    borderColor: 'rgba(15, 23, 42, 0.6)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                if (totalCat === 0) return 'Belum ada kejadian di periode ini';
                                const val = Number(ctx.parsed) || 0;
                                const pct = totalCat > 0 ? ((val / totalCat) * 100).toFixed(1) : 0;
                                return `${ctx.label}: ${val} kejadian (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
})();
</script>
@endpush
