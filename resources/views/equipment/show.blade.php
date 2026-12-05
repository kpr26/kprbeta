@extends('layouts.panel')

@php
    $cMeta = $equipment->kategori_meta;
    $pmStatus = $equipment->pm_due_status;
    $filledSpecs = $equipment->filled_spesifikasi_teknis;

    $kondisiBadgeStyle = match ($equipment->kondisi) {
        'Baik'            => 'background:var(--success-bg); color:var(--success); border:1px solid var(--success-border);',
        'Perlu Perhatian' => 'background:var(--warning-bg); color:var(--warning); border:1px solid var(--warning-border);',
        'Rusak Ringan'    => 'background:rgba(249, 115, 22, 0.14); color:#fb923c; border:1px solid rgba(249, 115, 22, 0.35);',
        'Rusak Berat'     => 'background:var(--danger-bg); color:var(--danger); border:1px solid var(--danger-border);',
        default           => 'background:var(--bg-card-subtle); color:var(--text-secondary); border:1px solid var(--border);',
    };

    $statusBadgeStyle = match ($equipment->status_operasional) {
        'Beroperasi'      => 'background:var(--info-bg); color:var(--info); border:1px solid var(--info-border);',
        'Standby'         => 'background:var(--purple-bg); color:var(--purple); border:1px solid var(--purple-border);',
        'Dalam Perbaikan' => 'background:var(--warning-bg); color:var(--warning); border:1px solid var(--warning-border);',
        'Non-Aktif'       => 'background:var(--danger-bg); color:var(--danger); border:1px solid var(--danger-border);',
        default           => 'background:var(--bg-card-subtle); color:var(--text-secondary); border:1px solid var(--border);',
    };
@endphp

@section('title', 'Equipment Record — ' . $equipment->kode_equipment)
@section('page-title', 'Digital Equipment Record')
@section('page-subtitle', $equipment->kode_equipment . ' · ' . $equipment->nama_equipment . ' (' . $cMeta['label'] . ')')

@push('styles')
<style>
.eq-show-hero {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-left: 5px solid {{ $cMeta['color'] }};
    border-radius: var(--radius-md);
    padding: 20px;
    margin-bottom: 22px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
}
.eq-show-code {
    display: inline-block;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.85rem;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    background: var(--bg-card);
    color: var(--accent);
    border: 1px solid var(--border);
    margin-bottom: 6px;
}
.eq-record-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}
@media (max-width: 860px) {
    .eq-record-grid {
        grid-template-columns: 1fr;
    }
}
.eq-record-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 18px;
}
.eq-record-card h3 {
    font-size: 0.92rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--accent);
    margin: 0 0 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--border);
}
.eq-kv-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.86rem;
}
.eq-kv-table td {
    padding: 8px 6px;
    border-bottom: 1px solid var(--border);
    vertical-align: top;
}
.eq-kv-table tr:last-child td {
    border-bottom: none;
}
.eq-kv-table td:first-child {
    width: 44%;
    color: var(--text-muted);
    font-weight: 600;
}
.eq-kv-table td:last-child {
    color: var(--text-primary);
    font-weight: 600;
}
.eq-text-box {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 12px 14px;
    font-size: 0.86rem;
    color: var(--text-primary);
    line-height: 1.6;
    white-space: pre-line;
}
.eq-media-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 18px;
    margin-top: 12px;
}
.eq-media-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    overflow: hidden;
}
.eq-media-head {
    padding: 10px 14px;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-secondary);
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
}
.eq-media-img-wrap {
    aspect-ratio: 4 / 3;
    background: var(--bg-dark);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    cursor: zoom-in;
}
.eq-media-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
@media print {
    .sidebar, .mobile-topbar, .mobile-bottom-nav, .topbar, .btn-group, .non-printable {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
    }
    .panel {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
    body {
        background: #ffffff !important;
        color: #111111 !important;
    }
    .eq-record-card, .eq-show-hero, .eq-text-box, .eq-media-card {
        background: #ffffff !important;
        color: #111111 !important;
        border-color: #cbd5e1 !important;
        break-inside: avoid;
    }
}
</style>
@endpush

@section('panel')
<div class="panel" style="max-width:1160px; margin:0 auto;">
    <div class="panel-head non-printable">
        <div>
            <h2>Kartu Equipment Record Digital</h2>
            <p>Rekam jejak data spesifikasi teknis, lokasi, status operasional, dan pemeliharaan aset gedung.</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('equipment.category', $equipment->kategori) }}" class="btn btn-sm">
                &larr; Sub-Grup {{ $cMeta['label'] }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm">
                Cetak Kartu Record
            </button>
            @if($canInput)
                <a href="{{ route('equipment.create', ['kategori' => $equipment->kategori]) }}" class="btn btn-sm">
                    + Input Baru
                </a>
            @endif
            @if($canManage)
                <a href="{{ route('equipment.edit', $equipment) }}" class="btn btn-primary btn-sm">
                    Edit Equipment
                </a>
                <form method="POST" action="{{ route('equipment.destroy', $equipment) }}" class="inline" onsubmit="return confirm('Yakin ingin menghapus permanen equipment {{ $equipment->kode_equipment }} ({{ $equipment->nama_equipment }})?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Hero Card --}}
    <div class="eq-show-hero">
        <div>
            <span class="eq-show-code">{{ $equipment->kode_equipment }}</span>
            <h1 style="margin:0 0 6px; font-size:1.55rem; color:var(--text-primary); font-family:var(--font-serif);">
                {{ $equipment->nama_equipment }}
            </h1>
            <div style="font-size:0.86rem; color:var(--text-secondary);">
                Sub-Grup: <b style="color:{{ $cMeta['color'] }};">{{ $cMeta['label'] }}</b>
                @if($equipment->klasifikasi_label)
                    &middot; Klasifikasi: <b>{{ $equipment->klasifikasi_label }}</b>
                @endif
                @if($equipment->sub_sistem)
                    &middot; Sub-Sistem: <b>{{ $equipment->sub_sistem }}</b>
                @endif
                &middot; Jumlah: <b>{{ $equipment->jumlah_unit }} Unit</b>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <span class="badge" style="font-size:0.78rem; padding:5px 12px; {{ $kondisiBadgeStyle }}">
                    Kondisi: {{ $equipment->kondisi }}
                </span>
                <span class="badge" style="font-size:0.78rem; padding:5px 12px; {{ $statusBadgeStyle }}">
                    Status: {{ $equipment->status_operasional }}
                </span>
            </div>
            <div style="font-size:0.76rem; color:var(--text-muted); text-align:right;">
                Jadwal PM Berikutnya:
                <b style="color:var(--{{ $pmStatus['color'] }});">
                    {{ $equipment->tanggal_pm_berikutnya ? $equipment->tanggal_pm_berikutnya->translatedFormat('d F Y') : 'Belum Dijadwalkan' }}
                    @if($pmStatus['state'] !== 'ok' && $pmStatus['state'] !== 'none')
                        ({{ $pmStatus['label'] }})
                    @endif
                </b>
            </div>
        </div>
    </div>

    {{-- Grid Informasi Utama --}}
    <div class="eq-record-grid">
        {{-- 1. Lokasi & Penempatan --}}
        <div class="eq-record-card">
            <h3>1. Lokasi Penempatan &amp; Area Layanan</h3>
            <table class="eq-kv-table">
                <tr>
                    <td>Lokasi Utama</td>
                    <td>{{ $equipment->lokasi }}</td>
                </tr>
                <tr>
                    <td>Lantai / Level</td>
                    <td>{{ $equipment->lantai ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Ruangan / Zona / Shaft</td>
                    <td>{{ $equipment->ruangan ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Area Layanan (Coverage)</td>
                    <td>{{ $equipment->area_layanan ?: '—' }}</td>
                </tr>
            </table>
        </div>

        {{-- 2. Spesifikasi Nameplate & Kelistrikan --}}
        <div class="eq-record-card">
            <h3>2. Identitas Nameplate &amp; Daya</h3>
            <table class="eq-kv-table">
                <tr>
                    <td>Merk / Pabrikan</td>
                    <td>{{ $equipment->merk ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Model / Tipe</td>
                    <td>{{ $equipment->model_tipe ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Nomor Seri (S/N)</td>
                    <td style="font-family:monospace;">{{ $equipment->nomor_seri ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Kapasitas Utama</td>
                    <td>{{ $equipment->kapasitas ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Daya Listrik</td>
                    <td>{{ $equipment->daya_listrik ?: '—' }}</td>
                </tr>
                <tr>
                    <td>Tegangan / Fasa / Frek.</td>
                    <td>{{ $equipment->tegangan_frekuensi ?: '—' }}</td>
                </tr>
            </table>
        </div>

        {{-- 3. Spesifikasi Teknis Khusus Kategori --}}
        <div class="eq-record-card">
            <h3>3. Parameter Teknis Khusus ({{ $cMeta['label'] }})</h3>
            @if(count($filledSpecs) > 0)
                <table class="eq-kv-table">
                    @foreach($filledSpecs as $spec)
                        <tr>
                            <td>{{ $spec['label'] }}</td>
                            <td>{{ $spec['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            @else
                <p style="font-size:0.84rem; color:var(--text-muted); margin:0;">
                    Belum ada parameter teknis khusus {{ $cMeta['label'] }} yang diisikan.
                    @if($canManage)
                        Silakan klik <b>Edit Equipment</b> untuk melengkapi parameter rinci.
                    @endif
                </p>
            @endif
        </div>

        {{-- 4. Riwayat Instalasi, Vendor & Maintenance --}}
        <div class="eq-record-card">
            <h3>4. Pemeliharaan, Vendor &amp; Umur Aset</h3>
            <table class="eq-kv-table">
                <tr>
                    <td>Siklus PM</td>
                    <td>{{ $equipment->jadwal_pm ?: '—' }}</td>
                </tr>
                <tr>
                    <td>PM / Service Terakhir</td>
                    <td>{{ $equipment->tanggal_pm_terakhir ? $equipment->tanggal_pm_terakhir->translatedFormat('d F Y') : '—' }}</td>
                </tr>
                <tr>
                    <td>Jadwal PM Berikutnya</td>
                    <td style="color:var(--{{ $pmStatus['color'] }});">
                        {{ $equipment->tanggal_pm_berikutnya ? $equipment->tanggal_pm_berikutnya->translatedFormat('d F Y') : '—' }}
                    </td>
                </tr>
                <tr>
                    <td>Tahun Pembuatan / Instalasi</td>
                    <td>
                        {{ $equipment->tahun_pembuatan ?: '—' }}
                        @if($equipment->tanggal_instalasi)
                            (Pasang: {{ $equipment->tanggal_instalasi->translatedFormat('d M Y') }})
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>Umur Ekonomis / Garansi</td>
                    <td>
                        {{ $equipment->estimasi_umur_tahun ? $equipment->estimasi_umur_tahun . ' Tahun' : '—' }}
                        @if($equipment->masa_garansi_berakhir)
                            &middot; Garansi s/d {{ $equipment->masa_garansi_berakhir->translatedFormat('d M Y') }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td>Vendor / Kontak</td>
                    <td>
                        {{ $equipment->vendor_supplier ?: '—' }}
                        @if($equipment->kontak_vendor)
                            <div style="font-size:0.78rem; color:var(--text-secondary);">{{ $equipment->kontak_vendor }}</div>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>

    {{-- Deskripsi, Sparepart Kritis & Catatan Teknis --}}
    <div class="eq-record-grid" style="grid-template-columns:1fr;">
        <div class="eq-record-card">
            <h3>5. Fungsi Peralatan, Sparepart Kritis &amp; Catatan Teknis</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
                <div>
                    <div style="font-size:0.76rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:6px;">Deskripsi Fungsi</div>
                    <div class="eq-text-box">{{ $equipment->deskripsi_fungsi ?: 'Tidak ada deskripsi fungsi tambahan.' }}</div>
                </div>
                <div>
                    <div style="font-size:0.76rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:6px;">Daftar Sparepart Kritis</div>
                    <div class="eq-text-box">{{ $equipment->sparepart_kritis ?: 'Belum ada data sparepart kritis.' }}</div>
                </div>
                <div>
                    <div style="font-size:0.76rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:6px;">Catatan Teknis / Riwayat Perbaikan</div>
                    <div class="eq-text-box">{{ $equipment->catatan_teknis ?: 'Tidak ada catatan teknis tambahan.' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Foto Fisik Unit & Foto Nameplate --}}
    @if($equipment->foto_unit_url || $equipment->foto_nameplate_url)
        <div class="eq-record-card" style="margin-bottom:20px;">
            <h3>6. Dokumentasi Foto Digital Equipment</h3>
            <div class="eq-media-grid">
                @if($equipment->foto_unit_url)
                    <div class="eq-media-card">
                        <div class="eq-media-head">
                            <span>Foto Fisik Unit</span>
                            <span style="color:var(--text-muted);">Klik foto untuk memperbesar</span>
                        </div>
                        <div class="eq-media-img-wrap" data-lightbox="{{ $equipment->foto_unit_url }}" data-caption="{{ $equipment->kode_equipment }} — Foto Fisik {{ $equipment->nama_equipment }}">
                            <img src="{{ $equipment->foto_unit_url }}" alt="Foto Fisik {{ $equipment->nama_equipment }}">
                        </div>
                    </div>
                @endif

                @if($equipment->foto_nameplate_url)
                    <div class="eq-media-card">
                        <div class="eq-media-head">
                            <span>Foto Nameplate / Plat Mesin</span>
                            <span style="color:var(--text-muted);">Klik foto untuk memperbesar</span>
                        </div>
                        <div class="eq-media-img-wrap" data-lightbox="{{ $equipment->foto_nameplate_url }}" data-caption="{{ $equipment->kode_equipment }} — Foto Nameplate {{ $equipment->nama_equipment }}">
                            <img src="{{ $equipment->foto_nameplate_url }}" alt="Foto Nameplate {{ $equipment->nama_equipment }}">
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Jejak Audit Pencatatan --}}
    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; padding-top:12px; border-top:1px solid var(--border); font-size:0.78rem; color:var(--text-muted);">
        <div>
            Diinput awal oleh: <b style="color:var(--text-secondary);">{{ $equipment->user?->name ?? 'Sistem' }}</b>
            pada {{ $equipment->created_at?->translatedFormat('d F Y, H:i') }} WIB
        </div>
        <div>
            Pembaruan terakhir: <b style="color:var(--text-secondary);">{{ $equipment->updater?->name ?? $equipment->user?->name ?? 'Sistem' }}</b>
            pada {{ $equipment->updated_at?->translatedFormat('d F Y, H:i') }} WIB
        </div>
    </div>
</div>
@endsection
