@extends('layouts.panel')

@php
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

@section('title', 'Bulk Input Excel Call Back Report')
@section('page-title', 'Bulk Input History Call Back Report')
@section('page-subtitle', 'Import Kejadian Lampau Elevator Schindler / Hyundai dari File Excel (.xlsx, .xls, .csv)')

@push('styles')
<style>
.cb-bulk-grid {
    display: grid;
    grid-template-columns: 1fr 1.35fr;
    gap: 20px;
}
@media (max-width: 900px) {
    .cb-bulk-grid { grid-template-columns: 1fr; }
}
.cb-bulk-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 20px;
}
.cb-dropzone {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    box-sizing: border-box;
    border: 2px dashed var(--border-focus);
    border-radius: var(--radius-md);
    padding: 24px 20px;
    text-align: center;
    background: var(--bg-card);
    cursor: pointer;
    transition: all var(--transition);
    margin: 16px 0;
}
.cb-dropzone:hover, .cb-dropzone.is-drag {
    border-color: var(--accent);
    background: rgba(212, 175, 55, 0.06);
}
.cb-dropzone.has-file {
    border-style: solid;
    border-color: var(--success, #10b981);
    background: rgba(16, 185, 129, 0.06);
}
.cb-upload-meta-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr 0.8fr;
    gap: 10px;
    margin-bottom: 14px;
}
@media (max-width: 640px) {
    .cb-upload-meta-grid { grid-template-columns: 1fr; }
}
</style>
@endpush

@section('panel')
<div class="panel">
    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span class="badge" style="background:var(--warning-bg); color:var(--warning); border:1px solid var(--warning-border); font-size:0.74rem; padding:4px 8px;">
                    ★ Khusus Super Admin
                </span>
                <h2 style="margin:0;">Bulk Input History Call Back via Excel</h2>
            </div>
            <p>Mendukung langsung format file Excel <b>Corrective Maintenance Log</b> (Kolom A–P, 4 section BREAKDOWNS / INCONVENIENCES / ENTRAPMENTS / Internal Problem, tanggal angka hari + header Bulan/Tahun).</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('callback-report.manual', ['brand' => $defaultBrand]) }}" class="btn btn-sm">Input Manual 1/1</a>
            <a href="{{ route('callback-report.brand', $defaultBrand) }}" class="btn btn-sm">Lihat Laporan</a>
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:18px;">
        <div>
            <strong>Gagal memproses file Excel:</strong>
            <ul style="margin:6px 0 0 18px; padding:0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="cb-bulk-grid">
        {{-- KOLOM KIRI: DOWNLOAD TEMPLATE RESMI --}}
        <div class="cb-bulk-card">
            <h3 style="margin:0 0 8px; font-size:1rem; color:var(--accent);">1. Unduh Template Excel Resmi (.xlsx)</h3>
            <p style="font-size:0.83rem; color:var(--text-secondary); margin:0 0 16px; line-height:1.5;">
                Gunakan template resmi berformat <b>Corrective Maintenance Log (Kempinski Private Residences)</b> lengkap dengan 4 section kategori agar pembacaan 100% akurat.
            </p>

            <form method="GET" action="{{ route('callback-report.bulk.template') }}" style="display:flex; flex-direction:column; gap:12px;">
                <div class="field" style="margin:0;">
                    <label for="tpl_brand">Sub-Grup Elevator</label>
                    <select id="tpl_brand" name="brand" class="input">
                        @foreach($brands as $bKey => $bMeta)
                            <option value="{{ $bKey }}" {{ $defaultBrand === $bKey ? 'selected' : '' }}>{{ $bMeta['full_label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="field" style="margin:0;">
                        <label for="tpl_month">Bulan</label>
                        <select id="tpl_month" name="month" class="input">
                            @foreach($monthNames as $mNum => $mName)
                                <option value="{{ $mNum }}" {{ $currentMonth === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field" style="margin:0;">
                        <label for="tpl_year">Tahun</label>
                        <input type="number" id="tpl_year" name="year" class="input" min="2015" max="{{ $currentYear + 2 }}" value="{{ $currentYear }}">
                    </div>
                </div>

                <button type="submit" class="btn btn-excel" style="justify-content:center; margin-top:4px;">
                    Unduh Template Bulk (.xlsx)
                </button>
            </form>

            <div style="margin-top:18px; padding-top:14px; border-top:1px solid var(--border); font-size:0.78rem; color:var(--text-secondary); line-height:1.55;">
                <strong style="color:var(--text-primary); display:block; margin-bottom:4px;">Format Kolom yang Didukung:</strong>
                A: No · B: No. Ticket · C: Date of Breakdown (boleh tanggal lengkap atau angka hari spt <code>11</code>, <code>16</code>) · D: Elevator · E: Description of Malfunction · F: Indicator At Panel · G: Error Code · H: Time Out of Service · I: Time of Return to Service · J: Date of Repair Completion · K: Type of Corrective Action · L: PIC KPR · M: PIC BSL / PIC Hyundai.
            </div>
        </div>

        {{-- KOLOM KANAN: UPLOAD FILE EXCEL --}}
        <div class="cb-bulk-card">
            <h3 style="margin:0 0 8px; font-size:1rem; color:var(--text-primary);">2. Upload File Excel History Call Back</h3>
            <p style="font-size:0.83rem; color:var(--text-secondary); margin:0 0 14px; line-height:1.5;">
                Sistem otomatis mendeteksi header Bulan/Tahun di bagian atas file Excel (contoh: <code>NOVEMBER 2026</code>) dan section <code>BREAKDOWNS</code>, <code>INCONVENIENCES</code>, <code>ENTRAPMENTS</code>, <code>Internal Problem</code>.
            </p>

            <form method="POST" action="{{ route('callback-report.bulk.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="cb-upload-meta-grid">
                    <div class="field" style="margin:0;">
                        <label for="upload_brand">Target Sub-Grup Lift <span style="color:var(--danger);">*</span></label>
                        <select id="upload_brand" name="brand" class="input" required>
                            @foreach($brands as $bKey => $bMeta)
                                <option value="{{ $bKey }}" {{ old('brand', $defaultBrand) === $bKey ? 'selected' : '' }}>{{ $bMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" style="margin:0;">
                        <label for="default_month">Bulan Fallback</label>
                        <select id="default_month" name="default_month" class="input" required>
                            @foreach($monthNames as $mNum => $mName)
                                <option value="{{ $mNum }}" {{ (int) old('default_month', $currentMonth) === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" style="margin:0;">
                        <label for="default_year">Tahun</label>
                        <input type="number" id="default_year" name="default_year" class="input" min="2015" max="{{ $currentYear + 2 }}" value="{{ old('default_year', $currentYear) }}" required>
                    </div>
                </div>

                <label class="cb-dropzone" id="cbDropzone" for="bulkFileInput">
                    <input type="file" id="bulkFileInput" name="file" accept=".xlsx,.xls,.csv" style="display:none;" required onchange="updateBulkFileName(this)">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" style="width:30px; height:30px; color:var(--accent); flex-shrink:0;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                    </svg>
                    <div style="font-weight:700; font-size:0.93rem; color:var(--text-primary); word-break:break-word;" id="bulkFileLabel">
                        Klik atau Seret File Excel (.xlsx, .xls, .csv) ke sini
                    </div>
                    <div style="font-size:0.78rem; color:var(--text-muted);" id="bulkFileSub">
                        Maksimal ukuran file 10 MB. Baris tanda tangan di bawah tabel diabaikan otomatis.
                    </div>
                </label>

                <div style="display:flex; flex-direction:column; gap:8px; margin:12px 0 18px; font-size:0.82rem; color:var(--text-secondary);">
                    <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="skip_duplicates" value="1" {{ old('skip_duplicates', '1') ? 'checked' : '' }}>
                        Lewati otomatis baris yang sudah pernah ada (Brand + Unit + Tanggal + Jam Out + Deskripsi sama)
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" name="override_period" value="1" {{ old('override_period') ? 'checked' : '' }}>
                        Paksa gunakan Bulan/Tahun Fallback di atas (abaikan header bulan di dalam Excel)
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                    Proses &amp; Import History Call Back
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateBulkFileName(input) {
    const dzEl = document.getElementById('cbDropzone');
    const label = document.getElementById('bulkFileLabel');
    const sub = document.getElementById('bulkFileSub');
    if (input.files && input.files[0]) {
        const f = input.files[0];
        const kb = Math.max(1, Math.round(f.size / 1024));
        label.textContent = 'File dipilih: ' + f.name + ' (' + kb + ' KB)';
        if (sub) {
            sub.textContent = 'Siap diimport · Klik kotak ini jika ingin mengganti file.';
        }
        if (dzEl) {
            dzEl.classList.add('has-file');
        }
    }
}

const dz = document.getElementById('cbDropzone');
const fi = document.getElementById('bulkFileInput');
if (dz && fi) {
    ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => {
        e.preventDefault();
        dz.classList.add('is-drag');
    }));
    ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => {
        e.preventDefault();
        dz.classList.remove('is-drag');
    }));
    dz.addEventListener('drop', e => {
        if (e.dataTransfer.files && e.dataTransfer.files.length) {
            fi.files = e.dataTransfer.files;
            updateBulkFileName(fi);
        }
    });
}
</script>
@endpush
