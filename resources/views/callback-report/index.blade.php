@extends('layouts.panel')

@php
    $pageHeading = $activeBrandMeta
        ? 'Call Back Report — ' . $activeBrandMeta['full_label']
        : 'Call Back Report Elevator (Schindler & Hyundai)';

    $pageSub = $activeBrandMeta
        ? 'Corrective Maintenance Log & Riwayat Gangguan Unit ' . $activeBrandMeta['full_label']
        : 'Laporan Kejadian Error / Callback Lift Schindler & Hyundai (Corrective Maintenance Log)';

    $periodeSelected = $filters['periode'] ?? now()->format('Y-m');
    if ($periodeSelected && $periodeSelected !== 'all' && preg_match('/^(\d{4})-(\d{2})$/', $periodeSelected, $pm)) {
        $periodDisplay = strtoupper(\Carbon\Carbon::createFromDate((int) $pm[1], (int) $pm[2], 1)->locale('en')->format('F Y'));
    } else {
        $periodDisplay = 'ALL PERIODS';
    }

    $exportParams = array_filter([
        'brand'         => $selectedBrand ?: ($filters['brand'] !== 'all' ? $filters['brand'] : null),
        'periode'       => $filters['periode'] ?? now()->format('Y-m'),
        'category'      => ($filters['category'] ?? 'all') !== 'all' ? $filters['category'] : null,
        'elevator_unit' => ($filters['elevator_unit'] ?? 'all') !== 'all' ? $filters['elevator_unit'] : null,
        'search'        => $filters['search'] ?? null,
    ]);

    $formActionUrl = $forcedBrand
        ? route('callback-report.brand', $forcedBrand)
        : route('callback-report.index');
@endphp

@section('title', $pageHeading)
@section('page-title', $pageHeading)
@section('page-subtitle', $pageSub)

@push('styles')
<style>
.cb-role-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px 16px;
    border-radius: var(--radius-md);
    margin-bottom: 18px;
    font-size: 0.82rem;
    border: 1px solid var(--border);
    background: var(--bg-card-subtle);
    color: var(--text-secondary);
}
.cb-role-banner--manage { border-left: 4px solid var(--accent); }
.cb-role-banner--teknisi { border-left: 4px solid var(--info); }

.cb-brand-strip {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
@media (max-width: 720px) {
    .cb-brand-strip { grid-template-columns: 1fr; }
}
.cb-brand-pill-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 16px;
    border-radius: var(--radius-md);
    border: 1px solid var(--border);
    background: var(--bg-card);
    text-decoration: none;
    transition: all var(--transition);
    box-shadow: var(--shadow-sm);
}
.cb-brand-pill-card:hover {
    transform: translateY(-2px);
    border-color: var(--border-focus);
}
.cb-brand-pill-card.is-active {
    border-color: var(--accent);
    box-shadow: var(--shadow-accent);
    background: var(--bg-card-hover);
}

.cb-kpi-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 18px;
}
@media (max-width: 1100px) {
    .cb-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
    .cb-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.cb-kpi-box {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 11px 13px;
}
.cb-kpi-lbl {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-muted);
}
.cb-kpi-val {
    font-size: 1.3rem;
    font-weight: 800;
    color: var(--text-primary);
    margin-top: 3px;
}

.cb-filter-box {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 14px 16px;
    margin-bottom: 18px;
}
.cb-filter-grid {
    display: grid;
    grid-template-columns: 2fr repeat(auto-fit, minmax(145px, 1fr)) auto;
    gap: 10px;
    align-items: end;
}
@media (max-width: 960px) {
    .cb-filter-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 560px) {
    .cb-filter-grid { grid-template-columns: 1fr; }
}
.cb-filter-grid label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--text-secondary);
    margin-bottom: 4px;
}

/* Excel-style Corrective Maintenance Log Sheet */
.cb-excel-kop {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-bottom: none;
    border-radius: var(--radius-md) var(--radius-md) 0 0;
    padding: 12px 16px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 12px;
}
.cb-kop-title {
    font-size: 1rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    color: var(--text-primary);
}
.cb-kop-sub {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text-secondary);
}
.cb-sheet-wrap {
    border: 1px solid var(--border);
    border-radius: 0 0 var(--radius-md) var(--radius-md);
    overflow-x: auto;
    background: var(--bg-card);
}
.cb-sheet-table {
    width: 100%;
    min-width: 1380px;
    border-collapse: collapse;
    font-size: 0.78rem;
}
.cb-sheet-table th,
.cb-sheet-table td {
    border: 1px solid var(--border);
    padding: 8px 9px;
    vertical-align: top;
}
.cb-sheet-table thead th {
    background: #233b28;
    color: #e2f5dc;
    font-weight: 700;
    text-align: center;
    vertical-align: middle;
    font-size: 0.74rem;
    line-height: 1.3;
    white-space: normal;
}
[data-theme="light"] .cb-sheet-table thead th {
    background: #c5e0b4;
    color: #0f172a;
}
.cb-section-row td {
    background: rgba(212, 175, 55, 0.14);
    color: var(--text-primary);
    font-weight: 800;
    font-size: 0.8rem;
    letter-spacing: 0.03em;
    padding: 7px 12px;
}
[data-theme="light"] .cb-section-row td {
    background: #eef2f6;
    color: #0f172a;
}
.cb-sheet-table tbody tr.cb-data-row:hover {
    background: var(--bg-card-hover);
}
.cb-empty-cat td {
    text-align: center;
    color: var(--text-muted);
    font-style: italic;
    padding: 10px;
    font-size: 0.76rem;
}
.cb-thumb-strip {
    display: flex;
    gap: 4px;
    justify-content: center;
}
.cb-thumb-img {
    width: 38px;
    height: 38px;
    object-fit: cover;
    border-radius: 5px;
    border: 1px solid var(--border);
    cursor: zoom-in;
}

/* Inline Editor Row */
.cb-inline-row td {
    background: rgba(212, 175, 55, 0.08);
    padding: 6px;
}
.cb-inline-input,
.cb-inline-select,
.cb-inline-textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 5px 7px;
    font-size: 0.75rem;
    border-radius: 5px;
    border: 1px solid var(--border-focus);
    background: var(--input-bg, var(--bg-card));
    color: var(--text-primary);
}
.cb-inline-textarea {
    min-height: 56px;
    resize: vertical;
}

@media (max-width: 768px) {
    .cb-desktop-sheet { display: none; }
}
</style>
@endpush

@section('panel')
<div class="panel">
    {{-- Panel Head --}}
    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                @if($activeBrandMeta)
                    <span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:{{ $activeBrandMeta['color'] }}; box-shadow:0 0 10px {{ $activeBrandMeta['color'] }};"></span>
                @endif
                <h2 style="margin:0;">{{ $pageHeading }}</h2>
            </div>
            <p>{{ $pageSub }}</p>
        </div>

        <div class="btn-group">
            @if($canInput)
                <a href="{{ route('callback-report.create', $selectedBrand ? ['brand' => $selectedBrand] : []) }}" class="btn btn-primary btn-sm">
                    + Input Call Back
                </a>
            @endif
            @if($isSuperAdmin)
                <a href="{{ route('callback-report.manual', $selectedBrand ? ['brand' => $selectedBrand] : []) }}" class="btn btn-sm" style="border-color:var(--warning-border); color:var(--warning);">
                    Manual Terlewat
                </a>
                <a href="{{ route('callback-report.bulk', $selectedBrand ? ['brand' => $selectedBrand] : []) }}" class="btn btn-sm" style="border-color:var(--info-border); color:var(--info);">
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

    {{-- Role Banner --}}
    @if($canManage)
        <div class="cb-role-banner cb-role-banner--manage">
            <div>
                <strong style="color:var(--accent);">Hak Akses {{ $isSuperAdmin ? 'Super Admin' : 'SPV Engineering' }}:</strong>
                Anda dapat menginput kejadian baru, mengedit data (langsung <b>Edit Inline</b> seperti Excel maupun Form Lengkap), menghapus data, serta mengekspor laporan XLS/PDF.
                @if($isSuperAdmin)
                    Khusus Super Admin tersedia <b>Manual Terlewat (1/1)</b> dan <b>Bulk Input Excel</b>.
                @endif
            </div>
        </div>
    @elseif($canInput)
        <div class="cb-role-banner cb-role-banner--teknisi">
            <div>
                <strong style="color:var(--info);">Hak Akses Teknisi:</strong>
                Anda dapat menginput kejadian Call Back hari ini, melihat seluruh laporan Schindler &amp; Hyundai, serta mengekspor laporan XLS/PDF. Pengeditan data dilakukan oleh SPV / Super Admin.
            </div>
        </div>
    @else
        <div class="cb-role-banner">
            <div>
                <strong>Mode Lihat &amp; Ekspor:</strong> Anda dapat memantau riwayat Call Back Lift Schindler &amp; Hyundai dan mengekspor laporan XLS/PDF.
            </div>
        </div>
    @endif

    {{-- Sub-Grup Switcher (Summary Executive, Schindler, Hyundai) --}}
    <div class="cb-brand-strip">
        <a href="{{ route('callback-report.index', ['periode' => $filters['periode']]) }}" class="cb-brand-pill-card {{ !$selectedBrand ? 'is-active' : '' }}">
            <div style="display:flex; align-items:center; gap:10px;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:20px; height:20px; color:var(--accent); flex-shrink:0;">
                    <path d="M15.5 2A1.5 1.5 0 0 0 14 3.5v13a1.5 1.5 0 0 0 1.5 1.5h1a1.5 1.5 0 0 0 1.5-1.5v-13A1.5 1.5 0 0 0 16.5 2h-1ZM9.5 6A1.5 1.5 0 0 0 8 7.5v9A1.5 1.5 0 0 0 9.5 18h1a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 10.5 6h-1ZM3.5 10A1.5 1.5 0 0 0 2 11.5v5A1.5 1.5 0 0 0 3.5 18h1A1.5 1.5 0 0 0 6 16.5v-5A1.5 1.5 0 0 0 4.5 10h-1Z"/>
                </svg>
                <div>
                    <div style="font-weight:700; color:var(--text-primary); font-size:0.9rem;">Summary Executive</div>
                    <div style="font-size:0.75rem; color:var(--text-muted);">Grafik &amp; Rekap per Unit</div>
                </div>
            </div>
            <span class="badge" style="background:var(--bg-card-subtle); border:1px solid var(--border); font-weight:800;">
                {{ collect($brandStats)->sum('count') }}
            </span>
        </a>

        @foreach($brands as $bKey => $bMeta)
            @php $st = $brandStats[$bKey] ?? ['count' => 0, 'breakdowns' => 0]; @endphp
            <a href="{{ route('callback-report.brand', ['brand' => $bKey, 'periode' => $filters['periode']]) }}" class="cb-brand-pill-card {{ $selectedBrand === $bKey ? 'is-active' : '' }}">
                <div style="display:flex; align-items:center; gap:10px;">
                    @include('callback-report._brand_logo', ['brand' => $bKey, 'size' => 22])
                    <div>
                        <div style="font-weight:700; color:var(--text-primary); font-size:0.9rem;">Elevator {{ $bMeta['label'] }}</div>
                        <div style="font-size:0.74rem; color:var(--text-muted);">{{ $st['breakdowns'] }} Breakdowns</div>
                    </div>
                </div>
                <span class="badge" style="background:{{ $bMeta['color'] }}22; color:{{ $bMeta['color'] }}; border:1px solid {{ $bMeta['color'] }}55; font-weight:800;">
                    {{ $st['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- KPI Summary Strip --}}
    <div class="cb-kpi-grid">
        <div class="cb-kpi-box">
            <div class="cb-kpi-lbl">Total Call Back</div>
            <div class="cb-kpi-val">{{ $summary['total'] }}</div>
        </div>
        <div class="cb-kpi-box">
            <div class="cb-kpi-lbl">Breakdowns</div>
            <div class="cb-kpi-val" style="color:#ef4444;">{{ $summary['breakdowns'] }}</div>
        </div>
        <div class="cb-kpi-box">
            <div class="cb-kpi-lbl">Inconveniences</div>
            <div class="cb-kpi-val" style="color:#f59e0b;">{{ $summary['inconveniences'] }}</div>
        </div>
        <div class="cb-kpi-box">
            <div class="cb-kpi-lbl">Entrapments</div>
            <div class="cb-kpi-val" style="color:#c084fc;">{{ $summary['entrapments'] }}</div>
        </div>
        <div class="cb-kpi-box">
            <div class="cb-kpi-lbl">Internal Problem</div>
            <div class="cb-kpi-val" style="color:#38bdf8;">{{ $summary['internal'] }}</div>
        </div>
        <div class="cb-kpi-box">
            <div class="cb-kpi-lbl">Rata-rata Downtime</div>
            <div class="cb-kpi-val" style="font-size:1.05rem; margin-top:6px;">{{ $summary['avg_duration'] }}</div>
        </div>
    </div>

    {{-- Filter Form --}}
    <form method="GET" action="{{ $formActionUrl }}" class="cb-filter-box">
        <div class="cb-filter-grid">
            <div>
                <label for="cbSearch">Cari Ticket / Unit / Error / Deskripsi / PIC</label>
                <input type="text" id="cbSearch" name="search" class="input" value="{{ $filters['search'] }}" placeholder="Cari unit BRS, BRP-A, BRP 01, error code, deskripsi...">
            </div>

            @if(!$forcedBrand)
            <div>
                <label for="cbBrandFilter">Sub-Grup Lift</label>
                <select id="cbBrandFilter" name="brand" class="input">
                    <option value="all" {{ ($filters['brand'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Merk</option>
                    @foreach($brands as $bKey => $bMeta)
                        <option value="{{ $bKey }}" {{ ($filters['brand'] ?? 'all') === $bKey ? 'selected' : '' }}>{{ $bMeta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div>
                <label for="cbPeriodeFilter">Periode Bulan</label>
                <select id="cbPeriodeFilter" name="periode" class="input">
                    <option value="all" {{ ($filters['periode'] ?? '') === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    @foreach($availablePeriods as $per)
                        @php $perLbl = \Carbon\Carbon::createFromFormat('Y-m', $per)->translatedFormat('F Y'); @endphp
                        <option value="{{ $per }}" {{ ($filters['periode'] ?? '') === $per ? 'selected' : '' }}>{{ $perLbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="cbCatFilter">Kategori Section</label>
                <select id="cbCatFilter" name="category" class="input">
                    <option value="all" {{ ($filters['category'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    @foreach($categories as $cKey => $cMeta)
                        <option value="{{ $cKey }}" {{ ($filters['category'] ?? 'all') === $cKey ? 'selected' : '' }}>{{ $cMeta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="cbUnitFilter">Unit Elevator</label>
                <select id="cbUnitFilter" name="elevator_unit" class="input">
                    <option value="all">Semua Unit</option>
                    @foreach($elevatorUnits as $u)
                        <option value="{{ $u }}" {{ ($filters['elevator_unit'] ?? '') === $u ? 'selected' : '' }}>{{ $u }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ $formActionUrl }}" class="btn btn-sm">Reset</a>
            </div>
        </div>
    </form>

    {{-- DESKTOP: TABEL FORMAT EXCEL CORRECTIVE MAINTENANCE LOG --}}
    <div class="cb-desktop-sheet">
        <div class="cb-excel-kop">
            <div>
                <div style="font-size:0.75rem; color:var(--text-muted);">Division : Kempinski Private Residences &middot; Dept : E&amp;M</div>
                <div class="cb-kop-title">CORRECTIVE MAINTENANCE LOG — KEMPINSKI RESIDENCE</div>
                <div class="cb-kop-sub">
                    {{ $activeBrandMeta ? $activeBrandMeta['works_title'] : 'WORKS : ELEVATOR SCHINDLER & HYUNDAI KEMPINSKI RESIDENCE' }}
                </div>
            </div>
            <div style="text-align:right;">
                <span class="badge" style="background:var(--accent-bg, rgba(212,175,55,0.14)); color:var(--accent); border:1px solid var(--border-focus); font-size:0.82rem; font-weight:800; padding:6px 12px;">
                    {{ $periodDisplay }}
                </span>
            </div>
        </div>

        <div class="cb-sheet-wrap">
            <table class="cb-sheet-table" id="cbSheetTable">
                <thead>
                    <tr>
                        <th style="width:34px;">No</th>
                        <th style="min-width:85px;">No. Ticket</th>
                        <th style="min-width:84px;">Date of<br>Breakdown</th>
                        <th style="min-width:82px;">Elevator</th>
                        <th style="min-width:210px;">Description of<br>Malfunction</th>
                        <th style="min-width:125px;">Indicator<br>At Panel</th>
                        <th style="min-width:78px;">Error<br>Code</th>
                        <th style="min-width:68px;">Time Out<br>of Service</th>
                        <th style="min-width:74px;">Time of Return<br>to Service</th>
                        <th style="min-width:84px;">Date of Repair<br>Completion</th>
                        <th style="min-width:190px;">Type of Corrective<br>Action</th>
                        <th style="min-width:85px;">PIC KPR</th>
                        <th style="min-width:85px;">{{ $activeBrandMeta['pic_column_label'] ?? 'PIC BSL / Hyundai' }}</th>
                        <th style="min-width:132px;">Picture 1 – 3</th>
                        <th style="min-width:{{ $canManage ? '138px' : '64px' }};">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groupedCallbacks as $catKey => $section)
                        <tr class="cb-section-row">
                            <td colspan="15">
                                <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:{{ $section['meta']['color'] }}; margin-right:6px;"></span>
                                {{ $section['meta']['label'] }} ({{ $section['rows']->count() }})
                            </td>
                        </tr>
                        @forelse($section['rows'] as $rowIdx => $row)
                            <tr class="cb-data-row" id="cb-row-{{ $row->id }}">
                                <td style="text-align:center; font-weight:700;">{{ $rowIdx + 1 }}</td>
                                <td>{{ $row->no_ticket ?: '—' }}</td>
                                <td style="text-align:center; white-space:nowrap;">
                                    {{ $row->date_of_breakdown?->format('d/m/Y') ?? '—' }}
                                    @if(!$selectedBrand)
                                        <div style="margin-top:4px;">
                                            <span style="font-size:0.65rem; font-weight:700; padding:1px 5px; border-radius:4px; background:{{ $row->brand_meta['color'] }}22; color:{{ $row->brand_meta['color'] }};">
                                                {{ $row->brand_label }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td style="font-weight:700; text-align:center;">{{ $row->elevator_unit }}</td>
                                <td style="white-space:pre-line; line-height:1.4;">{{ $row->description_of_malfunction }}</td>
                                <td>{{ $row->indicator_at_panel ?: '—' }}</td>
                                <td style="text-align:center; font-family:ui-monospace, Menlo, monospace; font-weight:700; color:var(--danger);">{{ $row->error_code ?: '—' }}</td>
                                <td style="text-align:center; white-space:nowrap;">{{ $row->time_out_of_service ?: '—' }}</td>
                                <td style="text-align:center; white-space:nowrap;">
                                    {{ $row->time_of_return_to_service ?: '—' }}
                                    @if($row->duration_minutes !== null)
                                        <div style="font-size:0.66rem; color:var(--accent); font-weight:700; margin-top:2px;">{{ $row->duration_label }}</div>
                                    @endif
                                </td>
                                <td style="text-align:center; white-space:nowrap;">{{ $row->date_of_repair_completion?->format('d/m/Y') ?? '—' }}</td>
                                <td style="white-space:pre-line; line-height:1.4;">{{ $row->type_of_corrective_action ?: '—' }}</td>
                                <td>{{ $row->pic_kpr ?: '—' }}</td>
                                <td>{{ $row->pic_bsl ?: '—' }}</td>
                                <td>
                                    @php $hasAnyPic = $row->picture_1_url || $row->picture_2_url || $row->picture_3_url; @endphp
                                    @if($hasAnyPic)
                                        <div class="cb-thumb-strip">
                                            @foreach([1, 2, 3] as $pIdx)
                                                @php $pUrl = $row->{'picture_' . $pIdx . '_url'}; @endphp
                                                @if($pUrl)
                                                    <img src="{{ $pUrl }}" alt="Pic {{ $pIdx }}" class="cb-thumb-img"
                                                         onclick="openCbPhotoModal('{{ $pUrl }}', '{{ e($row->elevator_unit . ' - Picture ' . $pIdx) }}')">
                                                @endif
                                            @endforeach
                                        </div>
                                    @else
                                        <div style="text-align:center; color:var(--text-muted); font-size:0.72rem;">—</div>
                                    @endif
                                </td>
                                <td style="text-align:center; white-space:nowrap;">
                                    <div style="display:flex; flex-direction:column; gap:4px; align-items:stretch;">
                                        <a href="{{ route('callback-report.show', $row) }}" class="btn btn-sm" style="padding:4px 8px; font-size:0.71rem;">Detail</a>
                                        @if($canManage)
                                            <button type="button" class="btn btn-sm" style="padding:4px 8px; font-size:0.71rem; border-color:var(--accent); color:var(--accent);" onclick="toggleCbInlineEdit({{ $row->id }})">
                                                Edit Inline
                                            </button>
                                            <a href="{{ route('callback-report.edit', $row) }}" class="btn btn-sm" style="padding:4px 8px; font-size:0.71rem;">Edit Form</a>
                                            <form method="POST" action="{{ route('callback-report.destroy', $row) }}" onsubmit="return confirm('Hapus permanen data Call Back ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm" style="width:100%; padding:4px 8px; font-size:0.71rem; background:var(--danger-bg); color:var(--danger); border-color:var(--danger-border);">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            @if($canManage)
                            {{-- INLINE SPREADSHEET EDIT ROW (KHUSUS SPV & SUPER ADMIN) --}}
                            <tr class="cb-inline-row" id="cb-inline-{{ $row->id }}" style="display:none;"
                                data-update-url="{{ route('callback-report.update', $row) }}"
                                data-brand="{{ $row->brand }}">
                                <td style="text-align:center; font-weight:700;">{{ $rowIdx + 1 }}</td>
                                <td>
                                    <input type="text" class="cb-inline-input" data-field="no_ticket" value="{{ $row->no_ticket }}" placeholder="Ticket" style="margin-bottom:4px;">
                                    <select class="cb-inline-select" data-field="category">
                                        @foreach($categories as $cOptKey => $cOptMeta)
                                            <option value="{{ $cOptKey }}" {{ $row->category === $cOptKey ? 'selected' : '' }}>{{ $cOptMeta['label'] }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="date" class="cb-inline-input" data-field="date_of_breakdown" value="{{ $row->date_of_breakdown?->format('Y-m-d') }}" max="{{ today()->toDateString() }}"></td>
                                <td>
                                    @php
                                        $inlineBrandUnits = $brands[$row->brand]['default_units'] ?? [];
                                        $normUnit = \App\Models\ElevatorCallback::normalizeUnit($row->brand, $row->elevator_unit);
                                    @endphp
                                    <select class="cb-inline-select" data-field="elevator_unit" required>
                                        @foreach($inlineBrandUnits as $uOpt)
                                            <option value="{{ $uOpt }}" {{ $normUnit === $uOpt ? 'selected' : '' }}>{{ $uOpt }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><textarea class="cb-inline-textarea" data-field="description_of_malfunction" required>{{ $row->description_of_malfunction }}</textarea></td>
                                <td><input type="text" class="cb-inline-input" data-field="indicator_at_panel" value="{{ $row->indicator_at_panel }}"></td>
                                <td><input type="text" class="cb-inline-input" data-field="error_code" value="{{ $row->error_code }}"></td>
                                <td><input type="time" step="60" class="cb-inline-input" data-field="time_out_of_service" value="{{ \App\Services\ExcelReaderService::parseTime($row->time_out_of_service) ?? '' }}"></td>
                                <td><input type="time" step="60" class="cb-inline-input" data-field="time_of_return_to_service" value="{{ \App\Services\ExcelReaderService::parseTime($row->time_of_return_to_service) ?? '' }}"></td>
                                <td><input type="date" class="cb-inline-input" data-field="date_of_repair_completion" value="{{ $row->date_of_repair_completion?->format('Y-m-d') }}"></td>
                                <td><textarea class="cb-inline-textarea" data-field="type_of_corrective_action">{{ $row->type_of_corrective_action }}</textarea></td>
                                <td><input type="text" class="cb-inline-input" data-field="pic_kpr" value="{{ $row->pic_kpr }}"></td>
                                <td><input type="text" class="cb-inline-input" data-field="pic_bsl" value="{{ $row->pic_bsl }}"></td>
                                <td style="font-size:0.7rem; color:var(--text-muted); text-align:center;">
                                    Gunakan <b>Edit Form</b> untuk ubah foto
                                </td>
                                <td>
                                    <div style="display:flex; flex-direction:column; gap:5px;">
                                        <button type="button" class="btn btn-primary btn-sm" style="padding:5px 8px; font-size:0.72rem;" onclick="saveCbInlineRow({{ $row->id }}, this)">
                                            Simpan
                                        </button>
                                        <button type="button" class="btn btn-sm" style="padding:4px 8px; font-size:0.72rem;" onclick="toggleCbInlineEdit({{ $row->id }})">
                                            Batal
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endif
                        @empty
                            <tr class="cb-empty-cat">
                                <td colspan="15">Tidak ada kejadian pada kategori {{ $section['meta']['label'] }}.</td>
                            </tr>
                        @endforelse
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- MOBILE CARDS VIEW --}}
    <div class="mobile-logsheet-list">
        @forelse($items as $row)
            <div class="mobile-logsheet-card" style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:var(--radius-md); padding:14px; margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:8px;">
                    <div>
                        <span class="badge" style="background:{{ $row->brand_meta['color'] }}22; color:{{ $row->brand_meta['color'] }}; border:1px solid {{ $row->brand_meta['color'] }}55; font-size:0.7rem;">
                            {{ $row->brand_label }}
                        </span>
                        <span class="badge" style="background:{{ $row->category_meta['color'] }}22; color:{{ $row->category_meta['color'] }}; border:1px solid {{ $row->category_meta['color'] }}55; font-size:0.7rem;">
                            {{ $row->category }}
                        </span>
                    </div>
                    <span style="font-size:0.76rem; color:var(--text-muted);">{{ $row->date_of_breakdown?->format('d/m/Y') }}</span>
                </div>

                <div style="font-weight:800; font-size:1rem; color:var(--text-primary); margin-bottom:4px;">
                    Unit {{ $row->elevator_unit }}
                    @if($row->error_code)
                        <span style="font-family:monospace; color:var(--danger); font-size:0.84rem; margin-left:6px;">[{{ $row->error_code }}]</span>
                    @endif
                </div>

                <div style="font-size:0.78rem; color:var(--text-secondary); margin-bottom:8px;">
                    Out: <b>{{ $row->time_out_of_service ?: '—' }}</b> &rarr; Return: <b>{{ $row->time_of_return_to_service ?: '—' }}</b> ({{ $row->duration_label }})
                </div>

                <div style="font-size:0.82rem; color:var(--text-primary); margin-bottom:6px;">
                    <b>Malfunction:</b> {{ $row->description_of_malfunction }}
                </div>
                @if($row->type_of_corrective_action)
                    <div style="font-size:0.8rem; color:var(--text-secondary); margin-bottom:8px;">
                        <b>Action:</b> {{ $row->type_of_corrective_action }}
                    </div>
                @endif

                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding-top:8px; border-top:1px solid var(--border);">
                    <div style="font-size:0.74rem; color:var(--text-muted);">
                        PIC KPR: <b>{{ $row->pic_kpr ?: '—' }}</b> &middot; {{ $row->brand === 'hyundai' ? 'PIC Hyundai' : 'BSL' }}: <b>{{ $row->pic_bsl ?: '—' }}</b>
                    </div>
                    <div style="display:flex; gap:6px;">
                        <a href="{{ route('callback-report.show', $row) }}" class="btn btn-sm" style="font-size:0.74rem; padding:5px 10px;">Detail</a>
                        @if($canManage)
                            <a href="{{ route('callback-report.edit', $row) }}" class="btn btn-primary btn-sm" style="font-size:0.74rem; padding:5px 10px;">Edit</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div style="text-align:center; padding:24px; color:var(--text-muted); border:1px dashed var(--border); border-radius:var(--radius-md);">
                Belum ada data Call Back Report pada periode/filter ini.
            </div>
        @endforelse
    </div>
</div>

{{-- MODAL LIGHTBOX FOTO --}}
<div id="cbPhotoModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.82); align-items:center; justify-content:center; padding:20px;" onclick="closeCbPhotoModal()">
    <div style="max-width:860px; width:100%; background:var(--bg-card); border-radius:12px; overflow:hidden; border:1px solid var(--border);" onclick="event.stopPropagation()">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 16px; border-bottom:1px solid var(--border);">
            <strong id="cbPhotoModalTitle" style="color:var(--text-primary); font-size:0.9rem;">Foto Dokumentasi</strong>
            <button type="button" class="btn btn-sm" onclick="closeCbPhotoModal()">Tutup</button>
        </div>
        <div style="padding:12px; text-align:center; background:#000;">
            <img id="cbPhotoModalImg" src="" alt="Foto" style="max-width:100%; max-height:78vh; object-fit:contain;">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openCbPhotoModal(src, title) {
    const m = document.getElementById('cbPhotoModal');
    const img = document.getElementById('cbPhotoModalImg');
    const t = document.getElementById('cbPhotoModalTitle');
    if (m && img && t) {
        img.src = src;
        t.textContent = title || 'Foto Dokumentasi';
        m.style.display = 'flex';
    }
}
function closeCbPhotoModal() {
    const m = document.getElementById('cbPhotoModal');
    if (m) m.style.display = 'none';
}

@if($canManage)
function toggleCbInlineEdit(id) {
    const viewRow = document.getElementById('cb-row-' + id);
    const editRow = document.getElementById('cb-inline-' + id);
    if (!viewRow || !editRow) return;
    const isHidden = editRow.style.display === 'none';
    editRow.style.display = isHidden ? 'table-row' : 'none';
    viewRow.style.display = isHidden ? 'none' : 'table-row';
}

async function saveCbInlineRow(id, btnEl) {
    const editRow = document.getElementById('cb-inline-' + id);
    if (!editRow) return;

    const payload = {
        brand: editRow.dataset.brand,
        _token: '{{ csrf_token() }}',
        _method: 'PUT'
    };

    editRow.querySelectorAll('[data-field]').forEach(el => {
        payload[el.dataset.field] = el.value;
    });

    const origText = btnEl.textContent;
    btnEl.disabled = true;
    btnEl.textContent = 'Menyimpan...';

    try {
        const res = await fetch(editRow.dataset.updateUrl, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok) {
            const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : (data?.message || 'Gagal menyimpan perubahan.');
            alert(firstErr);
            btnEl.disabled = false;
            btnEl.textContent = origText;
            return;
        }
        window.location.reload();
    } catch (e) {
        alert('Terjadi kesalahan jaringan saat menyimpan baris.');
        btnEl.disabled = false;
        btnEl.textContent = origText;
    }
}
@endif
</script>
@endpush
