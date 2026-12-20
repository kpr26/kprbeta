@extends('layouts.panel')

@php
    $fmt = fn ($v) => \App\Models\PublicAreaMeterReading::formatActualValue($v !== null ? (float) $v : null);
    $rawVal = old('stand_meter', $reading->stand_meter !== null ? \App\Models\PublicAreaMeterReading::formatActualValue((float) $reading->stand_meter, true) : '');
    $prevRaw = $last?->stand_meter !== null ? \App\Models\PublicAreaMeterReading::formatActualValue((float) $last->stand_meter, true) : '';
@endphp

@section('title', 'Edit ' . $meter['name'])
@section('page-title', 'Edit Stand kWh Meter PA')
@section('page-subtitle', $meter['name'] . ' (' . $meter['unit'] . ') — ' . $reading->tanggal->translatedFormat('d F Y'))

@section('panel')
<form method="POST" action="{{ route('public-area.kwh-pa.update', $reading) }}" enctype="multipart/form-data" class="panel" style="max-width:780px; margin:0 auto;">
    @csrf
    @method('PUT')

    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                <span class="badge badge-warning" style="font-size:0.74rem;">Edit Data (SPV &amp; Super Admin)</span>
                <span class="badge" style="background:{{ $meter['color'] }}22; color:{{ $meter['color'] }}; border:1px solid {{ $meter['color'] }}55; font-size:0.74rem;">{{ $meter['unit'] }}</span>
            </div>
            <h2 style="margin:0;">{{ $meter['name'] }}</h2>
            <p>Ubah tanggal, angka stand aktual (bebas desimal mengikuti display panel), foto, atau catatan pencatatan.</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('public-area.kwh-pa.index') }}" class="btn btn-sm">← Kembali</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom:18px;">
            <div>
                <strong>Periksa kembali isian formulir:</strong>
                <ul style="margin:6px 0 0 18px; padding:0;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="top-fields">
        <div class="field">
            <label for="tanggal">Tanggal Pencatatan <span class="req">*</span></label>
            <input type="date" id="tanggal" name="tanggal" class="input"
                value="{{ old('tanggal', $reading->tanggal->format('Y-m-d')) }}"
                max="{{ today()->toDateString() }}" required>
            @error('tanggal')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label>Acuan Stand Sebelumnya</label>
            <div class="input" style="background:rgba(16,185,129,0.08); border-color:rgba(16,185,129,0.35);">
                @if ($last && $last->stand_meter !== null)
                    <b>{{ $fmt($last->stand_meter) }} {{ $meter['unit'] }}</b> ({{ $last->tanggal->translatedFormat('d M Y') }})
                @else
                    Belum ada pencatatan sebelumnya
                @endif
            </div>
        </div>
    </div>

    <div class="meter-section" style="margin-top:18px; border-top:3px solid {{ $meter['color'] }};">
        <div class="field">
            <label for="stand_meter">Nilai Stand Meter ({{ $meter['unit'] }}) <span class="req">*</span></label>
            <div style="position:relative;">
                <input type="text" inputmode="decimal" id="stand_meter" name="stand_meter" class="input"
                    value="{{ $rawVal }}" data-prev="{{ $prevRaw }}" data-unit="{{ $meter['unit'] }}"
                    required style="padding-right:70px; font-size:1.1rem; font-weight:700; font-variant-numeric:tabular-nums;">
                <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:0.84rem; font-weight:800; color:{{ $meter['color'] }};">
                    {{ $meter['unit'] }}
                </span>
            </div>
            @error('stand_meter')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field" style="margin-top:14px;">
            <label for="foto">Ganti Foto Panel (Opsional)</label>
            @if($reading->foto)
                <div style="margin-bottom:10px;">
                    <img src="{{ asset('storage/'.$reading->foto) }}" alt="Foto saat ini" style="max-height:150px; border-radius:8px; border:1px solid var(--border);">
                </div>
            @endif
            <input type="file" id="foto" name="foto" accept="image/*" class="input">
            @error('foto')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field" style="margin-top:14px;">
            <label for="catatan">Catatan</label>
            <textarea id="catatan" name="catatan" rows="2" class="input">{{ old('catatan', $reading->catatan) }}</textarea>
        </div>
    </div>

    <div class="form-foot">
        <a href="{{ route('public-area.kwh-pa.show', $reading) }}" class="btn">Batal</a>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
    </div>
</form>
@endsection
