@php
    $titleSuffix = $activeCategoryMeta ? strtoupper($activeCategoryMeta['label']) : 'SEMUA KATEGORI (' . count(\App\Models\Equipment::categories()) . ' SUB-GRUP)';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Master Equipment Data - {{ $titleSuffix }}</title>
<style>
    @page { size: A4 landscape; margin: 10mm; }
    * { box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; color: #111827; font-size: 8pt; margin: 0; line-height: 1.35; }
    .bar { position: sticky; top: 0; background: #0f172a; padding: 10px 18px; display: flex; justify-content: flex-end; gap: 10px; z-index: 99; }
    .bar button { background: #d4af37; color: #090d15; border: 0; padding: 7px 16px; border-radius: 6px; font-weight: 700; cursor: pointer; font-size: 9pt; }
    .page { padding: 14px; }
    h1 { font-size: 13pt; margin: 0; color: #0f172a; }
    .sub { color: #475569; margin: 3px 0 0; font-size: 8.5pt; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 7.5pt; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 7px; vertical-align: top; }
    th { background: #0f172a; color: #f8fafc; font-weight: 700; text-align: left; }
    td.c, th.c { text-align: center; }
    tr:nth-child(even) td { background: #f8fafc; }
    .code { font-family: monospace; font-weight: 700; color: #b45309; }
    @media print {
        .bar { display: none; }
        .page { padding: 0; }
        th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>
<div class="bar">
    <button onclick="window.print()">Simpan PDF / Cetak Laporan Equipment</button>
</div>
<div class="page">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; border-bottom:2px solid #d4af37; padding-bottom:8px;">
        <div>
            <h1>MASTER EQUIPMENT DATA — {{ $titleSuffix }}</h1>
            <p class="sub">Digital Equipment Record Gedung KPR Beta &middot; Total Tercatat: <b>{{ $rows->count() }}</b> Equipment ({{ $rows->sum('jumlah_unit') }} Unit)</p>
        </div>
        <div style="text-align:right; font-size:7.8pt; color:#475569;">
            <div>Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB</div>
            <div>Oleh: <b>{{ auth()->user()->name }}</b></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="c" style="width:28px;">No</th>
                <th style="width:82px;">Kode</th>
                <th style="width:74px;">Sub-Grup</th>
                <th>Nama Equipment &amp; Sub-Sistem</th>
                <th>Lokasi / Lantai</th>
                <th>Merk / Model / S/N</th>
                <th>Kapasitas &amp; Spesifikasi Rinci</th>
                <th>PM &amp; Vendor</th>
                <th class="c" style="width:78px;">Kondisi / Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $item)
                <tr>
                    <td class="c">{{ $idx + 1 }}</td>
                    <td>
                        <span class="code">{{ $item->kode_equipment }}</span><br>
                        <small>Qty: {{ $item->jumlah_unit }}</small>
                    </td>
                    <td><b>{{ $item->kategori_label }}</b></td>
                    <td>
                        <b>{{ $item->nama_equipment }}</b>
                        @if($item->klasifikasi_label)<br><small><i>{{ $item->klasifikasi_label }}</i></small>@endif
                        @if($item->sub_sistem)<br><small>{{ $item->sub_sistem }}</small>@endif
                    </td>
                    <td>
                        {{ $item->lokasi }}
                        @if($item->lantai || $item->ruangan)
                            <br><small>{{ collect([$item->lantai, $item->ruangan])->filter()->implode(' · ') }}</small>
                        @endif
                    </td>
                    <td>
                        {{ collect([$item->merk, $item->model_tipe])->filter()->implode(' / ') ?: '—' }}
                        @if($item->nomor_seri)<br><small>S/N: {{ $item->nomor_seri }}</small>@endif
                    </td>
                    <td>
                        {{ collect([$item->kapasitas, $item->daya_listrik, $item->tegangan_frekuensi])->filter()->implode(' · ') ?: '—' }}
                        @foreach($item->filled_spesifikasi_teknis as $spec)
                            <br><small><b>{{ $spec['label'] }}:</b> {{ $spec['value'] }}</small>
                        @endforeach
                    </td>
                    <td>
                        {{ $item->jadwal_pm ?: '—' }}
                        @if($item->tanggal_pm_berikutnya)
                            <br><small>Next: {{ $item->tanggal_pm_berikutnya->format('d/m/Y') }}</small>
                        @endif
                        @if($item->vendor_supplier)
                            <br><small>{{ $item->vendor_supplier }}</small>
                        @endif
                    </td>
                    <td class="c">
                        <b>{{ $item->kondisi }}</b><br>
                        <small>{{ $item->status_operasional }}</small>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="c" style="padding:20px;">Belum ada data equipment tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
</body>
</html>
