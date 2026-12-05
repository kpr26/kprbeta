@extends('layouts.panel')

@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '';
    $numVal = fn ($v, $d = 1) => ($v !== null && $v !== '') ? number_format((float)$v, $d, '.', '') : '';
    $selectedDateCarbon = \Carbon\Carbon::parse($tanggal);
@endphp

@section('title', 'Input Manual Trafo (Back Date)')
@section('page-title', 'Input Manual Trafo')
@section('page-subtitle', 'Khusus Super Admin — Input data parameter Trafo A, B, & AC untuk tanggal yang terlewat')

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
        padding: 6px 12px;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--text-secondary);
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
        margin: 0;
        user-select: none;
    }
    .seg-group input[type="radio"] { display: none; }
    .seg-group label:has(input[type="radio"]:checked) {
        background: #ef4444;
        color: #fff;
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.35);
    }
    .seg-group-blue label:has(input[type="radio"]:checked) {
        background: #0284c7;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.35);
    }
    .section-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: var(--shadow-sm);
    }
    .trafo-upload-zone {
        border: 2px dashed rgba(200, 170, 110, 0.35);
        border-radius: 10px;
        padding: 14px;
        text-align: center;
        background: rgba(200, 170, 110, 0.03);
        cursor: pointer;
    }
    .trafo-upload-preview {
        max-width: 100%;
        max-height: 160px;
        border-radius: 8px;
        object-fit: cover;
    }
</style>

<section class="panel" style="max-width:960px; margin:0 auto;">
    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:14px;">
        <div>
            <h2><span style="color:#ef4444;">⚡</span> Input Manual Trafo (Back Date)</h2>
            <p style="color:var(--text-secondary); margin:4px 0 0; font-size:0.88rem;">
                Menu khusus <b>Super Admin</b> untuk mencatat data Trafo A, Trafo B, dan Sistem Pendingin AC pada tanggal lampau.
            </p>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('public-area.trafo.index') }}" class="btn btn-sm">
                ← Sub Menu Trafo
            </a>
            <a href="{{ route('public-area.manual.water', ['tanggal' => $tanggal]) }}" class="btn btn-sm" style="background:rgba(56,189,248,0.15); color:var(--info); border:1px solid rgba(56,189,248,0.3);">
                💧 Manual Water
            </a>
            <a href="{{ route('public-area.manual.lvsb', ['tanggal' => $tanggal]) }}" class="btn btn-sm" style="background:rgba(251,191,36,0.15); color:var(--warning); border:1px solid rgba(251,191,36,0.3);">
                ⚡ Manual LVSB
            </a>
            <a href="{{ route('public-area.manual.mvsb', ['tanggal' => $tanggal]) }}" class="btn btn-sm" style="background:rgba(168,85,247,0.15); color:var(--purple); border:1px solid rgba(168,85,247,0.3);">
                ⚡ Manual MVSB
            </a>
        </div>
    </div>

    {{-- Banner Pedoman Batas Suhu --}}
    <div style="background:rgba(239,68,68,0.06); border:1px solid rgba(239,68,68,0.25); border-radius:10px; padding:12px 16px; margin-bottom:20px; font-size:0.8rem; display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px;">
        <span><b>PEDOMAN BATAS SUHU:</b></span>
        <span><b style="color:#ef4444;">TRIP ≥ 135°C</b> (Kritis)</span>
        <span><b style="color:#f97316;">ALARM ≥ 120°C</b> (Peringatan)</span>
        <span><b style="color:#eab308;">FAN ON ≥ 90°C</b> (Kipas Nyala)</span>
        <span><b style="color:#10b981;">FAN OFF ≤ 70°C</b> (Normal)</span>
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

    <form method="POST" action="{{ route('public-area.manual.trafo.store') }}" enctype="multipart/form-data">
        @csrf

        {{-- Pemilih Tanggal Back Date --}}
        <div class="section-card">
            <div style="font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#ef4444; margin-bottom:12px; display:flex; align-items:center; gap:6px;">
                <span>📅 Pilih Tanggal Logsheet Terlewat (Back Date)</span>
            </div>

            <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                <div style="flex:1; min-width:240px; max-width:320px;">
                    <label for="tanggal" style="font-size:0.8rem; font-weight:600; color:var(--text-secondary); display:block; margin-bottom:6px;">
                        Tanggal Pencatatan <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $tanggal) }}" max="{{ today()->toDateString() }}" class="input" style="width:100%; font-size:0.95rem; font-weight:600;" required>
                </div>

                <div style="font-size:0.82rem; color:var(--text-secondary); flex:2; min-width:240px;">
                    <div>Tanggal terpilih: <b id="formatted-selected-date" style="color:var(--text-primary);">{{ $selectedDateCarbon->translatedFormat('l, d F Y') }}</b></div>
                    <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">
                        Data yang diinput melalui menu ini langsung berstatus <b>Terverifikasi Otomatis</b>.
                    </div>
                </div>
            </div>
        </div>

        {{-- 1. TRAFO A --}}
        <div class="section-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:10px; border-bottom:1px dashed var(--border);">
                <strong style="font-size:1.02rem; color:var(--text-primary);">1. TRAFO A</strong>
                <span id="badge-trafo-a" class="badge" style="font-size:0.75rem;">Max: <span id="label-max-trafo-a">—</span> °C</span>
            </div>

            <div style="margin-bottom:16px;">
                <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">Suhu Kumparan / Winding (°C) *</label>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 160px), 1fr)); gap:12px;">
                    <div>
                        <span style="font-size:0.72rem; color:var(--text-muted);">Ch 1 (R)</span>
                        <input type="number" step="0.1" name="trafo_a_suhu_ch1" id="trafo_a_ch1" class="input input-temp-a" value="{{ old('trafo_a_suhu_ch1', $numVal($reading->trafo_a_suhu_ch1, 1)) }}" placeholder="0.0" style="width:100%; font-weight:700;" required>
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--text-muted);">Ch 2 (S)</span>
                        <input type="number" step="0.1" name="trafo_a_suhu_ch2" id="trafo_a_ch2" class="input input-temp-a" value="{{ old('trafo_a_suhu_ch2', $numVal($reading->trafo_a_suhu_ch2, 1)) }}" placeholder="0.0" style="width:100%; font-weight:700;" required>
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--text-muted);">Ch 3 (T)</span>
                        <input type="number" step="0.1" name="trafo_a_suhu_ch3" id="trafo_a_ch3" class="input input-temp-a" value="{{ old('trafo_a_suhu_ch3', $numVal($reading->trafo_a_suhu_ch3, 1)) }}" placeholder="0.0" style="width:100%; font-weight:700;" required>
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:14px; margin-bottom:16px;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Status Trafo A *</label>
                    <div class="seg-group">
                        <label><input type="radio" name="trafo_a_status" value="Aktif" {{ old('trafo_a_status', $reading->trafo_a_status ?? 'Aktif') === 'Aktif' ? 'checked' : '' }}><span>● Aktif</span></label>
                        <label><input type="radio" name="trafo_a_status" value="Non aktif" {{ old('trafo_a_status', $reading->trafo_a_status ?? 'Aktif') === 'Non aktif' ? 'checked' : '' }}><span>○ Non Aktif</span></label>
                    </div>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Noise Level *</label>
                    <div class="seg-group">
                        <label><input type="radio" name="trafo_a_noise" value="Normal" {{ old('trafo_a_noise', $reading->trafo_a_noise ?? 'Normal') === 'Normal' ? 'checked' : '' }}><span>Normal</span></label>
                        <label><input type="radio" name="trafo_a_noise" value="Abnormal" {{ old('trafo_a_noise', $reading->trafo_a_noise ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}><span>Abnormal</span></label>
                    </div>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Module VRT Trafo A *</label>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <div class="seg-group">
                            <label><input type="radio" name="trafo_a_vrt_status" value="Normal" {{ old('trafo_a_vrt_status', $reading->trafo_a_vrt_status ?? 'Normal') === 'Normal' ? 'checked' : '' }}><span>Normal</span></label>
                            <label><input type="radio" name="trafo_a_vrt_status" value="Abnormal" {{ old('trafo_a_vrt_status', $reading->trafo_a_vrt_status ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}><span>Abnormal</span></label>
                        </div>
                        <div class="seg-group">
                            <label><input type="radio" name="trafo_a_vrt_mode" value="Auto" {{ old('trafo_a_vrt_mode', $reading->trafo_a_vrt_mode ?? 'Auto') === 'Auto' ? 'checked' : '' }}><span>Auto</span></label>
                            <label><input type="radio" name="trafo_a_vrt_mode" value="Manual" {{ old('trafo_a_vrt_mode', $reading->trafo_a_vrt_mode ?? 'Auto') === 'Manual' ? 'checked' : '' }}><span>Manual</span></label>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:16px;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Foto TCU Trafo A (Opsional jika sudah ada)</label>
                    <input type="file" name="trafo_a_foto_tcu" accept="image/*" class="input" style="width:100%; font-size:0.8rem;">
                    @if($reading->trafo_a_foto_tcu)
                        <div style="font-size:0.72rem; color:var(--info); margin-top:4px;">Foto tersimpan: {{ basename($reading->trafo_a_foto_tcu) }}</div>
                    @endif
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Others Trafo A</label>
                    <input type="text" name="trafo_a_others" class="input" value="{{ old('trafo_a_others', $reading->trafo_a_others) }}" placeholder="Lampu indikator / kebersihan..." style="width:100%; font-size:0.85rem;">
                </div>
            </div>
        </div>

        {{-- 2. TRAFO B --}}
        <div class="section-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:10px; border-bottom:1px dashed var(--border);">
                <strong style="font-size:1.02rem; color:var(--text-primary);">2. TRAFO B</strong>
                <span id="badge-trafo-b" class="badge" style="font-size:0.75rem;">Max: <span id="label-max-trafo-b">—</span> °C</span>
            </div>

            <div style="margin-bottom:16px;">
                <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">Suhu Kumparan / Winding (°C) *</label>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 160px), 1fr)); gap:12px;">
                    <div>
                        <span style="font-size:0.72rem; color:var(--text-muted);">Ch 1 (R)</span>
                        <input type="number" step="0.1" name="trafo_b_suhu_ch1" id="trafo_b_ch1" class="input input-temp-b" value="{{ old('trafo_b_suhu_ch1', $numVal($reading->trafo_b_suhu_ch1, 1)) }}" placeholder="0.0" style="width:100%; font-weight:700;" required>
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--text-muted);">Ch 2 (S)</span>
                        <input type="number" step="0.1" name="trafo_b_suhu_ch2" id="trafo_b_ch2" class="input input-temp-b" value="{{ old('trafo_b_suhu_ch2', $numVal($reading->trafo_b_suhu_ch2, 1)) }}" placeholder="0.0" style="width:100%; font-weight:700;" required>
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--text-muted);">Ch 3 (T)</span>
                        <input type="number" step="0.1" name="trafo_b_suhu_ch3" id="trafo_b_ch3" class="input input-temp-b" value="{{ old('trafo_b_suhu_ch3', $numVal($reading->trafo_b_suhu_ch3, 1)) }}" placeholder="0.0" style="width:100%; font-weight:700;" required>
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:14px; margin-bottom:16px;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Status Trafo B *</label>
                    <div class="seg-group">
                        <label><input type="radio" name="trafo_b_status" value="Aktif" {{ old('trafo_b_status', $reading->trafo_b_status ?? 'Aktif') === 'Aktif' ? 'checked' : '' }}><span>● Aktif</span></label>
                        <label><input type="radio" name="trafo_b_status" value="Non aktif" {{ old('trafo_b_status', $reading->trafo_b_status ?? 'Aktif') === 'Non aktif' ? 'checked' : '' }}><span>○ Non Aktif</span></label>
                    </div>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Noise Level *</label>
                    <div class="seg-group">
                        <label><input type="radio" name="trafo_b_noise" value="Normal" {{ old('trafo_b_noise', $reading->trafo_b_noise ?? 'Normal') === 'Normal' ? 'checked' : '' }}><span>Normal</span></label>
                        <label><input type="radio" name="trafo_b_noise" value="Abnormal" {{ old('trafo_b_noise', $reading->trafo_b_noise ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}><span>Abnormal</span></label>
                    </div>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Module VRT Trafo B *</label>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <div class="seg-group">
                            <label><input type="radio" name="trafo_b_vrt_status" value="Normal" {{ old('trafo_b_vrt_status', $reading->trafo_b_vrt_status ?? 'Normal') === 'Normal' ? 'checked' : '' }}><span>Normal</span></label>
                            <label><input type="radio" name="trafo_b_vrt_status" value="Abnormal" {{ old('trafo_b_vrt_status', $reading->trafo_b_vrt_status ?? 'Normal') === 'Abnormal' ? 'checked' : '' }}><span>Abnormal</span></label>
                        </div>
                        <div class="seg-group">
                            <label><input type="radio" name="trafo_b_vrt_mode" value="Auto" {{ old('trafo_b_vrt_mode', $reading->trafo_b_vrt_mode ?? 'Auto') === 'Auto' ? 'checked' : '' }}><span>Auto</span></label>
                            <label><input type="radio" name="trafo_b_vrt_mode" value="Manual" {{ old('trafo_b_vrt_mode', $reading->trafo_b_vrt_mode ?? 'Auto') === 'Manual' ? 'checked' : '' }}><span>Manual</span></label>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:16px;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Foto TCU Trafo B (Opsional jika sudah ada)</label>
                    <input type="file" name="trafo_b_foto_tcu" accept="image/*" class="input" style="width:100%; font-size:0.8rem;">
                    @if($reading->trafo_b_foto_tcu)
                        <div style="font-size:0.72rem; color:var(--info); margin-top:4px;">Foto tersimpan: {{ basename($reading->trafo_b_foto_tcu) }}</div>
                    @endif
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Others Trafo B</label>
                    <input type="text" name="trafo_b_others" class="input" value="{{ old('trafo_b_others', $reading->trafo_b_others) }}" placeholder="Lampu indikator / kebersihan..." style="width:100%; font-size:0.85rem;">
                </div>
            </div>
        </div>

        {{-- 3. SISTEM PENDINGIN (AC) --}}
        <div class="section-card">
            <div style="margin-bottom:14px; padding-bottom:10px; border-bottom:1px dashed var(--border);">
                <strong style="font-size:1.02rem; color:var(--text-primary);">3. SYSTEM PENDINGIN RUANGAN (AC RUANG TRAFO)</strong>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:14px; margin-bottom:16px;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Status AC *</label>
                    <div class="seg-group seg-group-blue">
                        <label><input type="radio" name="ac_status" value="On" {{ old('ac_status', $reading->ac_status ?? 'On') === 'On' ? 'checked' : '' }}><span>● ON</span></label>
                        <label><input type="radio" name="ac_status" value="Off" {{ old('ac_status', $reading->ac_status ?? 'On') === 'Off' ? 'checked' : '' }}><span>○ OFF</span></label>
                    </div>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Mode AC *</label>
                    <div class="seg-group seg-group-blue">
                        <label><input type="radio" name="ac_mode" value="Auto" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Auto' ? 'checked' : '' }}><span>Auto</span></label>
                        <label><input type="radio" name="ac_mode" value="Cool" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Cool' ? 'checked' : '' }}><span>Cool</span></label>
                        <label><input type="radio" name="ac_mode" value="Dry" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Dry' ? 'checked' : '' }}><span>Dry</span></label>
                        <label><input type="radio" name="ac_mode" value="Fan" {{ old('ac_mode', $reading->ac_mode ?? 'Cool') === 'Fan' ? 'checked' : '' }}><span>Fan</span></label>
                    </div>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Unit Beroperasi *</label>
                    <div class="seg-group seg-group-blue">
                        @for($u = 1; $u <= 4; $u++)
                            <label><input type="radio" name="ac_unit_beroperasi" value="{{ $u }}" {{ (int)old('ac_unit_beroperasi', $reading->ac_unit_beroperasi ?? 2) === $u ? 'checked' : '' }}><span>{{ $u }} Unit</span></label>
                        @endfor
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap:16px; margin-bottom:16px;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Set Point Temperature AC (°C) *</label>
                    <input type="number" step="0.5" name="ac_set_point_suhu" class="input" value="{{ old('ac_set_point_suhu', $numVal($reading->ac_set_point_suhu, 1)) }}" placeholder="20.0" style="width:100%; font-weight:700;" required>
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Suhu Aktual Ruangan (°C) *</label>
                    <input type="number" step="0.1" name="ac_suhu_ruangan" class="input" value="{{ old('ac_suhu_ruangan', $numVal($reading->ac_suhu_ruangan, 1)) }}" placeholder="24.5" style="width:100%; font-weight:700;" required>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:16px;">
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Foto Remote AC (Opsional jika sudah ada)</label>
                    <input type="file" name="ac_foto_remote" accept="image/*" class="input" style="width:100%; font-size:0.8rem;">
                    @if($reading->ac_foto_remote)
                        <div style="font-size:0.72rem; color:var(--info); margin-top:4px;">Foto tersimpan: {{ basename($reading->ac_foto_remote) }}</div>
                    @endif
                </div>
                <div>
                    <label style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:4px;">Others AC / Ruangan</label>
                    <input type="text" name="ac_others" class="input" value="{{ old('ac_others', $reading->ac_others) }}" placeholder="Filter AC / drainase..." style="width:100%; font-size:0.85rem;">
                </div>
            </div>
        </div>

        {{-- Catatan & Tombol Simpan --}}
        <div class="section-card">
            <div style="margin-bottom:16px;">
                <label style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">Catatan Tambahan</label>
                <textarea name="catatan" class="input" rows="2" style="width:100%; font-size:0.85rem;">{{ old('catatan', $reading->catatan) }}</textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:12px;">
                <a href="{{ route('public-area.trafo.index') }}" class="btn">Batal</a>
                <button type="submit" class="btn btn-primary" style="background:#ef4444; border-color:#ef4444; font-weight:700; padding:10px 24px;">
                    💾 Simpan Logsheet Trafo (Back Date)
                </button>
            </div>
        </div>
    </form>
</section>

<script>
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

    // Date change listener for fetching reference data
    const dateInput = document.getElementById('tanggal');
    if (dateInput) {
        dateInput.addEventListener('change', function() {
            const newDate = this.value;
            if (!newDate) return;
            window.location.href = '{{ route("public-area.manual.trafo") }}?tanggal=' + encodeURIComponent(newDate);
        });
    }
</script>
@endsection
