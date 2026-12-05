@php
    $titleSuffix = $activeCategoryMeta ? strtoupper($activeCategoryMeta['label']) : 'SEMUA KATEGORI';
@endphp
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="UTF-8">
<style>
    th, td { border: 1px solid #000; padding: 6px 8px; font-family: Calibri, Arial, sans-serif; font-size: 10pt; vertical-align: top; }
    th { background: #1e293b; color: #f8fafc; font-weight: bold; text-align: center; }
    .hdr-title { font-size: 14pt; font-weight: bold; border: 0; }
    .hdr-sub { font-size: 10pt; border: 0; color: #334155; }
    .c { text-align: center; }
</style>
</head>
<body>
<table>
    <tr><td colspan="16" class="hdr-title">MASTER EQUIPMENT DATA — {{ $titleSuffix }}</td></tr>
    <tr><td colspan="16" class="hdr-sub">Digital Equipment Record Gedung KPR Beta &middot; Total Data: {{ $rows->count() }}</td></tr>
    <tr><td colspan="16" class="hdr-sub">Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} WIB oleh {{ auth()->user()->name }}</td></tr>
    <tr><td colspan="16" style="border:0;"></td></tr>

    <tr>
        <th>No</th>
        <th>Kode Equipment</th>
        <th>Sub-Grup</th>
        <th>Nama Equipment</th>
        <th>Sub-Sistem</th>
        <th>Qty</th>
        <th>Lokasi / Lantai / Ruangan</th>
        <th>Area Layanan</th>
        <th>Merk / Model</th>
        <th>Nomor Seri (S/N)</th>
        <th>Kapasitas &amp; Daya / Tegangan</th>
        <th>Spesifikasi Khusus Kategori</th>
        <th>Kondisi</th>
        <th>Status Operasional</th>
        <th>Jadwal PM / Berikutnya</th>
        <th>Vendor / Sparepart Kritis / Catatan</th>
    </tr>

    @foreach($rows as $idx => $item)
        @php
            $specsText = collect($item->filled_spesifikasi_teknis)
                ->map(fn ($s) => $s['label'] . ': ' . $s['value'])
                ->implode(' | ');
        @endphp
        <tr>
            <td class="c">{{ $idx + 1 }}</td>
            <td class="c" style="font-weight:bold;">{{ $item->kode_equipment }}</td>
            <td>{{ $item->kategori_label }}</td>
            <td style="font-weight:bold;">
                {{ $item->nama_equipment }}
                @if($item->klasifikasi_label)
                    <br><span style="font-weight:normal; font-size:9pt;">({{ $item->klasifikasi_label }})</span>
                @endif
            </td>
            <td>{{ $item->sub_sistem ?: '-' }}</td>
            <td class="c">{{ $item->jumlah_unit }}</td>
            <td>{{ collect([$item->lokasi, $item->lantai, $item->ruangan])->filter()->implode(' / ') }}</td>
            <td>{{ $item->area_layanan ?: '-' }}</td>
            <td>{{ collect([$item->merk, $item->model_tipe])->filter()->implode(' — ') ?: '-' }}</td>
            <td>{{ $item->nomor_seri ?: '-' }}</td>
            <td>{{ collect([$item->kapasitas, $item->daya_listrik, $item->tegangan_frekuensi])->filter()->implode(' | ') ?: '-' }}</td>
            <td>{{ $specsText ?: '-' }}</td>
            <td class="c">{{ $item->kondisi }}</td>
            <td class="c">{{ $item->status_operasional }}</td>
            <td>
                {{ $item->jadwal_pm ?: '-' }}
                @if($item->tanggal_pm_berikutnya)
                    <br>Berikutnya: {{ $item->tanggal_pm_berikutnya->format('d/m/Y') }}
                @endif
            </td>
            <td>
                @if($item->vendor_supplier)Vendor: {{ $item->vendor_supplier }}<br>@endif
                @if($item->sparepart_kritis)Sparepart: {{ $item->sparepart_kritis }}<br>@endif
                {{ $item->catatan_teknis ?: '' }}
            </td>
        </tr>
    @endforeach
</table>
</body>
</html>
