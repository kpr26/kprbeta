@extends('layouts.panel')

@php
    $isSuperAdmin = auth()->user()->isSuperAdmin();
    $photoRequired = ! $isSuperAdmin && empty($reading->foto);
    $fmt = fn ($v) => \App\Models\PublicAreaMeterReading::formatActualValue($v);
    $rawVal = old('stand_meter', $reading->exactStandValue() ?? '');
    $prevRaw = $last?->exactStandValue() ?? '';
@endphp

@section('title', 'Input ' . $meter['name'])
@section('page-title', 'Input kWh Meter PA — ' . $meter['label'])
@section('page-subtitle', 'Lokasi: ' . $meter['location'] . ' · Satuan: ' . $meter['unit'] . ' (' . now()->translatedFormat('l, d F Y') . ')')

@section('panel')
<form method="POST" action="{{ route('public-area.kwh-pa.store') }}" enctype="multipart/form-data"
      class="panel form-offline-pa-kwhpa"
      data-offline-type="public_area_kwh_pa"
      data-photo-required="{{ $photoRequired ? '1' : '0' }}"
      data-meter-label="{{ $meter['name'] }} ({{ $meter['unit'] }})"
      data-target-redirect="{{ route('public-area.kwh-pa.index') }}"
      id="form-pa-kwhpa-single">
    @csrf
    <input type="hidden" name="meter_key" value="{{ $meterKey }}">

    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span class="badge" style="background:{{ $meter['color'] }}22; color:{{ $meter['color'] }}; border:1px solid {{ $meter['color'] }}55; font-size:0.74rem; padding:3px 9px; font-weight:700;">
                    {{ $meter['badge'] }}
                </span>
                <h2 style="margin:0;">{{ $meter['name'] }}</h2>
            </div>
            <p>{{ $meter['desc'] }}</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('public-area.kwh-pa.index') }}" class="btn btn-sm">
                ← Kembali ke Daftar kWh Meter PA
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom:18px;">
            <div>
                <strong>Periksa kembali input Anda:</strong>
                <ul style="margin:6px 0 0 18px; padding:0;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:14px; margin-bottom:18px;">
        <div style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:10px; padding:14px;">
            <div style="font-size:0.72rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Tanggal Pencatatan</div>
            <div style="font-size:1.05rem; font-weight:700; color:var(--text-primary); margin-top:4px;">
                {{ now()->translatedFormat('l, d F Y') }}
            </div>
        </div>

        <div style="background:rgba(16,185,129,0.08); border:1px solid rgba(16,185,129,0.35); border-radius:10px; padding:14px;">
            <div style="font-size:0.72rem; text-transform:uppercase; color:#10b981; font-weight:700;">Acuan Stand Sebelumnya (Wajib Perhatikan Satuan)</div>
            @if ($last && $last->exactStandValue() !== null)
                <div style="font-size:1.25rem; font-weight:800; color:var(--text-primary); margin-top:4px; font-variant-numeric:tabular-nums;">
                    {{ $fmt($last->exactStandValue()) }} <span style="font-size:0.85rem; color:{{ $meter['color'] }};">{{ $meter['unit'] }}</span>
                </div>
                <div style="font-size:0.76rem; color:var(--text-muted); margin-top:2px;">
                    Dicatat {{ $last->tanggal->translatedFormat('d F Y') }} &middot; Format input: <code>{{ $prevRaw }}</code>
                </div>
            @else
                <div style="font-size:0.88rem; color:var(--text-muted); margin-top:6px;">
                    Belum ada histori stand sebelumnya — pastikan angka &amp; satuan (<b>{{ $meter['unit'] }}</b>) sesuai display panel.
                </div>
            @endif
        </div>
    </div>

    <div class="meter-section" style="border-top:3px solid {{ $meter['color'] }};">
        <h3>Angka Stand {{ $meter['label'] }} ({{ $meter['unit'] }})</h3>

        <div class="field">
            <label for="stand_meter">Nilai Stand Meter ({{ $meter['unit'] }}) <span class="req">*</span></label>
            <div style="position:relative;">
                <input type="text" inputmode="decimal" id="stand_meter" name="stand_meter" class="input"
                    value="{{ $rawVal }}"
                    data-prev="{{ $prevRaw }}"
                    data-unit="{{ $meter['unit'] }}"
                    placeholder="{{ $prevRaw ?: 'Masukkan angka aktual sesuai display panel' }}"
                    required
                    style="padding-right:70px; font-size:1.15rem; font-weight:700; font-variant-numeric:tabular-nums;">
                <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:0.84rem; font-weight:800; padding:3px 9px; border-radius:6px; background:{{ $meter['color'] }}22; color:{{ $meter['color'] }}; border:1px solid {{ $meter['color'] }}55;">
                    {{ $meter['unit'] }}
                </span>
            </div>
            <p class="calc-diff-hint" id="kwhPaSingleDiffHint" style="font-size:0.82rem; margin-top:6px; min-height:20px;"></p>
            @error('stand_meter')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field photo-upload-group" style="margin-top:16px;">
            <label style="font-size:0.82rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; display:block; margin-bottom:6px;">
                Foto Fisik Panel / Meteran
                @if($isSuperAdmin)
                    <span style="color:var(--accent); font-weight:600; text-transform:none;">(Opsional khusus Super Admin)</span>
                @elseif($reading->foto)
                    <span style="color:var(--text-muted); font-weight:600; text-transform:none;">(Opsional ganti)</span>
                @else
                    <span class="req" style="color:#ef4444;">* (Wajib — Kamera atau Galeri/File)</span>
                @endif
            </label>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:8px;">
                <label class="btn-pick-gallery" style="display:flex; align-items:center; justify-content:center; gap:8px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:10px 14px; border-radius:8px; cursor:pointer; font-size:0.85rem; color:var(--text-secondary); text-align:center;">
                    <span>Dari Galeri / File</span>
                    <input type="file" name="foto" accept="image/*" class="input-file-main" style="display:none;">
                </label>

                <label class="btn-pick-camera" style="display:flex; align-items:center; justify-content:center; gap:8px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:10px 14px; border-radius:8px; cursor:pointer; font-size:0.85rem; color:var(--text-secondary); text-align:center;">
                    <span>Buka Kamera</span>
                    <input type="file" accept="image/*" capture="environment" class="input-file-camera" style="display:none;">
                </label>
            </div>

            <div class="photo-preview-wrap" style="{{ $reading->foto ? 'display:flex;' : 'display:none;' }} margin-top:10px; align-items:center; gap:12px; background:var(--bg-card-subtle); padding:10px 14px; border-radius:8px; border:1px solid var(--border);">
                <img class="img-preview" src="{{ $reading->foto ? asset('storage/'.$reading->foto) : '' }}" alt="Preview" style="width:56px; height:56px; object-fit:cover; border-radius:6px; border:1px solid var(--border);">
                <div style="flex:1; overflow:hidden;">
                    <div class="photo-preview-name" style="font-size:0.84rem; color:var(--text-primary); font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        {{ $reading->foto ? 'Foto tersimpan sebelumnya' : '' }}
                    </div>
                    <div class="photo-preview-status" style="font-size:0.75rem; color:var(--success);">✓ Foto siap dilampirkan</div>
                </div>
                <button type="button" class="btn-clear-photo" style="background:none; border:none; color:#ef4444; font-size:1.2rem; cursor:pointer;" title="Batalkan foto">✕</button>
            </div>
            @error('foto')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field" style="margin-top:14px;">
            <label for="catatan">Catatan Kondisi Panel (Opsional)</label>
            <textarea id="catatan" name="catatan" rows="2" class="input" placeholder="Contoh: Display normal, panel bersih...">{{ old('catatan', $reading->catatan) }}</textarea>
        </div>
    </div>

    <div class="form-foot">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('public-area.kwh-pa.index') }}" class="btn">Batal</a>
            <span style="font-size:0.78rem; color:var(--text-muted);">Mendukung penyimpanan offline otomatis di HP saat sinyal lemah.</span>
        </div>
        <button type="submit" class="btn btn-primary">
            Simpan Stand {{ $meter['label'] }}
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const inp = document.getElementById('stand_meter');
    const hint = document.getElementById('kwhPaSingleDiffHint');

    function normalizeDecimalStr(v) {
        if (v === null || v === undefined) return '';
        let s = String(v).trim().replace(/\s+/g, '');
        if (!s) return '';
        const hasDot = s.includes('.');
        const hasComma = s.includes(',');
        if (hasDot && hasComma) {
            if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                s = s.replace(/\./g, '').replace(',', '.');
            } else {
                s = s.replace(/,/g, '');
            }
        } else if (hasComma) {
            s = s.replace(',', '.');
        }
        return s;
    }

    function parseNum(v) {
        const s = normalizeDecimalStr(v);
        if (!s) return NaN;
        return Number(s);
    }

    function fmtDecimalStr(str) {
        const s = normalizeDecimalStr(str);
        if (!s) return '';
        const neg = s.startsWith('-');
        const unsigned = neg ? s.slice(1) : s;
        const parts = unsigned.split('.');
        const intRaw = (parts[0] || '0').replace(/^0+(?=\d)/, '') || '0';
        const intFmt = intRaw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        const frac = parts[1] !== undefined ? parts[1].replace(/0+$/, '') : '';
        const out = frac !== '' ? (intFmt + ',' + frac) : intFmt;
        return neg && out !== '0' ? ('-' + out) : out;
    }

    function fmtActual(val) {
        const clean = Number(Number(val).toFixed(12));
        return fmtDecimalStr(String(clean));
    }

    function updateDiff() {
        if (!inp || !hint) return;
        const curStr = normalizeDecimalStr(inp.value);
        const prev = parseNum(inp.dataset.prev);
        const cur = parseNum(curStr);
        const unit = inp.dataset.unit || 'kWh';

        if (!curStr || isNaN(cur)) {
            hint.textContent = '';
            return;
        }
        if (isNaN(prev)) {
            hint.innerHTML = `<span style="color:var(--text-secondary);">Angka dicatat: <b>${fmtDecimalStr(curStr)} ${unit}</b></span>`;
            return;
        }

        const diff = cur - prev;
        if (diff < 0) {
            hint.innerHTML = `<span style="color:#ef4444; font-weight:700;">✕ Lebih kecil dari stand sebelumnya (${fmtActual(diff)} ${unit}). Periksa angka/koma Anda!</span>`;
            return;
        }

        hint.innerHTML = `<span style="color:#10b981; font-weight:700;">✓ Pemakaian dari stand sebelumnya: +${fmtActual(diff)} ${unit}</span>`;
    }

    if (inp) {
        inp.addEventListener('input', updateDiff);
        updateDiff();
    }

    document.querySelectorAll('.photo-upload-group').forEach(group => {
        const mainInput = group.querySelector('.input-file-main');
        const cameraInput = group.querySelector('.input-file-camera');
        const previewWrap = group.querySelector('.photo-preview-wrap');
        const imgPreview = group.querySelector('.img-preview');
        const namePreview = group.querySelector('.photo-preview-name');
        const clearBtn = group.querySelector('.btn-clear-photo');

        function handleFile(file) {
            if (!file) return;
            group.style.outline = 'none';
            if (imgPreview) imgPreview.src = URL.createObjectURL(file);
            if (namePreview) namePreview.textContent = file.name;
            if (previewWrap) previewWrap.style.display = 'flex';
        }

        if (mainInput) {
            mainInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    this.setAttribute('name', 'foto');
                    if (cameraInput) {
                        cameraInput.removeAttribute('name');
                        cameraInput.value = '';
                    }
                    handleFile(this.files[0]);
                }
            });
        }
        if (cameraInput) {
            cameraInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    this.setAttribute('name', 'foto');
                    if (mainInput) {
                        mainInput.removeAttribute('name');
                        mainInput.value = '';
                    }
                    handleFile(this.files[0]);
                }
            });
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (mainInput) {
                    mainInput.value = '';
                    mainInput.setAttribute('name', 'foto');
                }
                if (cameraInput) {
                    cameraInput.value = '';
                    cameraInput.removeAttribute('name');
                }
                if (previewWrap) previewWrap.style.display = 'none';
            });
        }
    });
})();
</script>
@endpush
