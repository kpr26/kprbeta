@extends('layouts.panel')

@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '—';
    $canManage = auth()->user()->isSuperAdmin() || auth()->user()->isSupervisor() || auth()->user()->isAdmin();
    $isSuperAdmin = auth()->user()->isSuperAdmin();
    $todayStr = \Carbon\Carbon::today()->translatedFormat('l, d F Y');
    $intervalDays = (int) round($startDate->diffInDays($endDate) + 1);
@endphp

@section('title', 'Logsheet Trafo & Ruang Pendingin')
@section('page-title', 'Trafo & Pendingin')
@section('page-subtitle', 'Pencatatan Parameter Transformator Trafo A, Trafo B, & Sistem Pendingin Ruangan (AC)')

@section('panel')
<style>
    input::-webkit-outer-spin-button,
    input::-webkit-inner-spin-button {
        -webkit-appearance: none !important;
        margin: 0 !important;
    }
    input[type=number] {
        -moz-appearance: textfield !important;
    }
    .badge-trip { background: rgba(239, 68, 68, 0.18); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); font-weight: 700; }
    .badge-alarm { background: rgba(249, 115, 22, 0.18); color: #f97316; border: 1px solid rgba(249, 115, 22, 0.4); font-weight: 700; }
    .badge-fanon { background: rgba(234, 179, 8, 0.18); color: #eab308; border: 1px solid rgba(234, 179, 8, 0.4); font-weight: 700; }
    .badge-fanoff { background: rgba(16, 185, 129, 0.18); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); }
    .badge-norm { background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.35); }
    .trafo-mode-btn {
        background: transparent;
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .trafo-mode-btn.is-active {
        background: #ef4444;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.35);
    }
    .kpr-chart-card {
        min-width: 0;
        overflow: hidden;
    }
    .trafo-desktop-table {
        display: block;
    }
    .trafo-mobile-cards {
        display: none;
        margin-top: 12px;
    }
    .trafo-mobile-checkall {
        display: none;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--text-secondary);
        cursor: pointer;
        margin: 0;
    }
    @media (max-width: 768px) {
        .trafo-desktop-table {
            display: none !important;
        }
        .trafo-mobile-cards {
            display: block !important;
        }
        .trafo-mobile-checkall {
            display: inline-flex !important;
        }
        .trafo-filter-form {
            width: 100%;
        }
        .trafo-filter-form input[type="date"] {
            flex: 1 1 130px;
            min-width: 0;
            width: auto !important;
        }
        .kpr-chart-card {
            padding: 12px !important;
        }
    }
</style>

<section class="panel" style="max-width:1300px; margin:0 auto;">
    {{-- Header Sub Menu --}}
    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:16px;">
        <div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:1.4rem;">⚡</span>
                <h2 style="margin:0; font-size:1.35rem;">Sub Menu: Trafo &amp; Ruang Pendingin</h2>
            </div>
            <p style="color:var(--text-secondary); margin:4px 0 0; font-size:0.88rem;">
                Monitoring harian suhu 3 channel, status operasional, noise, VRT, TCU Trafo A &amp; B, serta sistem pendingin ruangan (AC).
            </p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <a href="{{ route('public-area.index') }}" class="btn btn-sm">
                ← Menu Public Area
            </a>
            <a href="{{ route('public-area.water.index') }}" class="btn btn-sm" style="background:rgba(56,189,248,0.12); color:#38bdf8; border:1px solid rgba(56,189,248,0.3);">
                💧 Water Meter
            </a>
            <a href="{{ route('public-area.lvsb.index') }}" class="btn btn-sm" style="background:rgba(251,191,36,0.12); color:#fbbf24; border:1px solid rgba(251,191,36,0.3);">
                ⚡ LVSB
            </a>
            <a href="{{ route('public-area.mvsb.index') }}" class="btn btn-sm" style="background:rgba(168,85,247,0.12); color:#c084fc; border:1px solid rgba(168,85,247,0.3);">
                ⚡ MVSB
            </a>

            @if ($isSuperAdmin)
                <a href="{{ route('public-area.manual.trafo') }}" class="btn btn-sm" style="background:rgba(234,179,8,0.18); color:#facc15; border:1px solid rgba(234,179,8,0.45); font-weight:700; display:inline-flex; align-items:center; gap:6px;" title="Input data back date secara manual (Khusus Super Admin)">
                    <span>📅 Input Back Date (Terlewat)</span>
                </a>
            @endif

            @if ($canManage)
                <a href="{{ route('public-area.trafo.excel', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString(), 'preset' => $preset]) }}" class="btn btn-excel btn-sm" title="Export Excel Rekapitulasi Data Trafo">
                    <svg viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z"/><path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z"/></svg>Export to Excel
                </a>
                <a href="{{ route('public-area.trafo.pdf', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString(), 'preset' => $preset]) }}" target="_blank" class="btn btn-pdf btn-sm" title="Export PDF Rekapitulasi Data (Grafik & Tabel)">
                    <svg viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;"><path fill-rule="evenodd" d="M5 2.75C5 1.784 5.784 1 6.75 1h6.5c.966 0 1.75.784 1.75 1.75v3.552c.377.046.752.097 1.126.153A2.212 2.212 0 0 1 18 8.653v4.097A2.25 2.25 0 0 1 15.75 15h-.241l.305 1.984A1.75 1.75 0 0 1 14.084 19H5.915a1.75 1.75 0 0 1-1.73-2.016L4.492 15H4.25A2.25 2.25 0 0 1 2 12.75V8.653c0-1.082.775-2.034 1.874-2.198.374-.056.75-.107 1.127-.153L5 6.25v-3.5Zm8.5 3.397a41.533 41.533 0 0 0-7 0V2.75a.25.25 0 0 1 .25-.25h6.5a.25.25 0 0 1 .25.25v3.397ZM6.608 12.5a.25.25 0 0 0-.247.212l-.693 4.5a.25.25 0 0 0 .247.288h8.17a.25.25 0 0 0 .246-.288l-.692-4.5a.25.25 0 0 0-.247-.212H6.608Z" clip-rule="evenodd"/></svg>Export to PDF
                </a>
            @endif
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- INFORMASI PENTING BATAS SUHU OPERASIONAL TRAFO                         --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="background:linear-gradient(135deg, rgba(239,68,68,0.08) 0%, rgba(249,115,22,0.08) 50%, rgba(234,179,8,0.08) 100%); border:1px solid rgba(239,68,68,0.28); border-radius:12px; padding:16px 20px; margin-bottom:20px; box-shadow:0 4px 15px rgba(0,0,0,0.15);">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
            <span style="font-size:1.2rem;">⚠️</span>
            <strong style="font-size:0.95rem; color:var(--text-primary); text-transform:uppercase; letter-spacing:0.04em;">
                Informasi Penting Batas Suhu Operasional Trafo
            </strong>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap:12px;">
            <div style="background:var(--bg-card); border-left:4px solid #ef4444; border-radius:6px; padding:10px 14px;">
                <div style="font-size:0.75rem; color:var(--text-muted); font-weight:700;">BATAS KRITIS (TRIP)</div>
                <div style="font-size:1.1rem; font-weight:800; color:#ef4444; margin:2px 0;">Suhu ≥ 135 °C</div>
                <div style="font-size:0.75rem; color:var(--text-secondary);">Pemutusan otomatis sistem / Trip</div>
            </div>
            <div style="background:var(--bg-card); border-left:4px solid #f97316; border-radius:6px; padding:10px 14px;">
                <div style="font-size:0.75rem; color:var(--text-muted); font-weight:700;">PERINGATAN (ALARM)</div>
                <div style="font-size:1.1rem; font-weight:800; color:#f97316; margin:2px 0;">Suhu ≥ 120 °C</div>
                <div style="font-size:0.75rem; color:var(--text-secondary);">Alarm peringatan suhu tinggi berbunyi</div>
            </div>
            <div style="background:var(--bg-card); border-left:4px solid #eab308; border-radius:6px; padding:10px 14px;">
                <div style="font-size:0.75rem; color:var(--text-muted); font-weight:700;">KIPAS MENYALA (FAN ON)</div>
                <div style="font-size:1.1rem; font-weight:800; color:#eab308; margin:2px 0;">Suhu ≥ 90 °C</div>
                <div style="font-size:0.75rem; color:var(--text-secondary);">Kipas pendingin paksa otomatis aktif</div>
            </div>
            <div style="background:var(--bg-card); border-left:4px solid #10b981; border-radius:6px; padding:10px 14px;">
                <div style="font-size:0.75rem; color:var(--text-muted); font-weight:700;">KIPAS MATI (FAN OFF)</div>
                <div style="font-size:1.1rem; font-weight:800; color:#10b981; margin:2px 0;">Suhu ≤ 70 °C</div>
                <div style="font-size:0.75rem; color:var(--text-secondary);">Suhu aman normal, kipas pendingin padam</div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- TOOLBAR FILTER INTERVAL DATA                                           --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:14px 18px; margin-bottom:20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <span style="font-size:0.75rem; text-transform:uppercase; font-weight:700; color:var(--text-muted); letter-spacing:0.04em;">Preset Interval:</span>
                <a href="{{ route('public-area.trafo.index') }}" class="btn btn-sm {{ empty($preset) && !request()->filled('start_date') ? 'btn-primary' : '' }}" style="{{ empty($preset) && !request()->filled('start_date') ? 'background:#ef4444; color:#fff;' : 'background:var(--bg-card-subtle); border:1px solid var(--border); color:var(--text-secondary);' }} font-size:0.78rem; padding:4px 10px;">
                    Bulan Ini
                </a>
                <a href="{{ route('public-area.trafo.index', ['preset' => '3m']) }}" class="btn btn-sm" style="{{ $preset === '3m' ? 'background:#ef4444; color:#fff;' : 'background:var(--bg-card-subtle); border:1px solid var(--border); color:var(--text-secondary);' }} font-size:0.78rem; padding:4px 10px;">
                    3 Bulan
                </a>
                <a href="{{ route('public-area.trafo.index', ['preset' => '6m']) }}" class="btn btn-sm" style="{{ $preset === '6m' ? 'background:#ef4444; color:#fff;' : 'background:var(--bg-card-subtle); border:1px solid var(--border); color:var(--text-secondary);' }} font-size:0.78rem; padding:4px 10px;">
                    6 Bulan
                </a>
                <a href="{{ route('public-area.trafo.index', ['preset' => '12m']) }}" class="btn btn-sm" style="{{ in_array($preset, ['12m', '1y'], true) ? 'background:#ef4444; color:#fff;' : 'background:var(--bg-card-subtle); border:1px solid var(--border); color:var(--text-secondary);' }} font-size:0.78rem; padding:4px 10px;">
                    1 Tahun (Maks)
                </a>
            </div>

            <form method="GET" action="{{ route('public-area.trafo.index') }}" class="trafo-filter-form" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:0;">
                <span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Rentang:</span>
                <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}" max="{{ today()->toDateString() }}" class="input" style="padding:4px 8px; font-size:0.8rem; width:135px;" title="Tanggal Mulai">
                <span style="color:var(--text-muted); font-size:0.8rem;">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}" max="{{ today()->toDateString() }}" class="input" style="padding:4px 8px; font-size:0.8rem; width:135px;" title="Tanggal Selesai">
                <button type="submit" class="btn btn-sm btn-primary" style="padding:5px 12px; font-size:0.8rem; background:#ef4444; border-color:#ef4444;">
                    Filter
                </button>
            </form>
        </div>

        {{-- Active Interval Info Pill --}}
        <div style="margin-top:10px; padding-top:8px; border-top:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; font-size:0.78rem;">
            <div style="color:var(--text-secondary); display:flex; align-items:center; gap:6px;">
                <span style="display:inline-block; width:6px; height:6px; border-radius:50%; background:#ef4444;"></span>
                <span>Interval Aktif: <strong style="color:var(--text-primary);">{{ $startDate->translatedFormat('d M Y') }} s/d {{ $endDate->translatedFormat('d M Y') }}</strong> ({{ $intervalDays }} hari)</span>
            </div>
            <span style="color:var(--text-muted); font-size:0.74rem;">* Ekspor Excel &amp; PDF otomatis mengikuti interval aktif (maksimal 12 bulan / 1 tahun).</span>
        </div>
    </div>

    {{-- Pill Mode Offline Khusus Teknisi --}}
    @if(auth()->user()->role === 'teknisi')
        <div style="display:inline-flex; align-items:center; gap:8px; background:rgba(200,170,110,0.06); border:1px solid rgba(200,170,110,0.22); border-radius:20px; padding:4px 12px; margin-bottom:16px; font-size:0.78rem; color:var(--text-secondary);">
            <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:#10b981; box-shadow:0 0 6px #10b981;"></span>
            <span><strong style="color:var(--accent-light);">Mode Offline Aktif:</strong> Data Trafo &amp; foto TCU tersimpan otomatis di HP saat sinyal terputus dan tersinkron saat online.</span>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- STATUS HARI INI CARD                                                   --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:18px 20px; margin-bottom:20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:{{ $todayReading ? '#10b981' : '#f59e0b' }}; box-shadow:0 0 6px {{ $todayReading ? '#10b981' : '#f59e0b' }};"></span>
                    <strong style="font-size:1.02rem;">Status Hari Ini: {{ $todayStr }}</strong>
                </div>
                <div style="font-size:0.85rem; color:var(--text-secondary); margin-top:4px;">
                    @if($todayReading)
                        Logsheet Trafo hari ini telah dicatat oleh <b>{{ $todayReading->user?->name ?? 'Teknisi' }}</b>
                        pukul {{ $todayReading->updated_at->format('H:i') }} WIB.
                        @php
                            $thA = $todayReading->thresholdTrafoA();
                            $thB = $todayReading->thresholdTrafoB();
                        @endphp
                        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-top:6px;">
                            <span class="badge" style="background:{{ $thA['bg'] }}; color:{{ $thA['color'] }}; border:1px solid {{ $thA['border'] }}; font-size:0.75rem;">
                                Trafo A: Max {{ $n($todayReading->maxSuhuTrafoA(), 1) }}°C ({{ $thA['label'] }})
                            </span>
                            <span class="badge" style="background:{{ $thB['bg'] }}; color:{{ $thB['color'] }}; border:1px solid {{ $thB['border'] }}; font-size:0.75rem;">
                                Trafo B: Max {{ $n($todayReading->maxSuhuTrafoB(), 1) }}°C ({{ $thB['label'] }})
                            </span>
                            <span class="badge badge-norm" style="font-size:0.75rem;">
                                AC: Ruang {{ $n($todayReading->ac_suhu_ruangan, 1) }}°C / Set {{ $n($todayReading->ac_set_point_suhu, 1) }}°C
                            </span>
                        </div>
                    @else
                        Belum ada pencatatan data Trafo A, Trafo B, dan AC untuk hari ini.
                    @endif
                </div>
            </div>

            <div>
                @if($todayReading)
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="{{ route('public-area.trafo.show', $todayReading) }}" class="btn btn-sm">
                            Lihat Detail
                        </a>
                        @if($isSuperAdmin)
                            <a href="{{ route('public-area.trafo.edit', $todayReading) }}" class="btn btn-sm btn-primary" style="background:#ef4444; border-color:#ef4444;">
                                ✏️ Edit Data Hari Ini
                            </a>
                        @endif
                    </div>
                @else
                    <a href="{{ route('public-area.trafo.create') }}" class="btn btn-sm btn-primary" style="background:#ef4444; border-color:#ef4444; font-weight:700; padding:8px 16px;">
                        ⚡ Catat Logsheet Trafo Hari Ini
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- STATS METRIC CARDS                                                     --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap:16px; margin-bottom:24px;">
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Rata-rata Suhu Trafo A</div>
            <div style="font-size:1.6rem; font-weight:800; color:#ef4444; margin:6px 0;">
                {{ $n($stats['avg_suhu_a'], 1) }} <small style="font-size:0.85rem; color:var(--text-muted);">°C</small>
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary);">
                Dari {{ $stats['total_hari'] }} hari pencatatan pada interval ini
            </div>
        </div>

        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Rata-rata Suhu Trafo B</div>
            <div style="font-size:1.6rem; font-weight:800; color:#f97316; margin:6px 0;">
                {{ $n($stats['avg_suhu_b'], 1) }} <small style="font-size:0.85rem; color:var(--text-muted);">°C</small>
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary);">
                Dari {{ $stats['total_hari'] }} hari pencatatan pada interval ini
            </div>
        </div>

        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Rata-rata Suhu Ruang AC</div>
            <div style="font-size:1.6rem; font-weight:800; color:#38bdf8; margin:6px 0;">
                {{ $n($stats['avg_suhu_ruang'], 1) }} <small style="font-size:0.85rem; color:var(--text-muted);">°C</small>
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary);">
                Kondisi pendingin ruangan trafo
            </div>
        </div>

        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.75rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Indikator Peringatan</div>
            <div style="display:flex; align-items:center; gap:8px; margin:8px 0;">
                <span class="badge {{ $stats['count_trip'] > 0 ? 'badge-trip' : 'badge-fanoff' }}" style="font-size:0.75rem;">
                    Trip: {{ $stats['count_trip'] }}
                </span>
                <span class="badge {{ $stats['count_alarm'] > 0 ? 'badge-alarm' : 'badge-fanoff' }}" style="font-size:0.75rem;">
                    Alarm: {{ $stats['count_alarm'] }}
                </span>
                <span class="badge {{ $stats['count_fan_on'] > 0 ? 'badge-fanon' : 'badge-fanoff' }}" style="font-size:0.75rem;">
                    Fan On: {{ $stats['count_fan_on'] }}
                </span>
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary);">
                {{ $stats['count_trip'] === 0 && $stats['count_alarm'] === 0 ? '✓ Kondisi temperatur aman terkendali' : 'Perlu perhatian khusus terhadap lonjakan suhu' }}
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- GRAFIK TREN SUHU TERPISAH (TRAFO A & TRAFO B VS SUHU RUANGAN AC)       --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    @if(count($chartLabels) > 0)
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:18px 20px; margin-bottom:24px; box-shadow:var(--shadow-sm);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
                <div>
                    <h3 style="margin:0; font-size:1.06rem; font-weight:700; display:flex; align-items:center; gap:8px;">
                        <span>📈</span> Grafik Tren Suhu Trafo A &amp; Trafo B vs Suhu Ruangan (°C)
                    </h3>
                    <p style="margin:4px 0 0; font-size:0.78rem; color:var(--text-secondary);">
                        Grafik Trafo A dan Trafo B dipisahkan agar lebih mudah dianalisis; setiap grafik tetap menampilkan <b>Suhu Ruangan AC tercatat (°C)</b>.
                    </p>
                </div>

                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <div style="display:inline-flex; background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:8px; padding:2px;" role="group" aria-label="Mode Tampilan Grafik Trafo">
                        <button type="button" class="btn btn-sm trafo-mode-btn is-active" data-chart-mode="max" style="font-size:0.74rem; padding:4px 10px; border-radius:6px; border:none; font-weight:700;">
                            Suhu Max + Ruang
                        </button>
                        <button type="button" class="btn btn-sm trafo-mode-btn" data-chart-mode="channels" style="font-size:0.74rem; padding:4px 10px; border-radius:6px; border:none; font-weight:600;">
                            Detail Ch 1-3 + Ruang
                        </button>
                    </div>
                    <span style="font-size:0.73rem; color:var(--text-muted);">
                        Batas: <b style="color:#eab308;">Fan On 90°C</b> · <b style="color:#f97316;">Alarm 120°C</b> · <b style="color:#ef4444;">Trip 135°C</b>
                    </span>
                </div>
            </div>

            @if(count($chartLabels) === 1)
                <div style="font-size:0.75rem; color:var(--text-muted); background:var(--bg-card-subtle); border:1px dashed var(--border); border-radius:8px; padding:8px 12px; margin-bottom:14px;">
                    ℹ️ Saat ini terdapat 1 hari data pada interval terpilih. Garis tren kontinu akan terbentuk otomatis saat tersedia minimal 2 hari pencatatan.
                </div>
            @endif

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 440px), 1fr)); gap:18px;">
                {{-- GRAFIK 1: TRAFO A & SUHU RUANGAN AC --}}
                <div class="kpr-chart-card" style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:12px; padding:16px; display:flex; flex-direction:column;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid var(--border);">
                        <div style="display:flex; align-items:center; gap:9px;">
                            <span style="display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:7px; background:rgba(239,68,68,0.16); color:#ef4444; font-size:0.85rem; font-weight:800;">A</span>
                            <div>
                                <strong style="font-size:0.94rem; color:var(--text-primary); display:block; line-height:1.2;">Tren Suhu Trafo A &amp; Ruang AC (°C)</strong>
                                <span style="font-size:0.72rem; color:var(--text-muted);">Monitoring suhu Trafo A terhadap suhu ruangan AC</span>
                            </div>
                        </div>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <span class="badge" style="background:rgba(239,68,68,0.14); color:#ef4444; border:1px solid rgba(239,68,68,0.3); font-size:0.72rem; font-weight:700;">
                                Avg: {{ $n($stats['avg_suhu_a'], 1) }}°C
                            </span>
                            <span class="badge" style="background:rgba(56,189,248,0.14); color:#38bdf8; border:1px solid rgba(56,189,248,0.3); font-size:0.72rem; font-weight:700;">
                                Ruang: {{ $n($stats['avg_suhu_ruang'], 1) }}°C
                            </span>
                        </div>
                    </div>
                    <div id="chart-trafo-a" style="min-height:290px;"></div>
                </div>

                {{-- GRAFIK 2: TRAFO B & SUHU RUANGAN AC --}}
                <div class="kpr-chart-card" style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:12px; padding:16px; display:flex; flex-direction:column;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid var(--border);">
                        <div style="display:flex; align-items:center; gap:9px;">
                            <span style="display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:7px; background:rgba(249,115,22,0.16); color:#f97316; font-size:0.85rem; font-weight:800;">B</span>
                            <div>
                                <strong style="font-size:0.94rem; color:var(--text-primary); display:block; line-height:1.2;">Tren Suhu Trafo B &amp; Ruang AC (°C)</strong>
                                <span style="font-size:0.72rem; color:var(--text-muted);">Monitoring suhu Trafo B terhadap suhu ruangan AC</span>
                            </div>
                        </div>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <span class="badge" style="background:rgba(249,115,22,0.14); color:#f97316; border:1px solid rgba(249,115,22,0.3); font-size:0.72rem; font-weight:700;">
                                Avg: {{ $n($stats['avg_suhu_b'], 1) }}°C
                            </span>
                            <span class="badge" style="background:rgba(56,189,248,0.14); color:#38bdf8; border:1px solid rgba(56,189,248,0.3); font-size:0.72rem; font-weight:700;">
                                Ruang: {{ $n($stats['avg_suhu_ruang'], 1) }}°C
                            </span>
                        </div>
                    </div>
                    <div id="chart-trafo-b" style="min-height:290px;"></div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- TABEL RIWAYAT LOGSHEET TRAFO                                           --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:18px 20px; box-shadow:var(--shadow-sm);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
            <div>
                <h3 style="margin:0; font-size:1.08rem; font-weight:700;">Riwayat Pencatatan Logsheet Trafo</h3>
                <span style="font-size:0.78rem; color:var(--text-muted);">
                    Periode: {{ $startDate->translatedFormat('d M Y') }} s/d {{ $endDate->translatedFormat('d M Y') }} ({{ $rows->count() }} data)
                </span>
            </div>

            @if($isSuperAdmin && $rows->count() > 0)
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <label class="trafo-mobile-checkall">
                        <input type="checkbox" id="check-all-mobile" style="accent-color:#ef4444; cursor:pointer; width:16px; height:16px;">
                        <span>Pilih Semua</span>
                    </label>
                    <div id="bulk-actions-bar" style="display:none; align-items:center; gap:8px; background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.3); border-radius:8px; padding:6px 12px; flex-wrap:wrap;">
                        <span style="font-size:0.78rem; font-weight:700; color:var(--text-secondary);">
                            <span id="bulk-selected-count">0</span> data dipilih:
                        </span>
                        <button type="button" class="btn btn-sm btn-success" id="btn-bulk-verify" style="font-size:0.75rem; padding:4px 10px;">
                            ✓ Verifikasi Masal
                        </button>
                        <button type="button" class="btn btn-sm btn-danger" id="btn-bulk-destroy" style="font-size:0.75rem; padding:4px 10px;">
                            🗑️ Hapus Masal
                        </button>
                    </div>
                </div>
            @endif
        </div>

        @if($rows->isEmpty())
            <div style="text-align:center; padding:36px 16px; color:var(--text-muted); font-size:0.9rem;">
                Belum ada data pencatatan Logsheet Trafo pada interval tanggal terpilih.
            </div>
        @else
            {{-- Navigasi Paginasi Halaman Atas (Maksimal 10 Data per Halaman) --}}
            <div class="kpr-pagination-top" id="trafo-pagination-top"></div>

            {{-- Tabel Desktop (Tampil >= 769px) --}}
            <div class="trafo-desktop-table">
                <div class="table-wrap">
                    <table class="log-table">
                        <thead>
                            <tr>
                                @if($isSuperAdmin)
                                    <th class="c" style="width:40px;">
                                        <input type="checkbox" id="check-all" style="accent-color:#ef4444; cursor:pointer; width:16px; height:16px;" title="Pilih Semua">
                                    </th>
                                @endif
                                <th class="l">Tanggal</th>
                                <th class="l">Trafo A (Suhu &amp; Status)</th>
                                <th class="l">Trafo B (Suhu &amp; Status)</th>
                                <th class="l">AC Ruangan</th>
                                <th class="c">Dokumentasi Foto</th>
                                <th class="l">Petugas</th>
                                <th class="c">Status</th>
                                <th class="c" style="min-width:120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $r)
                                @php
                                    $thA = $r->thresholdTrafoA();
                                    $thB = $r->thresholdTrafoB();
                                @endphp
                                <tr class="trafo-table-row">
                                    @if($isSuperAdmin)
                                        <td class="c" style="vertical-align:middle;">
                                            <input type="checkbox" name="bulk_ids[]" value="{{ $r->id }}" class="bulk-item-check trafo-desktop-check" data-id="{{ $r->id }}" data-tanggal="{{ $r->tanggal->toDateString() }}" style="accent-color:#ef4444; cursor:pointer; width:16px; height:16px;">
                                        </td>
                                    @endif
                                    <td class="l" style="white-space:nowrap;">
                                        <div style="font-weight:700; color:var(--text-primary);">{{ $r->tanggal->translatedFormat('d M Y') }}</div>
                                        <div style="font-size:0.72rem; color:var(--text-muted);">{{ $r->tanggal->translatedFormat('l') }}</div>
                                    </td>

                                    {{-- Trafo A --}}
                                    <td class="l" style="white-space:normal; min-width:190px;">
                                        <div style="display:flex; align-items:center; gap:6px; margin-bottom:4px; flex-wrap:wrap;">
                                            <span class="badge" style="background:{{ $thA['bg'] }}; color:{{ $thA['color'] }}; border:1px solid {{ $thA['border'] }}; font-size:0.72rem;">
                                                Max {{ $n($r->maxSuhuTrafoA(), 1) }}°C
                                            </span>
                                            <span style="font-size:0.72rem; font-weight:600; color:{{ $r->trafo_a_status === 'Aktif' ? '#10b981' : '#ef4444' }};">
                                                ● {{ $r->trafo_a_status }}
                                            </span>
                                        </div>
                                        <div style="font-size:0.74rem; color:var(--text-secondary); line-height:1.4;">
                                            Ch1: <b>{{ $n($r->trafo_a_suhu_ch1, 1) }}</b> · Ch2: <b>{{ $n($r->trafo_a_suhu_ch2, 1) }}</b> · Ch3: <b>{{ $n($r->trafo_a_suhu_ch3, 1) }}</b> °C
                                        </div>
                                        <div style="font-size:0.7rem; color:var(--text-muted); margin-top:2px;">
                                            Noise: {{ $r->trafo_a_noise }} · VRT: {{ $r->trafo_a_vrt_status }} ({{ $r->trafo_a_vrt_mode }})
                                        </div>
                                    </td>

                                    {{-- Trafo B --}}
                                    <td class="l" style="white-space:normal; min-width:190px;">
                                        <div style="display:flex; align-items:center; gap:6px; margin-bottom:4px; flex-wrap:wrap;">
                                            <span class="badge" style="background:{{ $thB['bg'] }}; color:{{ $thB['color'] }}; border:1px solid {{ $thB['border'] }}; font-size:0.72rem;">
                                                Max {{ $n($r->maxSuhuTrafoB(), 1) }}°C
                                            </span>
                                            <span style="font-size:0.72rem; font-weight:600; color:{{ $r->trafo_b_status === 'Aktif' ? '#10b981' : '#ef4444' }};">
                                                ● {{ $r->trafo_b_status }}
                                            </span>
                                        </div>
                                        <div style="font-size:0.74rem; color:var(--text-secondary); line-height:1.4;">
                                            Ch1: <b>{{ $n($r->trafo_b_suhu_ch1, 1) }}</b> · Ch2: <b>{{ $n($r->trafo_b_suhu_ch2, 1) }}</b> · Ch3: <b>{{ $n($r->trafo_b_suhu_ch3, 1) }}</b> °C
                                        </div>
                                        <div style="font-size:0.7rem; color:var(--text-muted); margin-top:2px;">
                                            Noise: {{ $r->trafo_b_noise }} · VRT: {{ $r->trafo_b_vrt_status }} ({{ $r->trafo_b_vrt_mode }})
                                        </div>
                                    </td>

                                    {{-- AC Ruangan --}}
                                    <td class="l" style="white-space:nowrap;">
                                        <div style="font-size:0.8rem; font-weight:700; color:var(--text-primary);">
                                            Ruang: {{ $n($r->ac_suhu_ruangan, 1) }}°C
                                        </div>
                                        <div style="font-size:0.72rem; color:var(--text-muted);">
                                            Set: {{ $n($r->ac_set_point_suhu, 1) }}°C · Mode: {{ $r->ac_mode }}
                                        </div>
                                        <div style="font-size:0.7rem; color:var(--text-secondary);">
                                            {{ $r->ac_unit_beroperasi }} Unit Operasi ({{ $r->ac_status }})
                                        </div>
                                    </td>

                                    {{-- Foto --}}
                                    <td class="c" style="white-space:nowrap;">
                                        <div style="display:flex; justify-content:center; gap:6px;">
                                            @if($r->trafo_a_foto_tcu)
                                                <a href="{{ asset('storage/'.$r->trafo_a_foto_tcu) }}" data-lightbox="{{ asset('storage/'.$r->trafo_a_foto_tcu) }}" data-caption="TCU Trafo A — {{ $r->tanggal->format('d/m/Y') }}" class="btn btn-sm" style="padding:2px 6px; font-size:0.7rem;" title="Lihat Foto TCU Trafo A">
                                                    📷 TCU A
                                                </a>
                                            @endif
                                            @if($r->trafo_b_foto_tcu)
                                                <a href="{{ asset('storage/'.$r->trafo_b_foto_tcu) }}" data-lightbox="{{ asset('storage/'.$r->trafo_b_foto_tcu) }}" data-caption="TCU Trafo B — {{ $r->tanggal->format('d/m/Y') }}" class="btn btn-sm" style="padding:2px 6px; font-size:0.7rem;" title="Lihat Foto TCU Trafo B">
                                                    📷 TCU B
                                                </a>
                                            @endif
                                            @if($r->ac_foto_remote)
                                                <a href="{{ asset('storage/'.$r->ac_foto_remote) }}" data-lightbox="{{ asset('storage/'.$r->ac_foto_remote) }}" data-caption="Remote AC Ruang Trafo — {{ $r->tanggal->format('d/m/Y') }}" class="btn btn-sm" style="padding:2px 6px; font-size:0.7rem;" title="Lihat Foto Remote AC">
                                                    📷 AC
                                                </a>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Petugas --}}
                                    <td class="l" style="white-space:nowrap;">
                                        <div style="font-weight:600; color:var(--text-primary);">{{ $r->user?->name ?? 'User Terhapus' }}</div>
                                        <div style="font-size:0.72rem; color:var(--text-muted);">{{ $r->created_at?->format('H:i') ? $r->created_at->format('H:i') . ' WIB' : '—' }}</div>
                                    </td>

                                    {{-- Status Verifikasi --}}
                                    <td class="c" style="white-space:nowrap;">
                                        @if ($r->isVerified())
                                            <span class="badge badge-ok" style="font-size:0.72rem;" title="Diverifikasi {{ $r->verifier?->name ? 'oleh ' . $r->verifier->name : 'Otomatis' }} pada {{ $r->verified_at?->format('d/m/Y H:i') }}">
                                                ✓ Terverifikasi
                                            </span>
                                        @else
                                            <span class="badge badge-wait" style="font-size:0.72rem;">Menunggu</span>
                                        @endif
                                    </td>

                                    {{-- Aksi --}}
                                    <td class="c" style="white-space:nowrap;">
                                        <div style="display:flex; justify-content:center; gap:4px;">
                                            <a href="{{ route('public-area.trafo.show', $r) }}" class="btn btn-sm" style="padding:3px 8px; font-size:0.74rem;">
                                                Detail
                                            </a>

                                            @if($isSuperAdmin)
                                                <a href="{{ route('public-area.trafo.edit', $r) }}" class="btn btn-sm" style="padding:3px 8px; font-size:0.74rem;">
                                                    Edit
                                                </a>
                                            @endif

                                            @if($canManage && $r->needsVerification())
                                                <form method="POST" action="{{ route('public-area.trafo.verify', $r) }}" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success" style="padding:3px 8px; font-size:0.74rem;">
                                                        ✓ Verif
                                                    </button>
                                                </form>
                                            @endif

                                            @if($isSuperAdmin)
                                                <form method="POST" action="{{ route('public-area.trafo.destroy', $r) }}" style="display:inline;" onsubmit="return confirm('Hapus permanen logsheet Trafo tanggal {{ $r->tanggal->translatedFormat('d F Y') }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" style="padding:3px 8px; font-size:0.74rem;">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile & APK Cards (Tampil <= 768px) --}}
            <div class="trafo-mobile-cards">
                @foreach($rows as $r)
                    @php
                        $thA = $r->thresholdTrafoA();
                        $thB = $r->thresholdTrafoB();
                    @endphp
                    <div class="trafo-mobile-card" style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:10px; padding:14px; margin-bottom:12px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; gap:8px;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                @if($isSuperAdmin)
                                    <input type="checkbox" name="bulk_ids[]" value="{{ $r->id }}" class="bulk-item-check trafo-mobile-check" data-id="{{ $r->id }}" data-tanggal="{{ $r->tanggal->toDateString() }}" style="accent-color:#ef4444; cursor:pointer; width:17px; height:17px;">
                                @endif
                                <div>
                                    <strong style="color:var(--text-primary); font-size:0.9rem;">{{ $r->tanggal->translatedFormat('D, d M Y') }}</strong>
                                    <div style="font-size:0.72rem; color:var(--text-muted);">Oleh {{ $r->user?->name ?? 'User Terhapus' }} · {{ $r->created_at?->format('H:i') ? $r->created_at->format('H:i') . ' WIB' : '—' }}</div>
                                </div>
                            </div>
                            <div>
                                @if ($r->isVerified())
                                    <span class="badge badge-ok" style="font-size:0.7rem;">✓ Terverifikasi</span>
                                @else
                                    <span class="badge badge-wait" style="font-size:0.7rem;">Menunggu</span>
                                @endif
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin:10px 0; font-size:0.78rem;">
                            <div style="background:var(--bg-card); padding:8px; border-radius:6px; border:1px solid var(--border); min-width:0;">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:4px;">
                                    <span style="font-size:0.7rem; color:var(--text-muted); font-weight:700;">TRAFO A</span>
                                    <span style="font-size:0.68rem; font-weight:700; color:{{ $r->trafo_a_status === 'Aktif' ? '#10b981' : '#ef4444' }};">● {{ $r->trafo_a_status }}</span>
                                </div>
                                <div style="font-weight:700; color:{{ $thA['color'] }}; margin:2px 0;">Max {{ $n($r->maxSuhuTrafoA(), 1) }}°C</div>
                                <div style="font-size:0.7rem; color:var(--text-secondary);">Ch1: {{ $n($r->trafo_a_suhu_ch1, 1) }} | Ch2: {{ $n($r->trafo_a_suhu_ch2, 1) }} | Ch3: {{ $n($r->trafo_a_suhu_ch3, 1) }}</div>
                            </div>

                            <div style="background:var(--bg-card); padding:8px; border-radius:6px; border:1px solid var(--border); min-width:0;">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:4px;">
                                    <span style="font-size:0.7rem; color:var(--text-muted); font-weight:700;">TRAFO B</span>
                                    <span style="font-size:0.68rem; font-weight:700; color:{{ $r->trafo_b_status === 'Aktif' ? '#10b981' : '#ef4444' }};">● {{ $r->trafo_b_status }}</span>
                                </div>
                                <div style="font-weight:700; color:{{ $thB['color'] }}; margin:2px 0;">Max {{ $n($r->maxSuhuTrafoB(), 1) }}°C</div>
                                <div style="font-size:0.7rem; color:var(--text-secondary);">Ch1: {{ $n($r->trafo_b_suhu_ch1, 1) }} | Ch2: {{ $n($r->trafo_b_suhu_ch2, 1) }} | Ch3: {{ $n($r->trafo_b_suhu_ch3, 1) }}</div>
                            </div>
                        </div>

                        <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:10px;">
                            ❄️ <b>AC:</b> Ruang {{ $n($r->ac_suhu_ruangan, 1) }}°C · Set {{ $n($r->ac_set_point_suhu, 1) }}°C · {{ $r->ac_unit_beroperasi }} Unit ({{ $r->ac_mode }})
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                @if($r->trafo_a_foto_tcu)
                                    <a href="{{ asset('storage/'.$r->trafo_a_foto_tcu) }}" data-lightbox="{{ asset('storage/'.$r->trafo_a_foto_tcu) }}" data-caption="TCU Trafo A — {{ $r->tanggal->format('d/m/Y') }}" class="btn btn-sm" style="font-size:0.7rem; padding:2px 6px;">📷 TCU A</a>
                                @endif
                                @if($r->trafo_b_foto_tcu)
                                    <a href="{{ asset('storage/'.$r->trafo_b_foto_tcu) }}" data-lightbox="{{ asset('storage/'.$r->trafo_b_foto_tcu) }}" data-caption="TCU Trafo B — {{ $r->tanggal->format('d/m/Y') }}" class="btn btn-sm" style="font-size:0.7rem; padding:2px 6px;">📷 TCU B</a>
                                @endif
                                @if($r->ac_foto_remote)
                                    <a href="{{ asset('storage/'.$r->ac_foto_remote) }}" data-lightbox="{{ asset('storage/'.$r->ac_foto_remote) }}" data-caption="Remote AC Ruang Trafo — {{ $r->tanggal->format('d/m/Y') }}" class="btn btn-sm" style="font-size:0.7rem; padding:2px 6px;">📷 AC</a>
                                @endif
                            </div>

                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <a href="{{ route('public-area.trafo.show', $r) }}" class="btn btn-sm" style="font-size:0.75rem; padding:4px 8px;">Detail</a>
                                @if($isSuperAdmin)
                                    <a href="{{ route('public-area.trafo.edit', $r) }}" class="btn btn-sm" style="font-size:0.75rem; padding:4px 8px;">Edit</a>
                                @endif
                                @if($canManage && $r->needsVerification())
                                    <form method="POST" action="{{ route('public-area.trafo.verify', $r) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success" style="font-size:0.75rem; padding:4px 8px;">✓ Verif</button>
                                    </form>
                                @endif
                                @if($isSuperAdmin)
                                    <form method="POST" action="{{ route('public-area.trafo.destroy', $r) }}" style="display:inline;" onsubmit="return confirm('Hapus permanen logsheet Trafo tanggal {{ $r->tanggal->translatedFormat('d F Y') }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" style="font-size:0.75rem; padding:4px 8px;">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Navigasi Paginasi Halaman Bawah --}}
            <div class="kpr-pagination-bottom" id="trafo-pagination-bottom"></div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
{{-- Script Chart, Pagination & Bulk Actions --}}
@if(count($chartLabels) > 0)
    @php
        $chartPayload = $chartDetail ?? [
            'labels'       => $chartLabels ?? [],
            'trafoA'       => $chartTrafoA ?? [],
            'trafoB'       => $chartTrafoB ?? [],
            'suhuRuang'    => $chartSuhuRuang ?? [],
            'trafoACh1'    => [],
            'trafoACh2'    => [],
            'trafoACh3'    => [],
            'trafoBCh1'    => [],
            'trafoBCh2'    => [],
            'trafoBCh3'    => [],
            'trafoAStatus' => [],
            'trafoBStatus' => [],
            'acSetPoint'   => [],
        ];
    @endphp
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const payload = @json($chartPayload);
            if (!payload || !payload.labels || payload.labels.length === 0) return;

            const fmtTemp = (v) => (v !== null && v !== undefined && !isNaN(v))
                ? Number(v).toFixed(1).replace('.', ',') + ' °C'
                : '—';

            function getThemeColors() {
                const isLight = document.documentElement.getAttribute('data-theme') === 'light';
                return {
                    tooltipTheme: isLight ? 'light' : 'dark',
                    textColor: isLight ? '#334155' : '#cbd5e1',
                    tickColor: isLight ? '#64748b' : '#94a3b8',
                    gridColor: isLight ? 'rgba(15,23,42,0.08)' : 'rgba(148,163,184,0.12)',
                };
            }

            const UNIT_META = {
                a: {
                    label: 'Trafo A',
                    maxKey: 'trafoA',
                    chKeys: ['trafoACh1', 'trafoACh2', 'trafoACh3'],
                    statusKey: 'trafoAStatus',
                    maxColor: '#ef4444',
                    chColors: ['#ef4444', '#f59e0b', '#ec4899', '#38bdf8'],
                },
                b: {
                    label: 'Trafo B',
                    maxKey: 'trafoB',
                    chKeys: ['trafoBCh1', 'trafoBCh2', 'trafoBCh3'],
                    statusKey: 'trafoBStatus',
                    maxColor: '#f97316',
                    chColors: ['#f97316', '#eab308', '#a855f7', '#38bdf8'],
                }
            };

            const ROOM_COLOR = '#38bdf8';
            const THRESHOLD_ANNOTATIONS = [
                {
                    y: 90,
                    borderColor: '#eab308',
                    borderWidth: 1.5,
                    strokeDashArray: 4,
                    label: {
                        text: 'Fan On (90°C)',
                        style: { color: '#fff', background: '#eab308', fontSize: '10px' }
                    }
                },
                {
                    y: 120,
                    borderColor: '#f97316',
                    borderWidth: 1.5,
                    strokeDashArray: 4,
                    label: {
                        text: 'Alarm (120°C)',
                        style: { color: '#fff', background: '#f97316', fontSize: '10px' }
                    }
                },
                {
                    y: 135,
                    borderColor: '#ef4444',
                    borderWidth: 1.5,
                    strokeDashArray: 4,
                    label: {
                        text: 'Trip (135°C)',
                        style: { color: '#fff', background: '#ef4444', fontSize: '10px' }
                    }
                }
            ];

            let currentMode = 'max';

            function getUnitDatasets(unitKey, mode) {
                const meta = UNIT_META[unitKey];
                const isSingle = payload.labels.length === 1;

                if (mode === 'channels') {
                    return {
                        series: [
                            { name: meta.label + ' Ch 1 (°C)', data: payload[meta.chKeys[0]] || [] },
                            { name: meta.label + ' Ch 2 (°C)', data: payload[meta.chKeys[1]] || [] },
                            { name: meta.label + ' Ch 3 (°C)', data: payload[meta.chKeys[2]] || [] },
                            { name: 'Suhu Ruangan AC (°C)', data: payload.suhuRuang || [] },
                        ],
                        colors: meta.chColors,
                        strokeWidth: [2, 2, 2, 2.5],
                        dashArray: [0, 0, 0, 5],
                        markerSize: isSingle ? [5, 5, 5, 5] : [3, 3, 3, 3.5],
                    };
                }

                return {
                    series: [
                        { name: meta.label + ' Max (°C)', data: payload[meta.maxKey] || [] },
                        { name: 'Suhu Ruangan AC (°C)', data: payload.suhuRuang || [] },
                    ],
                    colors: [meta.maxColor, ROOM_COLOR],
                    strokeWidth: [3, 2.5],
                    dashArray: [0, 5],
                    markerSize: isSingle ? [6, 5] : [4, 4],
                };
            }

            function buildTrafoChartConfig(unitKey, mode) {
                const th = getThemeColors();
                const meta = UNIT_META[unitKey];
                const ds = getUnitDatasets(unitKey, mode);

                return {
                    chart: {
                        type: 'line',
                        height: 290,
                        toolbar: { show: false },
                        animations: { enabled: true },
                        background: 'transparent',
                    },
                    series: ds.series,
                    xaxis: {
                        categories: payload.labels,
                        labels: { style: { colors: th.tickColor, fontSize: '11px' } },
                        axisBorder: { color: th.gridColor },
                        axisTicks: { color: th.gridColor },
                    },
                    yaxis: {
                        labels: {
                            formatter: function (v) {
                                return (v !== null && v !== undefined && !isNaN(v)) ? Number(v).toFixed(0) + '°C' : '';
                            },
                            style: { colors: th.tickColor, fontSize: '11px' },
                        },
                    },
                    grid: {
                        borderColor: th.gridColor,
                        strokeDashArray: 3,
                    },
                    colors: ds.colors,
                    stroke: {
                        width: ds.strokeWidth,
                        dashArray: ds.dashArray,
                        curve: 'smooth',
                    },
                    markers: {
                        size: ds.markerSize,
                        hover: { sizeOffset: 2 },
                    },
                    annotations: {
                        yaxis: THRESHOLD_ANNOTATIONS,
                    },
                    tooltip: {
                        shared: true,
                        intersect: false,
                        theme: th.tooltipTheme,
                        x: {
                            formatter: function (val, { dataPointIndex }) {
                                const label = (payload.labels && payload.labels[dataPointIndex]) || val;
                                const statuses = payload[meta.statusKey] || [];
                                const setPoints = payload.acSetPoint || [];
                                const parts = [label];
                                if (statuses[dataPointIndex]) parts.push(meta.label + ': ' + statuses[dataPointIndex]);
                                if (setPoints[dataPointIndex] !== null && setPoints[dataPointIndex] !== undefined) {
                                    parts.push('Set AC: ' + fmtTemp(setPoints[dataPointIndex]));
                                }
                                return parts.join(' • ');
                            }
                        },
                        y: {
                            formatter: function (v, { seriesIndex, dataPointIndex }) {
                                const formatted = fmtTemp(v);
                                if (currentMode === 'max' && seriesIndex === 0 && v !== null && v !== undefined) {
                                    const c1 = (payload[meta.chKeys[0]] || [])[dataPointIndex];
                                    const c2 = (payload[meta.chKeys[1]] || [])[dataPointIndex];
                                    const c3 = (payload[meta.chKeys[2]] || [])[dataPointIndex];
                                    if (c1 !== undefined && c2 !== undefined && c3 !== undefined) {
                                        return `${formatted} (Ch1:${Number(c1).toFixed(1)} | Ch2:${Number(c2).toFixed(1)} | Ch3:${Number(c3).toFixed(1)})`;
                                    }
                                }
                                return formatted;
                            }
                        },
                    },
                    legend: {
                        position: 'top',
                        horizontalAlign: 'left',
                        labels: { colors: th.textColor },
                    },
                };
            }

            const charts = {};
            const elA = document.querySelector('#chart-trafo-a');
            const elB = document.querySelector('#chart-trafo-b');

            if (elA) {
                charts.a = new ApexCharts(elA, buildTrafoChartConfig('a', currentMode));
                charts.a.render();
            }
            if (elB) {
                charts.b = new ApexCharts(elB, buildTrafoChartConfig('b', currentMode));
                charts.b.render();
            }

            // Toggle antara tampilan Suhu Max + Ruang vs Detail Ch 1-3 + Ruang
            document.querySelectorAll('.trafo-mode-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const nextMode = this.getAttribute('data-chart-mode');
                    if (!nextMode || nextMode === currentMode) return;
                    currentMode = nextMode;

                    document.querySelectorAll('.trafo-mode-btn').forEach(b => {
                        const active = b.getAttribute('data-chart-mode') === currentMode;
                        b.classList.toggle('is-active', active);
                        b.style.fontWeight = active ? '700' : '600';
                    });

                    ['a', 'b'].forEach(unitKey => {
                        if (!charts[unitKey]) return;
                        const ds = getUnitDatasets(unitKey, currentMode);
                        charts[unitKey].updateOptions({
                            series: ds.series,
                            colors: ds.colors,
                            stroke: {
                                width: ds.strokeWidth,
                                dashArray: ds.dashArray,
                                curve: 'smooth',
                            },
                            markers: {
                                size: ds.markerSize,
                                hover: { sizeOffset: 2 },
                            },
                        });
                    });
                });
            });

            // Sinkronisasi Tema Terang / Gelap secara Real-time
            window.addEventListener('kpr-theme-changed', function () {
                const next = getThemeColors();
                Object.values(charts).forEach(chart => {
                    if (!chart) return;
                    chart.updateOptions({
                        xaxis: {
                            labels: { style: { colors: next.tickColor, fontSize: '11px' } },
                            axisBorder: { color: next.gridColor },
                            axisTicks: { color: next.gridColor },
                        },
                        yaxis: {
                            labels: { style: { colors: next.tickColor, fontSize: '11px' } },
                        },
                        grid: { borderColor: next.gridColor },
                        legend: { labels: { colors: next.textColor } },
                        tooltip: { theme: next.tooltipTheme },
                    });
                });
            });
        });
    </script>
@endif

@if($isSuperAdmin)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const checkAllDesktop = document.getElementById('check-all');
            const checkAllMobile = document.getElementById('check-all-mobile');
            const itemChecks = document.querySelectorAll('.bulk-item-check');
            const bulkBar = document.getElementById('bulk-actions-bar');
            const countLabel = document.getElementById('bulk-selected-count');
            const btnVerify = document.getElementById('btn-bulk-verify');
            const btnDestroy = document.getElementById('btn-bulk-destroy');

            function getSelectedIds() {
                const idSet = new Set();
                itemChecks.forEach(c => {
                    if (c.checked) idSet.add(c.value);
                });
                return Array.from(idSet);
            }

            function getTotalRowCount() {
                const idSet = new Set();
                itemChecks.forEach(c => idSet.add(c.value));
                return idSet.size;
            }

            function updateBulkState() {
                const selectedIds = getSelectedIds();
                const totalRows = getTotalRowCount();
                const count = selectedIds.length;

                if (countLabel) countLabel.textContent = count;
                if (bulkBar) bulkBar.style.display = count > 0 ? 'inline-flex' : 'none';

                [checkAllDesktop, checkAllMobile].forEach(master => {
                    if (!master) return;
                    master.checked = count === totalRows && totalRows > 0;
                    master.indeterminate = count > 0 && count < totalRows;
                });
            }

            function toggleAllChecks(checked) {
                itemChecks.forEach(c => {
                    c.checked = checked;
                });
                updateBulkState();
            }

            if (checkAllDesktop) {
                checkAllDesktop.addEventListener('change', function () {
                    toggleAllChecks(this.checked);
                });
            }
            if (checkAllMobile) {
                checkAllMobile.addEventListener('change', function () {
                    toggleAllChecks(this.checked);
                });
            }

            itemChecks.forEach(c => {
                c.addEventListener('change', function () {
                    const rowId = this.value;
                    const isChecked = this.checked;
                    document.querySelectorAll(`.bulk-item-check[value="${rowId}"]`).forEach(sibling => {
                        sibling.checked = isChecked;
                    });
                    updateBulkState();
                });
            });

            if (btnVerify) {
                btnVerify.addEventListener('click', function () {
                    const ids = getSelectedIds();
                    if (!ids.length) return alert('Pilih data terlebih dahulu.');
                    if (!confirm(`Verifikasi ${ids.length} data Logsheet Trafo terpilih?`)) return;

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("public-area.trafo.bulk.verify") }}';
                    form.innerHTML = '@csrf' + ids.map(id => `<input type="hidden" name="ids[]" value="${id}">`).join('');
                    document.body.appendChild(form);
                    form.submit();
                });
            }

            if (btnDestroy) {
                btnDestroy.addEventListener('click', function () {
                    const ids = getSelectedIds();
                    if (!ids.length) return alert('Pilih data terlebih dahulu.');
                    if (!confirm(`PERINGATAN: Hapus permanen ${ids.length} data Logsheet Trafo terpilih beserta file foto?`)) return;

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("public-area.trafo.bulk.destroy") }}';
                    form.innerHTML = '@csrf' + ids.map(id => `<input type="hidden" name="ids[]" value="${id}">`).join('');
                    document.body.appendChild(form);
                    form.submit();
                });
            }
        });
    </script>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.initKprTablePagination === 'function') {
            window.initKprTablePagination({
                containerTopId: 'trafo-pagination-top',
                containerBottomId: 'trafo-pagination-bottom',
                rowSelector: '.trafo-desktop-table tbody tr.trafo-table-row',
                cardSelector: '.trafo-mobile-cards .trafo-mobile-card',
                defaultPerPage: 10,
                perPageOptions: [10, 20, 30, 'all'],
                itemName: 'logsheet Trafo',
                storageKey: 'kpr_trafo_per_page'
            });
        }
    });
</script>
@endpush
