@extends('layouts.panel')

@php
    $intervalDays = (int) round($startDate->diffInDays($endDate) + 1);
    $todayRecordedCount = $todayReadings->count();
    $totalMeters = count($meters);
    $floorTabs = ['Semua', 'Lt. 60', 'Lt. 12', 'Lt. 11', 'Lt. 9 & B1-10'];
@endphp

@section('title', 'kWh Meter PA')
@section('page-title', 'kWh Meter PA (Electricity Public Area)')
@section('page-subtitle', 'Pencatatan 11 Panel Listrik Area Publik (GWh, MWh, & kWh) dengan Acuan Stand Sebelumnya')

@push('styles')
<style>
.kwhpa-floor-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.kwhpa-floor-pill {
    padding: 6px 13px;
    border-radius: 99px;
    border: 1px solid var(--border);
    background: var(--bg-card-subtle);
    color: var(--text-secondary);
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: all var(--transition);
}
.kwhpa-floor-pill:hover {
    border-color: var(--accent);
    color: var(--accent);
}
.kwhpa-floor-pill.is-active {
    background: var(--accent);
    border-color: var(--accent);
    color: var(--text-on-accent, #0f172a);
}
.kwhpa-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.kwhpa-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 12px;
    box-shadow: var(--shadow-sm);
}
.kwhpa-prev-box {
    background: rgba(16, 185, 129, 0.08);
    border: 1px solid rgba(16, 185, 129, 0.3);
    border-radius: 8px;
    padding: 10px 12px;
}
.kwhpa-matrix-wrap {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 10px;
}
.kwhpa-matrix-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.78rem;
    min-width: 1280px;
}
.kwhpa-matrix-table th,
.kwhpa-matrix-table td {
    border: 1px solid var(--border);
    padding: 7px 9px;
    vertical-align: top;
}
.kwhpa-matrix-table thead th {
    background: var(--bg-card-subtle);
    color: var(--text-primary);
    font-weight: 700;
    text-align: center;
    font-size: 0.73rem;
}
.kwhpa-matrix-table td.sticky-date,
.kwhpa-matrix-table th.sticky-date {
    position: sticky;
    left: 0;
    z-index: 2;
    background: var(--bg-card);
    white-space: nowrap;
}
.kwhpa-chart-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
@media (max-width: 900px) {
    .kwhpa-chart-grid { grid-template-columns: 1fr; }
}
.kwhpa-chart-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 16px;
}
</style>
@endpush

@section('panel')
<section class="panel">
    {{-- Header Sub Menu --}}
    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:14px;">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span class="badge" style="background:rgba(16,185,129,0.14); color:#10b981; border:1px solid rgba(16,185,129,0.35); font-size:0.74rem; padding:3px 9px; font-weight:700;">
                    11 Panel Listrik PA
                </span>
                <h2 style="margin:0;">Sub Menu: kWh Meter PA</h2>
            </div>
            <p style="margin:4px 0 0; color:var(--text-secondary);">
                Template <b>ELECTRICITY PUBLIC AREA</b> — lengkap dengan satuan berbeda (<b>GWh</b>, <b>MWh</b>, <b>kWh</b>) dan acuan stand sebelumnya.
            </p>
        </div>

        <div class="btn-group" style="flex-wrap:wrap; gap:8px;">
            <a href="{{ route('public-area.index') }}" class="btn btn-sm" style="background:rgba(255,255,255,0.06); color:var(--text-secondary);">
                ← Menu Public Area
            </a>
            <a href="{{ route('public-area.water.index') }}" class="btn btn-sm" style="background:rgba(56,189,248,0.12); color:#38bdf8; border:1px solid rgba(56,189,248,0.3);">
                Water Meter
            </a>
            <a href="{{ route('public-area.lvsb.index') }}" class="btn btn-sm" style="background:rgba(251,191,36,0.12); color:#fbbf24; border:1px solid rgba(251,191,36,0.3);">
                LVSB
            </a>
            @if(! $isGm)
                <a href="{{ route('public-area.trafo.index') }}" class="btn btn-sm" style="background:rgba(239,68,68,0.12); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">
                    Trafo
                </a>
            @endif

            @if($canManage)
                <a href="{{ route('public-area.kwh-pa.manual') }}" class="btn btn-sm" style="background:rgba(234,179,8,0.18); color:#facc15; border:1px solid rgba(234,179,8,0.45); font-weight:700;">
                    Input Terlewat (Back Date)
                </a>
            @endif

            @if($canExport)
                <a href="{{ route('public-area.kwh-pa.excel', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString(), 'preset' => $preset]) }}"
                   class="btn btn-excel btn-sm" title="Export Excel sesuai template Electricity Public Area">
                    Export Excel (.xlsx)
                </a>
            @endif
        </div>
    </div>

    {{-- Banner Hak Akses --}}
    @if($isGm)
        <div class="alert alert-info" style="margin-bottom:18px;">
            <strong>Mode Lihat (General Manager):</strong> Anda dapat memantau seluruh angka stand panel, grafik pemakaian, lampiran foto, dan mengunduh laporan Excel.
        </div>
    @elseif($isTeknisi)
        <div class="offline-feature-pill" style="margin-bottom:18px;">
            <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:#10b981; box-shadow:0 0 6px #10b981;"></span>
            <span><strong style="color:var(--accent-light);">Aturan Input Teknisi:</strong> Input nilai stand &amp; foto panel untuk hari ini menggunakan <b>Acuan Stand Sebelumnya</b>. Perhatikan satuan panel (<b>GWh / MWh / kWh</b>). Pengeditan data yang sudah tersimpan dilakukan oleh SPV / Super Admin.</span>
        </div>
    @elseif($canManage)
        <div class="alert" style="margin-bottom:18px; background:rgba(212,175,55,0.08); border:1px solid rgba(212,175,55,0.35);">
            <strong>Akses SPV / Super Admin:</strong> Anda dapat menginput hari ini, melakukan <b>Edit Data</b>, verifikasi, <b>Input Terlewat (Back Date)</b>, serta <b>Export Excel</b> sesuai template resmi.
        </div>
    @endif

    {{-- PENCATATAN HARI INI (Teknisi, SPV, Super Admin — disembunyikan untuk GM & Viewer) --}}
    <div style="margin-bottom:26px;">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <div>
                <h3 style="margin:0 0 2px; font-size:1.1rem; color:var(--text-primary);">
                    @if($canInput)
                        Pencatatan Hari Ini — {{ now()->translatedFormat('l, d F Y') }}
                    @else
                        Status Terkini 11 Panel Listrik Public Area — {{ now()->translatedFormat('l, d F Y') }}
                    @endif
                </h3>
                <div style="font-size:0.8rem; color:var(--text-muted);">
                    Progress hari ini: <b style="color:{{ $todayRecordedCount === $totalMeters ? '#10b981' : 'var(--accent)' }};">{{ $todayRecordedCount }} / {{ $totalMeters }} panel</b> telah dicatat.
                </div>
            </div>
        </div>

        {{-- Filter Cepat Lantai / Status untuk Memudahkan Teknisi Keliling Gedung --}}
        <div class="kwhpa-floor-pills" id="kwhPaFloorPills">
            @foreach($floorTabs as $idx => $fl)
                <button type="button" class="kwhpa-floor-pill {{ $idx === 0 ? 'is-active' : '' }}" data-floor="{{ $fl }}" onclick="filterKwhPaCards('{{ $fl }}', this)">
                    {{ $fl }}
                </button>
            @endforeach
            @if($canInput)
                <button type="button" class="kwhpa-floor-pill" data-floor="__pending" onclick="filterKwhPaCards('__pending', this)">
                    Belum Diinput ({{ $totalMeters - $todayRecordedCount }})
                </button>
            @endif
        </div>

        <div class="kwhpa-cards-grid" id="kwhPaCardsGrid">
            @foreach($meters as $meterKey => $meta)
                @php
                    $fmt = fn ($v) => \App\Models\PublicAreaMeterReading::formatActualValue($v);
                    $rec = $todayReadings->get($meterKey);
                    $prev = $prevReadings[$meterKey] ?? null;
                    $prevExact = $prev?->exactStandValue();
                    $recExact = $rec?->exactStandValue();
                    $prevRaw = $prevExact ?? '';
                    $todayUsage = ($recExact !== null && $prevExact !== null)
                        ? \App\Models\PublicAreaMeterReading::decimalSub($recExact, $prevExact)
                        : null;
                @endphp

                <div class="kwhpa-card"
                     data-floor-group="{{ $meta['floor_group'] }}"
                     data-recorded="{{ $rec ? '1' : '0' }}"
                     style="border-top:4px solid {{ $meta['color'] }}; border-color:{{ $meta['color'] }}44;">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:8px;">
                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                <span class="badge" style="background:{{ $meta['color'] }}22; color:{{ $meta['color'] }}; border:1px solid {{ $meta['color'] }}55; font-size:0.72rem; font-weight:800;">
                                    {{ $meta['unit'] }}
                                </span>
                                <span class="badge" style="background:var(--bg-card-subtle); border:1px solid var(--border); font-size:0.7rem; color:var(--text-secondary);">
                                    {{ $meta['location'] }}
                                </span>
                            </div>

                            @if($rec)
                                <span class="badge badge-ok" style="font-size:0.72rem; flex-shrink:0;">✓ Sudah Dicatat</span>
                            @else
                                <span class="badge badge-wait" style="font-size:0.72rem; flex-shrink:0;">Belum Dicatat</span>
                            @endif
                        </div>

                        <h4 style="margin:0 0 3px; font-size:1.02rem; font-weight:700; color:var(--text-primary);">
                            {{ $meta['name'] }}
                        </h4>
                        <div style="font-size:0.74rem; color:var(--text-muted); margin-bottom:10px;">
                            {{ $meta['desc'] }}
                        </div>

                        {{-- ACUAN STAND SEBELUMNYA --}}
                        <div class="kwhpa-prev-box" style="margin-bottom:10px;">
                            <div style="display:flex; justify-content:space-between; align-items:baseline; gap:8px; flex-wrap:wrap;">
                                <span style="font-size:0.7rem; text-transform:uppercase; font-weight:700; color:#10b981;">Acuan Stand Sebelumnya</span>
                                <span style="font-size:0.72rem; color:var(--text-muted);">{{ $prev ? $prev->tanggal->translatedFormat('d M Y') : 'Belum ada data' }}</span>
                            </div>
                            <div style="font-size:1.05rem; font-weight:800; color:var(--text-primary); margin-top:3px; font-variant-numeric:tabular-nums;">
                                @if($prevExact !== null)
                                    {{ $fmt($prevExact) }} <small style="color:{{ $meta['color'] }}; font-weight:700;">{{ $meta['unit'] }}</small>
                                @else
                                    <span style="font-size:0.82rem; font-weight:500; color:var(--text-muted);">Belum ada pencatatan sebelumnya</span>
                                @endif
                            </div>
                        </div>

                        @if($rec)
                            <div style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:8px; padding:10px 12px;">
                                <div style="display:flex; justify-content:space-between; align-items:baseline;">
                                    <span style="font-size:0.76rem; color:var(--text-muted);">Stand Hari Ini:</span>
                                    <span style="font-size:1.2rem; font-weight:800; color:var(--text-primary); font-variant-numeric:tabular-nums;">
                                        {{ $fmt($recExact) }} <small style="font-size:0.78rem; color:{{ $meta['color'] }};">{{ $meta['unit'] }}</small>
                                    </span>
                                </div>
                                @if($todayUsage !== null)
                                    <div style="font-size:0.76rem; color:#10b981; font-weight:700; text-align:right; margin-top:2px;">
                                        Pemakaian: {{ (float) $todayUsage >= 0 ? '+' : '' }}{{ $fmt($todayUsage) }} {{ $meta['unit'] }}
                                    </div>
                                @endif
                                <div style="display:flex; justify-content:space-between; font-size:0.73rem; color:var(--text-muted); margin-top:6px;">
                                    <span>Oleh: <b style="color:var(--text-secondary);">{{ $rec->user?->name ?? 'Teknisi' }}</b></span>
                                    <span>{{ $rec->updated_at?->format('H:i') }} WIB</span>
                                </div>
                                @if($rec->foto)
                                    <div style="display:flex; align-items:center; gap:8px; margin-top:8px; padding-top:8px; border-top:1px dashed var(--border);">
                                        <img src="{{ asset('storage/'.$rec->foto) }}" alt="Foto Panel" data-lightbox="{{ asset('storage/'.$rec->foto) }}" data-caption="{{ $meta['name'] }} ({{ $rec->tanggal->format('d/m/Y') }})" style="width:42px; height:42px; object-fit:cover; border-radius:6px; border:1px solid var(--border); cursor:pointer;">
                                        <span style="font-size:0.74rem; color:var(--text-secondary);">Foto panel terlampir (klik perbesar)</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- AREA FORM / AKSI CARD --}}
                    <div>
                        @if($rec)
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <a href="{{ route('public-area.kwh-pa.show', $rec) }}" class="btn btn-sm" style="flex:1; justify-content:center;">
                                    Detail
                                </a>
                                @if($canManage)
                                    <a href="{{ route('public-area.kwh-pa.edit', $rec) }}" class="btn btn-sm" style="flex:1; justify-content:center; border-color:var(--info-border); color:var(--info);">
                                        ✎ Edit Data
                                    </a>
                                @endif
                            </div>
                            @if($isTeknisi)
                                <div style="font-size:0.72rem; color:var(--text-muted); text-align:center; margin-top:6px;">
                                    Sudah diinput hari ini (Edit hanya oleh SPV / Super Admin).
                                </div>
                            @endif
                        @elseif($canInput)
                            <form method="POST" action="{{ route('public-area.kwh-pa.store') }}" enctype="multipart/form-data"
                                  class="form-offline-pa-kwhpa kwhpa-card-form"
                                  data-offline-type="public_area_kwh_pa"
                                  data-photo-required="{{ $isSuperAdmin ? '0' : '1' }}"
                                  data-meter-label="{{ $meta['name'] }} ({{ $meta['unit'] }})"
                                  data-target-redirect="{{ route('public-area.kwh-pa.index') }}">
                                @csrf
                                <input type="hidden" name="meter_key" value="{{ $meterKey }}">

                                <div style="display:flex; flex-direction:column; gap:8px;">
                                    <div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                                            <label style="font-size:0.73rem; font-weight:700; color:var(--text-muted); text-transform:uppercase;">
                                                Input Nilai ({{ $meta['unit'] }}) <span style="color:#ef4444;">*</span>
                                            </label>
                                            <a href="{{ route('public-area.kwh-pa.create', $meterKey) }}" style="font-size:0.72rem; color:var(--accent); text-decoration:none; font-weight:600;">
                                                Layar Penuh ↗
                                            </a>
                                        </div>
                                        <div style="position:relative;">
                                            <input type="text" inputmode="decimal" name="stand_meter" class="input kwhpa-stand-input"
                                                value="{{ old('meter_key') === $meterKey ? old('stand_meter') : '' }}"
                                                data-prev="{{ $prevRaw }}"
                                                data-unit="{{ $meta['unit'] }}"
                                                placeholder="{{ $prevRaw ?: 'Angka aktual display panel' }}"
                                                required
                                                style="padding-right:58px; font-weight:700; font-variant-numeric:tabular-nums;">
                                            <span style="position:absolute; right:10px; top:50%; transform:translateY(-50%); font-size:0.76rem; font-weight:800; color:{{ $meta['color'] }};">
                                                {{ $meta['unit'] }}
                                            </span>
                                        </div>
                                        <div class="kwhpa-diff-hint" style="font-size:0.73rem; margin-top:4px; min-height:18px;"></div>
                                    </div>

                                    <div class="photo-upload-group">
                                        <label style="font-size:0.73rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; display:block; margin-bottom:4px;">
                                            Foto Fisik Panel
                                            @if($isSuperAdmin)
                                                <span style="color:var(--accent); font-weight:600; text-transform:none;">(Opsional Super Admin)</span>
                                            @else
                                                <span style="color:#ef4444;">* (Wajib)</span>
                                            @endif
                                        </label>
                                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
                                            <label class="btn-pick-gallery" style="display:flex; align-items:center; justify-content:center; gap:5px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:7px 8px; border-radius:8px; cursor:pointer; font-size:0.76rem; color:var(--text-secondary);">
                                                <span>Dari Galeri</span>
                                                <input type="file" name="foto" accept="image/*" class="input-file-main" style="display:none;">
                                            </label>
                                            <label class="btn-pick-camera" style="display:flex; align-items:center; justify-content:center; gap:5px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:7px 8px; border-radius:8px; cursor:pointer; font-size:0.76rem; color:var(--text-secondary);">
                                                <span>Buka Kamera</span>
                                                <input type="file" accept="image/*" capture="environment" class="input-file-camera" style="display:none;">
                                            </label>
                                        </div>
                                        <div class="photo-preview-wrap" style="display:none; margin-top:6px; align-items:center; gap:8px; background:var(--bg-card-subtle); padding:6px 10px; border-radius:8px; border:1px solid var(--border);">
                                            <img class="img-preview" src="" alt="Preview" style="width:40px; height:40px; object-fit:cover; border-radius:6px; border:1px solid var(--border);">
                                            <div style="flex:1; overflow:hidden;">
                                                <div class="photo-preview-name" style="font-size:0.74rem; color:var(--text-primary); font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>
                                                <div style="font-size:0.69rem; color:var(--success);">✓ Foto siap dikirim</div>
                                            </div>
                                            <button type="button" class="btn-clear-photo" style="background:none; border:none; color:#ef4444; font-size:1rem; cursor:pointer;">✕</button>
                                        </div>
                                    </div>

                                    <input type="text" name="catatan" class="input" placeholder="Catatan kondisi (opsional)..." style="font-size:0.78rem; padding:6px 10px;">

                                    <button type="submit" class="btn btn-primary btn-sm" style="width:100%; justify-content:center; background:linear-gradient(135deg, {{ $meta['color'] }}, #059669); border:none; color:#fff; font-weight:700;">
                                        Simpan {{ $meta['label'] }}
                                    </button>
                                </div>
                            </form>
                        @else
                            <div style="font-size:0.76rem; color:var(--text-muted); text-align:center; padding:6px; background:var(--bg-card-subtle); border-radius:6px;">
                                Belum ada input untuk hari ini.
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- BAGIAN MONITORING, GRAFIK & MATRIKS HISTORIS (NON-TEKNISI: GM, SPV, SUPER ADMIN, ENG ADMIN) --}}
    @if(! $isTeknisi)
        {{-- FILTER INTERVAL DATA --}}
        <div style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:12px; padding:14px 18px; margin-bottom:20px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <span style="font-size:0.75rem; text-transform:uppercase; font-weight:700; color:var(--text-muted);">Preset:</span>
                    <a href="{{ route('public-area.kwh-pa.index') }}" class="btn btn-sm" style="{{ empty($preset) && !request()->filled('start_date') ? 'background:#10b981; color:#fff; border:none;' : '' }} font-size:0.78rem; padding:4px 10px;">Bulan Ini</a>
                    <a href="{{ route('public-area.kwh-pa.index', ['preset' => '3m']) }}" class="btn btn-sm" style="{{ $preset === '3m' ? 'background:#10b981; color:#fff; border:none;' : '' }} font-size:0.78rem; padding:4px 10px;">3 Bulan</a>
                    <a href="{{ route('public-area.kwh-pa.index', ['preset' => '6m']) }}" class="btn btn-sm" style="{{ $preset === '6m' ? 'background:#10b981; color:#fff; border:none;' : '' }} font-size:0.78rem; padding:4px 10px;">6 Bulan</a>
                    <a href="{{ route('public-area.kwh-pa.index', ['preset' => '12m']) }}" class="btn btn-sm" style="{{ in_array($preset, ['12m', '1y'], true) ? 'background:#10b981; color:#fff; border:none;' : '' }} font-size:0.78rem; padding:4px 10px;">1 Tahun</a>
                </div>

                <form method="GET" action="{{ route('public-area.kwh-pa.index') }}" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:0;">
                    <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" max="{{ today()->toDateString() }}" class="input" style="padding:4px 8px; font-size:0.8rem; width:138px;">
                    <span style="color:var(--text-muted); font-size:0.8rem;">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" max="{{ today()->toDateString() }}" class="input" style="padding:4px 8px; font-size:0.8rem; width:138px;">
                    <button type="submit" class="btn btn-sm btn-primary" style="padding:5px 12px; font-size:0.8rem;">Terapkan</button>
                </form>
            </div>
            <div style="margin-top:8px; font-size:0.76rem; color:var(--text-muted);">
                Interval Aktif: <b style="color:var(--text-primary);">{{ $startDate->translatedFormat('d M Y') }} s/d {{ $endDate->translatedFormat('d M Y') }}</b> ({{ $intervalDays }} hari)
            </div>
        </div>

        {{-- GRAFIK PEMAKAIAN --}}
        <div class="kwhpa-chart-grid">
            <div class="kwhpa-chart-card">
                <h4 style="margin:0 0 4px; font-size:0.92rem; font-weight:800; color:var(--text-primary);">Tren Pemakaian Harian Panel kWh</h4>
                <p style="margin:0 0 10px; font-size:0.75rem; color:var(--text-muted);">Akumulasi harian panel bersatuan kWh</p>
                <div style="position:relative; height:240px;">
                    <canvas id="kwhPaDailyChart"></canvas>
                </div>
            </div>
            <div class="kwhpa-chart-card">
                <h4 style="margin:0 0 4px; font-size:0.92rem; font-weight:800; color:var(--text-primary);">Perbandingan Total Pemakaian Panel kWh</h4>
                <p style="margin:0 0 10px; font-size:0.75rem; color:var(--text-muted);">Total pemakaian periode aktif pada panel kWh</p>
                <div style="position:relative; height:240px;">
                    <canvas id="kwhPaCompareChart"></canvas>
                </div>
            </div>
        </div>

        {{-- TABEL MATRIKS HARIAN SESUAI FORMAT EXCEL TEMPLATE --}}
        <div style="margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
            <div>
                <h3 style="margin:0; font-size:1.08rem; font-weight:800;">Riwayat Harian — Format ELECTRICITY PUBLIC AREA</h3>
                <div style="font-size:0.78rem; color:var(--text-muted);">Klik angka stand pada sel tabel untuk membuka Detail, Foto Fisik, atau Edit (SPV/Super Admin).</div>
            </div>
        </div>

        <div class="kwhpa-matrix-wrap">
            <table class="kwhpa-matrix-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="sticky-date" style="min-width:130px;">Tanggal</th>
                        <th colspan="{{ count($meters) }}" style="background:#facc15; color:#111827; font-weight:800; font-size:0.86rem; letter-spacing:0.04em;">
                            ELECTRICITY PUBLIC AREA
                        </th>
                    </tr>
                    <tr>
                        @foreach($meters as $mKey => $meta)
                            <th style="min-width:128px;">
                                <div style="color:{{ $meta['color'] }}; font-weight:800; font-size:0.69rem; margin-bottom:2px;">[{{ $meta['unit'] }}]</div>
                                {{ $meta['name'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($recordedDatesDesc as $dStr)
                        @php
                            $dayCells = $readingsByDate->get($dStr)->keyBy('meter_key');
                            $dtObj = \Carbon\Carbon::parse($dStr);
                        @endphp
                        <tr>
                            <td class="sticky-date" style="font-weight:700;">
                                {{ $dtObj->translatedFormat('d F Y') }}
                            </td>
                            @foreach($meters as $mKey => $meta)
                                @php
                                    $cell = $dayCells->get($mKey);
                                    $cellExact = $cell?->exactStandValue();
                                    $cellFmt = $cellExact !== null ? \App\Models\PublicAreaMeterReading::formatActualValue($cellExact) : null;
                                    $usageRaw = $cell ? ($cell->pemakaian_exact ?? $cell->pemakaian) : null;
                                    $usageFmt = $usageRaw !== null ? \App\Models\PublicAreaMeterReading::formatActualValue($usageRaw) : null;
                                @endphp
                                <td style="text-align:right; font-variant-numeric:tabular-nums;">
                                    @if($cell)
                                        <a href="{{ route('public-area.kwh-pa.show', $cell) }}" style="text-decoration:none; color:var(--text-primary); font-weight:700; display:block;" title="Lihat detail & foto">
                                            {{ $cellFmt }}
                                        </a>
                                        <div style="display:flex; justify-content:space-between; align-items:center; gap:4px; margin-top:2px; font-size:0.68rem;">
                                            <span style="color:#10b981; font-weight:700;">
                                                {{ $usageFmt !== null ? (($cell->pemakaian >= 0 ? '+' : '') . $usageFmt) : '' }}
                                            </span>
                                            <span>
                                                @if($cell->foto) 📷 @endif
                                                @if($cell->isVerified()) <span style="color:#10b981;">✓</span> @else <span style="color:#f59e0b;">•</span> @endif
                                            </span>
                                        </div>
                                        @if($canManage)
                                            <div style="margin-top:3px; text-align:right;">
                                                <a href="{{ route('public-area.kwh-pa.edit', $cell) }}" style="font-size:0.67rem; color:var(--info); text-decoration:none;">✎ Edit</a>
                                            </div>
                                        @endif
                                    @else
                                        <span style="color:var(--text-muted); font-size:0.72rem;">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($meters) + 1 }}" style="text-align:center; padding:26px; color:var(--text-muted);">
                                Belum ada pencatatan kWh Meter PA pada interval tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection

@push('scripts')
@if(! $isTeknisi)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@endif
<script>
function filterKwhPaCards(floor, btn) {
    document.querySelectorAll('#kwhPaFloorPills .kwhpa-floor-pill').forEach(p => p.classList.remove('is-active'));
    if (btn) btn.classList.add('is-active');

    document.querySelectorAll('#kwhPaCardsGrid .kwhpa-card').forEach(card => {
        if (floor === 'Semua') {
            card.style.display = 'flex';
        } else if (floor === '__pending') {
            card.style.display = card.dataset.recorded === '0' ? 'flex' : 'none';
        } else {
            card.style.display = card.dataset.floorGroup === floor ? 'flex' : 'none';
        }
    });
}

function normalizeKwhPaDecimalStr(v) {
    if (v === null || v === undefined) return '';
    let s = String(v).trim().replace(/\s+/g, '');
    if (!s) return '';
    const hasDot = s.includes('.');
    const hasComma = s.includes(',');
    if (hasDot && hasComma) {
        if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
            s = s.replace(/\./g, '').replace(',', '.');
        } else {
            s = s.replace(/,/g, '');
        }
    } else if (hasComma) {
        s = s.replace(',', '.');
    }
    return s;
}

function parseKwhPaDecimal(v) {
    const s = normalizeKwhPaDecimalStr(v);
    if (!s) return NaN;
    const n = Number(s);
    return isNaN(n) ? NaN : n;
}

function fmtKwhPaDecimalStr(str) {
    const s = normalizeKwhPaDecimalStr(str);
    if (!s) return '';
    const neg = s.startsWith('-');
    const unsigned = neg ? s.slice(1) : s;
    const parts = unsigned.split('.');
    const intRaw = (parts[0] || '0').replace(/^0+(?=\d)/, '') || '0';
    const intFmt = intRaw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const frac = parts[1] !== undefined ? parts[1].replace(/0+$/, '') : '';
    const out = frac !== '' ? (intFmt + ',' + frac) : intFmt;
    return neg && out !== '0' ? ('-' + out) : out;
}

function fmtKwhPaActual(val) {
    const clean = Number(Number(val).toFixed(12));
    return fmtKwhPaDecimalStr(String(clean));
}

document.querySelectorAll('.kwhpa-stand-input').forEach(inp => {
    const card = inp.closest('.kwhpa-card');
    const hint = card ? card.querySelector('.kwhpa-diff-hint') : null;
    if (!hint) return;

    const update = () => {
        const curStr = normalizeKwhPaDecimalStr(inp.value);
        const prev = parseKwhPaDecimal(inp.dataset.prev);
        const cur = parseKwhPaDecimal(curStr);
        const unit = inp.dataset.unit || 'kWh';

        if (!curStr || isNaN(cur)) {
            hint.textContent = '';
            return;
        }
        if (isNaN(prev)) {
            hint.innerHTML = `<span style="color:var(--text-secondary);">Nilai: <b>${fmtKwhPaDecimalStr(curStr)} ${unit}</b></span>`;
            return;
        }

        const diff = cur - prev;
        if (diff < 0) {
            hint.innerHTML = `<span style="color:#ef4444; font-weight:700;">✕ Lebih kecil dari acuan sebelumnya (${fmtKwhPaActual(diff)} ${unit})</span>`;
            return;
        }

        hint.innerHTML = `<span style="color:#10b981; font-weight:700;">✓ Pemakaian: +${fmtKwhPaActual(diff)} ${unit}</span>`;
    };

    inp.addEventListener('input', update);
    update();
});

document.querySelectorAll('.photo-upload-group').forEach(group => {
    const mainInput = group.querySelector('.input-file-main');
    const cameraInput = group.querySelector('.input-file-camera');
    const previewWrap = group.querySelector('.photo-preview-wrap');
    const imgPreview = group.querySelector('.img-preview');
    const namePreview = group.querySelector('.photo-preview-name');
    const clearBtn = group.querySelector('.btn-clear-photo');

    function handleFile(file) {
        if (!file) return;
        group.style.outline = 'none';
        if (imgPreview) imgPreview.src = URL.createObjectURL(file);
        if (namePreview) namePreview.textContent = file.name;
        if (previewWrap) previewWrap.style.display = 'flex';
    }

    if (mainInput) {
        mainInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                this.setAttribute('name', 'foto');
                if (cameraInput) {
                    cameraInput.removeAttribute('name');
                    cameraInput.value = '';
                }
                handleFile(this.files[0]);
            }
        });
    }
    if (cameraInput) {
        cameraInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                this.setAttribute('name', 'foto');
                if (mainInput) {
                    mainInput.removeAttribute('name');
                    mainInput.value = '';
                }
                handleFile(this.files[0]);
            }
        });
    }
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (mainInput) {
                mainInput.value = '';
                mainInput.setAttribute('name', 'foto');
            }
            if (cameraInput) {
                cameraInput.value = '';
                cameraInput.removeAttribute('name');
            }
            if (previewWrap) previewWrap.style.display = 'none';
        });
    }
});

@if(! $isTeknisi)
(function () {
    if (typeof Chart === 'undefined') return;
    const chartData = @json($chartData);
    const styles = getComputedStyle(document.documentElement);
    const textColor = (styles.getPropertyValue('--text-secondary') || '#cbd5e1').trim() || '#cbd5e1';
    const gridColor = 'rgba(148, 163, 184, 0.14)';
    Chart.defaults.color = textColor;

    const c1 = document.getElementById('kwhPaDailyChart');
    if (c1) {
        new Chart(c1, {
            type: 'bar',
            data: {
                labels: chartData.labels.length ? chartData.labels : ['Belum ada data'],
                datasets: [{
                    label: 'Total Pemakaian Harian (kWh)',
                    data: chartData.kwhDailyTotal.length ? chartData.kwhDailyTotal : [0],
                    backgroundColor: 'rgba(16, 185, 129, 0.78)',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: gridColor } } }
            }
        });
    }

    const c2 = document.getElementById('kwhPaCompareChart');
    if (c2) {
        new Chart(c2, {
            type: 'bar',
            data: {
                labels: chartData.panelComparison.map(p => p.label),
                datasets: [{
                    label: 'Total Pemakaian (kWh)',
                    data: chartData.panelComparison.map(p => p.value),
                    backgroundColor: chartData.panelComparison.map(p => p.color),
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, grid: { color: gridColor } }, y: { grid: { display: false } } }
            }
        });
    }
})();
@endif
</script>
@endpush
