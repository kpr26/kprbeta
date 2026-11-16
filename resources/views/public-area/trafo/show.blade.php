@extends('layouts.panel')

@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '—';
    $canManage = auth()->user()->isSuperAdmin() || auth()->user()->isSupervisor() || auth()->user()->isAdmin();
    $isSuperAdmin = auth()->user()->isSuperAdmin();
    $thA = $reading->thresholdTrafoA();
    $thB = $reading->thresholdTrafoB();
@endphp

@section('title', 'Detail Logsheet Trafo — ' . $reading->tanggal->translatedFormat('d M Y'))
@section('page-title', 'Detail Logsheet Trafo')
@section('page-subtitle', $reading->tanggal->translatedFormat('l, d F Y'))

@section('panel')
<style>
    .photo-card {
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid var(--border);
        background: var(--bg-card);
        box-shadow: var(--shadow-sm);
    }
    .photo-thumb {
        width: 100%;
        height: 240px;
        object-fit: cover;
        cursor: pointer;
        display: block;
        transition: transform 0.2s ease;
    }
    .photo-thumb:hover {
        transform: scale(1.02);
    }
</style>

<section class="panel" style="max-width:1100px; margin:0 auto;">
    {{-- Header --}}
    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:16px; margin-bottom:20px;">
        <div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:1.4rem;">⚡</span>
                <h2 style="margin:0; font-size:1.35rem;">Crosscheck Parameter Trafo &amp; Pendingin</h2>
            </div>
            <p style="color:var(--text-secondary); margin:4px 0 0; font-size:0.86rem;">
                Dicatat oleh <b>{{ $reading->user?->name ?? 'User Terhapus' }}</b>
                pada {{ $reading->created_at ? $reading->created_at->translatedFormat('d F Y, H:i') . ' WIB' : '—' }}
                @if ($reading->isVerified())
                    · <span class="badge badge-ok">✓ Diverifikasi {{ $reading->verified_at ? ($reading->verifier?->name ?? 'Admin') . ' (' . $reading->verified_at->format('d/m/Y H:i') . ' WIB)' : 'secara otomatis' }}</span>
                @else
                    · <span class="badge badge-wait">Menunggu Verifikasi</span>
                @endif
            </p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <a href="{{ route('public-area.trafo.index') }}" class="btn btn-sm">
                ← Kembali ke Riwayat
            </a>

            @if($canManage || ($reading->user_id === auth()->id() && $reading->tanggal->isToday()))
                <a href="{{ route('public-area.trafo.edit', $reading) }}" class="btn btn-sm btn-primary" style="background:#ef4444; border-color:#ef4444;">
                    ✏️ Edit Data
                </a>
            @endif

            @if($canManage && $reading->needsVerification())
                <form method="POST" action="{{ route('public-area.trafo.verify', $reading) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success">
                        ✓ Verifikasi Logsheet
                    </button>
                </form>
            @endif

            @if($isSuperAdmin)
                <form method="POST" action="{{ route('public-area.trafo.destroy', $reading) }}" style="display:inline;" onsubmit="return confirm('Hapus permanen logsheet tanggal {{ $reading->tanggal->translatedFormat('d F Y') }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">
                        Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- INFORMASI BATAS SUHU OPERASIONAL TRAFO                                 --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:14px 18px; margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:1.1rem;">⚠️</span>
                <strong style="font-size:0.88rem; color:var(--text-primary); text-transform:uppercase;">
                    Batas Suhu Operasional:
                </strong>
            </div>
            <div style="display:flex; gap:12px; font-size:0.78rem; flex-wrap:wrap;">
                <span><b style="color:#ef4444;">TRIP:</b> ≥ 135°C</span>
                <span><b style="color:#f97316;">ALARM:</b> ≥ 120°C</span>
                <span><b style="color:#eab308;">FAN ON:</b> ≥ 90°C</span>
                <span><b style="color:#10b981;">FAN OFF:</b> ≤ 70°C</span>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- DETAIL TRAFO A & TRAFO B                                               --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:20px; margin-bottom:24px;">
        {{-- CARD TRAFO A --}}
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:20px; box-shadow:var(--shadow-sm);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:10px; border-bottom:1px dashed var(--border);">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:1.2rem; color:#ef4444;">⚡</span>
                    <h3 style="margin:0; font-size:1.1rem; font-weight:800;">TRAFO A</h3>
                </div>
                <span class="badge" style="background:{{ $thA['bg'] }}; color:{{ $thA['color'] }}; border:1px solid {{ $thA['border'] }}; font-size:0.8rem; font-weight:700;">
                    Max: {{ $n($reading->maxSuhuTrafoA(), 1) }}°C ({{ $thA['label'] }})
                </span>
            </div>

            <table style="width:100%; border-collapse:collapse; font-size:0.84rem; margin-bottom:16px;">
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Suhu Channel 1 (R):</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem;">{{ $n($reading->trafo_a_suhu_ch1, 1) }} °C</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Suhu Channel 2 (S):</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem;">{{ $n($reading->trafo_a_suhu_ch2, 1) }} °C</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Suhu Channel 3 (T):</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem;">{{ $n($reading->trafo_a_suhu_ch3, 1) }} °C</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Status Trafo A:</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; color:{{ $reading->trafo_a_status === 'Aktif' ? '#10b981' : '#ef4444' }};">
                        ● {{ $reading->trafo_a_status }}
                    </td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Noise Level:</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">{{ $reading->trafo_a_noise }}</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Module VRT:</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">{{ $reading->trafo_a_vrt_status }} ({{ $reading->trafo_a_vrt_mode }})</td>
                </tr>
            </table>

            @if($reading->trafo_a_others)
                <div style="background:var(--bg-card-subtle); padding:10px 12px; border-radius:8px; font-size:0.78rem; margin-bottom:16px;">
                    <b style="color:var(--text-secondary); display:block; margin-bottom:2px;">Others / Catatan:</b>
                    <span style="color:var(--text-primary);">{{ $reading->trafo_a_others }}</span>
                </div>
            @endif

            {{-- Foto TCU Trafo A --}}
            <div>
                <span style="font-size:0.75rem; text-transform:uppercase; font-weight:700; color:var(--text-muted); display:block; margin-bottom:6px;">
                    📷 Foto TCU Trafo A
                </span>
                @if($reading->trafo_a_foto_tcu)
                    <div class="photo-card">
                        <img src="{{ asset('storage/'.$reading->trafo_a_foto_tcu) }}" alt="Foto TCU Trafo A" class="photo-thumb" onclick="openLightbox(this.src, 'TCU Trafo A — {{ $reading->tanggal->format('d/m/Y') }}')">
                        <div style="padding:6px 10px; font-size:0.72rem; color:var(--text-muted); text-align:center;">
                            Klik gambar untuk memperbesar
                        </div>
                    </div>
                @else
                    <div style="padding:24px; text-align:center; color:var(--text-muted); background:var(--bg-card-subtle); border-radius:8px; font-size:0.8rem;">
                        Tidak ada lampiran foto TCU Trafo A
                    </div>
                @endif
            </div>
        </div>

        {{-- CARD TRAFO B --}}
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:20px; box-shadow:var(--shadow-sm);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:10px; border-bottom:1px dashed var(--border);">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:1.2rem; color:#f97316;">⚡</span>
                    <h3 style="margin:0; font-size:1.1rem; font-weight:800;">TRAFO B</h3>
                </div>
                <span class="badge" style="background:{{ $thB['bg'] }}; color:{{ $thB['color'] }}; border:1px solid {{ $thB['border'] }}; font-size:0.8rem; font-weight:700;">
                    Max: {{ $n($reading->maxSuhuTrafoB(), 1) }}°C ({{ $thB['label'] }})
                </span>
            </div>

            <table style="width:100%; border-collapse:collapse; font-size:0.84rem; margin-bottom:16px;">
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Suhu Channel 1 (R):</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem;">{{ $n($reading->trafo_b_suhu_ch1, 1) }} °C</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Suhu Channel 2 (S):</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem;">{{ $n($reading->trafo_b_suhu_ch2, 1) }} °C</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Suhu Channel 3 (T):</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem;">{{ $n($reading->trafo_b_suhu_ch3, 1) }} °C</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Status Trafo B:</td>
                    <td style="padding:6px 0; text-align:right; font-weight:700; color:{{ $reading->trafo_b_status === 'Aktif' ? '#10b981' : '#ef4444' }};">
                        ● {{ $reading->trafo_b_status }}
                    </td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Noise Level:</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">{{ $reading->trafo_b_noise }}</td>
                </tr>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:6px 0; color:var(--text-muted);">Module VRT:</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">{{ $reading->trafo_b_vrt_status }} ({{ $reading->trafo_b_vrt_mode }})</td>
                </tr>
            </table>

            @if($reading->trafo_b_others)
                <div style="background:var(--bg-card-subtle); padding:10px 12px; border-radius:8px; font-size:0.78rem; margin-bottom:16px;">
                    <b style="color:var(--text-secondary); display:block; margin-bottom:2px;">Others / Catatan:</b>
                    <span style="color:var(--text-primary);">{{ $reading->trafo_b_others }}</span>
                </div>
            @endif

            {{-- Foto TCU Trafo B --}}
            <div>
                <span style="font-size:0.75rem; text-transform:uppercase; font-weight:700; color:var(--text-muted); display:block; margin-bottom:6px;">
                    📷 Foto TCU Trafo B
                </span>
                @if($reading->trafo_b_foto_tcu)
                    <div class="photo-card">
                        <img src="{{ asset('storage/'.$reading->trafo_b_foto_tcu) }}" alt="Foto TCU Trafo B" class="photo-thumb" onclick="openLightbox(this.src, 'TCU Trafo B — {{ $reading->tanggal->format('d/m/Y') }}')">
                        <div style="padding:6px 10px; font-size:0.72rem; color:var(--text-muted); text-align:center;">
                            Klik gambar untuk memperbesar
                        </div>
                    </div>
                @else
                    <div style="padding:24px; text-align:center; color:var(--text-muted); background:var(--bg-card-subtle); border-radius:8px; font-size:0.8rem;">
                        Tidak ada lampiran foto TCU Trafo B
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- DETAIL SISTEM PENDINGIN RUANGAN (AC)                                   --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:20px; box-shadow:var(--shadow-sm); margin-bottom:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding-bottom:10px; border-bottom:1px dashed var(--border); flex-wrap:wrap; gap:8px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:1.2rem; color:#38bdf8;">❄️</span>
                <h3 style="margin:0; font-size:1.1rem; font-weight:800;">SISTEM PENDINGIN RUANGAN (AC RUANG TRAFO)</h3>
            </div>
            <span class="badge" style="background:rgba(56,189,248,0.15); color:#38bdf8; border:1px solid rgba(56,189,248,0.35); font-size:0.8rem; font-weight:700;">
                Suhu Ruangan: {{ $n($reading->ac_suhu_ruangan, 1) }} °C
            </span>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:20px; align-items:start;">
            <div>
                <table style="width:100%; border-collapse:collapse; font-size:0.84rem; margin-bottom:16px;">
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:6px 0; color:var(--text-muted);">Status AC Ruangan:</td>
                        <td style="padding:6px 0; text-align:right; font-weight:700; color:{{ $reading->ac_status === 'On' ? '#10b981' : '#ef4444' }};">
                            ● {{ $reading->ac_status }}
                        </td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:6px 0; color:var(--text-muted);">Mode AC:</td>
                        <td style="padding:6px 0; text-align:right; font-weight:700;">{{ $reading->ac_mode }}</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:6px 0; color:var(--text-muted);">Jumlah AC Beroperasi:</td>
                        <td style="padding:6px 0; text-align:right; font-weight:700;">{{ $reading->ac_unit_beroperasi }} Unit</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:6px 0; color:var(--text-muted);">Set Point Temperature AC:</td>
                        <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem;">{{ $n($reading->ac_set_point_suhu, 1) }} °C</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:6px 0; color:var(--text-muted);">Suhu Aktual Ruangan:</td>
                        <td style="padding:6px 0; text-align:right; font-weight:700; font-size:0.95rem; color:#38bdf8;">{{ $n($reading->ac_suhu_ruangan, 1) }} °C</td>
                    </tr>
                </table>

                @if($reading->ac_others)
                    <div style="background:var(--bg-card-subtle); padding:10px 12px; border-radius:8px; font-size:0.78rem;">
                        <b style="color:var(--text-secondary); display:block; margin-bottom:2px;">Others / Catatan AC:</b>
                        <span style="color:var(--text-primary);">{{ $reading->ac_others }}</span>
                    </div>
                @endif
            </div>

            {{-- Foto Remote AC --}}
            <div>
                <span style="font-size:0.75rem; text-transform:uppercase; font-weight:700; color:var(--text-muted); display:block; margin-bottom:6px;">
                    📷 Foto Remote AC
                </span>
                @if($reading->ac_foto_remote)
                    <div class="photo-card">
                        <img src="{{ asset('storage/'.$reading->ac_foto_remote) }}" alt="Foto Remote AC" class="photo-thumb" onclick="openLightbox(this.src, 'Remote AC — {{ $reading->tanggal->format('d/m/Y') }}')">
                        <div style="padding:6px 10px; font-size:0.72rem; color:var(--text-muted); text-align:center;">
                            Klik gambar untuk memperbesar
                        </div>
                    </div>
                @else
                    <div style="padding:24px; text-align:center; color:var(--text-muted); background:var(--bg-card-subtle); border-radius:8px; font-size:0.8rem;">
                        Tidak ada lampiran foto Remote AC
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($reading->catatan)
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:16px 20px; margin-bottom:24px;">
            <b style="font-size:0.85rem; color:var(--text-secondary); display:block; margin-bottom:4px;">Catatan Umum:</b>
            <p style="margin:0; font-size:0.88rem; color:var(--text-primary); line-height:1.5;">{{ $reading->catatan }}</p>
        </div>
    @endif

    {{-- Navigasi Tanggal Sebelumnya & Sesudahnya --}}
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; padding-top:12px; border-top:1px solid var(--border);">
        <div>
            @if($prevReading)
                <a href="{{ route('public-area.trafo.show', $prevReading) }}" class="btn btn-sm">
                    ← {{ $prevReading->tanggal->translatedFormat('d M Y') }}
                </a>
            @else
                <span style="font-size:0.78rem; color:var(--text-muted);">Tidak ada data sebelumnya</span>
            @endif
        </div>
        <div>
            @if($nextReading)
                <a href="{{ route('public-area.trafo.show', $nextReading) }}" class="btn btn-sm">
                    {{ $nextReading->tanggal->translatedFormat('d M Y') }} →
                </a>
            @else
                <span style="font-size:0.78rem; color:var(--text-muted);">Tidak ada data sesudahnya</span>
            @endif
        </div>
    </div>
</section>

{{-- Lightbox Modal --}}
<div id="trafo-lightbox" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); z-index:9999; align-items:center; justify-content:center; padding:20px;" onclick="closeLightbox()">
    <div style="max-width:90vw; max-height:90vh; position:relative; text-align:center;" onclick="event.stopPropagation()">
        <img id="trafo-lightbox-img" src="" style="max-width:100%; max-height:82vh; border-radius:8px; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
        <div id="trafo-lightbox-caption" style="color:#fff; margin-top:10px; font-size:0.9rem; font-weight:600;"></div>
        <button type="button" onclick="closeLightbox()" style="position:absolute; top:-16px; right:-16px; width:34px; height:34px; border-radius:50%; background:#ef4444; color:#fff; border:none; font-size:1.2rem; cursor:pointer; line-height:1;">&times;</button>
    </div>
</div>

<script>
    function openLightbox(src, caption) {
        const modal = document.getElementById('trafo-lightbox');
        const img = document.getElementById('trafo-lightbox-img');
        const cap = document.getElementById('trafo-lightbox-caption');
        if (modal && img) {
            img.src = src;
            if (cap) cap.textContent = caption || '';
            modal.style.display = 'flex';
        }
    }
    function closeLightbox() {
        const modal = document.getElementById('trafo-lightbox');
        if (modal) modal.style.display = 'none';
    }
</script>
@endsection
