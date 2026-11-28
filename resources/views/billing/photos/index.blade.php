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
            <button type="button" class="btn" onclick="openGoogleDriveModal()" style="background: linear-gradient(135deg, #10b981, #059669); color: #ffffff; font-weight: 700; border: none; box-shadow: 0 2px 10px rgba(16, 185, 129, 0.35); display: inline-flex; align-items: center; gap: 7px; cursor: pointer;">
                <svg width="16" height="16" viewBox="0 0 87.3 78" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8H0c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                    <path d="M43.65 25 29.9 1.2c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44A8.9 8.9 0 0 0 0 53h27.5z" fill="#00ac47"/>
                    <path d="M73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5H59.8l5.85 10.15 7.9 13.65z" fill="#ea4335"/>
                    <path d="M43.65 25 57.4 1.2C56.05.4 54.5 0 52.95 0H34.35c-1.55 0-3.1.4-4.45 1.2z" fill="#00832d"/>
                    <path d="M59.8 53H27.5L13.75 76.8c1.35.8 2.9 1.2 4.45 1.2h50.9c1.55 0 3.1-.4 4.45-1.2z" fill="#2684fc"/>
                    <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3L43.65 25 59.8 53h27.5c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
                </svg>
                ☁️ Backup to Google Drive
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
                                    {{ number_format($e->stand_akhir, 2, ',', '.') }} kWh
                                </div>
                                <div style="font-size:0.65rem; color:var(--text-muted);">
                                    Pakai: <strong style="color:#facc15;">{{ number_format($e->pemakaian, 2, ',', '.') }}</strong>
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
                                        {{ number_format($e->stand_akhir, 2, ',', '.') }} kWh
                                    </div>
                                    <div style="font-size:0.65rem; color:var(--text-muted);">
                                        Pakai: <strong>{{ number_format($e->pemakaian, 2, ',', '.') }}</strong>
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
                                        {{ number_format($ev->stand_akhir, 2, ',', '.') }} kWh
                                    </div>
                                    <div style="font-size:0.65rem; color:var(--text-muted);">
                                        Pakai: <strong style="color:#38bdf8;">{{ number_format($ev->pemakaian, 2, ',', '.') }}</strong>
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
                                            {{ number_format($ev->stand_akhir, 2, ',', '.') }} kWh
                                        </div>
                                        <div style="font-size:0.65rem; color:var(--text-muted);">
                                            Pakai: <strong>{{ number_format($ev->pemakaian, 2, ',', '.') }}</strong>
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
                                    {{ number_format($w->stand_akhir, 3, ',', '.') }} m³
                                </div>
                                <div style="font-size:0.65rem; color:var(--text-muted);">
                                    Pakai: <strong style="color:#06b6d4;">{{ number_format($w->pemakaian, 3, ',', '.') }}</strong>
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
                                        {{ number_format($w->stand_akhir, 3, ',', '.') }} m³
                                    </div>
                                    <div style="font-size:0.65rem; color:var(--text-muted);">
                                        Pakai: <strong>{{ number_format($w->pemakaian, 3, ',', '.') }}</strong>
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
<div id="gdriveBackupModal" class="gdrive-modal-backdrop" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.75); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px;">
    <div class="gdrive-modal-dialog" style="background:var(--bg-card, #1e293b); border:1px solid var(--border-color, #334155); border-radius:12px; width:100%; max-width:720px; max-height:90vh; overflow-y:auto; box-shadow:0 25px 50px -12px rgba(0,0,0,0.6); display:flex; flex-direction:column;">
        
        <!-- Modal Header -->
        <div style="display:flex; justify-content:space-between; align-items:center; padding:18px 24px; border-bottom:1px solid var(--border-color, #334155);">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="background:rgba(16,185,129,0.15); padding:8px; border-radius:8px; display:flex; align-items:center; justify-content:center;">
                    <svg width="24" height="24" viewBox="0 0 87.3 78" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8H0c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                        <path d="M43.65 25 29.9 1.2c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44A8.9 8.9 0 0 0 0 53h27.5z" fill="#00ac47"/>
                        <path d="M73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5H59.8l5.85 10.15 7.9 13.65z" fill="#ea4335"/>
                        <path d="M43.65 25 57.4 1.2C56.05.4 54.5 0 52.95 0H34.35c-1.55 0-3.1.4-4.45 1.2z" fill="#00832d"/>
                        <path d="M59.8 53H27.5L13.75 76.8c1.35.8 2.9 1.2 4.45 1.2h50.9c1.55 0 3.1-.4 4.45-1.2z" fill="#2684fc"/>
                        <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3L43.65 25 59.8 53h27.5c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
                    </svg>
                </div>
                <div>
                    <h3 style="margin:0; font-size:1.15rem; font-weight:800; color:var(--text-primary, #f8fafc);">
                        Backup Foto Meteran ke Google Drive
                    </h3>
                    <p style="margin:2px 0 0 0; font-size:0.78rem; color:var(--text-muted, #94a3b8);">
                        Arsip Bukti Fisik Meteran Listrik &amp; Air Periode <strong>{{ $namaBulan }} {{ $year }}</strong>
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeGoogleDriveModal()" style="background:transparent; border:none; color:var(--text-muted, #94a3b8); font-size:1.5rem; cursor:pointer; line-height:1; padding:4px 8px;" title="Tutup Modal">&times;</button>
        </div>

        <!-- Modal Body -->
        <div style="padding:20px 24px; display:flex; flex-direction:column; gap:16px;">

            <!-- Target Folder Google Drive Banner -->
            <div style="background:rgba(16,185,129,0.08); border:1px solid rgba(16,185,129,0.3); border-radius:8px; padding:14px 16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <div style="font-size:0.72rem; font-weight:700; color:#34d399; text-transform:uppercase; letter-spacing:0.5px;">
                        Target Folder Google Drive
                    </div>
                    <div style="font-size:0.88rem; font-weight:700; color:var(--text-primary, #f8fafc); margin-top:2px; word-break:break-all;">
                        ID: <code style="background:rgba(0,0,0,0.3); padding:2px 6px; border-radius:4px; color:#6ee7b7; font-family:monospace;">1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS</code>
                    </div>
                </div>
                <a href="https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link" target="_blank" class="btn btn-sm" style="background:#10b981; color:#ffffff; font-weight:700; border:none; display:inline-flex; align-items:center; gap:5px; text-decoration:none;">
                    🔗 Buka Folder Google Drive &rarr;
                </a>
            </div>

            <!-- Format & Susunan File Info Box -->
            <div style="background:var(--bg-main, #0f172a); border:1px solid var(--border-color, #334155); border-radius:8px; padding:16px;">
                <div style="font-size:0.8rem; font-weight:700; color:#38bdf8; margin-bottom:6px; display:flex; align-items:center; gap:6px;">
                    <span>📂</span> Format Arsip Tersusun per Unit dalam 1 Folder Bulan
                </div>
                <p style="font-size:0.78rem; color:var(--text-secondary, #cbd5e1); margin:0 0 10px 0; line-height:1.45;">
                    Semua berkas dibackup dalam <strong>1 folder periode</strong> (<code>Periode_{{ $namaBulan }}_{{ $year }}</code>). Di dalamnya setiap unit memiliki folder tersendiri yang berisi <strong>lembar bukti berformat PDF resmi</strong> (foto fisik, angka stand, pemakaian, tanda tangan) serta <strong>file foto fisik asli</strong> meteran listrik dan air.
                </p>

                <!-- Folder Tree Simulation -->
                <div style="background:rgba(0,0,0,0.4); border:1px solid rgba(255,255,255,0.08); border-radius:6px; padding:12px 14px; font-family:monospace; font-size:0.75rem; color:#94a3b8; line-height:1.6;">
                    <div style="color:#facc15; font-weight:700;">📁 Periode_{{ $namaBulan }}_{{ $year }}/</div>
                    <div style="padding-left:16px;">
                        <span style="color:#60a5fa;">├── 📂 Unit_12_A1/</span><br>
                        <span style="padding-left:16px; color:#f87171;">│   ├── 📄 Bukti_Meteran_Unit_12_A1_{{ $namaBulan }}_{{ $year }}.pdf</span> <span style="color:#64748b;">(Format Lembar Bukti PDF)</span><br>
                        <span style="padding-left:16px; color:#34d399;">│   ├── 🖼️ Foto_Listrik_Unit_12_A1.jpg</span><br>
                        <span style="padding-left:16px; color:#38bdf8;">│   └── 🖼️ Foto_Water_Meter_Unit_12_A1.jpg</span><br>
                        <span style="color:#60a5fa;">├── 📂 Unit_15_A1/</span><br>
                        <span style="padding-left:16px; color:#f87171;">│   ├── 📄 Bukti_Meteran_Unit_15_A1_{{ $namaBulan }}_{{ $year }}.pdf</span><br>
                        <span style="padding-left:16px; color:#34d399;">│   └── ...</span><br>
                        <span style="color:#cbd5e1;">└── 📄 MANIFEST_REKAP_{{ $namaBulan }}_{{ $year }}.csv</span>
                    </div>
                </div>
            </div>

            <!-- Pilihan Aksi Backup -->
            <div style="display:grid; grid-template-columns:1fr; gap:12px;">
                <!-- Opsi 1: Download Paket Siap Upload ke Google Drive -->
                <div style="border:1px solid rgba(16,185,129,0.3); background:rgba(16,185,129,0.04); border-radius:8px; padding:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <div style="font-size:0.92rem; font-weight:700; color:var(--text-primary, #f8fafc);">
                            📦 Unduh Paket ZIP Arsip Google Drive
                        </div>
                        <div style="font-size:0.75rem; color:var(--text-muted, #94a3b8); margin-top:2px;">
                            Unduh 1 file ZIP yang siap diekstrak atau diunggah langsung ke link Google Drive di atas.
                        </div>
                    </div>
                    <a href="{{ route('billing.photos.gdrive-zip', ['year' => $year, 'month' => $month, 'lantai' => $lantai]) }}" class="btn btn-primary" style="background:linear-gradient(135deg, #10b981, #059669); border:none; font-weight:700; padding:8px 16px; text-decoration:none;">
                        ⬇️ Unduh ZIP Google Drive (.zip)
                    </a>
                </div>

                <!-- Opsi 2: Upload Otomatis via Google Drive API -->
                <div style="border:1px solid var(--border-color, #334155); background:var(--bg-card); border-radius:8px; padding:16px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div>
                            <div style="font-size:0.92rem; font-weight:700; color:var(--text-primary, #f8fafc); display:flex; align-items:center; gap:6px;">
                                <span>🚀</span> Sinkronisasi Otomatis Google Drive API
                            </div>
                            <div style="font-size:0.75rem; color:var(--text-muted, #94a3b8); margin-top:2px;">
                                Server akan membuat folder periode dan mengunggah seluruh PDF &amp; foto per unit langsung ke Google Drive.
                            </div>
                        </div>
                        <button type="button" id="btnSyncGdrive" onclick="syncToGoogleDrive()" class="btn btn-sm" style="background:#2563eb; color:#ffffff; font-weight:700; border:none; padding:8px 16px; cursor:pointer;">
                            Mulai Upload Otomatis &rarr;
                        </button>
                    </div>

                    <!-- Progress & Status Box -->
                    <div id="gdriveSyncStatus" style="display:none; margin-top:12px; padding:12px; border-radius:6px; font-size:0.8rem;"></div>
                </div>
            </div>

            <!-- Petunjuk Pengaturan Google Service Account (Accordion) -->
            <details style="background:rgba(255,255,255,0.03); border:1px solid var(--border-color, #334155); border-radius:6px; padding:10px 14px; font-size:0.78rem;">
                <summary style="cursor:pointer; font-weight:700; color:var(--text-secondary, #cbd5e1);">
                    ⚙️ Informasi &amp; Panduan Service Account Google Drive
                </summary>
                <div style="margin-top:10px; color:var(--text-muted, #94a3b8); line-height:1.5;">
                    <p style="margin:0 0 8px 0;">
                        Untuk menggunakan <strong>Upload Otomatis dari Server</strong>:
                    </p>
                    <ol style="margin:0; padding-left:18px; display:flex; flex-direction:column; gap:4px;">
                        <li>Buka <strong>Google Cloud Console</strong> &gt; aktifkan <strong>Google Drive API</strong> &gt; buat <strong>Service Account</strong>.</li>
                        <li>Bagikan (Share) folder Google Drive target (<code>1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS</code>) ke email Service Account tersebut dengan peran <strong>Editor</strong>.</li>
                        <li>Simpan file kunci JSON Service Account di server pada folder <code>storage/app/google-service-account.json</code> atau set di <code>.env</code> variabel <code>GOOGLE_SERVICE_ACCOUNT_JSON</code>.</li>
                        <li><em>Catatan:</em> Bila belum mengatur Service Account, Anda dapat menggunakan tombol <strong>Unduh Paket ZIP Google Drive</strong> di atas dan langsung mengunggahnya ke Google Drive dengan mudah.</li>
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

    // Modal Google Drive
    function openGoogleDriveModal() {
        const modal = document.getElementById('gdriveBackupModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    function closeGoogleDriveModal() {
        const modal = document.getElementById('gdriveBackupModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    // Close modal on click outside dialog
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('gdriveBackupModal');
        if (modal && e.target === modal) {
            closeGoogleDriveModal();
        }
    });

    // Close on ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeGoogleDriveModal();
        }
    });

    // Trigger Sinkronisasi Google Drive via AJAX
    function syncToGoogleDrive() {
        const btn = document.getElementById('btnSyncGdrive');
        const statusBox = document.getElementById('gdriveSyncStatus');
        if (!btn || !statusBox) return;

        btn.disabled = true;
        btn.innerHTML = '⏳ Menghubungkan ke Google Drive...';
        statusBox.style.display = 'block';
        statusBox.style.background = 'rgba(56, 189, 248, 0.1)';
        statusBox.style.border = '1px solid rgba(56, 189, 248, 0.3)';
        statusBox.style.color = '#38bdf8';
        statusBox.innerHTML = 'Sedang menyiapkan dokumen PDF dan foto per unit untuk diunggah ke Google Drive... Mohon tunggu.';

        const payload = {
            _token: '{{ csrf_token() }}',
            year: '{{ $year }}',
            month: '{{ $month }}',
            lantai: '{{ $lantai }}'
        };

        fetch('{{ route("billing.photos.gdrive-sync") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = 'Mulai Upload Otomatis &rarr;';
            if (data.success) {
                statusBox.style.background = 'rgba(16, 185, 129, 0.15)';
                statusBox.style.border = '1px solid #10b981';
                statusBox.style.color = '#34d399';
                statusBox.innerHTML = '<strong>✅ Berhasil!</strong> ' + (data.message || 'File berhasil diunggah.') +
                    (data.drive_url ? '<br><a href="' + data.drive_url + '" target="_blank" style="color:#6ee7b7; font-weight:700; text-decoration:underline; display:inline-block; margin-top:6px;">🔗 Lihat Folder di Google Drive &rarr;</a>' : '');
            } else {
                statusBox.style.background = 'rgba(239, 68, 68, 0.15)';
                statusBox.style.border = '1px solid #ef4444';
                statusBox.style.color = '#f87171';
                statusBox.innerHTML = '<strong>⚠️ Perhatian:</strong> ' + (data.message || 'Gagal terhubung ke Google Drive.') +
                    '<br><span style="font-size:0.75rem; color:#fca5a5;">Solusi: Anda dapat menggunakan tombol <strong>Unduh ZIP Google Drive</strong> di atas untuk mengunggah berkas secara langsung.</span>';
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Mulai Upload Otomatis &rarr;';
            statusBox.style.background = 'rgba(239, 68, 68, 0.15)';
            statusBox.style.border = '1px solid #ef4444';
            statusBox.style.color = '#f87171';
            statusBox.innerHTML = '<strong>❌ Error:</strong> ' + err.message +
                '<br><span style="font-size:0.75rem; color:#fca5a5;">Gunakan tombol <strong>Unduh ZIP Google Drive</strong> di atas untuk cadangan langsung.</span>';
        });
    }
</script>
@endpush
