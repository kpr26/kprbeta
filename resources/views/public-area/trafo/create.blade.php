@extends('layouts.panel')

@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '';
    $numVal = fn ($v, $d = 1) => ($v !== null && $v !== '') ? number_format((float)$v, $d, '.', '') : '';
@endphp

@section('title', ($isEdit ?? false) ? 'Edit Logsheet Trafo' : 'Input Logsheet Trafo')
@section('page-title', 'Input Logsheet Trafo')
@section('page-subtitle', 'Pencatatan Trafo A, Trafo B, & Sistem Pendingin Ruangan (AC)')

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

    /* Segmented Radio Button Styles for Mobile & Desktop */
    .seg-group {
        display: inline-flex;
        background: var(--bg-card-subtle);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 3px;
        gap: 3px;
        flex-wrap: wrap;
    }
    .seg-group label {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 7px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--text-secondary);
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
        margin: 0;
        user-select: none;
    }
    .seg-group input[type="radio"] {
        display: none;
    }
    .seg-group input[type="radio"]:checked + span {
        color: #fff;
    }
    .seg-group label:has(input[type="radio"]:checked) {
        background: #ef4444;
        color: #fff;
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.35);
    }
    .seg-group-blue label:has(input[type="radio"]:checked) {
        background: #0284c7;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.35);
    }

    /* Section Card Styles */
    .section-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
        box-shadow: var(--shadow-sm);
    }
    .section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px dashed var(--border);
        flex-wrap: wrap;
        gap: 8px;
    }
    .section-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--text-primary);
        letter-spacing: 0.02em;
    }

    /* Upload Box Consistent with AMR PLN & Water Meter */
    .trafo-upload-zone {
        border: 2px dashed rgba(200, 170, 110, 0.35);
        border-radius: 10px;
        padding: 16px;
        text-align: center;
        background: rgba(200, 170, 110, 0.03);
        transition: all 0.2s ease;
        cursor: pointer;
        position: relative;
    }
    .trafo-upload-zone:hover {
        border-color: var(--accent);
        background: rgba(200, 170, 110, 0.06);
    }
    .trafo-upload-preview {
        max-width: 100%;
        max-height: 180px;
        border-radius: 8px;
        object-fit: cover;
        box-shadow: 0 2px 8px rgba(0,0,0,0.25);
    }
</style>

<section class="panel" style="max-width:960px; margin:0 auto;">
    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
        <div>
            <h2 style="margin:0; font-size:1.3rem;">{{ ($isEdit ?? false) ? 'Edit Data Logsheet Trafo' : 'Form Input Logsheet Trafo' }}</h2>
            <p style="color:var(--text-secondary); margin:4px 0 0; font-size:0.86rem;">
                Lengkapi pembacaan temperatur 3 channel, status unit, noise, VRT, AC ruang pendingin, dan dokumentasi foto.
            </p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('public-area.trafo.index') }}" class="btn btn-sm">
                ← Kembali ke Riwayat
            </a>
        </div>
    </div>

    @if(auth()->user()->role === 'teknisi')
        <div style="display:inline-flex; align-items:center; gap:8px; background:rgba(200,170,110,0.06); border:1px solid rgba(200,170,110,0.22); border-radius:20px; padding:5px 14px; margin-bottom:18px; font-size:0.78rem; color:var(--text-secondary);">
            <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:#10b981; box-shadow:0 0 6px #10b981;"></span>
            <span><strong style="color:var(--accent-light);">Mode Offline Aktif:</strong> Data tersimpan otomatis di perangkat saat di basement / tanpa sinyal.</span>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- INFORMASI PENTING BATAS SUHU OPERASIONAL TRAFO                         --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    <div style="background:linear-gradient(135deg, rgba(239,68,68,0.08) 0%, rgba(249,115,22,0.08) 50%, rgba(234,179,8,0.08) 100%); border:1px solid rgba(239,68,68,0.3); border-radius:12px; padding:14px 18px; margin-bottom:20px;">
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
            <span style="font-size:1.15rem;">⚠️</span>
            <strong style="font-size:0.9rem; color:var(--text-primary); text-transform:uppercase;">
                Pedoman Batas Suhu Operasional Trafo
            </strong>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 180px), 1fr)); gap:10px; font-size:0.8rem;">
            <div style="background:var(--bg-card); border-left:3px solid #ef4444; padding:6px 10px; border-radius:4px;">
                <b style="color:#ef4444;">TRIP ≥ 135°C</b>: Kondisi Kritis Pemutusan
            </div>
            <div style="background:var(--bg-card); border-left:3px solid #f97316; padding:6px 10px; border-radius:4px;">
                <b style="color:#f97316;">ALARM ≥ 120°C</b>: Peringatan Suhu Tinggi
            </div>
            <div style="background:var(--bg-card); border-left:3px solid #eab308; padding:6px 10px; border-radius:4px;">
                <b style="color:#eab308;">FAN ON ≥ 90°C</b>: Kipas Pendingin Hidup
            </div>
            <div style="background:var(--bg-card); border-left:3px solid #10b981; padding:6px 10px; border-radius:4px;">
                <b style="color:#10b981;">FAN OFF ≤ 70°C</b>: Normal / Kipas Mati
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="status-banner warn" style="margin-bottom:20px;">
            <strong>Terdapat {{ $errors->count() }} kesalahan pengisian:</strong>
            <ul style="margin:6px 0 0 16px; padding:0; font-size:0.82rem;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public-area.trafo.store') }}" enctype="multipart/form-data" class="form-offline-pa-trafo" data-offline-type="public_area_trafo" data-meter-label="Trafo" data-is-edit="{{ ($isEdit ?? false) ? '1' : '0' }}" data-target-redirect="{{ route('public-area.trafo.index') }}">
        @csrf

        {{-- Tanggal Pencatatan --}}
        <div class="section-card" style="padding:16px 20px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <label style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">
                        Tanggal Pencatatan <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', $tanggal) }}" max="{{ today()->toDateString() }}" class="input" style="width:200px; font-weight:600; font-size:0.95rem;" {{ ($canManage ?? false) ? '' : 'readonly' }} required>
                </div>

                @if($prevReading)
                    <div style="font-size:0.78rem; color:var(--text-muted); background:var(--bg-card-subtle); padding:6px 12px; border-radius:8px; border:1px solid var(--border);">
                        Pencatatan Sebelumnya: <b>{{ $prevReading->tanggal->translatedFormat('d M Y') }}</b>
                        (Trafo A: <b>{{ $n($prevReading->maxSuhuTrafoA(), 1) }}°C</b> · Trafo B: <b>{{ $n($prevReading->maxSuhuTrafoB(), 1) }}°C</b>)
                    </div>
                @endif
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- SECTION 1: TRAFO A                                                 --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="section-card">
            <div class="section-header">
                <div class="section-title">
                    <span style="display:inline-flex; width:28px; height:28px; border-radius:6px; background:rgba(239,68,68,0.15); align-items:center; justify-content:center; color:#ef4444;">⚡</span>
                    <span>1. TRAFO A</span>
                </div>
                <div id="badge-trafo-a" class="badge" style="font-size:0.8rem; padding:4px 10px; background:var(--bg-card-subtle); border:1px solid var(--border); color:var(--text-muted);">
                    Max: <span id="label-max-trafo-a">—</span> °C
                </div>
            </div>

            {{-- 3 Channel Suhu Trafo A --}}
            <div style="margin-bottom:18px;">
                <label style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:8px;">
                    Suhu Kumparan / Winding (°C) <span style="color:#ef4444;">*</span>
                </label>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 160px), 1fr)); gap:12px;">
                    <div>
                        <span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Channel 1 (Phase R)</span>
                        <div style="position:relative; margin-top:4px;">
                            <input type="number" step="0.1" name="trafo_a_suhu_ch1" id="trafo_a_ch1" class="input input-temp-a" value="{{ old('trafo_a_suhu_ch1', $numVal($reading->trafo_a_suhu_ch1, 1)) }}" placeholder="0.0" style="width:100%; padding-right:45px; font-size:1.1rem; font-weight:700;" required>
                            <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Channel 2 (Phase S)</span>
                        <div style="position:relative; margin-top:4px;">
                            <input type="number" step="0.1" name="trafo_a_suhu_ch2" id="trafo_a_ch2" class="input input-temp-a" value="{{ old('trafo_a_suhu_ch2', $numVal($reading->trafo_a_suhu_ch2, 1)) }}" placeholder="0.0" style="width:100%; padding-right:45px; font-size:1.1rem; font-weight:700;" required>
                            <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Channel 3 (Phase T)</span>
                        <div style="position:relative; margin-top:4px;">
                            <input type="number" step="0.1" name="trafo_a_suhu_ch3" id="trafo_a_ch3" class="input input-temp-a" value="{{ old('trafo_a_suhu_ch3', $numVal($reading->trafo_a_suhu_ch3, 1)) }}" placeholder="0.0" style="width:100%; padding-right:45px; font-size:1.1rem; font-weight:700;" required>
                            <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Operational Parameters Trafo A --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap:16px; margin-bottom:18px;">
                {{-- Status Trafo --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Status Trafo A <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="seg-group">
                        <label>
                            <input type="radio" name="trafo_a_status" value="Aktif" {{ old('trafo_a_status', $reading->trafo_a_status ?? 'Aktif') === 'Aktif' ? 'checked' : '' }}>
                            <span>● Aktif</span>
                        </label>
                        <label>
                            <input type="radio" name="trafo_a_status" value="Non aktif" {{ old('trafo_a_status', $reading->trafo_a_status ?? 'Aktif') === 'Non aktif' ? 'checked' : '' }}>
                            <span>○ Non Aktif</span>
                        </label>
                    </div>
                </div>

                {{-- Noise Level --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Noise Level <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="seg-group">
                        <label>
                            <input type="radio" name="trafo_a_noise" value="Normal" {{ old('trafo_a_noise', $reading->trafo_a_noise ?? 'Normal') === 'Normal' ? 'checked' : '' }}>
                            <span>Normal</span>
                        </label>
                        <label>
                            <input type="radio" name="trafo_a_noise" value="Abnormal" {{ old('trafo_a_noise', $reading->trafo_a_noise ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}>
                            <span>Abnormal</span>
                        </label>
                    </div>
                </div>

                {{-- Module VRT --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Module VRT Trafo A <span style="color:#ef4444;">*</span>
                    </label>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <div class="seg-group">
                            <label>
                                <input type="radio" name="trafo_a_vrt_status" value="Normal" {{ old('trafo_a_vrt_status', $reading->trafo_a_vrt_status ?? 'Normal') === 'Normal' ? 'checked' : '' }}>
                                <span>Normal</span>
                            </label>
                            <label>
                                <input type="radio" name="trafo_a_vrt_status" value="Abnormal" {{ old('trafo_a_vrt_status', $reading->trafo_a_vrt_status ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}>
                                <span>Abnormal</span>
                            </label>
                        </div>
                        <div class="seg-group">
                            <label>
                                <input type="radio" name="trafo_a_vrt_mode" value="Auto" {{ old('trafo_a_vrt_mode', $reading->trafo_a_vrt_mode ?? 'Auto') === 'Auto' ? 'checked' : '' }}>
                                <span>Auto</span>
                            </label>
                            <label>
                                <input type="radio" name="trafo_a_vrt_mode" value="Manual" {{ old('trafo_a_vrt_mode', $reading->trafo_a_vrt_mode ?? 'Auto') === 'Manual' ? 'checked' : '' }}>
                                <span>Manual</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Foto TCU Trafo A & Others --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:16px;">
                {{-- Upload Foto TCU Trafo A --}}
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; margin:0;">
                            Foto TCU Trafo A <span style="color:#ef4444;">*</span>
                        </label>
                        <div style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-sm btn-action-cam" data-target="trafo_a_foto_cam" style="font-size:0.72rem; padding:3px 8px; background:var(--bg-card-subtle); border:1px solid var(--border);">
                                📷 Kamera
                            </button>
                            <button type="button" class="btn btn-sm btn-action-gal" data-target="trafo_a_foto_gal" style="font-size:0.72rem; padding:3px 8px; background:var(--bg-card-subtle); border:1px solid var(--border);">
                                🖼️ Galeri
                            </button>
                        </div>
                    </div>

                    <input type="file" id="trafo_a_foto_gal" accept="image/*" style="display:none;" onchange="handleFileSelect(this, 'preview_trafo_a', 'trafo_a_file_input')">
                    <input type="file" id="trafo_a_foto_cam" accept="image/*" capture="environment" style="display:none;" onchange="handleFileSelect(this, 'preview_trafo_a', 'trafo_a_file_input')">
                    <input type="file" name="trafo_a_foto_tcu" id="trafo_a_file_input" accept="image/*" style="display:none;">

                    <div class="trafo-upload-zone" id="zone_trafo_a" onclick="document.getElementById('trafo_a_foto_gal').click()">
                        <div id="box_empty_trafo_a" style="{{ $reading->trafo_a_foto_tcu ? 'display:none;' : '' }}">
                            <div style="font-size:1.8rem; margin-bottom:4px;">📷</div>
                            <div style="font-weight:700; font-size:0.84rem; color:var(--text-primary);">AMBIL FOTO / PILIH GAMBAR TCU TRAFO A</div>
                            <div style="font-size:0.74rem; color:var(--text-muted); margin-top:2px;">Bisa langsung dari Kamera atau pilih dari Galeri HP (Maks 10 MB)</div>
                        </div>

                        <div id="box_preview_trafo_a" style="{{ $reading->trafo_a_foto_tcu ? '' : 'display:none;' }}">
                            <img id="preview_trafo_a" class="trafo-upload-preview" src="{{ $reading->trafo_a_foto_tcu ? asset('storage/'.$reading->trafo_a_foto_tcu) : '' }}" alt="TCU Trafo A">
                            <div style="margin-top:8px; display:flex; justify-content:center; gap:8px;">
                                <span class="badge badge-ok" style="font-size:0.72rem;">✓ Foto Terpilih</span>
                                <button type="button" class="btn btn-sm" onclick="event.stopPropagation(); clearPhoto('trafo_a', '{{ $reading->trafo_a_foto_tcu ? asset('storage/'.$reading->trafo_a_foto_tcu) : '' }}')" style="font-size:0.72rem; padding:2px 8px;">Ganti Foto</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Others Trafo A --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Others / Catatan Trafo A
                    </label>
                    <textarea name="trafo_a_others" class="input" rows="5" placeholder="Kondisi lampu indikator, kebersihan area sekitar, grounding, atau getaran abnormal..." style="width:100%; font-size:0.85rem; resize:vertical;">{{ old('trafo_a_others', $reading->trafo_a_others) }}</textarea>
                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- SECTION 2: TRAFO B                                                 --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="section-card">
            <div class="section-header">
                <div class="section-title">
                    <span style="display:inline-flex; width:28px; height:28px; border-radius:6px; background:rgba(249,115,22,0.15); align-items:center; justify-content:center; color:#f97316;">⚡</span>
                    <span>2. TRAFO B</span>
                </div>
                <div id="badge-trafo-b" class="badge" style="font-size:0.8rem; padding:4px 10px; background:var(--bg-card-subtle); border:1px solid var(--border); color:var(--text-muted);">
                    Max: <span id="label-max-trafo-b">—</span> °C
                </div>
            </div>

            {{-- 3 Channel Suhu Trafo B --}}
            <div style="margin-bottom:18px;">
                <label style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:8px;">
                    Suhu Kumparan / Winding (°C) <span style="color:#ef4444;">*</span>
                </label>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 160px), 1fr)); gap:12px;">
                    <div>
                        <span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Channel 1 (Phase R)</span>
                        <div style="position:relative; margin-top:4px;">
                            <input type="number" step="0.1" name="trafo_b_suhu_ch1" id="trafo_b_ch1" class="input input-temp-b" value="{{ old('trafo_b_suhu_ch1', $numVal($reading->trafo_b_suhu_ch1, 1)) }}" placeholder="0.0" style="width:100%; padding-right:45px; font-size:1.1rem; font-weight:700;" required>
                            <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Channel 2 (Phase S)</span>
                        <div style="position:relative; margin-top:4px;">
                            <input type="number" step="0.1" name="trafo_b_suhu_ch2" id="trafo_b_ch2" class="input input-temp-b" value="{{ old('trafo_b_suhu_ch2', $numVal($reading->trafo_b_suhu_ch2, 1)) }}" placeholder="0.0" style="width:100%; padding-right:45px; font-size:1.1rem; font-weight:700;" required>
                            <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size:0.75rem; color:var(--text-muted); font-weight:600;">Channel 3 (Phase T)</span>
                        <div style="position:relative; margin-top:4px;">
                            <input type="number" step="0.1" name="trafo_b_suhu_ch3" id="trafo_b_ch3" class="input input-temp-b" value="{{ old('trafo_b_suhu_ch3', $numVal($reading->trafo_b_suhu_ch3, 1)) }}" placeholder="0.0" style="width:100%; padding-right:45px; font-size:1.1rem; font-weight:700;" required>
                            <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Operational Parameters Trafo B --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap:16px; margin-bottom:18px;">
                {{-- Status Trafo B --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Status Trafo B <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="seg-group">
                        <label>
                            <input type="radio" name="trafo_b_status" value="Aktif" {{ old('trafo_b_status', $reading->trafo_b_status ?? 'Aktif') === 'Aktif' ? 'checked' : '' }}>
                            <span>● Aktif</span>
                        </label>
                        <label>
                            <input type="radio" name="trafo_b_status" value="Non aktif" {{ old('trafo_b_status', $reading->trafo_b_status ?? 'Aktif') === 'Non aktif' ? 'checked' : '' }}>
                            <span>○ Non Aktif</span>
                        </label>
                    </div>
                </div>

                {{-- Noise Level Trafo B --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Noise Level <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="seg-group">
                        <label>
                            <input type="radio" name="trafo_b_noise" value="Normal" {{ old('trafo_b_noise', $reading->trafo_b_noise ?? 'Normal') === 'Normal' ? 'checked' : '' }}>
                            <span>Normal</span>
                        </label>
                        <label>
                            <input type="radio" name="trafo_b_noise" value="Abnormal" {{ old('trafo_b_noise', $reading->trafo_b_noise ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}>
                            <span>Abnormal</span>
                        </label>
                    </div>
                </div>

                {{-- Module VRT Trafo B --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Module VRT Trafo B <span style="color:#ef4444;">*</span>
                    </label>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <div class="seg-group">
                            <label>
                                <input type="radio" name="trafo_b_vrt_status" value="Normal" {{ old('trafo_b_vrt_status', $reading->trafo_b_vrt_status ?? 'Normal') === 'Normal' ? 'checked' : '' }}>
                                <span>Normal</span>
                            </label>
                            <label>
                                <input type="radio" name="trafo_b_vrt_status" value="Abnormal" {{ old('trafo_b_vrt_status', $reading->trafo_b_vrt_status ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}>
                                <span>Abnormal</span>
                            </label>
                        </div>
                        <div class="seg-group">
                            <label>
                                <input type="radio" name="trafo_b_vrt_mode" value="Auto" {{ old('trafo_b_vrt_mode', $reading->trafo_b_vrt_mode ?? 'Auto') === 'Auto' ? 'checked' : '' }}>
                                <span>Auto</span>
                            </label>
                            <label>
                                <input type="radio" name="trafo_b_vrt_mode" value="Manual" {{ old('trafo_b_vrt_mode', $reading->trafo_b_vrt_mode ?? 'Auto') === 'Manual' ? 'checked' : '' }}>
                                <span>Manual</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Foto TCU Trafo B & Others --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:16px;">
                {{-- Upload Foto TCU Trafo B --}}
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; margin:0;">
                            Foto TCU Trafo B <span style="color:#ef4444;">*</span>
                        </label>
                        <div style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-sm btn-action-cam" data-target="trafo_b_foto_cam" style="font-size:0.72rem; padding:3px 8px; background:var(--bg-card-subtle); border:1px solid var(--border);">
                                📷 Kamera
                            </button>
                            <button type="button" class="btn btn-sm btn-action-gal" data-target="trafo_b_foto_gal" style="font-size:0.72rem; padding:3px 8px; background:var(--bg-card-subtle); border:1px solid var(--border);">
                                🖼️ Galeri
                            </button>
                        </div>
                    </div>

                    <input type="file" id="trafo_b_foto_gal" accept="image/*" style="display:none;" onchange="handleFileSelect(this, 'preview_trafo_b', 'trafo_b_file_input')">
                    <input type="file" id="trafo_b_foto_cam" accept="image/*" capture="environment" style="display:none;" onchange="handleFileSelect(this, 'preview_trafo_b', 'trafo_b_file_input')">
                    <input type="file" name="trafo_b_foto_tcu" id="trafo_b_file_input" accept="image/*" style="display:none;">

                    <div class="trafo-upload-zone" id="zone_trafo_b" onclick="document.getElementById('trafo_b_foto_gal').click()">
                        <div id="box_empty_trafo_b" style="{{ $reading->trafo_b_foto_tcu ? 'display:none;' : '' }}">
                            <div style="font-size:1.8rem; margin-bottom:4px;">📷</div>
                            <div style="font-weight:700; font-size:0.84rem; color:var(--text-primary);">AMBIL FOTO / PILIH GAMBAR TCU TRAFO B</div>
                            <div style="font-size:0.74rem; color:var(--text-muted); margin-top:2px;">Bisa langsung dari Kamera atau pilih dari Galeri HP (Maks 10 MB)</div>
                        </div>

                        <div id="box_preview_trafo_b" style="{{ $reading->trafo_b_foto_tcu ? '' : 'display:none;' }}">
                            <img id="preview_trafo_b" class="trafo-upload-preview" src="{{ $reading->trafo_b_foto_tcu ? asset('storage/'.$reading->trafo_b_foto_tcu) : '' }}" alt="TCU Trafo B">
                            <div style="margin-top:8px; display:flex; justify-content:center; gap:8px;">
                                <span class="badge badge-ok" style="font-size:0.72rem;">✓ Foto Terpilih</span>
                                <button type="button" class="btn btn-sm" onclick="event.stopPropagation(); clearPhoto('trafo_b', '{{ $reading->trafo_b_foto_tcu ? asset('storage/'.$reading->trafo_b_foto_tcu) : '' }}')" style="font-size:0.72rem; padding:2px 8px;">Ganti Foto</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Others Trafo B --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Others / Catatan Trafo B
                    </label>
                    <textarea name="trafo_b_others" class="input" rows="5" placeholder="Kondisi lampu indikator, kebersihan area sekitar, grounding, atau getaran abnormal..." style="width:100%; font-size:0.85rem; resize:vertical;">{{ old('trafo_b_others', $reading->trafo_b_others) }}</textarea>
                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- SECTION 3: SISTEM PENDINGIN RUANGAN (AC)                           --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="section-card">
            <div class="section-header">
                <div class="section-title">
                    <span style="display:inline-flex; width:28px; height:28px; border-radius:6px; background:rgba(56,189,248,0.15); align-items:center; justify-content:center; color:#38bdf8;">❄️</span>
                    <span>3. SYSTEM PENDINGIN RUANGAN (AC RUANG TRAFO)</span>
                </div>
            </div>

            {{-- Status, Mode, dan Jumlah Unit AC --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap:16px; margin-bottom:18px;">
                {{-- Status AC Ruangan --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Status AC Ruangan <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="seg-group seg-group-blue">
                        <label>
                            <input type="radio" name="ac_status" value="On" {{ old('ac_status', $reading->ac_status ?? 'On') === 'On' ? 'checked' : '' }}>
                            <span>● ON</span>
                        </label>
                        <label>
                            <input type="radio" name="ac_status" value="Off" {{ old('ac_status', $reading->ac_status ?? 'On') === 'Off' ? 'checked' : '' }}>
                            <span>○ OFF</span>
                        </label>
                    </div>
                </div>

                {{-- Mode AC --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Mode AC <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="seg-group seg-group-blue">
                        <label>
                            <input type="radio" name="ac_mode" value="Auto" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Auto' ? 'checked' : '' }}>
                            <span>Auto</span>
                        </label>
                        <label>
                            <input type="radio" name="ac_mode" value="Cool" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Cool' ? 'checked' : '' }}>
                            <span>Cool</span>
                        </label>
                        <label>
                            <input type="radio" name="ac_mode" value="Dry" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Dry' ? 'checked' : '' }}>
                            <span>Dry</span>
                        </label>
                        <label>
                            <input type="radio" name="ac_mode" value="Fan" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Fan' ? 'checked' : '' }}>
                            <span>Fan</span>
                        </label>
                    </div>
                </div>

                {{-- Jumlah AC Beroperasi --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Jumlah AC Beroperasi <span style="color:#ef4444;">*</span>
                    </label>
                    <div class="seg-group seg-group-blue">
                        @for($u = 1; $u <= 4; $u++)
                            <label>
                                <input type="radio" name="ac_unit_beroperasi" value="{{ $u }}" {{ (int)old('ac_unit_beroperasi', $reading->ac_unit_beroperasi ?? 2) === $u ? 'checked' : '' }}>
                                <span>{{ $u }} Unit</span>
                            </label>
                        @endfor
                    </div>
                </div>
            </div>

            {{-- Set Point Suhu & Suhu Ruangan --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:16px; margin-bottom:18px;">
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Set Point Temperature AC (°C) <span style="color:#ef4444;">*</span>
                    </label>
                    <div style="position:relative;">
                        <input type="number" step="0.5" name="ac_set_point_suhu" class="input" value="{{ old('ac_set_point_suhu', $numVal($reading->ac_set_point_suhu, 1)) }}" placeholder="Contoh: 20.0" style="width:100%; padding-right:45px; font-size:1.05rem; font-weight:700;" required>
                        <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                    </div>
                </div>

                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Suhu Aktual Ruangan (°C) <span style="color:#ef4444;">*</span>
                    </label>
                    <div style="position:relative;">
                        <input type="number" step="0.1" name="ac_suhu_ruangan" class="input" value="{{ old('ac_suhu_ruangan', $numVal($reading->ac_suhu_ruangan, 1)) }}" placeholder="Contoh: 24.5" style="width:100%; padding-right:45px; font-size:1.05rem; font-weight:700;" required>
                        <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-weight:700; pointer-events:none;">°C</span>
                    </div>
                </div>
            </div>

            {{-- Foto Remote AC & Others AC --}}
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:16px;">
                {{-- Upload Foto Remote AC --}}
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; margin:0;">
                            Foto Remote AC <span style="color:#ef4444;">*</span>
                        </label>
                        <div style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-sm btn-action-cam" data-target="ac_foto_cam" style="font-size:0.72rem; padding:3px 8px; background:var(--bg-card-subtle); border:1px solid var(--border);">
                                📷 Kamera
                            </button>
                            <button type="button" class="btn btn-sm btn-action-gal" data-target="ac_foto_gal" style="font-size:0.72rem; padding:3px 8px; background:var(--bg-card-subtle); border:1px solid var(--border);">
                                🖼️ Galeri
                            </button>
                        </div>
                    </div>

                    <input type="file" id="ac_foto_gal" accept="image/*" style="display:none;" onchange="handleFileSelect(this, 'preview_ac', 'ac_file_input')">
                    <input type="file" id="ac_foto_cam" accept="image/*" capture="environment" style="display:none;" onchange="handleFileSelect(this, 'preview_ac', 'ac_file_input')">
                    <input type="file" name="ac_foto_remote" id="ac_file_input" accept="image/*" style="display:none;">

                    <div class="trafo-upload-zone" id="zone_ac" onclick="document.getElementById('ac_foto_gal').click()">
                        <div id="box_empty_ac" style="{{ $reading->ac_foto_remote ? 'display:none;' : '' }}">
                            <div style="font-size:1.8rem; margin-bottom:4px;">📷</div>
                            <div style="font-weight:700; font-size:0.84rem; color:var(--text-primary);">AMBIL FOTO / PILIH GAMBAR REMOTE AC</div>
                            <div style="font-size:0.74rem; color:var(--text-muted); margin-top:2px;">Bisa langsung dari Kamera atau pilih dari Galeri HP (Maks 10 MB)</div>
                        </div>

                        <div id="box_preview_ac" style="{{ $reading->ac_foto_remote ? '' : 'display:none;' }}">
                            <img id="preview_ac" class="trafo-upload-preview" src="{{ $reading->ac_foto_remote ? asset('storage/'.$reading->ac_foto_remote) : '' }}" alt="Remote AC">
                            <div style="margin-top:8px; display:flex; justify-content:center; gap:8px;">
                                <span class="badge badge-ok" style="font-size:0.72rem;">✓ Foto Terpilih</span>
                                <button type="button" class="btn btn-sm" onclick="event.stopPropagation(); clearPhoto('ac', '{{ $reading->ac_foto_remote ? asset('storage/'.$reading->ac_foto_remote) : '' }}')" style="font-size:0.72rem; padding:2px 8px;">Ganti Foto</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Others AC --}}
                <div>
                    <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Others / Catatan AC &amp; Ruangan
                    </label>
                    <textarea name="ac_others" class="input" rows="5" placeholder="Kondisi filter AC, hembusan udara dingin, drainase kondensasi, kebersihan ruangan..." style="width:100%; font-size:0.85rem; resize:vertical;">{{ old('ac_others', $reading->ac_others) }}</textarea>
                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- SECTION 4: CATATAN UMUM & SUBMIT                                   --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div class="section-card">
            <div style="margin-bottom:18px;">
                <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                    Catatan Umum Logsheet (Opsional)
                </label>
                <textarea name="catatan" class="input" rows="2" placeholder="Catatan operasional tambahan oleh teknisi..." style="width:100%; font-size:0.85rem;">{{ old('catatan', $reading->catatan) }}</textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:12px; align-items:center; flex-wrap:wrap;">
                <a href="{{ route('public-area.trafo.index') }}" class="btn">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary" style="background:#ef4444; border-color:#ef4444; font-weight:700; padding:10px 24px; font-size:0.95rem; box-shadow:0 4px 12px rgba(239,68,68,0.35);">
                    💾 {{ ($isEdit ?? false) ? 'Perbarui Data Logsheet Trafo' : 'Simpan Data Logsheet Trafo' }}
                </button>
            </div>
        </div>
    </form>
</section>

<script>
    // Live Threshold Evaluation Helper
    function evaluateTemp(val) {
        if (val === null || isNaN(val)) return null;
        if (val >= 135) return { label: 'TRIP (≥135°C)', color: '#ef4444', bg: 'rgba(239, 68, 68, 0.18)', border: '#ef4444' };
        if (val >= 120) return { label: 'ALARM (≥120°C)', color: '#f97316', bg: 'rgba(249, 115, 22, 0.18)', border: '#f97316' };
        if (val >= 90)  return { label: 'FAN ON (≥90°C)', color: '#eab308', bg: 'rgba(234, 179, 8, 0.18)', border: '#eab308' };
        if (val < 70)   return { label: 'FAN OFF (<70°C)', color: '#10b981', bg: 'rgba(16, 185, 129, 0.18)', border: '#10b981' };
        return { label: 'NORMAL (70–89°C)', color: '#38bdf8', bg: 'rgba(56, 189, 248, 0.18)', border: '#38bdf8' };
    }

    function updateBadge(type) {
        const inputs = document.querySelectorAll('.input-temp-' + type);
        let maxVal = null;
        inputs.forEach(inp => {
            const v = parseFloat(inp.value);
            if (!isNaN(v)) {
                if (maxVal === null || v > maxVal) maxVal = v;
            }
        });

        const badge = document.getElementById('badge-trafo-' + type);
        const label = document.getElementById('label-max-trafo-' + type);
        if (!badge || !label) return;

        if (maxVal === null) {
            label.textContent = '—';
            badge.style.background = 'var(--bg-card-subtle)';
            badge.style.borderColor = 'var(--border)';
            badge.style.color = 'var(--text-muted)';
        } else {
            const evalRes = evaluateTemp(maxVal);
            label.textContent = maxVal.toFixed(1) + ' (' + evalRes.label + ')';
            badge.style.background = evalRes.bg;
            badge.style.borderColor = evalRes.border;
            badge.style.color = evalRes.color;
        }
    }

    document.querySelectorAll('.input-temp-a').forEach(inp => inp.addEventListener('input', () => updateBadge('a')));
    document.querySelectorAll('.input-temp-b').forEach(inp => inp.addEventListener('input', () => updateBadge('b')));
    updateBadge('a');
    updateBadge('b');

    // Camera and Gallery Button Triggers
    document.querySelectorAll('.btn-action-cam').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const targetId = this.dataset.target;
            const el = document.getElementById(targetId);
            if (el) el.click();
        });
    });

    document.querySelectorAll('.btn-action-gal').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const targetId = this.dataset.target;
            const el = document.getElementById(targetId);
            if (el) el.click();
        });
    });

    // Handle File Pick & Preview
    function handleFileSelect(input, previewId, syncInputId) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        // Sync file ke input form utama
        const syncInput = document.getElementById(syncInputId);
        if (syncInput) {
            const dt = new DataTransfer();
            dt.items.add(file);
            syncInput.files = dt.files;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            const previewEl = document.getElementById(previewId);
            if (previewEl) previewEl.src = e.target.result;

            const prefix = previewId.replace('preview_', '');
            const boxEmpty = document.getElementById('box_empty_' + prefix);
            const boxPreview = document.getElementById('box_preview_' + prefix);
            if (boxEmpty) boxEmpty.style.display = 'none';
            if (boxPreview) boxPreview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }

    function clearPhoto(prefix, originalUrl) {
        const gal = document.getElementById(prefix + '_foto_gal');
        const cam = document.getElementById(prefix + '_foto_cam');
        const main = document.getElementById(prefix + '_file_input');
        if (gal) gal.value = '';
        if (cam) cam.value = '';
        if (main) main.value = '';

        if (originalUrl) {
            const preview = document.getElementById('preview_' + prefix);
            if (preview) preview.src = originalUrl;
        } else {
            const boxEmpty = document.getElementById('box_empty_' + prefix);
            const boxPreview = document.getElementById('box_preview_' + prefix);
            if (boxEmpty) boxEmpty.style.display = 'block';
            if (boxPreview) boxPreview.style.display = 'none';
        }
    }
</script>
@endsection
