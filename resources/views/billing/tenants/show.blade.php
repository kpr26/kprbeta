@extends('layouts.panel')

@php
    $n = fn ($v) => \App\Helpers\BillingHelper::formatMeter($v);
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
                        🚗 Fasilitas EV: <strong>{{ $tenant->daya_ev ? $n($tenant->daya_ev) . ' kVA' : 'Ya' }}</strong>
                        <span style="font-size:0.75rem; color:var(--text-muted);">(Meter: {{ $tenant->nomor_meter_ev ?? 'KWH-EV' }})</span>
                    </div>
                @endif
                <div>Total Riwayat Dicatat: <strong style="color:var(--text-primary);">{{ $totalEnergyMonths }} Bulan</strong></div>
            </div>
        </div>

        <!-- Card 3: Water Meter -->
        <div style="background:var(--bg-card); border:1px solid rgba(56,189,248,0.3); border-radius:var(--radius-md); padding:16px;">
            <h4 style="font-size:0.8rem; font-weight:700; color:#38bdf8; text-transform:uppercase; margin:0 0 10px;">Spesifikasi Water Meter</h4>
            <div style="font-size:0.85rem; line-height:1.6;">
                <div>No. Meter Air: <strong style="color:#38bdf8; font-family:monospace;">{{ $tenant->nomor_meter_air ?? '— Tidak Ada' }}</strong></div>
                <div>Faktor Kali Air: <strong style="color:var(--text-primary);">{{ (float)$tenant->faktor_kali_air }}x</strong></div>
                <div>Total Riwayat Dicatat: <strong style="color:var(--text-primary);">{{ $totalWaterMonths }} Bulan</strong></div>
            </div>
        </div>
    </div>

    @php
        // Helper render badge trend kenaikan / penurunan
        $renderTrend = function ($diff, $pct, $unitLabel = '') use ($n) {
            if ($diff === null) {
                return '<span style="font-size:0.7rem; color:var(--text-muted);">Bulan awal</span>';
            }
            if (abs($diff) < 0.0001) {
                return '<span style="font-size:0.7rem; color:var(--text-muted); font-weight:600;">= Tetap (0%)</span>';
            }
            $isUp = $diff > 0;
            $arrow = $isUp ? '▲' : '▼';
            $sign  = $isUp ? '+' : '-';
            // Naik penggunaan = merah/oranye (#f87171), Turun penggunaan = hijau (#4ade80)
            $color = $isUp ? '#f87171' : '#4ade80';
            $bg    = $isUp ? 'rgba(239,68,68,0.12)' : 'rgba(34,197,94,0.12)';
            $pctText = $pct !== null ? ' (' . ($isUp ? '+' : '') . str_replace('.', ',', (string)$pct) . '%)' : '';
            $valText = $sign . $n(abs($diff)) . ($unitLabel ? ' ' . $unitLabel : '');
            return '<span style="display:inline-flex; align-items:center; gap:3px; padding:1px 6px; border-radius:4px; background:' . $bg . '; color:' . $color . '; font-size:0.7rem; font-weight:700; white-space:nowrap;">' . $arrow . ' ' . $valText . $pctText . '</span>';
        };

        $latestEnergy = $energyMonthlyRows[0] ?? null;
        $latestWater  = $waterMonthlyRows[0] ?? null;

        // Hitung rata-rata penggunaan per bulan
        $regCollection = collect($energyMonthlyRows)->filter(fn ($r) => $r->regular !== null)->map(fn ($r) => (float)$r->regular->pemakaian);
        $avgReg = $regCollection->isNotEmpty() ? round($regCollection->avg(), 4) : null;

        $evCollection = collect($energyMonthlyRows)->filter(fn ($r) => $r->ev !== null)->map(fn ($r) => (float)$r->ev->pemakaian);
        $avgEv = $evCollection->isNotEmpty() ? round($evCollection->avg(), 4) : null;

        $waterCollection = collect($waterMonthlyRows)->map(fn ($r) => (float)$r->reading->pemakaian);
        $avgWater = $waterCollection->isNotEmpty() ? round($waterCollection->avg(), 4) : null;

        // Data kronologis (terlama -> terbaru) untuk visual bar trend (maks 12 bulan terakhir)
        $chronoEnergy = array_reverse(array_slice($energyMonthlyRows, 0, 12));
        $maxRegVal = max(1, (float) collect($chronoEnergy)->max(fn ($r) => $r->regular ? (float)$r->regular->pemakaian : 0));
        $maxEvVal  = max(1, (float) collect($chronoEnergy)->max(fn ($r) => $r->ev ? (float)$r->ev->pemakaian : 0));

        $chronoWater = array_reverse(array_slice($waterMonthlyRows, 0, 12));
        $maxWaterVal = max(1, (float) collect($chronoWater)->max(fn ($r) => (float)$r->reading->pemakaian));
    @endphp

    <!-- ============================================================== -->
    <!-- RINGKASAN TREND PENGGUNAAN BULAN TERAKHIR & GRAFIK TREND       -->
    <!-- ============================================================== -->
    @if($latestEnergy || $latestWater)
        <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:16px 18px; margin-bottom:28px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
                <h3 style="font-size:0.95rem; font-weight:800; color:var(--text-primary); margin:0; display:flex; align-items:center; gap:8px;">
                    <span>📈 Ringkasan &amp; Trend Konsumsi Terakhir</span>
                </h3>
                <span style="font-size:0.74rem; color:var(--text-muted);">
                    Perbandingan bulan terbaru terhadap bulan sebelumnya (▲ Naik &bull; ▼ Turun)
                </span>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:14px;">
                <!-- Trend Listrik Reguler -->
                @if($latestEnergy && $latestEnergy->regular)
                    <div style="background:var(--bg-main); border:1px solid rgba(250,204,21,0.3); border-radius:var(--radius-sm); padding:12px 14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span style="font-size:0.75rem; font-weight:700; color:#facc15; text-transform:uppercase;">⚡ Listrik Reguler</span>
                            <span style="font-size:0.7rem; color:var(--text-muted);">{{ $latestEnergy->periode_short }}</span>
                        </div>
                        <div style="font-size:1.35rem; font-weight:800; font-family:monospace; color:var(--text-primary);">
                            {{ $n($latestEnergy->regular->pemakaian) }} <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted);">kWh</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-top:6px;">
                            {!! $renderTrend($latestEnergy->reg_diff, $latestEnergy->reg_pct, 'kWh') !!}
                            <span style="font-size:0.7rem; color:var(--text-muted);">Rata-rata: <strong style="color:var(--text-secondary);">{{ $n($avgReg) }}</strong></span>
                        </div>
                        @if(count($chronoEnergy) > 1)
                            <div style="display:flex; align-items:flex-end; gap:6px; height:36px; margin-top:10px; padding-top:6px; border-top:1px dashed var(--border-color);">
                                @foreach($chronoEnergy as $ce)
                                    @php
                                        $val = $ce->regular ? (float)$ce->regular->pemakaian : 0;
                                        $h = $maxRegVal > 0 ? max(4, round(($val / $maxRegVal) * 28)) : 4;
                                    @endphp
                                    <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:2px;" title="{{ $ce->periode_label }}: {{ $n($val) }} kWh">
                                        <div style="width:100%; max-width:28px; height:{{ $h }}px; background:#facc15; opacity:{{ $loop->last ? '1' : '0.45' }}; border-radius:3px 3px 0 0;"></div>
                                        <span style="font-size:0.6rem; color:var(--text-muted); white-space:nowrap;">{{ mb_substr($ce->periode_short, 0, 3) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Trend EV Charger -->
                @if($showEvColumns && $latestEnergy && $latestEnergy->ev)
                    <div style="background:var(--bg-main); border:1px solid rgba(56,189,248,0.3); border-radius:var(--radius-sm); padding:12px 14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span style="font-size:0.75rem; font-weight:700; color:#38bdf8; text-transform:uppercase;">🚗⚡ EV Charger</span>
                            <span style="font-size:0.7rem; color:var(--text-muted);">{{ $latestEnergy->periode_short }}</span>
                        </div>
                        <div style="font-size:1.35rem; font-weight:800; font-family:monospace; color:var(--text-primary);">
                            {{ $n($latestEnergy->ev->pemakaian) }} <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted);">kWh</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-top:6px;">
                            {!! $renderTrend($latestEnergy->ev_diff, $latestEnergy->ev_pct, 'kWh') !!}
                            <span style="font-size:0.7rem; color:var(--text-muted);">Rata-rata: <strong style="color:var(--text-secondary);">{{ $n($avgEv) }}</strong></span>
                        </div>
                        @if(count($chronoEnergy) > 1)
                            <div style="display:flex; align-items:flex-end; gap:6px; height:36px; margin-top:10px; padding-top:6px; border-top:1px dashed var(--border-color);">
                                @foreach($chronoEnergy as $ce)
                                    @php
                                        $val = $ce->ev ? (float)$ce->ev->pemakaian : 0;
                                        $h = $maxEvVal > 0 ? max(4, round(($val / $maxEvVal) * 28)) : 4;
                                    @endphp
                                    <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:2px;" title="{{ $ce->periode_label }}: {{ $n($val) }} kWh">
                                        <div style="width:100%; max-width:28px; height:{{ $h }}px; background:#38bdf8; opacity:{{ $loop->last ? '1' : '0.45' }}; border-radius:3px 3px 0 0;"></div>
                                        <span style="font-size:0.6rem; color:var(--text-muted); white-space:nowrap;">{{ mb_substr($ce->periode_short, 0, 3) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Trend Air Bersih -->
                @if($latestWater)
                    <div style="background:var(--bg-main); border:1px solid rgba(14,165,233,0.3); border-radius:var(--radius-sm); padding:12px 14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span style="font-size:0.75rem; font-weight:700; color:#38bdf8; text-transform:uppercase;">💧 Air Bersih (Water Meter)</span>
                            <span style="font-size:0.7rem; color:var(--text-muted);">{{ $latestWater->periode_short }}</span>
                        </div>
                        <div style="font-size:1.35rem; font-weight:800; font-family:monospace; color:var(--text-primary);">
                            {{ $n($latestWater->reading->pemakaian) }} <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted);">m³</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-top:6px;">
                            {!! $renderTrend($latestWater->diff, $latestWater->pct, 'm³') !!}
                            <span style="font-size:0.7rem; color:var(--text-muted);">Rata-rata: <strong style="color:var(--text-secondary);">{{ $n($avgWater) }}</strong></span>
                        </div>
                        @if(count($chronoWater) > 1)
                            <div style="display:flex; align-items:flex-end; gap:6px; height:36px; margin-top:10px; padding-top:6px; border-top:1px dashed var(--border-color);">
                                @foreach($chronoWater as $cw)
                                    @php
                                        $val = (float)$cw->reading->pemakaian;
                                        $h = $maxWaterVal > 0 ? max(4, round(($val / $maxWaterVal) * 28)) : 4;
                                    @endphp
                                    <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:2px;" title="{{ $cw->periode_label }}: {{ $n($val) }} m³">
                                        <div style="width:100%; max-width:28px; height:{{ $h }}px; background:#0ea5e9; opacity:{{ $loop->last ? '1' : '0.45' }}; border-radius:3px 3px 0 0;"></div>
                                        <span style="font-size:0.6rem; color:var(--text-muted); white-space:nowrap;">{{ mb_substr($cw->periode_short, 0, 3) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Riwayat Penggunaan Listrik Bulanan (Energy Usage) -->
    <div style="margin-bottom:32px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <div>
                <h3 style="font-size:1.05rem; font-weight:700; color:#facc15; margin:0; display:flex; align-items:center; gap:8px;">
                    <span>⚡ Riwayat Penggunaan Listrik Bulanan (kWh)</span>
                    <span class="badge" style="background:rgba(250,204,21,0.12); color:#facc15; font-size:0.72rem; border:1px solid rgba(250,204,21,0.25);">
                        {{ $totalEnergyMonths }} Bulan
                    </span>
                </h3>
                @if($showEvColumns)
                    <p style="margin:3px 0 0; font-size:0.76rem; color:var(--text-secondary);">
                        Nilai <strong>kWh Reguler</strong> dan <strong>kWh EV Charger</strong> ditampilkan berdampingan setiap bulan agar mudah memantau tren kenaikan/penurunan masing-masing meter.
                    </p>
                @endif
            </div>
            <a href="{{ route('billing.energy.create', ['tenant_id' => $tenant->id]) }}" class="btn btn-sm" style="color:#facc15; border-color:rgba(250,204,21,0.4);">
                + Input Listrik
            </a>
        </div>

        <div class="table-container" style="overflow-x:auto;">
            @if($showEvColumns)
                <!-- TABEL BERDAMPINGAN: KWH REGULER & KWH EV PER BULAN -->
                <table class="table" style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border-color); font-size:0.74rem; text-transform:uppercase; letter-spacing:0.04em;">
                            <th rowspan="2" style="padding:10px 12px; text-align:left; vertical-align:middle; color:var(--text-muted); min-width:115px;">Periode</th>
                            <th colspan="4" style="padding:8px 10px; text-align:center; background:rgba(250,204,21,0.08); color:#facc15; border-left:2px solid rgba(250,204,21,0.35);">
                                ⚡ kWh Reguler (Utama)
                            </th>
                            <th colspan="4" style="padding:8px 10px; text-align:center; background:rgba(56,189,248,0.08); color:#38bdf8; border-left:2px solid rgba(56,189,248,0.35);">
                                🚗⚡ kWh EV Charger
                            </th>
                            <th colspan="2" style="padding:8px 10px; text-align:center; background:rgba(255,255,255,0.03); color:var(--text-secondary); border-left:2px solid var(--border-color);">
                                Total &amp; Petugas
                            </th>
                        </tr>
                        <tr style="border-bottom:2px solid var(--border-color); font-size:0.7rem; text-transform:uppercase; color:var(--text-muted);">
                            <th style="padding:7px 8px; text-align:right; background:rgba(250,204,21,0.04); border-left:2px solid rgba(250,204,21,0.35);">Stand Awal</th>
                            <th style="padding:7px 8px; text-align:right; background:rgba(250,204,21,0.04);">Stand Akhir</th>
                            <th style="padding:7px 8px; text-align:right; background:rgba(250,204,21,0.04);">Pemakaian &amp; Trend</th>
                            <th style="padding:7px 6px; text-align:center; background:rgba(250,204,21,0.04);">Foto</th>

                            <th style="padding:7px 8px; text-align:right; background:rgba(56,189,248,0.04); border-left:2px solid rgba(56,189,248,0.35);">Stand Awal</th>
                            <th style="padding:7px 8px; text-align:right; background:rgba(56,189,248,0.04);">Stand Akhir</th>
                            <th style="padding:7px 8px; text-align:right; background:rgba(56,189,248,0.04);">Pemakaian &amp; Trend</th>
                            <th style="padding:7px 6px; text-align:center; background:rgba(56,189,248,0.04);">Foto</th>

                            <th style="padding:7px 8px; text-align:right; border-left:2px solid var(--border-color);">Total kWh</th>
                            <th style="padding:7px 10px; text-align:left;">Petugas &amp; Tgl</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($energyMonthlyRows as $row)
                            @php
                                $reg = $row->regular;
                                $ev  = $row->ev;
                            @endphp
                            <tr style="border-bottom:1px solid var(--border-color); font-size:0.83rem;">
                                <td style="padding:10px 12px; vertical-align:middle;">
                                    <div style="font-weight:700; color:var(--text-primary); white-space:nowrap;">{{ $row->periode_label }}</div>
                                    @if(($reg && $reg->is_special_case) || ($ev && $ev->is_special_case))
                                        <span style="font-size:0.65rem; color:#f59e0b; font-weight:700;">⚠️ Stand Khusus</span>
                                    @endif
                                </td>

                                {{-- KOLOM REGULER --}}
                                <td style="padding:10px 8px; text-align:right; font-family:monospace; color:var(--text-secondary); border-left:2px solid rgba(250,204,21,0.25);">
                                    {{ $reg ? $n($reg->stand_awal) : '—' }}
                                </td>
                                <td style="padding:10px 8px; text-align:right; font-family:monospace; font-weight:700; color:#facc15;">
                                    {{ $reg ? $n($reg->stand_akhir) : '—' }}
                                </td>
                                <td style="padding:10px 8px; text-align:right;">
                                    @if($reg)
                                        <div style="font-weight:800; color:var(--success); font-family:monospace; white-space:nowrap;">{{ $n($reg->pemakaian) }} kWh</div>
                                        <div style="margin-top:3px;">{!! $renderTrend($row->reg_diff, $row->reg_pct) !!}</div>
                                    @else
                                        <span style="color:var(--text-muted);">—</span>
                                    @endif
                                </td>
                                <td style="padding:10px 6px; text-align:center;">
                                    @if($reg && $reg->foto_url)
                                        <a href="#" data-lightbox="{{ $reg->foto_url }}" data-caption="Foto Listrik Reguler: {{ $tenant->nama_tenant }} ({{ $row->periode_label }})" style="display:inline-block;">
                                            <img src="{{ $reg->foto_url }}" alt="Foto Reguler" style="width:32px; height:32px; object-fit:cover; border-radius:5px; border:1px solid rgba(250,204,21,0.4);">
                                        </a>
                                    @else
                                        <span style="color:var(--text-muted); font-size:0.75rem;">—</span>
                                    @endif
                                </td>

                                {{-- KOLOM EV CHARGER --}}
                                <td style="padding:10px 8px; text-align:right; font-family:monospace; color:var(--text-secondary); border-left:2px solid rgba(56,189,248,0.25);">
                                    {{ $ev ? $n($ev->stand_awal) : '—' }}
                                </td>
                                <td style="padding:10px 8px; text-align:right; font-family:monospace; font-weight:700; color:#38bdf8;">
                                    {{ $ev ? $n($ev->stand_akhir) : '—' }}
                                </td>
                                <td style="padding:10px 8px; text-align:right;">
                                    @if($ev)
                                        <div style="font-weight:800; color:#38bdf8; font-family:monospace; white-space:nowrap;">{{ $n($ev->pemakaian) }} kWh</div>
                                        <div style="margin-top:3px;">{!! $renderTrend($row->ev_diff, $row->ev_pct) !!}</div>
                                    @else
                                        <span style="color:var(--text-muted);">—</span>
                                    @endif
                                </td>
                                <td style="padding:10px 6px; text-align:center;">
                                    @if($ev && $ev->foto_url)
                                        <a href="#" data-lightbox="{{ $ev->foto_url }}" data-caption="Foto Meter EV: {{ $tenant->nama_tenant }} ({{ $row->periode_label }})" style="display:inline-block;">
                                            <img src="{{ $ev->foto_url }}" alt="Foto EV" style="width:32px; height:32px; object-fit:cover; border-radius:5px; border:1px solid rgba(56,189,248,0.4);">
                                        </a>
                                    @else
                                        <span style="color:var(--text-muted); font-size:0.75rem;">—</span>
                                    @endif
                                </td>

                                {{-- KOLOM TOTAL & PETUGAS --}}
                                <td style="padding:10px 8px; text-align:right; border-left:2px solid var(--border-color);">
                                    @if($row->total_kwh !== null)
                                        <div style="font-weight:800; color:var(--text-primary); font-family:monospace; white-space:nowrap;">{{ $n($row->total_kwh) }} kWh</div>
                                        <div style="margin-top:3px;">{!! $renderTrend($row->total_diff, $row->total_pct) !!}</div>
                                    @else
                                        <span style="color:var(--text-muted);">—</span>
                                    @endif
                                </td>
                                <td style="padding:10px 10px;">
                                    <div style="font-size:0.78rem; font-weight:600; color:var(--text-primary);">{{ $row->petugas }}</div>
                                    <div style="font-size:0.7rem; color:var(--text-muted);">{{ $row->tanggal_catat?->format('d/m/Y') ?? '—' }}</div>
                                    @if($reg?->catatan && $reg->catatan !== 'Meteran EV Charger')
                                        <div style="font-size:0.68rem; color:var(--text-muted); margin-top:2px;" title="{{ $reg->catatan }}">📝 {{ \Illuminate\Support\Str::limit($reg->catatan, 24) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" style="padding:24px; text-align:center; color:var(--text-muted);">
                                    Belum ada riwayat pencatatan listrik untuk tenant ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <!-- TABEL STANDAR UNTUK UNIT TANPA EV CHARGER -->
                <table class="table" style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border-color); font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); text-align:left;">
                            <th style="padding:10px 12px;">Periode</th>
                            <th style="padding:10px 12px;">Tgl Catat</th>
                            <th style="padding:10px 12px; text-align:right;">Stand Awal</th>
                            <th style="padding:10px 12px; text-align:right;">Stand Akhir</th>
                            <th style="padding:10px 12px; text-align:right;">Pemakaian</th>
                            <th style="padding:10px 12px; text-align:right;">Trend vs Bln Lalu</th>
                            <th style="padding:10px 12px; text-align:center;">Foto Meter</th>
                            <th style="padding:10px 12px;">Petugas</th>
                            <th style="padding:10px 12px;">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($energyMonthlyRows as $row)
                            @php $er = $row->regular; @endphp
                            @if($er)
                                <tr style="border-bottom:1px solid var(--border-color); font-size:0.85rem;">
                                    <td style="padding:10px 12px; font-weight:600; color:var(--text-primary);">{{ $row->periode_label }}</td>
                                    <td style="padding:10px 12px; color:var(--text-secondary);">{{ $er->tanggal_catat?->format('d/m/Y') }}</td>
                                    <td style="padding:10px 12px; text-align:right; font-family:monospace;">{{ $n($er->stand_awal) }}</td>
                                    <td style="padding:10px 12px; text-align:right; font-family:monospace; font-weight:700; color:#facc15;">{{ $n($er->stand_akhir) }}</td>
                                    <td style="padding:10px 12px; text-align:right; font-weight:700; color:var(--success);">{{ $n($er->pemakaian) }} kWh</td>
                                    <td style="padding:10px 12px; text-align:right;">{!! $renderTrend($row->reg_diff, $row->reg_pct, 'kWh') !!}</td>
                                    <td style="padding:10px 12px; text-align:center;">
                                        @if($er->foto_url)
                                            <a href="#" data-lightbox="{{ $er->foto_url }}" data-caption="Foto Meter Listrik: {{ $tenant->nama_tenant }} ({{ $row->periode_label }})" style="display:inline-block;">
                                                <img src="{{ $er->foto_url }}" alt="Foto Meter" style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color);">
                                            </a>
                                        @else
                                            <span style="color:var(--text-muted); font-size:0.75rem;">—</span>
                                        @endif
                                    </td>
                                    <td style="padding:10px 12px; color:var(--text-secondary);">{{ $er->user?->name ?? '—' }}</td>
                                    <td style="padding:10px 12px; color:var(--text-muted); font-size:0.8rem;">{{ $er->catatan ?? '—' }}</td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="9" style="padding:24px; text-align:center; color:var(--text-muted);">
                                    Belum ada riwayat pencatatan listrik untuk tenant ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <!-- Riwayat Penggunaan Air Bulanan (Water Usage) -->
    <div style="margin-bottom:30px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="font-size:1.05rem; font-weight:700; color:#38bdf8; margin:0; display:flex; align-items:center; gap:8px;">
                <span>💧 Riwayat Penggunaan Air Bulanan (m³)</span>
                <span class="badge" style="background:rgba(56,189,248,0.12); color:#38bdf8; font-size:0.72rem; border:1px solid rgba(56,189,248,0.25);">
                    {{ $totalWaterMonths }} Bulan
                </span>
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
                        <th style="padding:10px 12px; text-align:right;">Trend vs Bln Lalu</th>
                        <th style="padding:10px 12px; text-align:center;">Foto Meter</th>
                        <th style="padding:10px 12px;">Petugas</th>
                        <th style="padding:10px 12px;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($waterMonthlyRows as $wRow)
                        @php $wr = $wRow->reading; @endphp
                        <tr style="border-bottom:1px solid var(--border-color); font-size:0.85rem;">
                            <td style="padding:10px 12px; font-weight:600; color:var(--text-primary);">{{ $wr->periode_label }}</td>
                            <td style="padding:10px 12px; color:var(--text-secondary);">{{ $wr->tanggal_catat?->format('d/m/Y') }}</td>
                            <td style="padding:10px 12px; text-align:right; font-family:monospace;">{{ $n($wr->stand_awal) }}</td>
                            <td style="padding:10px 12px; text-align:right; font-family:monospace; font-weight:700; color:#38bdf8;">{{ $n($wr->stand_akhir) }}</td>
                            <td style="padding:10px 12px; text-align:right; font-weight:700; color:var(--success);">{{ $n($wr->pemakaian) }} m³</td>
                            <td style="padding:10px 12px; text-align:right;">{!! $renderTrend($wRow->diff, $wRow->pct, 'm³') !!}</td>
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
                            <td colspan="9" style="padding:24px; text-align:center; color:var(--text-muted);">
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
