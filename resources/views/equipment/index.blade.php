@extends('layouts.panel')

@php
    $pageHeading = $activeCategoryMeta
        ? 'Master Equipment Data — ' . $activeCategoryMeta['label']
        : 'Master Equipment Data (Semua Kategori)';
    $pageSub = $activeCategoryMeta
        ? $activeCategoryMeta['short_desc']
        : 'Inventaris & Equipment Record Digital Terperinci untuk Seluruh Peralatan Gedung (' . count($categories) . ' Sub-Grup)';

    $kondisiBadgeStyle = function (string $kondisi): string {
        return match ($kondisi) {
            'Baik'            => 'background:var(--success-bg); color:var(--success); border:1px solid var(--success-border);',
            'Perlu Perhatian' => 'background:var(--warning-bg); color:var(--warning); border:1px solid var(--warning-border);',
            'Rusak Ringan'    => 'background:rgba(249, 115, 22, 0.14); color:#fb923c; border:1px solid rgba(249, 115, 22, 0.35);',
            'Rusak Berat'     => 'background:var(--danger-bg); color:var(--danger); border:1px solid var(--danger-border);',
            default           => 'background:var(--bg-card-subtle); color:var(--text-secondary); border:1px solid var(--border);',
        };
    };

    $statusOpBadgeStyle = function (string $status): string {
        return match ($status) {
            'Beroperasi'      => 'background:var(--info-bg); color:var(--info); border:1px solid var(--info-border);',
            'Standby'         => 'background:var(--purple-bg); color:var(--purple); border:1px solid var(--purple-border);',
            'Dalam Perbaikan' => 'background:var(--warning-bg); color:var(--warning); border:1px solid var(--warning-border);',
            'Non-Aktif'       => 'background:var(--danger-bg); color:var(--danger); border:1px solid var(--danger-border);',
            default           => 'background:var(--bg-card-subtle); color:var(--text-secondary); border:1px solid var(--border);',
        };
    };

    $exportParams = array_filter([
        'kategori'           => $selectedCategory ?: null,
        'search'             => $filters['search'] ?? null,
        'kondisi'            => ($filters['kondisi'] ?? 'all') !== 'all' ? $filters['kondisi'] : null,
        'status_operasional' => ($filters['status_operasional'] ?? 'all') !== 'all' ? $filters['status_operasional'] : null,
        'lokasi'             => $filters['lokasi'] ?? null,
    ]);
@endphp

@section('title', $pageHeading)
@section('page-title', $pageHeading)
@section('page-subtitle', $pageSub)

@push('styles')
<style>
.eq-role-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px 16px;
    border-radius: var(--radius-md);
    margin-bottom: 18px;
    font-size: 0.83rem;
    border: 1px solid var(--border);
    background: var(--bg-card-subtle);
    color: var(--text-secondary);
}
.eq-role-banner--manage {
    border-left: 4px solid var(--accent);
}
.eq-role-banner--teknisi {
    border-left: 4px solid var(--info);
}

.eq-cat-strip {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
    gap: 10px;
    margin-bottom: 20px;
}
.eq-cat-card {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 12px 14px;
    border-radius: var(--radius-md);
    border: 1px solid var(--border);
    background: var(--bg-card);
    text-decoration: none;
    transition: all var(--transition);
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
}
.eq-cat-card:hover {
    transform: translateY(-2px);
    border-color: var(--border-focus);
    background: var(--bg-card-hover);
}
.eq-cat-card.is-active {
    border-color: var(--accent);
    box-shadow: var(--shadow-accent);
    background: var(--bg-card-hover);
}
.eq-cat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.eq-cat-dot-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    font-size: 0.86rem;
    color: var(--text-primary);
}
.eq-cat-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    flex-shrink: 0;
}
.eq-cat-count {
    font-size: 0.78rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 99px;
    background: var(--bg-card-subtle);
    color: var(--text-primary);
    border: 1px solid var(--border);
}
.eq-cat-meta {
    font-size: 0.72rem;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}

.eq-filter-box {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 16px;
    margin-bottom: 18px;
}
.eq-filter-grid {
    display: grid;
    grid-template-columns: 2fr repeat(auto-fit, minmax(150px, 1fr)) auto;
    gap: 12px;
    align-items: end;
}
@media (max-width: 960px) {
    .eq-filter-grid {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 560px) {
    .eq-filter-grid {
        grid-template-columns: 1fr;
    }
    .eq-cat-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
.eq-filter-grid label {
    display: block;
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-secondary);
    margin-bottom: 5px;
}
.eq-code-pill {
    display: inline-block;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.76rem;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    background: var(--bg-card-subtle);
    color: var(--accent);
    border: 1px solid var(--border);
}
.eq-thumb-pair {
    display: inline-flex;
    gap: 4px;
    align-items: center;
}
.eq-thumb-img {
    width: 34px;
    height: 34px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid var(--border);
    cursor: zoom-in;
}
</style>
@endpush

@section('panel')
<div class="panel">
    {{-- Header Panel --}}
    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                @if($activeCategoryMeta)
                    <span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:{{ $activeCategoryMeta['color'] }}; box-shadow:0 0 10px {{ $activeCategoryMeta['color'] }};"></span>
                @endif
                <h2 style="margin:0;">{{ $pageHeading }}</h2>
            </div>
            <p>{{ $pageSub }}</p>
        </div>

        <div class="btn-group">
            @if($forcedCategory)
                <a href="{{ route('equipment.index') }}" class="btn btn-sm">
                    Semua Kategori
                </a>
            @endif

            @if($canInput)
                <a href="{{ route('equipment.create', $selectedCategory ? ['kategori' => $selectedCategory] : []) }}" class="btn btn-primary btn-sm">
                    + Input Equipment Baru
                </a>
            @endif

            @if($canManage)
                <a href="{{ route('equipment.excel', $exportParams) }}" class="btn btn-excel btn-sm" title="Export Excel Rekap Equipment">
                    Export Excel
                </a>
                <a href="{{ route('equipment.pdf', $exportParams) }}" target="_blank" class="btn btn-pdf btn-sm" title="Cetak / Export PDF Rekap Equipment">
                    Cetak / PDF
                </a>
            @endif
        </div>
    </div>

    {{-- Banner Hak Akses Role --}}
    @if($canManage)
        <div class="eq-role-banner eq-role-banner--manage">
            <div>
                <strong style="color:var(--accent);">Hak Akses Penuh (SPV ke Atas):</strong>
                Anda dapat melihat, menginput equipment baru, mengedit spesifikasi record, menghapus data, serta mencetak laporan Excel/PDF.
            </div>
        </div>
    @else
        <div class="eq-role-banner eq-role-banner--teknisi">
            <div>
                <strong style="color:var(--info);">Mode Teknisi (Lihat &amp; Input):</strong>
                Anda dapat melihat seluruh data equipment dan menginput peralatan baru. Untuk perubahan / edit data atau penghapusan, silakan hubungi Supervisor (SPV) ke atas.
            </div>
        </div>
    @endif

    {{-- Ringkasan 9 Sub-Grup Kategori --}}
    <div class="eq-cat-strip">
        <a href="{{ route('equipment.index') }}" class="eq-cat-card {{ !$selectedCategory ? 'is-active' : '' }}">
            <div class="eq-cat-top">
                <span class="eq-cat-dot-wrap">
                    <span class="eq-cat-dot" style="background:var(--accent);"></span>
                    Semua Sub-Grup
                </span>
                <span class="eq-cat-count">{{ collect($categoryStats)->sum('count') }}</span>
            </div>
            <div class="eq-cat-meta">
                <span>{{ count($categories) }} Kategori Aktif</span>
                <span>{{ collect($categoryStats)->sum('total_qty') }} Unit</span>
            </div>
        </a>

        @foreach($categoryStats as $catKey => $stat)
            @php $cMeta = $stat['meta']; @endphp
            <a href="{{ route('equipment.category', $catKey) }}" class="eq-cat-card {{ $selectedCategory === $catKey ? 'is-active' : '' }}">
                <div class="eq-cat-top">
                    <span class="eq-cat-dot-wrap">
                        <span class="eq-cat-dot" style="background:{{ $cMeta['color'] }};"></span>
                        {{ $cMeta['label'] }}
                    </span>
                    <span class="eq-cat-count">{{ $stat['count'] }}</span>
                </div>
                <div class="eq-cat-meta">
                    <span>{{ $stat['total_qty'] }} Unit</span>
                    @if($stat['attention'] > 0)
                        <span style="color:var(--warning); font-weight:700;">⚠ {{ $stat['attention'] }} Isu</span>
                    @else
                        <span>Terdata</span>
                    @endif
                </div>
            </a>
        @endforeach
    </div>

    {{-- KPI Summary Cards --}}
    <div class="meter-grid">
        <div class="meter-card mc-total">
            <div class="mc-label">Total Record Equipment</div>
            <div class="mc-value">{{ $summary['total_records'] }}<small>record</small></div>
            <div class="mc-sub">Total kapasitas aset: <b>{{ $summary['total_units'] }} unit</b></div>
        </div>
        <div class="meter-card" style="--c:var(--success);">
            <div class="mc-label">Kondisi Baik &amp; Beroperasi</div>
            <div class="mc-value" style="color:var(--success);">{{ $summary['kondisi_baik'] }}<small>baik</small></div>
            <div class="mc-sub">Status beroperasi aktif: <b>{{ $summary['beroperasi'] }} record</b></div>
        </div>
        <div class="meter-card mc-lwbp">
            <div class="mc-label">Perlu Perhatian / Rusak</div>
            <div class="mc-value" style="color:{{ $summary['perhatian'] > 0 ? 'var(--warning)' : 'var(--text-primary)' }};">{{ $summary['perhatian'] }}<small>item</small></div>
            <div class="mc-sub">Memerlukan tindak lanjut atau perbaikan</div>
        </div>
        <div class="meter-card mc-air">
            <div class="mc-label">Jadwal PM Jatuh Tempo (≤14 Hari)</div>
            <div class="mc-value" style="color:{{ $summary['pm_due'] > 0 ? 'var(--info)' : 'var(--text-primary)' }};">{{ $summary['pm_due'] }}<small>item</small></div>
            <div class="mc-sub">Preventive Maintenance terjadwal dekat / terlewat</div>
        </div>
    </div>

    {{-- Form Pencarian & Filter --}}
    <form method="GET" action="{{ $forcedCategory ? route('equipment.category', $forcedCategory) : route('equipment.index') }}" class="eq-filter-box">
        <div class="eq-filter-grid">
            <div>
                <label>Cari Kode / Nama / Merk / S/N / Lokasi</label>
                <input type="text" name="search" class="input" value="{{ $filters['search'] ?? '' }}" placeholder="Ketik kata kunci aset, serial number, lokasi...">
            </div>

            @if(!$forcedCategory)
            <div>
                <label>Sub-Grup Kategori</label>
                <select name="kategori" class="input" onchange="this.form.submit()">
                    <option value="all">Semua Sub-Grup</option>
                    @foreach($categories as $catKey => $cMeta)
                        <option value="{{ $catKey }}" {{ ($filters['kategori'] ?? 'all') === $catKey ? 'selected' : '' }}>{{ $cMeta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div>
                <label>Kondisi Fisik</label>
                <select name="kondisi" class="input" onchange="this.form.submit()">
                    <option value="all">Semua Kondisi</option>
                    @foreach($kondisiOptions as $kVal => $kLabel)
                        <option value="{{ $kVal }}" {{ ($filters['kondisi'] ?? 'all') === $kVal ? 'selected' : '' }}>{{ $kLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Status Operasional</label>
                <select name="status_operasional" class="input" onchange="this.form.submit()">
                    <option value="all">Semua Status</option>
                    @foreach($statusOptions as $sVal => $sLabel)
                        <option value="{{ $sVal }}" {{ ($filters['status_operasional'] ?? 'all') === $sVal ? 'selected' : '' }}>{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ $forcedCategory ? route('equipment.category', $forcedCategory) : route('equipment.index') }}" class="btn btn-sm">Reset</a>
            </div>
        </div>
    </form>

    {{-- Paginasi Atas --}}
    @if($equipments->total() > 0)
        <div class="kpr-pagination-top" style="margin-bottom:14px;">
            <div class="kpr-pagination-info">
                <span>Menampilkan <strong>{{ $equipments->firstItem() }} – {{ $equipments->lastItem() }}</strong> dari <strong>{{ $equipments->total() }}</strong> data equipment</span>
            </div>
            <form method="GET" action="{{ $forcedCategory ? route('equipment.category', $forcedCategory) : route('equipment.index') }}" class="kpr-pagination-controls-top">
                @foreach(['search', 'kategori', 'kondisi', 'status_operasional', 'lokasi'] as $qKey)
                    @if(!empty($filters[$qKey]) && $filters[$qKey] !== 'all')
                        <input type="hidden" name="{{ $qKey }}" value="{{ $filters[$qKey] }}">
                    @endif
                @endforeach
                <label class="kpr-pagination-label">Tampilkan:</label>
                <select name="per_page" class="kpr-pagination-select" onchange="this.form.submit()">
                    @foreach([10, 20, 50, 100] as $opt)
                        <option value="{{ $opt }}" {{ (int) request('per_page', 10) === $opt ? 'selected' : '' }}>{{ $opt }} / Halaman</option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif

    {{-- Tabel Desktop --}}
    <div class="table-wrap">
        <table class="log-table">
            <thead>
                <tr>
                    <th class="c" style="width:45px;">No</th>
                    <th class="l">Kode &amp; Foto</th>
                    <th class="l">Nama Equipment &amp; Sub-Sistem</th>
                    <th class="l">Sub-Grup</th>
                    <th class="l">Lokasi / Lantai</th>
                    <th class="l">Merk / Model / S/N</th>
                    <th class="l">Kapasitas &amp; Daya</th>
                    <th class="l">Jadwal PM</th>
                    <th class="c">Kondisi &amp; Status</th>
                    <th class="c">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($equipments as $idx => $item)
                    @php
                        $cMeta = $item->kategori_meta;
                        $pmStatus = $item->pm_due_status;
                    @endphp
                    <tr>
                        <td class="c muted">{{ ($equipments->firstItem() ?? 1) + $idx }}</td>
                        <td class="l">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <a href="{{ route('equipment.show', $item) }}" class="eq-code-pill" style="text-decoration:none;">
                                    {{ $item->kode_equipment }}
                                </a>
                                @if($item->foto_unit_url || $item->foto_nameplate_url)
                                    <div class="eq-thumb-pair">
                                        @if($item->foto_unit_url)
                                            <img src="{{ $item->foto_unit_url }}" alt="Foto {{ $item->nama_equipment }}" class="eq-thumb-img"
                                                data-lightbox="{{ $item->foto_unit_url }}" data-caption="{{ $item->kode_equipment }} — Foto Unit {{ $item->nama_equipment }}">
                                        @endif
                                        @if($item->foto_nameplate_url)
                                            <img src="{{ $item->foto_nameplate_url }}" alt="Nameplate {{ $item->nama_equipment }}" class="eq-thumb-img"
                                                data-lightbox="{{ $item->foto_nameplate_url }}" data-caption="{{ $item->kode_equipment }} — Foto Nameplate {{ $item->nama_equipment }}">
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td class="l" style="white-space:normal; min-width:210px;">
                            <a href="{{ route('equipment.show', $item) }}" style="font-weight:700; color:var(--text-primary); text-decoration:none;" class="hover-accent">
                                {{ $item->nama_equipment }}
                            </a>
                            <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">
                                {{ $item->sub_sistem ?: ($item->klasifikasi_label ?: 'Unit Tunggal') }}
                                @if($item->jumlah_unit > 1)
                                    &middot; <b>{{ $item->jumlah_unit }} Unit</b>
                                @endif
                            </div>
                            @if($item->klasifikasi_label)
                                <div style="font-size:0.7rem; color:var(--accent); margin-top:2px; font-weight:600;">
                                    {{ $item->klasifikasi_label }}
                                </div>
                            @endif
                        </td>
                        <td class="l">
                            <a href="{{ route('equipment.category', $item->kategori) }}" class="badge" style="text-decoration:none; background:rgba(255,255,255,0.04); border:1px solid {{ $cMeta['color'] }}55; color:{{ $cMeta['color'] }}; font-weight:700;">
                                <span style="width:6px; height:6px; border-radius:50%; background:{{ $cMeta['color'] }};"></span>
                                {{ $cMeta['label'] }}
                            </a>
                        </td>
                        <td class="l" style="white-space:normal; min-width:170px;">
                            <div style="font-weight:600; color:var(--text-primary);">{{ $item->lokasi }}</div>
                            @if($item->lantai || $item->ruangan)
                                <div style="font-size:0.74rem; color:var(--text-muted);">
                                    {{ collect([$item->lantai, $item->ruangan])->filter()->implode(' · ') }}
                                </div>
                            @endif
                        </td>
                        <td class="l" style="white-space:normal; min-width:170px;">
                            <div style="font-weight:600; color:var(--text-primary);">{{ $item->merk ?: '—' }}</div>
                            @if($item->model_tipe)
                                <div style="font-size:0.74rem; color:var(--text-secondary);">{{ $item->model_tipe }}</div>
                            @endif
                            @if($item->nomor_seri)
                                <div style="font-size:0.71rem; color:var(--text-muted); font-family:monospace;">S/N: {{ $item->nomor_seri }}</div>
                            @endif
                        </td>
                        <td class="l" style="white-space:normal; min-width:140px;">
                            <div style="font-weight:600;">{{ $item->kapasitas ?: '—' }}</div>
                            @if($item->daya_listrik || $item->tegangan_frekuensi)
                                <div style="font-size:0.74rem; color:var(--text-muted);">
                                    {{ collect([$item->daya_listrik, $item->tegangan_frekuensi])->filter()->implode(' · ') }}
                                </div>
                            @endif
                        </td>
                        <td class="l" style="white-space:normal; min-width:130px;">
                            <div style="font-size:0.78rem; font-weight:600;">{{ $item->jadwal_pm ?: '—' }}</div>
                            <span style="font-size:0.72rem; color:var(--{{ $pmStatus['color'] }}); font-weight:600;">
                                {{ $pmStatus['label'] }}
                            </span>
                        </td>
                        <td class="c">
                            <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                                <span class="badge" style="{{ $kondisiBadgeStyle($item->kondisi) }}">{{ $item->kondisi }}</span>
                                <span class="badge" style="{{ $statusOpBadgeStyle($item->status_operasional) }} font-size:0.66rem;">{{ $item->status_operasional }}</span>
                            </div>
                        </td>
                        <td class="c">
                            <div class="btn-group" style="justify-content:center; flex-wrap:nowrap;">
                                <a href="{{ route('equipment.show', $item) }}" class="btn btn-sm" title="Lihat Equipment Record Lengkap">
                                    Record
                                </a>
                                @if($canManage)
                                    <a href="{{ route('equipment.edit', $item) }}" class="btn btn-sm" style="color:var(--accent); border-color:var(--border-focus);" title="Edit Equipment (SPV ke atas)">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('equipment.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus equipment {{ $item->kode_equipment }} ({{ $item->nama_equipment }}) secara permanen?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus Equipment">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="empty">
                            <div style="font-size:1rem; font-weight:600; color:var(--text-secondary); margin-bottom:6px;">
                                Belum ada data equipment{{ $activeCategoryMeta ? ' pada sub-grup ' . $activeCategoryMeta['label'] : '' }}.
                            </div>
                            <div style="font-size:0.84rem; color:var(--text-muted); margin-bottom:14px;">
                                Silakan input data peralatan gedung agar tersimpan sebagai Digital Equipment Record yang terstruktur.
                            </div>
                            @if($canInput)
                                <a href="{{ route('equipment.create', $selectedCategory ? ['kategori' => $selectedCategory] : []) }}" class="btn btn-primary btn-sm">
                                    + Input Equipment Pertama
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Tampilan Kartu Khusus Layar HP / Mobile --}}
    <div class="mobile-logsheet-list">
        @forelse($equipments as $item)
            @php
                $cMeta = $item->kategori_meta;
                $pmStatus = $item->pm_due_status;
            @endphp
            <div class="mobile-log-card">
                <div class="mlc-header">
                    <div>
                        <span class="eq-code-pill">{{ $item->kode_equipment }}</span>
                        <div class="mlc-date" style="margin-top:6px;">{{ $item->nama_equipment }}</div>
                        <div class="mlc-tech">{{ $cMeta['label'] }} @if($item->sub_sistem)&middot; {{ $item->sub_sistem }}@endif</div>
                    </div>
                    <div style="display:flex; flex-direction:column; align-items:flex-end; gap:4px;">
                        <span class="badge" style="{{ $kondisiBadgeStyle($item->kondisi) }}">{{ $item->kondisi }}</span>
                        <span class="badge" style="{{ $statusOpBadgeStyle($item->status_operasional) }} font-size:0.66rem;">{{ $item->status_operasional }}</span>
                    </div>
                </div>

                <div class="mlc-grid">
                    <div class="mlc-stat-box">
                        <div class="mlc-stat-label">Lokasi</div>
                        <div style="font-size:0.85rem; font-weight:700; color:var(--text-primary);">{{ $item->lokasi }}</div>
                        <div class="mlc-stat-sub">{{ collect([$item->lantai, $item->ruangan])->filter()->implode(' · ') ?: '—' }}</div>
                    </div>
                    <div class="mlc-stat-box">
                        <div class="mlc-stat-label">Merk &amp; Kapasitas</div>
                        <div style="font-size:0.85rem; font-weight:700; color:var(--text-primary);">{{ $item->merk ?: '—' }}</div>
                        <div class="mlc-stat-sub">{{ collect([$item->kapasitas, $item->daya_listrik])->filter()->implode(' · ') ?: ($item->model_tipe ?: '—') }}</div>
                    </div>
                </div>

                <div style="font-size:0.76rem; color:var(--text-secondary); display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                    <span>PM: <b>{{ $item->jadwal_pm ?: '—' }}</b></span>
                    <span style="color:var(--{{ $pmStatus['color'] }}); font-weight:700;">{{ $pmStatus['label'] }}</span>
                </div>

                <div class="mlc-footer">
                    <div class="thumbs">
                        @if($item->foto_unit_url)
                            <img src="{{ $item->foto_unit_url }}" alt="Foto Unit" data-lightbox="{{ $item->foto_unit_url }}" data-caption="{{ $item->kode_equipment }} — Foto Unit">
                        @endif
                        @if($item->foto_nameplate_url)
                            <img src="{{ $item->foto_nameplate_url }}" alt="Nameplate" data-lightbox="{{ $item->foto_nameplate_url }}" data-caption="{{ $item->kode_equipment }} — Nameplate">
                        @endif
                    </div>

                    <div class="btn-group">
                        <a href="{{ route('equipment.show', $item) }}" class="btn btn-primary btn-sm">Lihat Record</a>
                        @if($canManage)
                            <a href="{{ route('equipment.edit', $item) }}" class="btn btn-sm">Edit</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="empty">
                <div style="margin-bottom:10px;">Belum ada data equipment ditemukan.</div>
                @if($canInput)
                    <a href="{{ route('equipment.create', $selectedCategory ? ['kategori' => $selectedCategory] : []) }}" class="btn btn-primary btn-sm">
                        + Input Equipment Pertama
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    {{-- Paginasi Bawah --}}
    <div style="margin-top:14px;">
        {{ $equipments->links() }}
    </div>
</div>
@endsection
