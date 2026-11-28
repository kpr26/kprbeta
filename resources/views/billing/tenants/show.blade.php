@extends('layouts.panel')

@php
    $n = fn ($v) => $v !== null ? number_format($v, 2, ',', '.') : '—';
    $totalCount = $totalTenants ?? (isset($orderedTenants) ? count($orderedTenants) : 1);
    $currentNum = $currentNumber ?? 1;
@endphp

@section('title', 'Detail Tenant: ' . $tenant->nama_tenant . ' - Billing System')
@section('page-title', 'Billing System: Profil Tenant')
@section('page-subtitle', 'Informasi Detail & Riwayat Konsumsi Bulanan ' . $tenant->nama_tenant)

@section('panel')
<div class="panel">
    <!-- Header -->
    <div class="panel-head">
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
            <div style="width:48px; height:48px; border-radius:12px; background:var(--accent-glow); display:flex; align-items:center; justify-content:center; color:var(--accent); font-size:1.5rem; font-weight:700;">
                🏢
            </div>
            <div>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <h2 style="margin:0;">{{ $tenant->nama_tenant }}</h2>
                    <span class="badge" style="background:rgba(250,204,21,0.15); color:#facc15; font-size:0.75rem; border:1px solid rgba(250,204,21,0.3); font-weight:700;">
                        Unit {{ $currentNum }} dari {{ $totalCount }}
                    </span>
                    @if($tenant->has_ev_charger)
                        <span class="badge" style="background:rgba(56,189,248,0.15); color:#38bdf8; font-size:0.75rem; border:1px solid rgba(56,189,248,0.3); font-weight:700;">
                            ⚡+🚗 Ada EV Charger
                        </span>
                    @endif
                </div>
                <p style="margin:4px 0 0;">📍 {{ $tenant->unit_label }} &bull; Kode: <code>{{ $tenant->kode_tenant ?? '—' }}</code></p>
            </div>
        </div>
        <div class="btn-group" style="display:flex; align-items:center; flex-wrap:wrap; gap:8px;">
            <a href="{{ route('billing.tenants.index') }}" class="btn btn-sm">
                &larr; Daftar Tenant
            </a>
            @if(isset($prevTenant) && $prevTenant)
                <a href="{{ route('billing.tenants.show', $prevTenant) }}" id="btnHeaderPrev" class="btn btn-sm" title="Pindah ke unit sebelumnya: {{ $prevTenant->nama_tenant }} (Lt. {{ $prevTenant->lantai }})">
                    &lsaquo; Prev Unit
                </a>
            @else
                <span class="btn btn-sm" style="opacity:0.4; cursor:not-allowed;">&lsaquo; Prev Unit</span>
            @endif

            @if(isset($nextTenant) && $nextTenant)
                <a href="{{ route('billing.tenants.show', $nextTenant) }}" id="btnHeaderNext" class="btn btn-sm btn-primary" style="font-weight:700;" title="Pindah ke unit berikutnya: {{ $nextTenant->nama_tenant }} (Lt. {{ $nextTenant->lantai }})">
                    Next Unit &rsaquo;
                </a>
            @else
                <span class="btn btn-sm" style="opacity:0.4; cursor:not-allowed;">Next Unit &rsaquo;</span>
            @endif

            <a href="{{ route('billing.energy.create', ['tenant_id' => $tenant->id]) }}" class="btn btn-sm" style="color:#facc15; border-color:rgba(250,204,21,0.4);">
                + Input Listrik
            </a>
            <a href="{{ route('billing.water.create', ['tenant_id' => $tenant->id]) }}" class="btn btn-sm" style="color:#38bdf8; border-color:rgba(56,189,248,0.4);">
                + Input Air
            </a>
            <a href="{{ route('billing.tenants.edit', $tenant) }}" class="btn btn-sm">
                Edit Profil
            </a>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- BAR NAVIGASI & PAGINASI UNIT (URUT DARI NOMOR KECIL TERLEBIH DAHULU) -->
    <!-- ============================================================== -->
    <div style="background:linear-gradient(135deg, rgba(250,204,21,0.06) 0%, rgba(14,165,233,0.05) 50%, var(--bg-card) 100%); border:1px solid rgba(250,204,21,0.25); border-radius:var(--radius-md); padding:16px 20px; margin:20px 0 24px; box-shadow:0 4px 14px rgba(0,0,0,0.1);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:12px; border-bottom:1px solid var(--border-color); padding-bottom:12px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:1.1rem;">🧭</span>
                <div>
                    <h4 style="margin:0; font-size:0.88rem; font-weight:800; color:var(--text-primary); text-transform:uppercase; letter-spacing:0.04em;">
                        Navigasi Pemeriksaan Unit per Unit
                    </h4>
                    <p style="margin:2px 0 0; font-size:0.75rem; color:var(--text-secondary);">
                        Pemeriksaan berurutan dari unit nomor terkecil ke terbesar &bull; Posisi: <strong>Unit {{ $currentNum }} dari {{ $totalCount }}</strong>
                    </p>
                </div>
            </div>

            <!-- Shortcut Hint -->
            <div style="font-size:0.74rem; color:var(--text-muted); background:var(--bg-main); padding:4px 10px; border-radius:6px; border:1px solid var(--border-color);">
                ⌨️ Gunakan tombol panah keyboard <kbd style="padding:1px 5px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:4px; font-weight:700;">&larr;</kbd> dan <kbd style="padding:1px 5px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:4px; font-weight:700;">&rarr;</kbd> untuk navigasi cepat
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <!-- Tombol Unit Sebelumnya -->
            <div>
                @if(isset($prevTenant) && $prevTenant)
                    <a href="{{ route('billing.tenants.show', $prevTenant) }}" id="btnMainPrev" class="btn btn-sm" style="display:inline-flex; align-items:center; gap:8px; padding:8px 14px; font-weight:700; background:var(--bg-card); border-color:var(--border-color);" title="Unit Sebelumnya: {{ $prevTenant->nama_tenant }}">
                        <span>&larr; Unit Sebelumnya</span>
                        <span style="font-size:0.75rem; color:var(--text-muted); font-weight:normal;">({{ $prevTenant->unit_label }})</span>
                    </a>
                @else
                    <span class="btn btn-sm" style="opacity:0.4; cursor:not-allowed; padding:8px 14px;">
                        &larr; Unit Sebelumnya (Awal)
                    </span>
                @endif
            </div>

            <!-- Tengah: Dropdown Cepat Lompat ke Unit & Paginasi Nomor -->
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; justify-content:center;">
                <label for="jumpUnitSelect" style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.04em;">
                    Lompat ke Unit:
                </label>
                <select id="jumpUnitSelect" class="form-control" style="width:auto; min-width:240px; padding:6px 12px; font-size:0.85rem; font-weight:600; cursor:pointer;" onchange="if(this.value) window.location.href=this.value;">
                    @if(isset($orderedTenants))
                        @foreach($orderedTenants as $idx => $tItem)
                            <option value="{{ route('billing.tenants.show', $tItem) }}" {{ $tItem->id === $tenant->id ? 'selected' : '' }}>
                                {{ $idx + 1 }}. {{ $tItem->nama_tenant }} (Lt. {{ $tItem->lantai }} - Unit {{ $tItem->nomor_unit }})
                            </option>
                        @endforeach
                    @endif
                </select>

                <!-- Tombol Pertama & Terakhir -->
                @if(isset($firstTenant) && $firstTenant && $firstTenant->id !== $tenant->id)
                    <a href="{{ route('billing.tenants.show', $firstTenant) }}" class="btn btn-sm" style="padding:6px 10px; font-size:0.75rem;" title="Unit Nomor Pertama: {{ $firstTenant->nama_tenant }}">
                        &laquo; Pertama
                    </a>
                @endif

                @if(isset($lastTenant) && $lastTenant && $lastTenant->id !== $tenant->id)
                    <a href="{{ route('billing.tenants.show', $lastTenant) }}" class="btn btn-sm" style="padding:6px 10px; font-size:0.75rem;" title="Unit Nomor Terakhir: {{ $lastTenant->nama_tenant }}">
                        Terakhir &raquo;
                    </a>
                @endif
            </div>

            <!-- Tombol Unit Berikutnya (Next) -->
            <div>
                @if(isset($nextTenant) && $nextTenant)
                    <a href="{{ route('billing.tenants.show', $nextTenant) }}" id="btnMainNext" class="btn btn-sm btn-primary" style="display:inline-flex; align-items:center; gap:8px; padding:8px 16px; font-weight:700; box-shadow:0 2px 8px rgba(250,204,21,0.25);" title="Unit Berikutnya: {{ $nextTenant->nama_tenant }}">
                        <span>Unit Berikutnya &rarr;</span>
                        <span style="font-size:0.75rem; color:#000; font-weight:600; background:rgba(255,255,255,0.3); padding:2px 6px; border-radius:4px;">{{ $nextTenant->unit_label }}</span>
                    </a>
                @else
                    <span class="btn btn-sm" style="opacity:0.4; cursor:not-allowed; padding:8px 16px;">
                        Unit Berikutnya (Selesai) &rarr;
                    </span>
                @endif
            </div>
        </div>

        <!-- Pagination Numbers Pills (Opsi Paginasi Angka Berurut) -->
        @if(isset($orderedTenants) && $totalCount > 1)
            <div style="display:flex; align-items:center; justify-content:center; gap:6px; flex-wrap:wrap; margin-top:14px; padding-top:10px; border-top:1px dashed var(--border-color);">
                @php
                    $startPill = max(1, $currentNum - 3);
                    $endPill   = min($totalCount, $currentNum + 3);
                @endphp

                @if($startPill > 1)
                    <a href="{{ route('billing.tenants.show', $orderedTenants[0]) }}" class="btn btn-sm" style="padding:4px 8px; font-size:0.72rem;">1</a>
                    @if($startPill > 2)
                        <span style="color:var(--text-muted); font-size:0.75rem;">...</span>
                    @endif
                @endif

                @for($p = $startPill; $p <= $endPill; $p++)
                    @php $pTenant = $orderedTenants[$p - 1]; @endphp
                    @if($p === $currentNum)
                        <span class="btn btn-sm btn-primary" style="padding:4px 10px; font-size:0.75rem; font-weight:800; pointer-events:none;">
                            {{ $p }} ({{ $pTenant->unit_label }})
                        </span>
                    @else
                        <a href="{{ route('billing.tenants.show', $pTenant) }}" class="btn btn-sm" style="padding:4px 8px; font-size:0.72rem;" title="{{ $pTenant->nama_tenant }}">
                            {{ $p }}
                        </a>
                    @endif
                @endfor

                @if($endPill < $totalCount)
                    @if($endPill < $totalCount - 1)
                        <span style="color:var(--text-muted); font-size:0.75rem;">...</span>
                    @endif
                    <a href="{{ route('billing.tenants.show', $orderedTenants[$totalCount - 1]) }}" class="btn btn-sm" style="padding:4px 8px; font-size:0.72rem;">{{ $totalCount }}</a>
                @endif
            </div>
        @endif
    </div>

    <!-- Info Grid Profil & Spesifikasi -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:16px; margin:0 0 30px;">
        <!-- Card 1: Lokasi & Kontak -->
        <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:16px;">
            <h4 style="font-size:0.8rem; font-weight:700; color:var(--accent); text-transform:uppercase; margin:0 0 10px;">Informasi Lokasi &amp; Kontak</h4>
            <div style="font-size:0.85rem; line-height:1.6;">
                <div>Lantai: <strong style="color:var(--text-primary);">{{ $tenant->lantai }}</strong></div>
                <div>Unit: <strong style="color:var(--text-primary);">{{ $tenant->nomor_unit ?? '—' }}</strong></div>
                <div>PIC: <strong style="color:var(--text-primary);">{{ $tenant->kontak_person ?? '—' }}</strong></div>
                <div>Telepon / WA: <strong style="color:var(--text-primary);">{{ $tenant->no_telepon ?? '—' }}</strong></div>
                <div>Email: <strong style="color:var(--text-primary);">{{ $tenant->email ?? '—' }}</strong></div>
                <div>Status: <span class="badge {{ $tenant->is_active ? 'badge-ok' : 'badge-wait' }}">{{ $tenant->is_active ? 'Aktif' : 'Non-Aktif' }}</span></div>
            </div>
        </div>

        <!-- Card 2: Meter Listrik -->
        <div style="background:var(--bg-card); border:1px solid rgba(234,179,8,0.3); border-radius:var(--radius-md); padding:16px;">
            <h4 style="font-size:0.8rem; font-weight:700; color:#facc15; text-transform:uppercase; margin:0 0 10px;">Spesifikasi Meter Listrik</h4>
            <div style="font-size:0.85rem; line-height:1.6;">
                <div>No. Meter: <strong style="color:#facc15; font-family:monospace;">{{ $tenant->nomor_meter_listrik ?? '— Tidak Ada' }}</strong></div>
                <div>Daya Listrik: <strong style="color:var(--text-primary);">{{ $tenant->daya_listrik_va ? number_format($tenant->daya_listrik_va, 0, ',', '.') . ' VA' : '—' }}</strong></div>
                <div>Faktor Kali (CT): <strong style="color:var(--text-primary);">{{ (float)$tenant->faktor_kali_listrik }}x</strong></div>
                @if($tenant->has_ev_charger)
                    <div style="margin-top:4px; padding-top:4px; border-top:1px dashed rgba(250,204,21,0.2); color:#38bdf8;">
                        🚗 Fasilitas EV: <strong>{{ $tenant->daya_ev ? $tenant->daya_ev . ' kVA' : 'Ya' }}</strong>
                        <span style="font-size:0.75rem; color:var(--text-muted);">(Meter: {{ $tenant->nomor_meter_ev ?? 'KWH-EV' }})</span>
                    </div>
                @endif
                <div>Total Riwayat Dicatat: <strong style="color:var(--text-primary);">{{ $energyReadings->count() }} Bulan</strong></div>
            </div>
        </div>

        <!-- Card 3: Water Meter -->
        <div style="background:var(--bg-card); border:1px solid rgba(56,189,248,0.3); border-radius:var(--radius-md); padding:16px;">
            <h4 style="font-size:0.8rem; font-weight:700; color:#38bdf8; text-transform:uppercase; margin:0 0 10px;">Spesifikasi Water Meter</h4>
            <div style="font-size:0.85rem; line-height:1.6;">
                <div>No. Meter Air: <strong style="color:#38bdf8; font-family:monospace;">{{ $tenant->nomor_meter_air ?? '— Tidak Ada' }}</strong></div>
                <div>Faktor Kali Air: <strong style="color:var(--text-primary);">{{ (float)$tenant->faktor_kali_air }}x</strong></div>
                <div>Total Riwayat Dicatat: <strong style="color:var(--text-primary);">{{ $waterReadings->count() }} Bulan</strong></div>
            </div>
        </div>
    </div>

    <!-- Riwayat Penggunaan Listrik Bulanan (Energy Usage) -->
    <div style="margin-bottom:32px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="font-size:1.05rem; font-weight:700; color:#facc15; margin:0; display:flex; align-items:center; gap:8px;">
                <span>⚡ Riwayat Penggunaan Listrik Bulanan (kWh)</span>
            </h3>
            <a href="{{ route('billing.energy.create', ['tenant_id' => $tenant->id]) }}" class="btn btn-sm" style="color:#facc15; border-color:rgba(250,204,21,0.4);">
                + Input Listrik
            </a>
        </div>

        <div class="table-container" style="overflow-x:auto;">
            <table class="table" style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border-color); font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); text-align:left;">
                        <th style="padding:10px 12px;">Periode</th>
                        <th style="padding:10px 12px; text-align:center;">Tipe</th>
                        <th style="padding:10px 12px;">Tgl Catat</th>
                        <th style="padding:10px 12px; text-align:right;">Stand Awal</th>
                        <th style="padding:10px 12px; text-align:right;">Stand Akhir</th>
                        <th style="padding:10px 12px; text-align:right;">Pemakaian</th>
                        <th style="padding:10px 12px; text-align:center;">Foto Meter</th>
                        <th style="padding:10px 12px;">Petugas</th>
                        <th style="padding:10px 12px;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($energyReadings as $er)
                        <tr style="border-bottom:1px solid var(--border-color); font-size:0.85rem;">
                            <td style="padding:10px 12px; font-weight:600; color:var(--text-primary);">{{ $er->periode_label }}</td>
                            <td style="padding:10px 12px; text-align:center;">
                                @if($er->meter_type === 'ev')
                                    <span class="badge" style="background:rgba(56,189,248,0.15); color:#38bdf8; font-size:0.7rem; font-weight:700;">EV</span>
                                @else
                                    <span class="badge" style="background:rgba(250,204,21,0.15); color:#facc15; font-size:0.7rem; font-weight:700;">Reguler</span>
                                @endif
                            </td>
                            <td style="padding:10px 12px; color:var(--text-secondary);">{{ $er->tanggal_catat?->format('d/m/Y') }}</td>
                            <td style="padding:10px 12px; text-align:right; font-family:monospace;">{{ $n($er->stand_awal) }}</td>
                            <td style="padding:10px 12px; text-align:right; font-family:monospace; font-weight:700; color:#facc15;">{{ $n($er->stand_akhir) }}</td>
                            <td style="padding:10px 12px; text-align:right; font-weight:700; color:var(--success);">{{ $n($er->pemakaian) }} kWh</td>
                            <td style="padding:10px 12px; text-align:center;">
                                @if($er->foto_url)
                                    <a href="#" data-lightbox="{{ $er->foto_url }}" data-caption="Foto Meter Listrik: {{ $tenant->nama_tenant }} ({{ $er->periode_label }})" style="display:inline-block;">
                                        <img src="{{ $er->foto_url }}" alt="Foto Meter" style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color);">
                                    </a>
                                @else
                                    <span style="color:var(--text-muted); font-size:0.75rem;">—</span>
                                @endif
                            </td>
                            <td style="padding:10px 12px; color:var(--text-secondary);">{{ $er->user?->name ?? '—' }}</td>
                            <td style="padding:10px 12px; color:var(--text-muted); font-size:0.8rem;">{{ $er->catatan ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding:24px; text-align:center; color:var(--text-muted);">
                                Belum ada riwayat pencatatan listrik untuk tenant ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Penggunaan Air Bulanan (Water Usage) -->
    <div style="margin-bottom:30px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="font-size:1.05rem; font-weight:700; color:#38bdf8; margin:0; display:flex; align-items:center; gap:8px;">
                <span>💧 Riwayat Penggunaan Air Bulanan (m³)</span>
            </h3>
            <a href="{{ route('billing.water.create', ['tenant_id' => $tenant->id]) }}" class="btn btn-sm" style="color:#38bdf8; border-color:rgba(56,189,248,0.4);">
                + Input Air
            </a>
        </div>

        <div class="table-container" style="overflow-x:auto;">
            <table class="table" style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border-color); font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); text-align:left;">
                        <th style="padding:10px 12px;">Periode</th>
                        <th style="padding:10px 12px;">Tgl Catat</th>
                        <th style="padding:10px 12px; text-align:right;">Stand Awal</th>
                        <th style="padding:10px 12px; text-align:right;">Stand Akhir</th>
                        <th style="padding:10px 12px; text-align:right;">Pemakaian</th>
                        <th style="padding:10px 12px; text-align:center;">Foto Meter</th>
                        <th style="padding:10px 12px;">Petugas</th>
                        <th style="padding:10px 12px;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($waterReadings as $wr)
                        <tr style="border-bottom:1px solid var(--border-color); font-size:0.85rem;">
                            <td style="padding:10px 12px; font-weight:600; color:var(--text-primary);">{{ $wr->periode_label }}</td>
                            <td style="padding:10px 12px; color:var(--text-secondary);">{{ $wr->tanggal_catat?->format('d/m/Y') }}</td>
                            <td style="padding:10px 12px; text-align:right; font-family:monospace;">{{ $n($wr->stand_awal) }}</td>
                            <td style="padding:10px 12px; text-align:right; font-family:monospace; font-weight:700; color:#38bdf8;">{{ $n($wr->stand_akhir) }}</td>
                            <td style="padding:10px 12px; text-align:right; font-weight:700; color:var(--success);">{{ $n($wr->pemakaian) }} m³</td>
                            <td style="padding:10px 12px; text-align:center;">
                                @if($wr->foto_url)
                                    <a href="#" data-lightbox="{{ $wr->foto_url }}" data-caption="Foto Water Meter: {{ $tenant->nama_tenant }} ({{ $wr->periode_label }})" style="display:inline-block;">
                                        <img src="{{ $wr->foto_url }}" alt="Foto Meter" style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color);">
                                    </a>
                                @else
                                    <span style="color:var(--text-muted); font-size:0.75rem;">—</span>
                                @endif
                            </td>
                            <td style="padding:10px 12px; color:var(--text-secondary);">{{ $wr->user?->name ?? '—' }}</td>
                            <td style="padding:10px 12px; color:var(--text-muted); font-size:0.8rem;">{{ $wr->catatan ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding:24px; text-align:center; color:var(--text-muted);">
                                Belum ada riwayat pencatatan air untuk tenant ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- BAR NAVIGASI BAWAH (BOTTOM QUICK NEXT/PREV AUDIT BAR) -->
    <!-- ============================================================== -->
    <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:16px 20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            @if(isset($prevTenant) && $prevTenant)
                <a href="{{ route('billing.tenants.show', $prevTenant) }}" class="btn btn-sm" style="display:inline-flex; align-items:center; gap:6px;">
                    &larr; Unit Sebelumnya ({{ $prevTenant->unit_label }})
                </a>
            @else
                <span class="btn btn-sm" style="opacity:0.4; cursor:not-allowed;">&larr; Unit Sebelumnya (Awal)</span>
            @endif
        </div>

        <div style="font-size:0.82rem; color:var(--text-secondary); text-align:center;">
            <span>Sedang memeriksa: <strong>{{ $tenant->nama_tenant }}</strong> ({{ $currentNum }} dari {{ $totalCount }})</span>
        </div>

        <div>
            @if(isset($nextTenant) && $nextTenant)
                <a href="{{ route('billing.tenants.show', $nextTenant) }}" class="btn btn-primary btn-sm" style="display:inline-flex; align-items:center; gap:8px; font-weight:700; padding:8px 18px;">
                    <span>Lanjut Periksa: {{ $nextTenant->nama_tenant }} &rarr;</span>
                </a>
            @else
                <a href="{{ route('billing.tenants.index') }}" class="btn btn-sm btn-primary" style="font-weight:700;">
                    ✓ Selesai Semua Unit &bull; Kembali ke Daftar &rarr;
                </a>
            @endif
        </div>
    </div>
</div>

{{-- SCRIPT SHORTCUT KEYBOARD PANAH KIRI / KANAN --}}
<script>
document.addEventListener('keydown', function(e) {
    // Abaikan jika user sedang mengetik di input, textarea, atau select
    const activeTag = document.activeElement ? document.activeElement.tagName.toLowerCase() : '';
    if (['input', 'textarea', 'select'].includes(activeTag)) {
        return;
    }

    if (e.key === 'ArrowRight') {
        const nextBtn = document.getElementById('btnHeaderNext') || document.getElementById('btnMainNext');
        if (nextBtn && nextBtn.href) {
            e.preventDefault();
            window.location.href = nextBtn.href;
        }
    } else if (e.key === 'ArrowLeft') {
        const prevBtn = document.getElementById('btnHeaderPrev') || document.getElementById('btnMainPrev');
        if (prevBtn && prevBtn.href) {
            e.preventDefault();
            window.location.href = prevBtn.href;
        }
    }
});
</script>
@endsection
