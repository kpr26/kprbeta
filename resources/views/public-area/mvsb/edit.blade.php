@extends('layouts.panel')

@php
    $n = fn ($v, $d = 2) => ($v !== null && $v !== '') ? number_format((float)$v, $d, ',', '.') : '—';
    $tglCarbon = $reading->tanggal;
@endphp

@section('title', 'Edit Logsheet MVSB — ' . $tglCarbon->format('d/m/Y'))
@section('page-title', 'Edit Logsheet MVSB')
@section('page-subtitle', 'Pencatatan Parameter Tegangan Menengah 20kV & Arus Panel Incoming PLN — ' . $tglCarbon->translatedFormat('l, d F Y'))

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
</style>
<section class="panel" style="max-width:800px; margin:0 auto;">
    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:14px;">
        <div>
            <h2>
                <span style="color:var(--purple);">⚡</span>
                Edit Logsheet MVSB — {{ $tglCarbon->format('d/m/Y') }}
            </h2>
            <p style="color:var(--text-secondary); margin:4px 0 0; font-size:0.88rem;">
                Menu khusus <b>Super Admin</b> untuk mengoreksi angka Voltage 20kV, Current, atau lampiran foto panel MVSB.
            </p>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('public-area.mvsb.show', $reading) }}" class="btn btn-sm">
                ← Kembali ke Detail
            </a>
            <a href="{{ route('public-area.mvsb.index') }}" class="btn btn-sm" style="background:rgba(255,255,255,0.06); color:var(--text-secondary);">
                Riwayat MVSB
            </a>
            <span class="badge" style="background:rgba(168,85,247,0.15); color:var(--purple); border:1px solid rgba(168,85,247,0.3); font-size:0.75rem; padding:4px 8px; border-radius:6px; font-weight:700;">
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

    <form method="POST" action="{{ route('public-area.mvsb.update', $reading) }}" enctype="multipart/form-data" id="form-pa-mvsb-edit" data-loading-text="Menyimpan perubahan logsheet MVSB...">
        @csrf
        @method('PUT')

        {{-- Tanggal Pencatatan --}}
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:18px; margin-bottom:20px; box-shadow:var(--shadow-sm);">
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px;">
                <div style="flex:1; min-width:240px; max-width:320px;">
                    <label for="tanggal" style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Tanggal Pencatatan <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $tglCarbon->toDateString()) }}" class="input" max="{{ now()->format('Y-m-d') }}" style="font-weight:600; font-size:1rem; padding:8px 12px; width:100%;" required>
                </div>
                <div style="font-size:0.84rem; color:var(--text-secondary);">
                    <div>Dicatat awal oleh: <b style="color:var(--text-primary);">{{ $reading->user?->name ?? 'User Terhapus' }}</b></div>
                    <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">Waktu dibuat: {{ $reading->created_at->format('d/m/Y H:i:s') }}</div>
                </div>
            </div>
        </div>

        {{-- Parameter MVSB --}}
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:20px; margin-bottom:20px; box-shadow:var(--shadow-sm);">
            <div style="font-size:0.85rem; font-weight:700; color:var(--purple); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:14px;">
                Parameter Gardu Incoming PLN
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:16px;">
                {{-- Voltage 20kV --}}
                <div class="field-item">
                    <label style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Voltage 20kV <span style="color:#ef4444;">*</span>
                    </label>
                    <div style="position:relative;">
                        <input type="number" step="0.01" name="voltage_20kv" class="input" value="{{ old('voltage_20kv', $reading->voltage_20kv) }}" placeholder="Contoh: 20000" style="width:100%; padding-right:60px; font-size:1.05rem; font-weight:600;" required>
                        <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:0.8rem; color:var(--text-muted); pointer-events:none; font-weight:600;">
                            Volt
                        </span>
                    </div>
                    @if($prevReading && $prevReading->voltage_20kv !== null)
                        <div style="font-size:0.72rem; color:var(--text-muted); margin-top:4px;">
                            Sebelumnya ({{ $prevReading->tanggal->format('d/m') }}): <b>{{ $n($prevReading->voltage_20kv, 1) }} Volt</b>
                        </div>
                    @endif
                    @error('voltage_20kv')<p class="err" style="color:#ef4444; font-size:0.78rem; margin-top:4px;">{{ $message }}</p>@enderror
                </div>

                {{-- Current --}}
                <div class="field-item">
                    <label style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                        Current <span style="color:#ef4444;">*</span>
                    </label>
                    <div style="position:relative;">
                        <input type="number" step="0.01" name="current" class="input" value="{{ old('current', $reading->current) }}" placeholder="Contoh: 25.5" style="width:100%; padding-right:75px; font-size:1.05rem; font-weight:600;" required>
                        <span style="position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:0.8rem; color:var(--text-muted); pointer-events:none; font-weight:600;">
                            Ampere
                        </span>
                    </div>
                    @if($prevReading && $prevReading->current !== null)
                        <div style="font-size:0.72rem; color:var(--text-muted); margin-top:4px;">
                            Sebelumnya ({{ $prevReading->tanggal->format('d/m') }}): <b>{{ $n($prevReading->current, 2) }} Ampere</b>
                        </div>
                    @endif
                    @error('current')<p class="err" style="color:#ef4444; font-size:0.78rem; margin-top:4px;">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Foto & Catatan --}}
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:12px; padding:20px; margin-bottom:24px; box-shadow:var(--shadow-sm);">
            <div class="photo-upload-group" style="margin-bottom:18px;">
                <label style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:8px;">
                    📷 Foto Fisik Panel MVSB <span style="font-size:0.75rem; color:var(--text-muted); font-weight:normal;">(Kosongkan jika tidak ingin mengubah foto)</span>
                </label>

                @if ($reading->foto)
                    <div style="display:flex; align-items:center; gap:14px; background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:8px; padding:10px 14px; margin-bottom:12px;">
                        <img src="{{ asset('storage/'.$reading->foto) }}" alt="Foto MVSB Saat Ini" style="width:58px; height:58px; object-fit:cover; border-radius:6px; border:1px solid rgba(168,85,247,0.3);">
                        <div>
                            <div style="font-size:0.84rem; font-weight:600; color:var(--text-primary);">Foto meteran MVSB tersimpan saat ini</div>
                            <div style="font-size:0.75rem; color:var(--text-muted);">Pilih file baru di bawah ini hanya jika ingin mengganti foto ini.</div>
                        </div>
                    </div>
                @endif

                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <label class="btn-pick-gallery" style="display:inline-flex; align-items:center; gap:6px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:8px 14px; border-radius:6px; cursor:pointer; font-size:0.82rem; color:var(--text-secondary); transition:all 0.2s;">
                        <svg viewBox="0 0 20 20" fill="currentColor" style="width:16px;height:16px;color:var(--info);"><path fill-rule="evenodd" d="M1 5.25A2.25 2.25 0 0 1 3.25 3h13.5A2.25 2.25 0 0 1 19 5.25v9.5A2.25 2.25 0 0 1 16.75 17H3.25A2.25 2.25 0 0 1 1 14.75v-9.5Zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 0 0 .75-.75v-2.69l-2.22-2.219a.75.75 0 0 0-1.06 0l-1.91 1.909-4.22-4.219a.75.75 0 0 0-1.06 0L2.5 11.06Zm10.25-3.81a1.25 1.25 0 1 1-2.5 0 1.25 1.25 0 0 1 2.5 0Z" clip-rule="evenodd"/></svg>
                        <span>🖼️ Ganti dari Galeri</span>
                        <input type="file" name="foto" accept="image/*" class="input-file-main" style="display:none;">
                    </label>

                    <label class="btn-pick-camera" style="display:inline-flex; align-items:center; gap:6px; background:var(--bg-card-subtle); border:1px solid var(--border); padding:8px 14px; border-radius:6px; cursor:pointer; font-size:0.82rem; color:var(--text-secondary); transition:all 0.2s;">
                        <svg viewBox="0 0 20 20" fill="currentColor" style="width:16px;height:16px;color:var(--purple);"><path fill-rule="evenodd" d="M1 8a2 2 0 0 1 2-2h.93a2 2 0 0 0 1.664-.89l.812-1.22A2 2 0 0 1 8.07 3h3.86a2 2 0 0 1 1.664.89l.812 1.22A2 2 0 0 0 16.07 6H17a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8Zm13.5 3a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM10 14a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" clip-rule="evenodd"/></svg>
                        <span>📷 Ambil Foto Baru</span>
                        <input type="file" accept="image/*" capture="environment" class="input-file-camera" style="display:none;">
                    </label>
                </div>

                <div class="photo-preview-wrap" style="display:none; margin-top:10px; align-items:center; gap:12px; background:var(--bg-card-subtle); padding:8px 12px; border-radius:6px; border:1px solid var(--border);">
                    <img class="img-preview" src="" alt="Preview Baru" style="width:52px; height:52px; object-fit:cover; border-radius:4px; border:1px solid var(--border);">
                    <div style="flex:1; overflow:hidden;">
                        <div class="photo-preview-name" style="font-size:0.82rem; color:var(--text-primary); font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>
                        <div class="photo-preview-status" style="font-size:0.74rem; color:var(--success);">✓ Foto baru siap menggantikan yang lama</div>
                    </div>
                    <button type="button" class="btn-clear-photo" style="background:none; border:none; color:#ef4444; font-size:1.1rem; cursor:pointer;" title="Batalkan foto">✕</button>
                </div>
                @error('foto')<p class="err" style="color:#ef4444; font-size:0.78rem; margin-top:4px;">{{ $message }}</p>@enderror
            </div>

            {{-- Catatan --}}
            <div class="field">
                <label for="catatan" style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; display:block; margin-bottom:6px;">
                    Catatan Petugas / Koreksi
                </label>
                <textarea id="catatan" name="catatan" class="input" rows="3" placeholder="Tambahkan catatan koreksi jika ada...">{{ old('catatan', $reading->catatan) }}</textarea>
                @error('catatan')<p class="err" style="color:#ef4444; font-size:0.78rem; margin-top:4px;">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Tombol Aksi Simpan --}}
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <a href="{{ route('public-area.mvsb.show', $reading) }}" class="btn">
                Batal
            </a>
            <button type="submit" class="btn btn-primary" style="padding:10px 24px; font-weight:700; background:linear-gradient(135deg, #a855f7, #7c3aed); border:none; color:#fff; display:inline-flex; align-items:center; gap:8px;">
                <svg viewBox="0 0 20 20" fill="currentColor" style="width:18px; height:18px;"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/></svg>
                <span>Simpan Perubahan MVSB (Super Admin)</span>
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
