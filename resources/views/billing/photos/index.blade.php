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

            <!-- Form Hubungkan Kredensial Service Account (Tampil jika belum terhubung atau saat ingin ganti) -->
            <div id="gdriveSetupCard" style="display:none; background:rgba(30, 41, 59, 0.7); border:1px solid #3b82f6; border-radius:8px; padding:16px;">
                <div style="font-size:0.88rem; font-weight:700; color:#60a5fa; margin-bottom:8px; display:flex; align-items:center; gap:6px;">
                    <span>🔑</span> Hubungkan Kredensial Google Service Account
                </div>
                <p style="font-size:0.77rem; color:var(--text-secondary, #cbd5e1); margin:0 0 12px 0; line-height:1.5;">
                    Agar server dapat membuat folder dan mengunggah berkas secara otomatis ke Google Drive, masukkan file kunci JSON dari Google Cloud Console:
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

                <div id="gdriveSaveAlert" style="display:none; margin-top:10px; padding:10px; border-radius:6px; font-size:0.78rem;"></div>
            </div>

            <!-- Opsi 1 (Rekomendasi Utama - Bebas Pusing Tanpa Setup): Unduh Paket Siap Upload ke Google Drive -->
            <div style="background:rgba(16,185,129,0.06); border:2px solid #10b981; border-radius:10px; padding:18px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <div style="font-size:0.75rem; font-weight:800; color:#10b981; text-transform:uppercase; letter-spacing:0.5px;">
                            🟢 CARA PALING MUDAH (Langsung Berhasil 100% Tanpa Perlu Setup Apapun)
                        </div>
                        <div style="font-size:1.05rem; font-weight:800; color:var(--text-primary, #f8fafc); margin-top:2px;">
                            Unduh Arsip Folder Periode {{ $namaBulan }} {{ $year }}
                        </div>
                        <div style="font-size:0.78rem; color:var(--text-secondary, #cbd5e1); margin-top:4px; line-height:1.45;">
                            Sistem telah menyusun 1 folder bulan dengan <strong>261 subfolder unit</strong>, lengkap dengan <strong>lembar bukti PDF resmi</strong> dan <strong>foto fisik meteran</strong>.
                        </div>
                    </div>
                    <a href="{{ route('billing.photos.gdrive-zip', ['year' => $year, 'month' => $month, 'lantai' => $lantai]) }}" class="btn btn-primary" style="background:linear-gradient(135deg, #10b981, #059669); border:none; font-weight:800; padding:10px 20px; font-size:0.92rem; box-shadow:0 3px 12px rgba(16,185,129,0.4); text-decoration:none; display:inline-flex; align-items:center; gap:8px;">
                        ⬇️ Unduh Folder Periode (.zip)
                    </a>
                </div>

                <div style="margin-top:14px; padding-top:12px; border-top:1px dashed rgba(16,185,129,0.25); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; font-size:0.78rem;">
                    <div style="color:#94a3b8;">
                        💡 <strong>Langkah Simpel:</strong> Setelah unduh, ekstrak zip lalu <strong>Tarik (Drag-and-Drop)</strong> folder tersebut ke tab Google Drive di atas. Google Drive akan otomatis mengunggah seluruh unit beserta PDF-nya.
                    </div>
                    <a href="https://drive.google.com/drive/folders/1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS?usp=drive_link" target="_blank" style="color:#6ee7b7; font-weight:700; text-decoration:underline;">
                        Buka Tab Google Drive &rarr;
                    </a>
                </div>
            </div>

            <!-- Opsi 2: Upload Otomatis Langsung dari Server ke Google Drive API -->
            <div id="gdriveSyncCard" style="background:var(--bg-main, #0f172a); border:1px solid var(--border-color, #334155); border-radius:8px; padding:18px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <div style="font-size:0.75rem; font-weight:800; color:#38bdf8; text-transform:uppercase; letter-spacing:0.5px;">
                            ⚙️ CARA OTOMATIS DARI SERVER (Via Google Drive API)
                        </div>
                        <div style="font-size:0.95rem; font-weight:800; color:var(--text-primary, #f8fafc); margin-top:2px; display:flex; align-items:center; gap:7px;">
                            <span>🚀</span> Backup Otomatis dari Server
                        </div>
                        <div style="font-size:0.78rem; color:var(--text-muted, #94a3b8); margin-top:3px;">
                            Memerlukan kunci Service Account Google Cloud untuk otorisasi akses folder Google Drive target.
                        </div>
                    </div>
                    <button type="button" id="btnStartAutoSync" onclick="startAutomaticDriveSync()" class="btn btn-primary" style="background:linear-gradient(135deg, #2563eb, #1d4ed8); font-weight:700; padding:9px 18px; border:none; box-shadow:0 2px 10px rgba(37,99,235,0.35); cursor:pointer;">
                        Mulai Backup Otomatis &rarr;
                    </button>
                </div>

                <!-- Progress Bar & Log Section -->
                <div id="gdriveProgressContainer" style="display:none; margin-top:16px;">
                    <div style="display:flex; justify-content:space-between; font-size:0.78rem; font-weight:700; margin-bottom:6px;">
                        <span id="gdriveProgressTitle" style="color:#38bdf8;">Menyiapkan folder Google Drive...</span>
                        <span id="gdriveProgressPercent" style="color:#f8fafc; font-family:monospace;">0%</span>
                    </div>

                    <div style="background:rgba(255,255,255,0.1); border-radius:10px; height:12px; overflow:hidden; position:relative;">
                        <div id="gdriveProgressBar" style="width:0%; height:100%; background:linear-gradient(90deg, #38bdf8, #10b981); border-radius:10px; transition:width 0.3s ease;"></div>
                    </div>

                    <div id="gdriveProgressDetail" style="margin-top:8px; font-size:0.75rem; color:var(--text-muted, #94a3b8); font-family:monospace;">
                        Menunggu proses dimulai...
                    </div>
                </div>

                <!-- Hasil Akhir Sukses / Error Box -->
                <div id="gdriveResultBox" style="display:none; margin-top:14px; padding:14px; border-radius:8px; font-size:0.82rem;"></div>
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

    // Buka Modal & Cek Status Kredensial
    function openGoogleDriveModal() {
        const modal = document.getElementById('gdriveBackupModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            checkGoogleDriveStatus();
        }
    }

    function closeGoogleDriveModal() {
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

                if (isGdriveConfigured && gdriveServiceEmail) {
                    statusBox.style.background = 'rgba(16, 185, 129, 0.1)';
                    statusBox.style.border = '1px solid rgba(16, 185, 129, 0.35)';
                    statusText.innerHTML = '<span style="color:#34d399; font-weight:700; font-size:1.05rem;">✅ Terhubung:</span>' +
                        '<span style="color:var(--text-primary); margin-left:4px;">Google Service Account (' + gdriveServiceEmail + ')</span>';
                    
                    statusActions.innerHTML = '<button type="button" onclick="toggleSetupCard(true)" class="btn btn-sm btn-outline" style="font-size:0.75rem; padding:4px 10px;">Ganti Kredensial</button>' +
                        '<button type="button" onclick="deleteGoogleDriveCredentials()" class="btn btn-sm" style="font-size:0.75rem; padding:4px 10px; color:#f87171; border-color:rgba(239,68,68,0.3);">Hapus</button>';
                    
                    setupCard.style.display = 'none';
                    btnStartSync.disabled = false;
                } else {
                    statusBox.style.background = 'rgba(234, 179, 8, 0.1)';
                    statusBox.style.border = '1px solid rgba(234, 179, 8, 0.35)';
                    statusText.innerHTML = '<span style="color:#facc15; font-weight:700; font-size:1.05rem;">⚠️ Belum Terhubung:</span>' +
                        '<span style="color:var(--text-secondary); margin-left:4px;">Kredensial Service Account belum dikonfigurasi.</span>';
                    
                    statusActions.innerHTML = '<button type="button" onclick="toggleSetupCard(true)" class="btn btn-sm btn-primary" style="font-size:0.75rem; padding:4px 12px; font-weight:700;">Hubungkan Sekarang &rarr;</button>';
                    
                    setupCard.style.display = 'block';
                    btnStartSync.disabled = true;
                }
            })
            .catch(err => {
                statusText.innerHTML = '<span style="color:#f87171;">Gagal memeriksa status Google Drive: ' + err.message + '</span>';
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
        btn.innerHTML = '⏳ Memvalidasi...';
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

    function startAutomaticDriveSync() {
        if (!isGdriveConfigured) {
            toggleSetupCard(true);
            alert('Harap hubungkan kredensial Google Service Account terlebih dahulu.');
            return;
        }

        const btn = document.getElementById('btnStartAutoSync');
        const progressContainer = document.getElementById('gdriveProgressContainer');
        const progressBar = document.getElementById('gdriveProgressBar');
        const progressTitle = document.getElementById('gdriveProgressTitle');
        const progressPercent = document.getElementById('gdriveProgressPercent');
        const progressDetail = document.getElementById('gdriveProgressDetail');
        const resultBox = document.getElementById('gdriveResultBox');

        btn.disabled = true;
        btn.innerHTML = '⏳ Menjalankan Backup...';
        resultBox.style.display = 'none';
        progressContainer.style.display = 'block';
        progressBar.style.width = '3%';
        progressPercent.innerText = '3%';
        progressTitle.innerText = 'Langkah 1/3: Membuat folder periode di Google Drive...';
        progressDetail.innerText = 'Menghubungkan ke Google Drive target (1_T4ZVqeet6BXal7w_5dNBKfwwgPF6MeS)...';

        // Step 1: Inisialisasi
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
            syncState.tenantIds = data.tenant_ids || [];
            syncState.totalUnits = data.total_units || syncState.tenantIds.length;
            syncState.processedUnits = 0;

            progressTitle.innerText = 'Langkah 2/3: Menyusun folder & mengunggah dokumen per unit...';
            processNextBatch();
        })
        .catch(err => {
            handleSyncError(err.message);
        });
    }

    function processNextBatch() {
        const progressBar = document.getElementById('gdriveProgressBar');
        const progressPercent = document.getElementById('gdriveProgressPercent');
        const progressDetail = document.getElementById('gdriveProgressDetail');

        if (syncState.tenantIds.length === 0) {
            // Selesai seluruh unit, lanjutkan ke Finalisasi (Manifest CSV)
            finishDriveSync();
            return;
        }

        // Ambil potongan batch berikutnya
        const currentChunk = syncState.tenantIds.splice(0, syncState.batchSize);

        progressDetail.innerText = 'Memproses ' + (syncState.processedUnits + 1) + ' s/d ' + (syncState.processedUnits + currentChunk.length) + ' dari ' + syncState.totalUnits + ' unit...';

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

            const unitsDoneStr = (data.units && data.units.length > 0) ? data.units.join(', ') : '';
            progressDetail.innerText = 'Selesai: ' + syncState.processedUnits + '/' + syncState.totalUnits + ' unit (' + unitsDoneStr + ')';

            // Lanjut ke batch berikutnya
            processNextBatch();
        })
        .catch(err => {
            handleSyncError(err.message);
        });
    }

    function finishDriveSync() {
        const progressBar = document.getElementById('gdriveProgressBar');
        const progressTitle = document.getElementById('gdriveProgressTitle');
        const progressPercent = document.getElementById('gdriveProgressPercent');
        const progressDetail = document.getElementById('gdriveProgressDetail');
        const resultBox = document.getElementById('gdriveResultBox');
        const btn = document.getElementById('btnStartAutoSync');

        progressTitle.innerText = 'Langkah 3/3: Mengunggah rekap manifest CSV & finalisasi...';
        progressDetail.innerText = 'Menyelesaikan arsip folder Google Drive...';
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
            progressBar.style.width = '100%';
            progressPercent.innerText = '100%';
            progressTitle.innerText = '✅ Backup ke Google Drive Selesai!';
            progressDetail.innerText = 'Seluruh ' + syncState.totalUnits + ' unit telah tersusun rapi di Google Drive.';

            btn.disabled = false;
            btn.innerHTML = 'Mulai Backup Ulang &rarr;';

            resultBox.style.display = 'block';
            resultBox.style.background = 'rgba(16, 185, 129, 0.15)';
            resultBox.style.border = '1px solid #10b981';
            resultBox.style.color = '#34d399';
            resultBox.innerHTML = '<div style="font-size:1.02rem; font-weight:800; margin-bottom:6px;">🎉 Backup Otomatis Berhasil!</div>' +
                'Folder <strong>' + syncState.monthFolderName + '</strong> telah berhasil dibuat di Google Drive target dengan ' + syncState.totalUnits + ' subfolder unit berisi berkas PDF resmi & foto fisik.<br>' +
                '<a href="' + (data.drive_url || syncState.driveUrl) + '" target="_blank" class="btn btn-sm" style="background:#10b981; color:#ffffff; font-weight:700; border:none; margin-top:10px; display:inline-flex; align-items:center; gap:6px; text-decoration:none; padding:7px 14px;">' +
                '🔗 Buka Folder ' + syncState.monthFolderName + ' di Google Drive &rarr;</a>';
        })
        .catch(err => {
            handleSyncError(err.message);
        });
    }

    function handleSyncError(errMsg) {
        const btn = document.getElementById('btnStartAutoSync');
        const resultBox = document.getElementById('gdriveResultBox');

        btn.disabled = false;
        btn.innerHTML = 'Coba Lagi &rarr;';

        resultBox.style.display = 'block';
        resultBox.style.background = 'rgba(239, 68, 68, 0.15)';
        resultBox.style.border = '1px solid #ef4444';
        resultBox.style.color = '#f87171';
        resultBox.innerHTML = '<strong>❌ Terjadi Kendala:</strong> ' + errMsg +
            '<br><span style="font-size:0.75rem; color:#fca5a5; margin-top:6px; display:inline-block;">Pastikan Service Account memiliki izin <strong>Editor</strong> pada folder Google Drive target, atau gunakan tombol <strong>Unduh Paket ZIP</strong> di bawah.</span>';
    }
</script>
@endpush
