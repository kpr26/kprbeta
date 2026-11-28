@extends('layouts.panel')

@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ][$month] ?? (string)$month;
@endphp

@section('title', 'Bukti Foto Meteran Tenant - Billing System')
@section('page-title', 'Bukti Foto Meteran Tenant')
@section('page-subtitle', 'Monitoring & Backup Fisik Foto kWh Listrik dan Water Meter Periode ' . $namaBulan . ' ' . $year)

@section('panel')
<div class="panel">
    <!-- Header -->
    <div class="panel-head">
        <div>
            <h2>Galeri &amp; Backup Bukti Foto Meteran</h2>
            <p>Arsip foto fisik meteran listrik (termasuk EV Charger) dan water meter per tenant untuk verifikasi &amp; bukti tagihan resmi.</p>
        </div>
        <div class="btn-group" style="display:flex; flex-wrap:wrap; gap:8px;">
            <button type="button" id="btnHeaderGdrive" class="btn" onclick="openGoogleDriveModal()" style="background: linear-gradient(135deg, #10b981, #059669); color: #ffffff; font-weight: 700; border: none; box-shadow: 0 2px 10px rgba(16, 185, 129, 0.35); display: inline-flex; align-items: center; gap: 7px; cursor: pointer; transition: all 0.3s ease;">
                <svg id="headerGdriveIcon" width="16" height="16" viewBox="0 0 87.3 78" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8H0c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                    <path d="M43.65 25 29.9 1.2c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44A8.9 8.9 0 0 0 0 53h27.5z" fill="#00ac47"/>
                    <path d="M73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5H59.8l5.85 10.15 7.9 13.65z" fill="#ea4335"/>
                    <path d="M43.65 25 57.4 1.2C56.05.4 54.5 0 52.95 0H34.35c-1.55 0-3.1.4-4.45 1.2z" fill="#00832d"/>
                    <path d="M59.8 53H27.5L13.75 76.8c1.35.8 2.9 1.2 4.45 1.2h50.9c1.55 0 3.1-.4 4.45-1.2z" fill="#2684fc"/>
                    <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3L43.65 25 59.8 53h27.5c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
                </svg>
                <span id="headerGdriveText">☁️ Backup to Google Drive</span>
            </button>
            <a href="{{ route('billing.photos.zip', ['year' => $year, 'month' => $month, 'lantai' => $lantai]) }}" class="btn btn-primary" style="font-weight:700;">
                📦 Unduh Backup Semua Foto (.ZIP)
            </a>
            <a href="{{ route('billing.photos.print', ['year' => $year, 'month' => $month, 'lantai' => $lantai]) }}" target="_blank" class="btn btn-sm" style="color:#c084fc; border-color:rgba(192,132,252,0.4); font-weight:600;">
                🖨️ Cetak Lembar Bukti / PDF
            </a>
            <a href="{{ route('billing.utilities.hub', ['year' => $year, 'month' => $month]) }}" class="btn btn-sm">
                &larr; Hub Utilities
            </a>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:16px; margin:20px 0;">
        <div style="background:var(--bg-card); border:1px solid rgba(234,179,8,0.35); border-radius:var(--radius-md); padding:16px;">
            <span style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Foto kWh Listrik Terkumpul</span>
            <div style="font-size:1.6rem; font-weight:800; color:#facc15; font-family:monospace; margin-top:4px;">
                {{ $totalPhotoEnergy }} <span style="font-size:0.9rem; font-weight:normal; color:var(--text-secondary);">/ {{ $totalTenants }}</span>
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px;">
                Meter Reguler &amp; EV Charger
            </div>
        </div>

        <div style="background:var(--bg-card); border:1px solid rgba(56,189,248,0.35); border-radius:var(--radius-md); padding:16px;">
            <span style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Foto Water Meter Terkumpul</span>
            <div style="font-size:1.6rem; font-weight:800; color:#38bdf8; font-family:monospace; margin-top:4px;">
                {{ $totalPhotoWater }} <span style="font-size:0.9rem; font-weight:normal; color:var(--text-secondary);">/ {{ $totalTenants }}</span>
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px;">
                Water Meter m³
            </div>
        </div>

        <div style="background:var(--bg-card); border:1px solid rgba(16,185,129,0.35); border-radius:var(--radius-md); padding:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Backup Google Drive</span>
                <span style="font-size:0.65rem; background:rgba(16,185,129,0.15); color:#34d399; padding:2px 6px; border-radius:4px; font-weight:700;">Folder Siap</span>
            </div>
            <div style="font-size:1.05rem; font-weight:700; color:#34d399; margin-top:6px; display:flex; align-items:center; gap:5px;">
                ☁️ Per Unit &amp; PDF
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px;">
                <a href="https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link" target="_blank" style="color:#6ee7b7; text-decoration:underline;">
                    Buka Folder Drive &rarr;
                </a>
            </div>
        </div>

        <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:16px;">
            <span style="font-size:0.75rem; font-weight:700; color:var(--text-muted); text-transform:uppercase;">Struktur Arsip Bulanan</span>
            <div style="font-size:1.05rem; font-weight:700; color:var(--text-primary); margin-top:6px;">
                1 Folder per Bulan
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px;">
                Tersusun subfolder per unit &amp; PDF resmi
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar" style="margin-bottom:20px; background:var(--bg-card); padding:14px 18px; border-radius:var(--radius-md); border:1px solid var(--border-color); display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px;">
        <form method="GET" action="{{ route('billing.photos') }}" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px; flex:1;">
            <span style="font-size:0.82rem; font-weight:600; color:var(--text-muted); text-transform:uppercase;">Periode:</span>
            <select name="month" class="form-control" style="width:auto; padding:6px 12px; font-size:0.875rem;" onchange="this.form.submit()">
                @for($m = 1; $m <= 12; $m++)
                    @php $bNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember']; @endphp
                    <option value="{{ $m }}" {{ $m == $month ? 'selected' : '' }}>{{ $bNames[$m] }}</option>
                @endfor
            </select>
            <select name="year" class="form-control" style="width:auto; padding:6px 12px; font-size:0.875rem;" onchange="this.form.submit()">
                @for($y = now()->year - 2; $y <= now()->year + 1; $y++)
                    <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>

            <select name="lantai" class="form-control" style="width:auto; padding:6px 12px; font-size:0.875rem;" onchange="this.form.submit()">
                <option value="all">Semua Lantai</option>
                @foreach($allLantai as $l)
                    <option value="{{ $l }}" {{ $lantai == $l ? 'selected' : '' }}>Lantai {{ $l }}</option>
                @endforeach
            </select>

            <select name="photo_status" class="form-control" style="width:auto; padding:6px 12px; font-size:0.875rem;" onchange="this.form.submit()">
                <option value="all" {{ $filterPhoto == 'all' ? 'selected' : '' }}>Semua Tenant</option>
                <option value="has_photo" {{ $filterPhoto == 'has_photo' ? 'selected' : '' }}>Memiliki Foto</option>
                <option value="missing_photo" {{ $filterPhoto == 'missing_photo' ? 'selected' : '' }}>Belum Lengkap Foto</option>
            </select>

            <input type="text" name="search" class="form-control" placeholder="Cari nama tenant / unit..." value="{{ $search }}" style="min-width:180px; padding:6px 12px; font-size:0.875rem;">
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        </form>

        <a href="{{ route('billing.photos') }}" class="btn btn-sm">Reset</a>
    </div>

    <!-- Grid Kartu Foto per Tenant -->
    {{-- Navigasi Paginasi Halaman Atas (Maksimal 10 Data per Halaman) --}}
    <div class="kpr-pagination-top" id="billing-photos-pagination-top"></div>

    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:18px;">
        @forelse($galleryList as $item)
            @php
                $t = $item->tenant;
                $e = $item->energy;
                $ev = $item->ev;
                $w = $item->water;
            @endphp
            <div class="billing-photo-card" style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:16px; display:flex; flex-direction:column; justify-content:space-between; box-shadow:0 2px 8px rgba(0,0,0,0.05);">
                <div>
                    <!-- Header Kartu Unit -->
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px; border-bottom:1px solid var(--border-color); padding-bottom:8px;">
                        <div>
                            <h3 style="font-size:0.98rem; font-weight:800; margin:0; color:var(--text-primary);">
                                {{ $t->nama_tenant }}
                            </h3>
                            <span style="font-size:0.75rem; color:var(--accent); font-weight:600;">
                                📍 {{ $t->unit_label }}
                            </span>
                        </div>
                        <div style="display:flex; gap:5px;">
                            <a href="{{ route('billing.photos.unit-pdf', ['tenant' => $t->id, 'year' => $year, 'month' => $month]) }}" target="_blank" class="btn btn-sm" style="padding:3px 7px; font-size:0.72rem; color:#38bdf8; border-color:rgba(56,189,248,0.4);" title="Unduh Lembar Bukti Format PDF Resmi untuk Unit Ini">
                                📄 PDF
                            </a>
                            <a href="{{ route('billing.photos.print', ['year' => $year, 'month' => $month, 'tenant_id' => $t->id]) }}" target="_blank" class="btn btn-sm" style="padding:3px 7px; font-size:0.72rem;" title="Cetak / Pratinjau Lembar Bukti Unit Ini">
                                🖨️ Bukti Unit
                            </a>
                        </div>
                    </div>

                    <!-- Grid 2 atau 3 Foto Meteran -->
                    <div style="display:grid; grid-template-columns:{{ $t->has_ev_charger ? '1fr 1fr 1fr' : '1fr 1fr' }}; gap:10px; margin-bottom:12px;">
                        <!-- 1. Foto Listrik Reguler -->
                        <div style="background:var(--bg-main); border:1px solid rgba(234,179,8,0.25); border-radius:var(--radius-sm); padding:8px; text-align:center;">
                            <div style="font-size:0.72rem; font-weight:700; color:#facc15; margin-bottom:6px;">⚡ Listrik</div>
                            @if($e && $e->foto_url)
                                <a href="#" data-lightbox="{{ $e->foto_url }}" data-caption="Foto Listrik: {{ $t->nama_tenant }} (Stand Akhir: {{ $e->stand_akhir }} kWh)" style="display:block;">
                                    <img src="{{ $e->foto_url }}" alt="Foto Listrik" style="width:100%; height:90px; object-fit:cover; border-radius:4px; border:1px solid var(--border-color);">
                                </a>
                                <div style="font-size:0.7rem; font-family:monospace; margin-top:4px; font-weight:700; color:var(--text-primary);">
                                    {{ \App\Helpers\BillingHelper::formatMeter($e->stand_akhir) }} kWh
                                </div>
                                <div style="font-size:0.65rem; color:var(--text-muted);">
                                    Pakai: <strong style="color:#facc15;">{{ \App\Helpers\BillingHelper::formatMeter($e->pemakaian) }}</strong>
                                </div>
                                @if($e->is_special_case)
                                    <span style="font-size:0.62rem; background:rgba(239,68,68,0.2); color:#f87171; border-radius:3px; padding:1px 4px; display:inline-block; margin-top:2px;" title="{{ $e->keterangan }}">⚠️ Kendala</span>
                                @endif
                            @else
                                <div style="height:90px; display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:0.72rem; border:1px dashed var(--border-color); border-radius:4px;">
                                    Belum Ada Foto
                                </div>
                                @if($e)
                                    <div style="font-size:0.7rem; font-family:monospace; margin-top:4px; color:var(--text-secondary);">
                                        {{ \App\Helpers\BillingHelper::formatMeter($e->stand_akhir) }} kWh
                                    </div>
                                    <div style="font-size:0.65rem; color:var(--text-muted);">
                                        Pakai: <strong>{{ \App\Helpers\BillingHelper::formatMeter($e->pemakaian) }}</strong>
                                    </div>
                                @else
                                    <div style="font-size:0.7rem; color:var(--text-muted); margin-top:4px;">Belum Dicatat</div>
                                @endif
                            @endif
                        </div>

                        <!-- 2. Foto EV Charger jika ada -->
                        @if($t->has_ev_charger)
                            <div style="background:var(--bg-main); border:1px solid rgba(56,189,248,0.25); border-radius:var(--radius-sm); padding:8px; text-align:center;">
                                <div style="font-size:0.72rem; font-weight:700; color:#38bdf8; margin-bottom:6px;">🚗⚡ EV</div>
                                @if($ev && $ev->foto_url)
                                    <a href="#" data-lightbox="{{ $ev->foto_url }}" data-caption="Foto EV Charger: {{ $t->nama_tenant }} (Stand Akhir: {{ $ev->stand_akhir }} kWh)" style="display:block;">
                                        <img src="{{ $ev->foto_url }}" alt="Foto EV" style="width:100%; height:90px; object-fit:cover; border-radius:4px; border:1px solid var(--border-color);">
                                    </a>
                                    <div style="font-size:0.7rem; font-family:monospace; margin-top:4px; font-weight:700; color:var(--text-primary);">
                                        {{ \App\Helpers\BillingHelper::formatMeter($ev->stand_akhir) }} kWh
                                    </div>
                                    <div style="font-size:0.65rem; color:var(--text-muted);">
                                        Pakai: <strong style="color:#38bdf8;">{{ \App\Helpers\BillingHelper::formatMeter($ev->pemakaian) }}</strong>
                                    </div>
                                    @if($ev->is_special_case)
                                        <span style="font-size:0.62rem; background:rgba(239,68,68,0.2); color:#f87171; border-radius:3px; padding:1px 4px; display:inline-block; margin-top:2px;" title="{{ $ev->keterangan }}">⚠️ Kendala</span>
                                    @endif
                                @else
                                    <div style="height:90px; display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:0.72rem; border:1px dashed var(--border-color); border-radius:4px;">
                                        Belum Ada Foto
                                    </div>
                                    @if($ev)
                                        <div style="font-size:0.7rem; font-family:monospace; margin-top:4px; color:var(--text-secondary);">
                                            {{ \App\Helpers\BillingHelper::formatMeter($ev->stand_akhir) }} kWh
                                        </div>
                                        <div style="font-size:0.65rem; color:var(--text-muted);">
                                            Pakai: <strong>{{ \App\Helpers\BillingHelper::formatMeter($ev->pemakaian) }}</strong>
                                        </div>
                                    @else
                                        <div style="font-size:0.7rem; color:var(--text-muted); margin-top:4px;">Belum Dicatat</div>
                                    @endif
                                @endif
                            </div>
                        @endif

                        <!-- 3. Foto Water Meter -->
                        <div style="background:var(--bg-main); border:1px solid rgba(6,182,212,0.25); border-radius:var(--radius-sm); padding:8px; text-align:center;">
                            <div style="font-size:0.72rem; font-weight:700; color:#06b6d4; margin-bottom:6px;">💧 Air</div>
                            @if($w && $w->foto_url)
                                <a href="#" data-lightbox="{{ $w->foto_url }}" data-caption="Foto Water Meter: {{ $t->nama_tenant }} (Stand Akhir: {{ $w->stand_akhir }} m³)" style="display:block;">
                                    <img src="{{ $w->foto_url }}" alt="Foto Air" style="width:100%; height:90px; object-fit:cover; border-radius:4px; border:1px solid var(--border-color);">
                                </a>
                                <div style="font-size:0.7rem; font-family:monospace; margin-top:4px; font-weight:700; color:var(--text-primary);">
                                    {{ \App\Helpers\BillingHelper::formatMeter($w->stand_akhir) }} m³
                                </div>
                                <div style="font-size:0.65rem; color:var(--text-muted);">
                                    Pakai: <strong style="color:#06b6d4;">{{ \App\Helpers\BillingHelper::formatMeter($w->pemakaian) }}</strong>
                                </div>
                                @if($w->is_special_case)
                                    <span style="font-size:0.62rem; background:rgba(239,68,68,0.2); color:#f87171; border-radius:3px; padding:1px 4px; display:inline-block; margin-top:2px;" title="{{ $w->keterangan }}">⚠️ Kendala</span>
                                @endif
                            @else
                                <div style="height:90px; display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:0.72rem; border:1px dashed var(--border-color); border-radius:4px;">
                                    Belum Ada Foto
                                </div>
                                @if($w)
                                    <div style="font-size:0.7rem; font-family:monospace; margin-top:4px; color:var(--text-secondary);">
                                        {{ \App\Helpers\BillingHelper::formatMeter($w->stand_akhir) }} m³
                                    </div>
                                    <div style="font-size:0.65rem; color:var(--text-muted);">
                                        Pakai: <strong>{{ \App\Helpers\BillingHelper::formatMeter($w->pemakaian) }}</strong>
                                    </div>
                                @else
                                    <div style="font-size:0.7rem; color:var(--text-muted); margin-top:4px;">Belum Dicatat</div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Footer Metadata -->
                <div style="font-size:0.73rem; color:var(--text-muted); border-top:1px dashed var(--border-color); padding-top:8px; display:flex; justify-content:space-between; align-items:center;">
                    <span>Petugas: <strong style="color:var(--text-secondary);">{{ $e?->user?->name ?? $w?->user?->name ?? '—' }}</strong></span>
                    <span>{{ $e?->tanggal_catat?->format('d/m/Y') ?? $w?->tanggal_catat?->format('d/m/Y') ?? '—' }}</span>
                </div>
            </div>
        @empty
            <div style="grid-column:1 / -1; padding:40px; text-align:center; color:var(--text-muted); background:var(--bg-card); border-radius:var(--radius-md);">
                Tidak ada data bukti foto yang sesuai dengan filter pencarian.
            </div>
        @endforelse
    </div>

    {{-- Navigasi Paginasi Halaman Bawah --}}
    <div class="kpr-pagination-bottom" id="billing-photos-pagination-bottom"></div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: BACKUP FOTO METERAN KE GOOGLE DRIVE                                -->
<!-- ========================================================================= -->
<div id="gdriveBackupModal" class="gdrive-modal-backdrop" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.78); backdrop-filter:blur(5px); align-items:center; justify-content:center; padding:16px;">
    <div class="gdrive-modal-dialog" style="background:var(--bg-card, #1e293b); border:1px solid var(--border-color, #334155); border-radius:12px; width:100%; max-width:760px; max-height:92vh; overflow-y:auto; box-shadow:0 25px 50px -12px rgba(0,0,0,0.65); display:flex; flex-direction:column;">
        
        <!-- Modal Header -->
        <div style="display:flex; justify-content:space-between; align-items:center; padding:18px 24px; border-bottom:1px solid var(--border-color, #334155);">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="background:rgba(16,185,129,0.15); padding:10px; border-radius:10px; display:flex; align-items:center; justify-content:center;">
                    <svg width="26" height="26" viewBox="0 0 87.3 78" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8H0c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                        <path d="M43.65 25 29.9 1.2c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44A8.9 8.9 0 0 0 0 53h27.5z" fill="#00ac47"/>
                        <path d="M73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5H59.8l5.85 10.15 7.9 13.65z" fill="#ea4335"/>
                        <path d="M43.65 25 57.4 1.2C56.05.4 54.5 0 52.95 0H34.35c-1.55 0-3.1.4-4.45 1.2z" fill="#00832d"/>
                        <path d="M59.8 53H27.5L13.75 76.8c1.35.8 2.9 1.2 4.45 1.2h50.9c1.55 0 3.1-.4 4.45-1.2z" fill="#2684fc"/>
                        <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3L43.65 25 59.8 53h27.5c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
                    </svg>
                </div>
                <div>
                    <h3 style="margin:0; font-size:1.18rem; font-weight:800; color:var(--text-primary, #f8fafc);">
                        Backup Foto Meteran ke Google Drive
                    </h3>
                    <p style="margin:3px 0 0 0; font-size:0.78rem; color:var(--text-muted, #94a3b8);">
                        Sinkronisasi Otomatis Bukti Fisik Meteran Listrik &amp; Air Periode <strong>{{ $namaBulan }} {{ $year }}</strong>
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeGoogleDriveModal()" style="background:transparent; border:none; color:var(--text-muted, #94a3b8); font-size:1.5rem; cursor:pointer; line-height:1; padding:4px 8px;" title="Tutup Modal">&times;</button>
        </div>

        <!-- Modal Body -->
        <div style="padding:20px 24px; display:flex; flex-direction:column; gap:16px;">

            <!-- Target Folder Google Drive Banner -->
            <div style="background:rgba(16,185,129,0.08); border:1px solid rgba(16,185,129,0.3); border-radius:8px; padding:14px 18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <div style="font-size:0.72rem; font-weight:700; color:#34d399; text-transform:uppercase; letter-spacing:0.5px;">
                        Target Folder Google Drive
                    </div>
                    <div style="font-size:0.88rem; font-weight:700; color:var(--text-primary, #f8fafc); margin-top:2px;">
                        ID Folder: <code style="background:rgba(0,0,0,0.3); padding:3px 8px; border-radius:4px; color:#6ee7b7; font-family:monospace; font-size:0.85rem;">1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS</code>
                    </div>
                </div>
                <a href="https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link" target="_blank" class="btn btn-sm" style="background:#10b981; color:#ffffff; font-weight:700; border:none; display:inline-flex; align-items:center; gap:6px; text-decoration:none; padding:7px 14px;">
                    🔗 Buka Folder Google Drive &rarr;
                </a>
            </div>

            <!-- Status Koneksi Google Drive API -->
            <div id="gdriveStatusBox" style="border-radius:8px; padding:14px 16px; font-size:0.82rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; background:rgba(0,0,0,0.25); border:1px solid var(--border-color, #334155);">
                <div id="gdriveStatusText" style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:1.1rem;">⏳</span> Memeriksa status koneksi Google Drive...
                </div>
                <div id="gdriveStatusActions" style="display:flex; gap:8px;"></div>
            </div>

            <!-- Form Hubungkan Kredensial (Tampil jika belum terhubung atau saat ingin ganti) -->
            <div id="gdriveSetupCard" style="display:none; background:rgba(30, 41, 59, 0.7); border:1px solid #3b82f6; border-radius:8px; padding:16px;">
                <!-- Tab Pilihan Metode Koneksi -->
                <div style="display:flex; gap:8px; margin-bottom:14px; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:10px;">
                    <button type="button" id="tabBtnServiceAccount" onclick="switchGdriveSetupTab('sa')" class="btn btn-sm btn-primary" style="font-size:0.75rem; font-weight:700; padding:6px 14px;">
                        🤖 Google Service Account
                    </button>
                    <button type="button" id="tabBtnOAuth" onclick="switchGdriveSetupTab('oauth')" class="btn btn-sm btn-outline" style="font-size:0.75rem; font-weight:700; padding:6px 14px;">
                        👤 Akun Google Pribadi (OAuth 2.0)
                    </button>
                </div>

                <!-- Konten Tab 1: Service Account (Default) -->
                <div id="setupTabContentSA">
                    <div style="font-size:0.88rem; font-weight:700; color:#60a5fa; margin-bottom:6px; display:flex; align-items:center; gap:6px;">
                        <span>🔑</span> Kredensial Google Service Account (Disarankan untuk Drive Bersama / Shared Drive)
                    </div>
                    <p style="font-size:0.77rem; color:var(--text-secondary, #cbd5e1); margin:0 0 12px 0; line-height:1.5;">
                        Masukkan file kunci JSON dari Google Cloud Console. <em>Catatan: Jika folder target berada di Google Drive personal (@gmail.com), pastikan folder berada di Shared Drive (Drive Bersama) atau gunakan tab 'Akun Google Pribadi (OAuth)' di atas.</em>
                    </p>

                    <!-- Input File JSON atau Textarea -->
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <div>
                            <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted, #94a3b8); display:block; margin-bottom:4px;">
                                Pilihan 1: Unggah File Kunci JSON (.json)
                            </label>
                            <input type="file" id="gdriveFileJson" accept=".json" class="form-control" style="font-size:0.8rem; padding:6px 10px;">
                        </div>

                        <div style="text-align:center; font-size:0.72rem; color:var(--text-muted, #94a3b8); font-weight:600;">
                            — ATAU —
                        </div>

                        <div>
                            <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted, #94a3b8); display:block; margin-bottom:4px;">
                                Pilihan 2: Tempel Isi Teks JSON
                            </label>
                            <textarea id="gdriveTextJson" rows="3" placeholder='{"type": "service_account", "project_id": "...", "private_key": "...", "client_email": "..."}' style="width:100%; font-family:monospace; font-size:0.72rem; background:rgba(0,0,0,0.3); border:1px solid var(--border-color, #334155); color:var(--text-primary, #f8fafc); border-radius:6px; padding:8px; box-sizing:border-box;"></textarea>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                            <span style="font-size:0.72rem; color:#94a3b8;">
                                Pastikan folder target sudah di-<strong>Share</strong> ke email Service Account dengan peran <strong>Editor</strong>.
                            </span>
                            <button type="button" id="btnSaveGdriveCreds" onclick="saveGoogleDriveCredentials()" class="btn btn-sm btn-primary" style="font-weight:700; padding:6px 14px;">
                                💾 Simpan &amp; Hubungkan
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Konten Tab 2: OAuth 2.0 User (Untuk Akun Pribadi) -->
                <div id="setupTabContentOAuth" style="display:none;">
                    <div style="font-size:0.88rem; font-weight:700; color:#c084fc; margin-bottom:6px; display:flex; align-items:center; gap:6px;">
                        <span>👤</span> Hubungkan Akun Google Pribadi (Menggunakan Kuota 15 GB+ Akun Anda)
                    </div>
                    <p style="font-size:0.77rem; color:var(--text-secondary, #cbd5e1); margin:0 0 12px 0; line-height:1.5;">
                        Hubungkan akun Google Anda dengan sekali login agar proses backup otomatis berjalan menggunakan kuota penyimpanan akun Google pribadi Anda tanpa kendala kuota Service Account.
                    </p>

                    <form action="{{ route('billing.photos.gdrive-oauth-redirect') }}" method="GET" style="display:flex; flex-direction:column; gap:10px;">
                        <div>
                            <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted, #94a3b8); display:block; margin-bottom:4px;">
                                OAuth Client ID
                            </label>
                            <input type="text" name="client_id" id="oauthClientIdInput" class="form-control" placeholder="contoh: 123456789-abc.apps.googleusercontent.com" style="font-size:0.8rem; padding:6px 10px; width:100%; box-sizing:border-box;">
                        </div>

                        <div>
                            <label style="font-size:0.75rem; font-weight:700; color:var(--text-muted, #94a3b8); display:block; margin-bottom:4px;">
                                OAuth Client Secret
                            </label>
                            <input type="password" name="client_secret" id="oauthClientSecretInput" class="form-control" placeholder="GOCSPX-..." style="font-size:0.8rem; padding:6px 10px; width:100%; box-sizing:border-box;">
                        </div>

                        <div style="font-size:0.72rem; color:#94a3b8; background:rgba(0,0,0,0.25); border-radius:6px; padding:8px 10px;">
                            💡 <strong>Redirect URI di Google Console:</strong> <code>{{ route('billing.photos.gdrive-oauth-callback') }}</code>
                        </div>

                        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:4px;">
                            <button type="submit" class="btn btn-sm" style="background:linear-gradient(135deg, #a855f7, #7c3aed); color:#fff; font-weight:700; padding:8px 18px; border:none; border-radius:6px; cursor:pointer;">
                                🚀 Login &amp; Otorisasi Google Drive
                            </button>
                        </div>
                    </form>
                </div>

                <div id="gdriveSaveAlert" style="display:none; margin-top:10px; padding:10px; border-radius:6px; font-size:0.78rem;"></div>
            </div>

            <!-- KARTU UTAMA: Backup Otomatis ke Google Drive -->
            <div id="gdriveSyncCard" style="background:linear-gradient(180deg, rgba(30, 41, 59, 0.95), rgba(15, 23, 42, 0.98)); border:2px solid #38bdf8; border-radius:12px; padding:20px; box-shadow:0 4px 20px rgba(0,0,0,0.35);">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px;">
                    <div style="flex:1; min-width:260px;">
                        <div style="display:inline-flex; align-items:center; gap:6px; background:rgba(56,189,248,0.15); border:1px solid rgba(56,189,248,0.4); border-radius:20px; padding:3px 10px; font-size:0.72rem; font-weight:800; color:#38bdf8; text-transform:uppercase; letter-spacing:0.5px;">
                            <span>🚀</span> FITUR UTAMA &bull; BACKUP OTOMATIS
                        </div>
                        <h4 style="font-size:1.15rem; font-weight:800; color:var(--text-primary, #f8fafc); margin:8px 0 4px 0;">
                            Backup Otomatis Periode {{ $namaBulan }} {{ $year }}
                        </h4>
                        <p style="font-size:0.8rem; color:var(--text-secondary, #cbd5e1); margin:0; line-height:1.5;">
                            Server akan otomatis membuat folder <strong>Periode {{ $namaBulan }} {{ $year }}</strong> di Google Drive target, menyusun subfolder per unit, menghasilkan dokumen resmi <strong>Bukti Meteran PDF</strong>, dan mengunggah seluruh <strong>foto fisik kWh listrik &amp; air</strong> tanpa perlu unduh/unggah manual.
                        </p>
                    </div>

                    <div style="display:flex; flex-direction:column; align-items:flex-end; gap:6px;">
                        <button type="button" id="btnStartAutoSync" onclick="checkFolderAndStartBackup()" class="btn btn-primary" style="background:linear-gradient(135deg, #10b981, #059669); font-weight:800; padding:12px 24px; font-size:0.95rem; border:none; border-radius:8px; box-shadow:0 3px 15px rgba(16,185,129,0.45); cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:all 0.2s ease;">
                            <span id="btnSyncIcon">🚀</span>
                            <span id="btnSyncText">Mulai Backup Otomatis</span>
                        </button>
                        <div id="btnSyncSubtext" style="font-size:0.73rem; color:var(--text-muted, #94a3b8); font-weight:600;">
                            <span style="color:#10b981;">●</span> {{ $totalTenants }} Unit Tenant Siap Diproses
                        </div>
                    </div>
                </div>

                <!-- Alert Konfirmasi Anti-Duplikat (Jika Folder Bulan Ini Sudah Ada di Google Drive) -->
                <div id="gdriveConfirmOverwriteBox" style="display:none; margin-top:16px; background:rgba(234, 179, 8, 0.12); border:2px solid #eab308; border-radius:10px; padding:16px;">
                    <div style="display:flex; align-items:flex-start; gap:12px;">
                        <span style="font-size:1.8rem; line-height:1;">⚠️</span>
                        <div style="flex:1;">
                            <div style="font-size:0.98rem; font-weight:800; color:#facc15;">
                                Konfirmasi: Folder Periode Ini Sudah Pernah Dicadangkan!
                            </div>
                            <div style="font-size:0.82rem; color:var(--text-secondary, #e2e8f0); margin-top:5px; line-height:1.55;">
                                Folder <strong id="confirmFolderName" style="color:#ffffff;">Periode {{ $namaBulan }} {{ $year }}</strong> sudah ditemukan di Google Drive target.
                                <br>
                                <span style="font-size:0.75rem; color:#94a3b8;">📅 Terakhir dimodifikasi: <strong id="confirmFolderTime" style="color:#facc15;">-</strong></span>
                            </div>
                            <div style="font-size:0.78rem; color:#fef08a; background:rgba(0,0,0,0.3); border-radius:6px; padding:8px 12px; margin-top:10px; line-height:1.5;">
                                🛡️ <strong>Perlindungan Anti-Duplikat:</strong> Sistem akan <strong>memperbarui (update) berkas pada folder yang sama</strong> dan <strong>TIDAK akan membuat folder atau file ganda</strong> di Google Drive.
                            </div>
                            <div style="display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin-top:14px;">
                                <button type="button" onclick="executeDriveBackup(true)" class="btn btn-sm" style="background:linear-gradient(135deg, #eab308, #ca8a04); color:#000000; font-weight:800; border:none; padding:8px 16px; cursor:pointer; border-radius:6px; box-shadow:0 2px 10px rgba(234,179,8,0.4);">
                                    🔄 Ya, Perbarui &amp; Lanjutkan Backup
                                </button>
                                <button type="button" onclick="cancelBackupPrompt()" class="btn btn-sm btn-outline" style="padding:8px 14px; border-radius:6px;">
                                    ❌ Batalkan
                                </button>
                                <a id="confirmFolderLink" href="https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link" target="_blank" style="color:#38bdf8; font-size:0.78rem; font-weight:700; text-decoration:underline; margin-left:auto;">
                                    🔗 Buka Folder di Google Drive &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kartu Animasi Progress Backup Otomatis -->
                <div id="gdriveProgressContainer" style="display:none; margin-top:18px; background:rgba(15, 23, 42, 0.95); border:2px solid #38bdf8; border-radius:12px; padding:18px; box-shadow:0 0 25px rgba(56, 189, 248, 0.25); animation:kpr-pulse-glow 2.5s infinite;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span class="kpr-spinner" style="width:20px; height:20px; border-width:3px; border-color:rgba(56,189,248,0.25); border-top-color:#38bdf8;"></span>
                            <span id="gdriveProgressTitle" style="font-size:0.95rem; font-weight:800; color:#38bdf8;">
                                Menyiapkan folder periode di Google Drive...
                            </span>
                        </div>
                        <div style="text-align:right;">
                            <span id="gdriveProgressPercent" style="font-size:1.35rem; font-weight:900; color:#f8fafc; font-family:monospace; text-shadow:0 0 10px rgba(56,189,248,0.5);">
                                0%
                            </span>
                            <div id="gdriveProgressUnitsCount" style="font-size:0.72rem; color:#94a3b8; font-weight:600;">
                                (0 / {{ $totalTenants }} Unit)
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar Track Bergaris Bergerak (Striped Animated) -->
                    <div style="background:rgba(255,255,255,0.08); border-radius:12px; height:16px; overflow:hidden; position:relative; margin:10px 0; border:1px solid rgba(255,255,255,0.12);">
                        <div id="gdriveProgressBar" class="kpr-striped-bar" style="width:3%; height:100%; border-radius:12px; transition:width 0.4s ease;"></div>
                    </div>

                    <!-- Status Detail Ticker & Security Notice -->
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-top:8px;">
                        <div id="gdriveProgressDetail" style="font-size:0.78rem; color:#cbd5e1; font-family:monospace;">
                            <span style="color:#38bdf8;">⚡</span> Menghubungkan ke Google Drive target (1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS)...
                        </div>
                        <div style="font-size:0.72rem; color:#f59e0b; font-weight:600; display:flex; align-items:center; gap:4px;">
                            <span>🔒</span> Harap jangan menutup tab atau merefresh browser
                        </div>
                    </div>
                </div>

                <!-- Hasil Akhir Sukses / Error Box -->
                <div id="gdriveResultBox" style="display:none; margin-top:16px; padding:16px; border-radius:10px; font-size:0.85rem;"></div>
            </div>

            <!-- OPSI KEDUA: Unduh Paket Arsip ZIP Manual -->
            <div style="background:rgba(255,255,255,0.02); border:1px solid var(--border-color, #334155); border-radius:10px; padding:14px 18px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <div style="font-size:0.72rem; font-weight:700; color:var(--text-muted, #94a3b8); text-transform:uppercase; letter-spacing:0.5px;">
                            📦 OPSI ALTERNATIF: UNDUH ARSIP ZIP MANUAL
                        </div>
                        <div style="font-size:0.92rem; font-weight:700; color:var(--text-primary, #f8fafc); margin-top:2px;">
                            Unduh Arsip Folder Periode {{ $namaBulan }} {{ $year }} (.ZIP)
                        </div>
                        <div style="font-size:0.76rem; color:var(--text-secondary, #cbd5e1); margin-top:2px;">
                            Unduh 1 file ZIP lengkap dengan 261 subfolder unit &amp; lembar bukti PDF resmi untuk arsip lokal atau upload drag-and-drop manual.
                        </div>
                    </div>
                    <a href="{{ route('billing.photos.gdrive-zip', ['year' => $year, 'month' => $month, 'lantai' => $lantai]) }}" class="btn btn-sm btn-outline" style="border-color:rgba(16,185,129,0.5); color:#34d399; font-weight:700; text-decoration:none; padding:8px 16px; display:inline-flex; align-items:center; gap:6px;">
                        ⬇️ Unduh Paket ZIP (.zip)
                    </a>
                </div>
            </div>

            <!-- Petunjuk Langkah Pembuatan Service Account Google Cloud -->
            <details style="background:rgba(0,0,0,0.2); border:1px solid var(--border-color, #334155); border-radius:8px; padding:12px 16px; font-size:0.78rem;">
                <summary style="cursor:pointer; font-weight:700; color:var(--text-secondary, #cbd5e1);">
                    📘 Panduan 3 Menit: Cara Membuat Service Account Google Cloud
                </summary>
                <div style="margin-top:10px; color:var(--text-muted, #94a3b8); line-height:1.55;">
                    <ol style="margin:0; padding-left:18px; display:flex; flex-direction:column; gap:6px;">
                        <li>Buka <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" style="color:#60a5fa; text-decoration:underline;">Google Cloud Console &gt; Google Drive API</a> dan klik <strong>ENABLE (Aktifkan)</strong>.</li>
                        <li>Buka menu <a href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" style="color:#60a5fa; text-decoration:underline;">IAM &amp; Admin &gt; Service Accounts</a>, klik <strong>Create Service Account</strong>, beri nama misalnya <code>kpr-drive-backup</code>, lalu klik Done.</li>
                        <li>Klik akun yang baru dibuat, masuk ke tab <strong>KEYS (KUNCI)</strong> &gt; klik <strong>Add Key</strong> &gt; pilih <strong>Create New Key (JSON)</strong>. File kunci <code>.json</code> akan otomatis terunduh ke komputer Anda.</li>
                        <li>Buka link <a href="https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link" target="_blank" style="color:#34d399; text-decoration:underline;">Folder Google Drive Target</a> &gt; klik <strong>Bagikan / Share</strong> &gt; masukkan alamat email Service Account tersebut sebagai <strong>Editor</strong>.</li>
                        <li>Unggah file JSON tersebut pada form di atas &gt; Klik <strong>Simpan &amp; Hubungkan</strong> &gt; Selesai!</li>
                    </ol>
                </div>
            </details>

        </div>

        <!-- Modal Footer -->
        <div style="padding:14px 24px; border-top:1px solid var(--border-color, #334155); display:flex; justify-content:flex-end; gap:10px; background:rgba(0,0,0,0.15);">
            <button type="button" onclick="closeGoogleDriveModal()" class="btn btn-sm btn-outline">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
@keyframes kpr-stripe-anim {
    0% { background-position: 1.5rem 0; }
    100% { background-position: 0 0; }
}
@keyframes kpr-pulse-glow {
    0%, 100% {
        box-shadow: 0 0 16px rgba(56, 189, 248, 0.25), inset 0 0 8px rgba(56, 189, 248, 0.1);
        border-color: rgba(56, 189, 248, 0.5);
    }
    50% {
        box-shadow: 0 0 28px rgba(16, 185, 129, 0.45), inset 0 0 14px rgba(16, 185, 129, 0.2);
        border-color: rgba(16, 185, 129, 0.85);
    }
}
@keyframes kpr-spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
@keyframes kpr-btn-pulse {
    0%, 100% { transform: scale(1); filter: brightness(1); }
    50% { transform: scale(1.02); filter: brightness(1.15); box-shadow: 0 0 16px rgba(16, 185, 129, 0.6); }
}
.kpr-striped-bar {
    background-image: linear-gradient(
        45deg,
        rgba(255, 255, 255, 0.22) 25%,
        transparent 25%,
        transparent 50%,
        rgba(255, 255, 255, 0.22) 50%,
        rgba(255, 255, 255, 0.22) 75%,
        transparent 75%,
        transparent
    ), linear-gradient(90deg, #0284c7, #38bdf8, #10b981);
    background-size: 1.5rem 1.5rem, 100% 100%;
    animation: kpr-stripe-anim 0.75s linear infinite;
}
.kpr-spinner {
    display: inline-block;
    width: 14px;
    height: 14px;
    border: 2.5px solid rgba(255, 255, 255, 0.3);
    border-top-color: #ffffff;
    border-radius: 50%;
    animation: kpr-spin 0.8s linear infinite;
    vertical-align: middle;
}
</style>

<script>
    if (typeof window.initKprTablePagination === 'function') {
        window.initKprTablePagination({
            containerTopId: 'billing-photos-pagination-top',
            containerBottomId: 'billing-photos-pagination-bottom',
            cardSelector: '.billing-photo-card',
            defaultPerPage: 10,
            perPageOptions: [10, 20, 30, 'all'],
            itemName: 'unit tenant',
            storageKey: 'kpr_billing_photos_per_page'
        });
    }

    let isGdriveConfigured = false;
    let gdriveServiceEmail = null;
    let isBackupRunning = false;

    // Buka Modal & Cek Status Kredensial
    function openGoogleDriveModal() {
        const modal = document.getElementById('gdriveBackupModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            checkGoogleDriveStatus();
        }
    }

    // Cek jika URL membawa parameter ?open_gdrive=1 (misal setelah redirect OAuth)
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('open_gdrive') === '1') {
            openGoogleDriveModal();
        }
    });

    function switchGdriveSetupTab(tab) {
        const saContent = document.getElementById('setupTabContentSA');
        const oauthContent = document.getElementById('setupTabContentOAuth');
        const btnSa = document.getElementById('tabBtnServiceAccount');
        const btnOauth = document.getElementById('tabBtnOAuth');

        if (tab === 'oauth') {
            saContent.style.display = 'none';
            oauthContent.style.display = 'block';
            btnSa.className = 'btn btn-sm btn-outline';
            btnOauth.className = 'btn btn-sm btn-primary';
        } else {
            saContent.style.display = 'block';
            oauthContent.style.display = 'none';
            btnSa.className = 'btn btn-sm btn-primary';
            btnOauth.className = 'btn btn-sm btn-outline';
        }
    }

    function closeGoogleDriveModal() {
        if (isBackupRunning) {
            if (!confirm('Proses backup otomatis ke Google Drive sedang berjalan di background. Anda tetap ingin menutup jendela modal ini?')) {
                return;
            }
        }
        const modal = document.getElementById('gdriveBackupModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    // Tutup jika klik backdrop
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('gdriveBackupModal');
        if (modal && e.target === modal) {
            closeGoogleDriveModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeGoogleDriveModal();
        }
    });

    // Peringatan jika pengguna tidak sengaja menutup tab browser saat backup berlangsung
    window.addEventListener('beforeunload', function(e) {
        if (isBackupRunning) {
            const msg = 'Proses backup otomatis ke Google Drive sedang berjalan. Apakah Anda yakin ingin meninggalkan halaman ini?';
            e.preventDefault();
            e.returnValue = msg;
            return msg;
        }
    });

    // Cek Status Koneksi Google Drive
    function checkGoogleDriveStatus() {
        const statusBox = document.getElementById('gdriveStatusBox');
        const statusText = document.getElementById('gdriveStatusText');
        const statusActions = document.getElementById('gdriveStatusActions');
        const setupCard = document.getElementById('gdriveSetupCard');
        const btnStartSync = document.getElementById('btnStartAutoSync');

        fetch('{{ route("billing.photos.gdrive-status") }}')
            .then(res => res.json())
            .then(data => {
                isGdriveConfigured = !!data.is_configured;
                gdriveServiceEmail = data.service_account_email;

                if (data.oauth_client_id) {
                    const clientIdInp = document.getElementById('oauthClientIdInput');
                    if (clientIdInp) clientIdInp.value = data.oauth_client_id;
                }

                if (data.is_oauth_connected && data.oauth_user_email) {
                    // Terhubung via Akun Google Pribadi (OAuth 2.0)
                    statusBox.style.background = 'rgba(16, 185, 129, 0.12)';
                    statusBox.style.border = '1px solid #10b981';
                    statusText.innerHTML = '<span style="color:#34d399; font-weight:800; font-size:1.05rem;">✅ Terhubung:</span>' +
                        '<span style="color:#ffffff; font-weight:700; margin-left:4px;">' + (data.oauth_user_name || data.oauth_user_email) + '</span>' +
                        '<span style="color:#94a3b8; font-size:0.75rem; margin-left:4px;">(' + data.oauth_user_email + ')</span>' +
                        '<span style="background:rgba(16,185,129,0.25); color:#34d399; border:1px solid rgba(16,185,129,0.4); border-radius:12px; padding:2px 8px; font-size:0.68rem; font-weight:800; margin-left:8px;">KUOTA PRIBADI 15 GB+ AKTIF</span>';

                    statusActions.innerHTML = '<button type="button" onclick="toggleSetupCard(true); switchGdriveSetupTab(\'oauth\');" class="btn btn-sm btn-outline" style="font-size:0.75rem; padding:4px 10px;">Pengaturan</button>' +
                        '<button type="button" onclick="disconnectGoogleOAuth()" class="btn btn-sm" style="font-size:0.75rem; padding:4px 10px; color:#f87171; border:1px solid rgba(239,68,68,0.3); background:transparent;">Putuskan Akun</button>';

                    setupCard.style.display = 'none';
                    if (!isBackupRunning) {
                        btnStartSync.disabled = false;
                    }
                } else if (isGdriveConfigured && gdriveServiceEmail) {
                    // Terhubung via Service Account
                    statusBox.style.background = 'rgba(56, 189, 248, 0.1)';
                    statusBox.style.border = '1px solid rgba(56, 189, 248, 0.35)';
                    statusText.innerHTML = '<span style="color:#38bdf8; font-weight:700; font-size:1.05rem;">✅ Terhubung:</span>' +
                        '<span style="color:var(--text-primary); margin-left:4px;">Google Service Account (' + gdriveServiceEmail + ')</span>';

                    statusActions.innerHTML = '<button type="button" onclick="toggleSetupCard(true); switchGdriveSetupTab(\'sa\');" class="btn btn-sm btn-outline" style="font-size:0.75rem; padding:4px 10px;">Ganti Kredensial</button>' +
                        '<button type="button" onclick="deleteGoogleDriveCredentials()" class="btn btn-sm" style="font-size:0.75rem; padding:4px 10px; color:#f87171; border-color:rgba(239,68,68,0.3);">Hapus</button>';

                    setupCard.style.display = 'none';
                    if (!isBackupRunning) {
                        btnStartSync.disabled = false;
                    }
                } else {
                    // Belum Terhubung
                    statusBox.style.background = 'rgba(234, 179, 8, 0.1)';
                    statusBox.style.border = '1px solid rgba(234, 179, 8, 0.35)';
                    statusText.innerHTML = '<span style="color:#facc15; font-weight:700; font-size:1.05rem;">⚠️ Belum Terhubung:</span>' +
                        '<span style="color:var(--text-secondary); margin-left:4px;">Pilih Service Account atau Hubungkan Akun Google Anda.</span>';

                    statusActions.innerHTML = '<button type="button" onclick="toggleSetupCard(true)" class="btn btn-sm btn-primary" style="font-size:0.75rem; padding:4px 12px; font-weight:700;">Hubungkan Sekarang &rarr;</button>';

                    setupCard.style.display = 'block';
                    btnStartSync.disabled = true;
                }
            })
            .catch(err => {
                statusText.innerHTML = '<span style="color:#f87171;">Gagal memeriksa status Google Drive: ' + err.message + '</span>';
            });
    }

    function disconnectGoogleOAuth() {
        if (!confirm('Apakah Anda yakin ingin memutuskan koneksi Akun Google Pribadi?')) {
            return;
        }
        fetch('{{ route("billing.photos.gdrive-oauth-disconnect") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message || 'Koneksi akun Google diputuskan.');
            checkGoogleDriveStatus();
        });
    }

    function toggleSetupCard(show) {
        const setupCard = document.getElementById('gdriveSetupCard');
        if (setupCard) {
            setupCard.style.display = (show !== undefined ? show : (setupCard.style.display === 'none')) ? 'block' : 'none';
        }
    }

    // Simpan Kredensial JSON
    function saveGoogleDriveCredentials() {
        const btn = document.getElementById('btnSaveGdriveCreds');
        const fileInput = document.getElementById('gdriveFileJson');
        const textArea = document.getElementById('gdriveTextJson');
        const alertBox = document.getElementById('gdriveSaveAlert');

        btn.disabled = true;
        btn.innerHTML = '<span class="kpr-spinner"></span> Memvalidasi...';
        alertBox.style.display = 'none';

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');

        if (fileInput.files.length > 0) {
            formData.append('credentials_file', fileInput.files[0]);
        } else if (textArea.value.trim().length > 0) {
            formData.append('credentials_text', textArea.value.trim());
        } else {
            btn.disabled = false;
            btn.innerHTML = '💾 Simpan & Hubungkan';
            alertBox.style.display = 'block';
            alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
            alertBox.style.border = '1px solid #ef4444';
            alertBox.style.color = '#f87171';
            alertBox.innerHTML = 'Pilih file JSON atau tempel teks JSON terlebih dahulu.';
            return;
        }

        fetch('{{ route("billing.photos.gdrive-credentials") }}', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '💾 Simpan & Hubungkan';
            alertBox.style.display = 'block';

            if (data.success) {
                alertBox.style.background = 'rgba(16, 185, 129, 0.15)';
                alertBox.style.border = '1px solid #10b981';
                alertBox.style.color = '#34d399';
                let msg = '<strong>✅ Berhasil Terhubung!</strong> Email: <code>' + data.client_email + '</code>';
                if (!data.folder_accessible) {
                    msg += '<br><strong style="color:#facc15;">⚠️ Catatan Penting:</strong> Target folder Google Drive belum dibagikan ke email di atas. Harap buka Google Drive, klik <strong>Bagikan / Share</strong> pada folder target, lalu masukkan <code>' + data.client_email + '</code> sebagai <strong>Editor</strong>.';
                }
                alertBox.innerHTML = msg;
                fileInput.value = '';
                textArea.value = '';
                checkGoogleDriveStatus();
            } else {
                alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
                alertBox.style.border = '1px solid #ef4444';
                alertBox.style.color = '#f87171';
                alertBox.innerHTML = '<strong>❌ Gagal:</strong> ' + (data.message || 'Kredensial tidak valid.');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '💾 Simpan & Hubungkan';
            alertBox.style.display = 'block';
            alertBox.style.background = 'rgba(239, 68, 68, 0.15)';
            alertBox.style.border = '1px solid #ef4444';
            alertBox.style.color = '#f87171';
            alertBox.innerHTML = '<strong>❌ Error:</strong> ' + err.message;
        });
    }

    // Hapus Kredensial
    function deleteGoogleDriveCredentials() {
        if (!confirm('Apakah Anda yakin ingin menghapus kredensial Google Service Account yang tersimpan?')) {
            return;
        }
        fetch('{{ route("billing.photos.gdrive-credentials.delete") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message || 'Kredensial dihapus.');
            checkGoogleDriveStatus();
        });
    }

    // =========================================================================
    // PROSES BACKUP OTOMATIS BERTAHAP (CHUNKED / PROGRESSIVE BATCH ANTI TIMEOUT)
    // DENGAN ANIMASI PROGRESS DAN KONFIRMASI ANTI-DUPLIKASI FOLDER
    // =========================================================================
    let syncState = {
        year: '{{ $year }}',
        month: '{{ $month }}',
        lantai: '{{ $lantai }}',
        monthFolderId: null,
        monthFolderName: null,
        driveUrl: null,
        tenantIds: [],
        totalUnits: 0,
        processedUnits: 0,
        batchSize: 5
    };

    /**
     * Langkah 1: Cek apakah folder periode sudah pernah dibuat di Google Drive.
     * Jika sudah ada, tampilkan konfirmasi agar pengguna tahu dan tidak terjadi double backup.
     */
    function checkFolderAndStartBackup() {
        if (!isGdriveConfigured) {
            toggleSetupCard(true);
            alert('Harap hubungkan kredensial Google Service Account terlebih dahulu.');
            return;
        }

        if (isBackupRunning) {
            alert('Proses backup otomatis sedang berjalan. Harap tunggu hingga proses selesai.');
            return;
        }

        const btn = document.getElementById('btnStartAutoSync');
        const btnIcon = document.getElementById('btnSyncIcon');
        const btnText = document.getElementById('btnSyncText');
        const confirmBox = document.getElementById('gdriveConfirmOverwriteBox');
        const resultBox = document.getElementById('gdriveResultBox');

        resultBox.style.display = 'none';
        confirmBox.style.display = 'none';
        btn.disabled = true;
        btnIcon.innerHTML = '<span class="kpr-spinner"></span>';
        btnText.innerText = 'Memeriksa folder di Google Drive...';

        const url = '{{ route("billing.photos.gdrive-check-folder") }}?year=' + encodeURIComponent(syncState.year) + '&month=' + encodeURIComponent(syncState.month);

        fetch(url)
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btnIcon.innerHTML = '🚀';
                btnText.innerText = 'Mulai Backup Otomatis';

                if (data.exists) {
                    // Folder sudah ada di Google Drive! Munculkan dialog konfirmasi anti-duplikat
                    document.getElementById('confirmFolderName').innerText = data.folder_name || ('Periode ' + syncState.month + ' ' + syncState.year);
                    document.getElementById('confirmFolderTime').innerText = data.modified_time || data.created_time || 'Baru-baru ini';
                    if (data.drive_url) {
                        document.getElementById('confirmFolderLink').href = data.drive_url;
                    }
                    confirmBox.style.display = 'block';
                    confirmBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                } else {
                    // Folder belum ada, langsung eksekusi backup
                    executeDriveBackup(false);
                }
            })
            .catch(err => {
                btn.disabled = false;
                btnIcon.innerHTML = '🚀';
                btnText.innerText = 'Mulai Backup Otomatis';
                // Jika request pengecekan gagal, konfirmasi manual ke user
                if (confirm('Sistem belum dapat memastikan riwayat folder di Google Drive (' + err.message + '). Lanjutkan proses backup otomatis sekarang?')) {
                    executeDriveBackup(false);
                }
            });
    }

    function cancelBackupPrompt() {
        const confirmBox = document.getElementById('gdriveConfirmOverwriteBox');
        if (confirmBox) {
            confirmBox.style.display = 'none';
        }
        const btn = document.getElementById('btnStartAutoSync');
        const btnIcon = document.getElementById('btnSyncIcon');
        const btnText = document.getElementById('btnSyncText');
        if (btn) {
            btn.disabled = false;
            btnIcon.innerHTML = '🚀';
            btnText.innerText = 'Mulai Backup Otomatis';
        }
    }

    /**
     * Langkah 2: Eksekusi Backup Otomatis dengan Animasi Progress
     */
    function executeDriveBackup(isOverwrite) {
        cancelBackupPrompt();

        const btn = document.getElementById('btnStartAutoSync');
        const btnIcon = document.getElementById('btnSyncIcon');
        const btnText = document.getElementById('btnSyncText');
        const progressContainer = document.getElementById('gdriveProgressContainer');
        const progressBar = document.getElementById('gdriveProgressBar');
        const progressTitle = document.getElementById('gdriveProgressTitle');
        const progressPercent = document.getElementById('gdriveProgressPercent');
        const progressUnitsCount = document.getElementById('gdriveProgressUnitsCount');
        const progressDetail = document.getElementById('gdriveProgressDetail');
        const resultBox = document.getElementById('gdriveResultBox');

        const btnHeader = document.getElementById('btnHeaderGdrive');
        const headerText = document.getElementById('headerGdriveText');

        isBackupRunning = true;
        btn.disabled = true;
        btnIcon.innerHTML = '<span class="kpr-spinner"></span>';
        btnText.innerText = 'Sedang Mencadangkan...';

        if (btnHeader && headerText) {
            btnHeader.style.animation = 'kpr-btn-pulse 2s infinite';
            headerText.innerHTML = '<span class="kpr-spinner"></span> Backup Berjalan (3%)...';
        }

        resultBox.style.display = 'none';
        progressContainer.style.display = 'block';
        progressBar.style.width = '3%';
        progressPercent.innerText = '3%';
        progressUnitsCount.innerText = '(Menyiapkan folder...)';
        progressTitle.innerText = isOverwrite 
            ? 'Langkah 1/3: Menghubungkan ke folder periode yang sudah ada...'
            : 'Langkah 1/3: Membuat folder periode baru di Google Drive...';
        progressDetail.innerHTML = '<span style="color:#38bdf8;">⚡</span> Mengakses Google Drive target (1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS)...';

        // Step 1: Inisialisasi folder
        fetch('{{ route("billing.photos.gdrive-init") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                year: syncState.year,
                month: syncState.month,
                lantai: syncState.lantai
            })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Gagal inisialisasi folder Google Drive.');
            }

            syncState.monthFolderId = data.month_folder_id;
            syncState.monthFolderName = data.month_folder_name;
            syncState.driveUrl = data.drive_url;
            syncState.tenantIds = (data.tenant_ids || []).slice(); // kloning array
            syncState.totalUnits = data.total_units || syncState.tenantIds.length;
            syncState.processedUnits = 0;

            progressTitle.innerText = 'Langkah 2/3: Menyusun folder unit & mengunggah berkas PDF + Foto...';
            processNextBatch();
        })
        .catch(err => {
            handleSyncError(err.message);
        });
    }

    /**
     * Langkah 3: Proses Chunk / Batch per 5 unit bergantian agar anti-timeout
     */
    function processNextBatch() {
        const progressBar = document.getElementById('gdriveProgressBar');
        const progressPercent = document.getElementById('gdriveProgressPercent');
        const progressUnitsCount = document.getElementById('gdriveProgressUnitsCount');
        const progressDetail = document.getElementById('gdriveProgressDetail');
        const headerText = document.getElementById('headerGdriveText');

        if (syncState.tenantIds.length === 0) {
            // Selesai seluruh unit, lanjutkan ke Finalisasi (Manifest CSV)
            finishDriveSync();
            return;
        }

        // Ambil potongan batch berikutnya
        const currentChunk = syncState.tenantIds.splice(0, syncState.batchSize);

        progressDetail.innerHTML = '<span style="color:#38bdf8;">⚡</span> Sedang memproses unit ke-' + (syncState.processedUnits + 1) + ' s/d ' + (syncState.processedUnits + currentChunk.length) + ' dari ' + syncState.totalUnits + ' unit...';

        fetch('{{ route("billing.photos.gdrive-batch") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                year: syncState.year,
                month: syncState.month,
                month_folder_id: syncState.monthFolderId,
                tenant_ids: currentChunk
            })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Gagal memproses batch unit.');
            }

            syncState.processedUnits += currentChunk.length;
            const pct = Math.min(95, Math.round((syncState.processedUnits / syncState.totalUnits) * 92) + 3);
            progressBar.style.width = pct + '%';
            progressPercent.innerText = pct + '%';
            progressUnitsCount.innerText = '(' + syncState.processedUnits + ' / ' + syncState.totalUnits + ' Unit)';

            if (headerText) {
                headerText.innerHTML = '<span class="kpr-spinner"></span> Backup ' + pct + '% (' + syncState.processedUnits + '/' + syncState.totalUnits + ')';
            }

            const unitsDoneStr = (data.units && data.units.length > 0) ? data.units.join(', ') : '';
            progressDetail.innerHTML = '<span style="color:#10b981;">✓</span> Berhasil diproses: <strong>' + syncState.processedUnits + '/' + syncState.totalUnits + ' unit</strong> (' + unitsDoneStr + ')';

            // Lanjut ke batch berikutnya
            processNextBatch();
        })
        .catch(err => {
            handleSyncError(err.message);
        });
    }

    /**
     * Langkah 4: Finalisasi Selesai Backup (Upload Manifest CSV)
     */
    function finishDriveSync() {
        const progressBar = document.getElementById('gdriveProgressBar');
        const progressTitle = document.getElementById('gdriveProgressTitle');
        const progressPercent = document.getElementById('gdriveProgressPercent');
        const progressUnitsCount = document.getElementById('gdriveProgressUnitsCount');
        const progressDetail = document.getElementById('gdriveProgressDetail');
        const resultBox = document.getElementById('gdriveResultBox');
        const btn = document.getElementById('btnStartAutoSync');
        const btnIcon = document.getElementById('btnSyncIcon');
        const btnText = document.getElementById('btnSyncText');
        const btnHeader = document.getElementById('btnHeaderGdrive');
        const headerText = document.getElementById('headerGdriveText');

        progressTitle.innerText = 'Langkah 3/3: Mengunggah rekap manifest CSV & finalisasi...';
        progressDetail.innerHTML = '<span style="color:#38bdf8;">⚡</span> Menyelesaikan rekap manifest CSV dan struktur folder...';
        progressBar.style.width = '98%';
        progressPercent.innerText = '98%';

        fetch('{{ route("billing.photos.gdrive-finish") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                year: syncState.year,
                month: syncState.month,
                month_folder_id: syncState.monthFolderId,
                lantai: syncState.lantai
            })
        })
        .then(res => res.json())
        .then(data => {
            isBackupRunning = false;
            progressBar.style.width = '100%';
            progressPercent.innerText = '100%';
            progressUnitsCount.innerText = '(' + syncState.totalUnits + ' / ' + syncState.totalUnits + ' Unit Selesai)';
            progressTitle.innerText = '✅ Backup ke Google Drive Selesai 100%!';
            progressDetail.innerHTML = '<span style="color:#10b981; font-weight:700;">✓ Sukses:</span> Seluruh ' + syncState.totalUnits + ' unit telah tersusun rapi di Google Drive.';

            btn.disabled = false;
            btnIcon.innerHTML = '🔄';
            btnText.innerText = 'Mulai Backup Ulang';

            if (btnHeader && headerText) {
                btnHeader.style.animation = 'none';
                headerText.innerHTML = '✅ Backup Selesai (100%)';
            }

            resultBox.style.display = 'block';
            resultBox.style.background = 'rgba(16, 185, 129, 0.15)';
            resultBox.style.border = '2px solid #10b981';
            resultBox.style.color = '#34d399';
            resultBox.innerHTML = '<div style="font-size:1.05rem; font-weight:800; margin-bottom:6px;">🎉 Backup Otomatis Berhasil 100%!</div>' +
                'Folder <strong>' + syncState.monthFolderName + '</strong> telah berhasil diperbarui di Google Drive target dengan ' + syncState.totalUnits + ' subfolder unit, lengkap dengan lembar bukti PDF resmi & foto fisik meteran.<br>' +
                '<a href="' + (data.drive_url || syncState.driveUrl) + '" target="_blank" class="btn btn-sm" style="background:#10b981; color:#ffffff; font-weight:800; border:none; margin-top:12px; display:inline-flex; align-items:center; gap:6px; text-decoration:none; padding:8px 18px; border-radius:6px; box-shadow:0 3px 12px rgba(16,185,129,0.4);">' +
                '🔗 Buka Folder ' + syncState.monthFolderName + ' di Google Drive &rarr;</a>';
        })
        .catch(err => {
            handleSyncError(err.message);
        });
    }

    function handleSyncError(errMsg) {
        isBackupRunning = false;
        const btn = document.getElementById('btnStartAutoSync');
        const btnIcon = document.getElementById('btnSyncIcon');
        const btnText = document.getElementById('btnSyncText');
        const resultBox = document.getElementById('gdriveResultBox');
        const btnHeader = document.getElementById('btnHeaderGdrive');
        const headerText = document.getElementById('headerGdriveText');

        btn.disabled = false;
        btnIcon.innerHTML = '⚠️';
        btnText.innerText = 'Coba Lagi';

        if (btnHeader && headerText) {
            btnHeader.style.animation = 'none';
            headerText.innerHTML = '☁️ Backup to Google Drive';
        }

        const isQuotaError = errMsg.includes('storageQuotaExceeded') || 
                             errMsg.includes('Service Accounts do not have storage quota') || 
                             errMsg.includes('Quota Limit') || 
                             errMsg.includes('kuota') || 
                             errMsg.includes('403');

        resultBox.style.display = 'block';

        if (isQuotaError) {
            resultBox.style.background = 'rgba(239, 68, 68, 0.12)';
            resultBox.style.border = '2px solid #ef4444';
            resultBox.style.color = '#f87171';
            resultBox.innerHTML = `
                <div style="font-weight:800; font-size:1.05rem; color:#f87171; display:flex; align-items:center; gap:8px;">
                    <span>⚠️</span> Google Drive Membatasi Kuota Service Account (Status 403)
                </div>
                <div style="font-size:0.8rem; color:#e2e8f0; margin-top:8px; line-height:1.6;">
                    Folder per unit telah berhasil dibuat di Google Drive Anda. Namun Google memiliki kebijakan resmi bahwa <strong>akun robot (Service Account) memiliki kuota penyimpanan 0 MB pada folder Google Drive pribadi (@gmail.com)</strong>.
                </div>
                
                <div style="margin-top:14px; display:flex; flex-direction:column; gap:10px;">
                    <!-- OPSI 1: INSTAN & 100% SUKSES (DRAG & DROP) -->
                    <div style="background:rgba(16, 185, 129, 0.15); border:1.5px solid #10b981; border-radius:8px; padding:12px 14px;">
                        <div style="font-weight:800; color:#34d399; font-size:0.86rem; display:flex; align-items:center; gap:6px;">
                            <span>🌟</span> Opsi 1 (Paling Cepat &amp; 100% Langsung Berhasil):
                        </div>
                        <div style="font-size:0.77rem; color:#cbd5e1; margin-top:4px; line-height:1.5;">
                            Unduh arsip folder periode ini yang sudah tersusun rapi per subfolder unit lengkap dengan PDF resmi &amp; foto. Lalu <strong>ekstrak dan seret (drag-and-drop) foldernya langsung ke tab Google Drive</strong> yang sedang Anda buka.
                        </div>
                        <div style="margin-top:10px; display:flex; align-items:center; flex-wrap:wrap; gap:10px;">
                            <a href="{{ route('billing.photos.gdrive-zip', ['year' => $year, 'month' => $month, 'lantai' => $lantai]) }}" class="btn btn-sm" style="background:#10b981; color:#ffffff; font-weight:800; padding:8px 16px; border-radius:6px; text-decoration:none; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 10px rgba(16,185,129,0.35);">
                                📥 Unduh Folder Periode .ZIP
                            </a>
                            <a href="https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link" target="_blank" style="color:#38bdf8; font-size:0.76rem; font-weight:700; text-decoration:underline;">
                                🔗 Buka Tab Google Drive Target &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- OPSI 2: GOOGLE SHARED DRIVE (DRIVE BERSAMA) -->
                    <div style="background:rgba(56, 189, 248, 0.1); border:1px solid rgba(56, 189, 248, 0.4); border-radius:8px; padding:12px 14px;">
                        <div style="font-weight:800; color:#38bdf8; font-size:0.86rem; display:flex; align-items:center; gap:6px;">
                            <span>🏢</span> Opsi 2 (Untuk Google Workspace): Gunakan Drive Bersama (Shared Drive)
                        </div>
                        <div style="font-size:0.77rem; color:#cbd5e1; margin-top:4px; line-height:1.5;">
                            Jika Anda menggunakan Google Workspace: buat <strong>Drive Bersama (Shared Drive)</strong> di Google Drive, pindahkan folder target ke dalamnya, lalu tambahkan email <code>` + (gdriveServiceEmail || 'kprbeta-drive-backup@kprbeta.iam.gserviceaccount.com') + `</code> sebagai <strong>Pengelola Konten (Content Manager)</strong>. Backup otomatis Service Account akan langsung jalan tanpa batasan kuota.
                        </div>
                    </div>

                    <!-- OPSI 3: OAUTH 2.0 USER -->
                    <div style="background:rgba(168, 85, 247, 0.1); border:1px solid rgba(168, 85, 247, 0.4); border-radius:8px; padding:12px 14px;">
                        <div style="font-weight:800; color:#c084fc; font-size:0.86rem; display:flex; align-items:center; gap:6px;">
                            <span>👤</span> Opsi 3 (Untuk Personal @gmail.com): Hubungkan Akun Google Anda (OAuth)
                        </div>
                        <div style="font-size:0.77rem; color:#cbd5e1; margin-top:4px; line-height:1.5;">
                            Hubungkan akun Google Anda agar proses backup otomatis diizinkan menggunakan kuota penyimpanan 15 GB akun Google pribadi Anda.
                        </div>
                        <div style="margin-top:8px;">
                            <button type="button" onclick="toggleSetupCard(true); switchGdriveSetupTab('oauth');" class="btn btn-sm" style="background:#a855f7; color:#fff; font-weight:700; padding:6px 14px; border:none; border-radius:6px; cursor:pointer;">
                                ⚙️ Buka Pengaturan OAuth Google
                            </button>
                        </div>
                    </div>
                </div>
            `;
        } else {
            resultBox.style.background = 'rgba(239, 68, 68, 0.15)';
            resultBox.style.border = '2px solid #ef4444';
            resultBox.style.color = '#f87171';
            resultBox.innerHTML = '<strong>❌ Terjadi Kendala:</strong> ' + errMsg +
                '<br><span style="font-size:0.75rem; color:#fca5a5; margin-top:6px; display:inline-block;">Pastikan Service Account memiliki izin <strong>Editor</strong> pada folder Google Drive target, atau gunakan tombol <strong>Unduh Paket ZIP</strong> di bawah.</span>';
        }
    }
</script>
@endpush
