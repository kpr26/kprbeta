@extends('layouts.panel')

@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '—';
    $tglCarbon = $reading->tanggal;
@endphp

@section('title', 'Edit Logsheet LVSB — ' . $tglCarbon->format('d/m/Y'))
@section('page-title', 'Edit Logsheet LVSB')
@section('page-subtitle', 'Pencatatan Parameter Feeder Panel LVSB — ' . $tglCarbon->translatedFormat('l, d F Y'))

@section('panel')
<style>
    .input-unit input::-webkit-outer-spin-button,
    .input-unit input::-webkit-inner-spin-button {
        -webkit-appearance: none !important;
        margin: 0 !important;
    }
    .input-unit input[type=number] {
        -moz-appearance: textfield !important;
    }
    .input-unit span {
        pointer-events: none !important;
        user-select: none !important;
    }
    .lvsb-input-compact {
        min-width: 0 !important;
        box-sizing: border-box !important;
    }
</style>
<section class="panel" style="max-width:1200px; margin:0 auto;">
    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:14px;">
        <div>
            <h2>
                <span style="color:#fbbf24;">⚡</span>
                Edit Logsheet LVSB — {{ $tglCarbon->format('d/m/Y') }}
            </h2>
            <p style="color:var(--text-secondary); margin:4px 0 0; font-size:0.88rem;">
                Menu khusus <b>Super Admin</b> untuk mengoreksi angka parameter panel LVSB atau lampiran foto tanpa perlu menghapus data.
            </p>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('public-area.lvsb.show', $reading) }}" class="btn btn-sm">
                ← Kembali ke Detail
            </a>
            <a href="{{ route('public-area.lvsb.index') }}" class="btn btn-sm" style="background:rgba(255,255,255,0.06); color:var(--text-secondary);">
                Daftar LVSB
            </a>
            <span class="badge" style="background:rgba(245,158,11,0.15); color:var(--warning); border:1px solid rgba(245,158,11,0.3); font-size:0.75rem; padding:4px 8px; border-radius:6px; font-weight:700;">
                ★ Super Admin Mode Edit
            </span>
        </div>
    </div>

    @if($errors->any())
        <div class="status-banner warn" style="margin-bottom:20px;">
            Periksa kembali isian formulir — terdapat {{ $errors->count() }} kesalahan input:
            <ul style="margin:6px 0 0 18px; padding:0;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public-area.lvsb.update', $reading) }}" enctype="multipart/form-data" id="form-pa-lvsb-edit" data-loading-text="Menyimpan perubahan logsheet LVSB...">
        @csrf
        @method('PUT')

        {{-- Tanggal & Info Petugas --}}
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:18px; margin-bottom:24px; box-shadow:var(--shadow-sm);">
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px;">
                <div style="flex:1; min-width:240px; max-width:320px;">
                    <label for="tanggal" style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Tanggal Pencatatan <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="date" id="tanggal" name="tanggal" class="input" value="{{ old('tanggal', $tglCarbon->toDateString()) }}" max="{{ now()->format('Y-m-d') }}" required style="font-weight:600; font-size:1rem; padding:8px 12px; width:100%;">
                </div>
                <div style="font-size:0.84rem; color:var(--text-secondary);">
                    <div>Dicatat awal oleh: <b style="color:var(--text-primary);">{{ $reading->user?->name ?? 'User Terhapus' }}</b> ({{ $reading->user?->role ?? 'teknisi' }})</div>
                    <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">Waktu dibuat: {{ $reading->created_at->format('d/m/Y H:i:s') }}</div>
                </div>
            </div>
        </div>

        {{-- 6 GRUP LVSB --}}
        <div style="display:flex; flex-direction:column; gap:20px;">
            @foreach ($structure as $gKey => $group)
                <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:10px; overflow:hidden; box-shadow:var(--shadow-sm);">
                    {{-- Header Grup --}}
                    <div style="background:var(--bg-card-subtle); padding:10px 16px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span style="background:{{ $group['color'] }}20; color:{{ $group['color'] }}; border:1px solid {{ $group['color'] }}40; font-size:0.72rem; padding:2px 8px; border-radius:6px; font-weight:700; text-transform:uppercase;">
                                {{ $group['badge'] }}
                            </span>
                            <span style="font-weight:700; color:var(--text-primary); font-size:0.95rem;">
                                {{ $group['title'] }}
                            </span>
                        </div>
                    </div>

                    {{-- Isi Grup --}}
                    <div style="padding:14px 16px;">
                        @if ($group['has_subgroups'])
                            <div style="display:flex; flex-direction:column; gap:14px;">
                                @foreach ($group['subgroups'] as $sKey => $sub)
                                    <div style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:8px; padding:12px 14px;">
                                        <div style="font-weight:600; font-size:0.85rem; color:var(--text-primary); margin-bottom:10px; display:flex; align-items:center; gap:6px;">
                                            <span style="color:{{ $group['color'] }};">▸</span>
                                            <span>{{ $sub['label'] }}</span>
                                        </div>

                                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px;">
                                            @foreach ($sub['fields'] as $fKey => $fMeta)
                                                @php
                                                    $val = old("readings.{$gKey}.{$sKey}.{$fKey}", $reading->val($gKey, $sKey, $fKey));
                                                    $prevVal = $prevReading?->val($gKey, $sKey, $fKey);
                                                    $u = $fMeta['unit'];
                                                    $uLen = strlen($u);
                                                    $padR = $fKey === 'energy' ? '44px' : ($uLen <= 1 ? '22px' : ($uLen === 2 ? '28px' : '36px'));
                                                @endphp
                                                <div>
                                                    <label style="font-size:0.74rem; font-weight:600; color:var(--text-muted); display:block; margin-bottom:3px;">
                                                        {{ $fMeta['label'] }}
                                                    </label>
                                                    <div class="input-unit" style="position:relative;">
                                                        <input type="number" step="{{ $fMeta['step'] }}" inputmode="decimal" name="readings[{{ $gKey }}][{{ $sKey }}][{{ $fKey }}]" class="input lvsb-input-compact" value="{{ $val }}" placeholder="{{ $fMeta['placeholder'] }}" style="width:100%; padding-right:{{ $padR }} !important; padding-left:8px; font-size:0.85rem;">
                                                        <span style="position:absolute; right:7px; top:50%; transform:translateY(-50%); font-size:0.75rem; color:var(--text-muted); pointer-events:none; font-weight:600;">
                                                            {{ $u }}
                                                        </span>
                                                    </div>
                                                    @if($prevVal !== null && $prevVal !== '')
                                                        <div style="font-size:0.68rem; color:var(--text-muted); margin-top:2px;">
                                                            Prev: <b>{{ $n($prevVal, $fKey === 'energy' ? 8 : 2) }} {{ $u }}</b>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px;">
                                @foreach ($group['fields'] as $fKey => $fMeta)
                                    @php
                                        $val = old("readings.{$gKey}.{$fKey}", $reading->val($gKey, $fKey));
                                        $prevVal = $prevReading?->val($gKey, $fKey);
                                        $u = $fMeta['unit'];
                                        $uLen = strlen($u);
                                        $padR = $fKey === 'energy' ? '44px' : ($uLen <= 1 ? '22px' : ($uLen === 2 ? '28px' : '36px'));
                                    @endphp
                                    <div>
                                        <label style="font-size:0.74rem; font-weight:600; color:var(--text-muted); display:block; margin-bottom:3px;">
                                            {{ $fMeta['label'] }}
                                        </label>
                                        <div class="input-unit" style="position:relative;">
                                            <input type="number" step="{{ $fMeta['step'] }}" inputmode="decimal" name="readings[{{ $gKey }}][{{ $fKey }}]" class="input lvsb-input-compact" value="{{ $val }}" placeholder="{{ $fMeta['placeholder'] }}" style="width:100%; padding-right:{{ $padR }} !important; padding-left:8px; font-size:0.85rem;">
                                            <span style="position:absolute; right:7px; top:50%; transform:translateY(-50%); font-size:0.75rem; color:var(--text-muted); pointer-events:none; font-weight:600;">
                                                {{ $u }}
                                            </span>
                                        </div>
                                        @if($prevVal !== null && $prevVal !== '')
                                            <div style="font-size:0.68rem; color:var(--text-muted); margin-top:2px;">
                                                Prev: <b>{{ $n($prevVal, $fKey === 'energy' ? 8 : 2) }} {{ $u }}</b>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Foto Per Grup (Opsional Ganti) --}}
                        @php
                            $groupFoto = $reading->fotos[$gKey] ?? null;
                        @endphp
                        <div class="photo-upload-group" style="margin-top:14px; padding-top:10px; border-top:1px dashed var(--border);">
                            <div style="font-size:0.74rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:6px;">
                                Foto Panel {{ $group['title'] }} (Opsional)
                            </div>

                            @if ($groupFoto)
                                <div style="display:flex; align-items:center; gap:10px; background:var(--bg-card); border:1px solid var(--border); border-radius:6px; padding:6px 10px; margin-bottom:8px;">
                                    <img src="{{ asset('storage/'.$groupFoto) }}" alt="Foto {{ $group['title'] }}" style="width:42px; height:42px; object-fit:cover; border-radius:4px; border:1px solid rgba(251,191,36,0.3);">
                                    <div style="font-size:0.75rem; color:var(--text-secondary);">
                                        Foto tersimpan saat ini. Pilih file baru untuk mengganti.
                                    </div>
                                </div>
                            @endif

                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <label class="btn-pick-gallery" style="display:inline-flex; align-items:center; gap:6px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:6px 10px; border-radius:6px; cursor:pointer; font-size:0.78rem; color:var(--text-secondary);">
                                    <span>🖼️ Ganti Galeri</span>
                                    <input type="file" name="fotos[{{ $gKey }}]" accept="image/*" class="input-file-main" style="display:none;">
                                </label>
                                <label class="btn-pick-camera" style="display:inline-flex; align-items:center; gap:6px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:6px 10px; border-radius:6px; cursor:pointer; font-size:0.78rem; color:var(--text-secondary);">
                                    <span>📷 Kamera Baru</span>
                                    <input type="file" accept="image/*" capture="environment" class="input-file-camera" style="display:none;">
                                </label>
                            </div>

                            <div class="photo-preview-wrap" style="display:none; margin-top:8px; align-items:center; gap:10px; background:var(--bg-card-subtle); padding:6px 10px; border-radius:6px; border:1px solid var(--border);">
                                <img class="img-preview" src="" alt="Preview Baru" style="width:42px; height:42px; object-fit:cover; border-radius:4px; border:1px solid var(--border);">
                                <div style="flex:1; overflow:hidden;">
                                    <div class="photo-preview-name" style="font-size:0.78rem; color:var(--text-primary); font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>
                                    <div class="photo-preview-status" style="font-size:0.72rem; color:var(--success);">✓ Foto baru siap menggantikan yang lama</div>
                                </div>
                                <button type="button" class="btn-clear-photo" style="background:none; border:none; color:#ef4444; font-size:1.1rem; cursor:pointer;" title="Batalkan foto">✕</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Foto Utama & Catatan Umum --}}
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:10px; padding:16px; margin-top:20px; box-shadow:var(--shadow-sm);">
            <div class="photo-upload-group" style="margin-bottom:16px;">
                <label style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                    Foto Utama Keseluruhan Panel LVSB (Opsional)
                </label>

                @if ($reading->foto)
                    <div style="display:flex; align-items:center; gap:12px; background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:8px; padding:8px 12px; margin-bottom:10px;">
                        <img src="{{ asset('storage/'.$reading->foto) }}" alt="Foto Utama Saat Ini" style="width:52px; height:52px; object-fit:cover; border-radius:6px; border:1px solid rgba(251,191,36,0.3);">
                        <div style="font-size:0.78rem; color:var(--text-secondary);">
                            Foto utama tersimpan saat ini.
                        </div>
                    </div>
                @endif

                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <label class="btn-pick-gallery" style="display:inline-flex; align-items:center; gap:6px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:6px 12px; border-radius:6px; cursor:pointer; font-size:0.8rem; color:var(--text-secondary);">
                        <span>🖼️ Ganti Galeri</span>
                        <input type="file" name="foto" accept="image/*" class="input-file-main" style="display:none;">
                    </label>
                    <label class="btn-pick-camera" style="display:inline-flex; align-items:center; gap:6px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:6px 12px; border-radius:6px; cursor:pointer; font-size:0.8rem; color:var(--text-secondary);">
                        <span>📷 Kamera Baru</span>
                        <input type="file" accept="image/*" capture="environment" class="input-file-camera" style="display:none;">
                    </label>
                </div>

                <div class="photo-preview-wrap" style="display:none; margin-top:8px; align-items:center; gap:10px; background:var(--bg-card-subtle); padding:6px 12px; border-radius:6px; border:1px solid var(--border);">
                    <img class="img-preview" src="" alt="Preview Baru" style="width:48px; height:48px; object-fit:cover; border-radius:4px; border:1px solid var(--border);">
                    <div style="flex:1; overflow:hidden;">
                        <div class="photo-preview-name" style="font-size:0.8rem; color:var(--text-primary); font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>
                        <div class="photo-preview-status" style="font-size:0.72rem; color:var(--success);">✓ Foto utama baru siap diunggah</div>
                    </div>
                    <button type="button" class="btn-clear-photo" style="background:none; border:none; color:#ef4444; font-size:1.1rem; cursor:pointer;" title="Batalkan foto">✕</button>
                </div>
            </div>

            <div class="field">
                <label for="catatan" style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                    Catatan Petugas / Koreksi LVSB
                </label>
                <textarea id="catatan" name="catatan" class="input" rows="3" placeholder="Keterangan koreksi parameter LVSB jika ada...">{{ old('catatan', $reading->catatan) }}</textarea>
                @error('catatan')<p class="err" style="color:#ef4444; font-size:0.78rem; margin-top:4px;">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Tombol Aksi Simpan --}}
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-top:20px;">
            <a href="{{ route('public-area.lvsb.show', $reading) }}" class="btn">
                Batal
            </a>
            <button type="submit" class="btn btn-primary" style="padding:10px 24px; font-weight:700; background:#f59e0b; border-color:#d97706; color:#0f172a; display:inline-flex; align-items:center; gap:8px;">
                <svg viewBox="0 0 20 20" fill="currentColor" style="width:18px; height:18px;"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/></svg>
                <span>Simpan Perubahan LVSB (Super Admin)</span>
            </button>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.photo-upload-group').forEach(group => {
        const mainInput   = group.querySelector('.input-file-main');
        const cameraInput = group.querySelector('.input-file-camera');
        const previewWrap = group.querySelector('.photo-preview-wrap');
        const imgPreview  = group.querySelector('.img-preview');
        const namePreview = group.querySelector('.photo-preview-name');
        const clearBtn    = group.querySelector('.btn-clear-photo');

        function handleFile(file, source) {
            if (!file) return;
            if (imgPreview) imgPreview.src = URL.createObjectURL(file);
            if (namePreview) {
                const srcLabel = source === 'camera' ? '📷 Kamera' : '🖼️ Galeri';
                namePreview.textContent = `${srcLabel}: ${file.name}`;
            }
            if (previewWrap) previewWrap.style.display = 'flex';

            if (source === 'camera' && mainInput) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    mainInput.files = dt.files;
                } catch(e) {}
            }
        }

        if (mainInput) {
            mainInput.addEventListener('change', function() {
                if (this.files && this.files[0]) handleFile(this.files[0], 'gallery');
            });
        }
        if (cameraInput) {
            cameraInput.addEventListener('change', function() {
                if (this.files && this.files[0]) handleFile(this.files[0], 'camera');
            });
        }
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                if (mainInput) mainInput.value = '';
                if (cameraInput) cameraInput.value = '';
                if (previewWrap) previewWrap.style.display = 'none';
                if (imgPreview) imgPreview.src = '';
                if (namePreview) namePreview.textContent = '';
            });
        }
    });
</script>
@endpush
