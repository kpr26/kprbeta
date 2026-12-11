@php
    $firstDivision = 'Kempinski Private Residences';
    $firstDept = 'E&M';
    $worksTitle = $brandMeta['works_title'] ?? 'WORKS : ELEVATOR KEMPINSKI RESIDENCE (SCHINDLER & HYUNDAI)';
    $vendorPicHeader = $brandMeta['pic_column_label'] ?? 'PIC BSL / Hyundai';
    $jakartaDate = 'Jakarta, ' . $endOfPeriodDate->day . ' ' . $endOfPeriodDate->locale('en')->format('F Y');
    $fmtTime = function (?string $t): string {
        if (! $t) {
            return '—';
        }
        $norm = \App\Services\ExcelReaderService::parseTime($t) ?? substr($t, 0, 5);

        return str_replace(':', '.', $norm);
    };
    $fmtDate = fn ($d) => $d ? $d->format('d/m/Y') : '—';
    $fileTitle = 'Call_Back_Report_' . ($brandMeta['key'] ?? 'all') . '_' . str_replace(' ', '_', $periodLabel);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{{ $fileTitle }}</title>
<style>
    @page { size: A4 landscape; margin: 9mm; }
    * { box-sizing: border-box; }
    body { font-family: Calibri, 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 7.4pt; margin: 0; line-height: 1.25; background: #ffffff; }
    .bar { position: sticky; top: 0; background: #0f172a; padding: 10px 18px; display: flex; gap: 10px; justify-content: space-between; align-items: center; z-index: 99; }
    .bar-left { color: #e2e8f0; font-size: 9pt; font-weight: 600; }
    .bar-actions { display: flex; gap: 8px; }
    .bar button, .bar a { border: 0; padding: 7px 15px; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 8.5pt; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .btn-print { background: #16a34a; color: #ffffff; }
    .btn-back { background: #334155; color: #f8fafc; }

    .page { padding: 12px 14px; }
    .kop-wrap { margin-bottom: 8px; }
    .kop-title { text-align: center; font-size: 13pt; font-weight: 800; letter-spacing: 0.04em; color: #0f172a; margin: 0 0 2px; }
    .kop-works { text-align: center; font-size: 10pt; font-weight: 700; color: #1e293b; margin: 0 0 2px; }
    .kop-period { text-align: center; font-size: 9.5pt; font-weight: 700; color: #334155; margin: 0 0 8px; }
    .kop-meta { display: flex; justify-content: space-between; align-items: flex-end; font-size: 8pt; padding-bottom: 6px; border-bottom: 2px solid #0f172a; }
    .kop-meta-left { display: flex; flex-wrap: wrap; gap: 18px; font-weight: 700; }
    .kop-meta-right { text-align: right; color: #475569; font-size: 7.4pt; }

    table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 7.1pt; margin-top: 8px; }
    th, td { border: 1px solid #334155; padding: 4px 4px; vertical-align: top; word-wrap: break-word; overflow-wrap: break-word; }
    th { background: #C5E0B4; color: #000000; font-weight: 700; text-align: center; vertical-align: middle; font-size: 7pt; }
    tr.sec-row td { background: #E2EFDA; font-weight: 800; color: #14532d; text-transform: none; padding: 4px 6px; font-size: 7.5pt; }
    tr.empty-row td { color: #94a3b8; font-style: italic; text-align: center; padding: 5px; }
    td.c { text-align: center; }
    td.mono { font-variant-numeric: tabular-nums; text-align: center; }
    .pic-thumb { width: 34px; height: 34px; object-fit: cover; border-radius: 3px; border: 1px solid #94a3b8; display: block; margin: 0 auto; }

    .sign-wrap { margin-top: 22px; padding-left: 8%; page-break-inside: avoid; }
    .sign-city { font-size: 8.5pt; font-weight: 600; margin-bottom: 6px; }
    .sign-grid { display: flex; gap: 48px; align-items: flex-start; }
    .sign-col { min-width: 170px; font-size: 8.5pt; }
    .sign-role-head { margin-bottom: 46px; }
    .sign-role-title { font-weight: 700; color: #0f172a; }
    .ack-group { display: flex; gap: 44px; }

    @media print {
        .bar { display: none; }
        .page { padding: 0; }
        th, tr.sec-row td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>
<div class="bar">
    <div class="bar-left">Preview PDF Corrective Maintenance Log — {{ $periodLabel }} ({{ $items->count() }} Entri)</div>
    <div class="bar-actions">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('callback-report.index') }}" class="btn-back">← Kembali</a>
        <button type="button" class="btn-print" onclick="window.print()">⬇ Simpan PDF / Cetak Laporan</button>
    </div>
</div>

<div class="page">
    <div class="kop-wrap">
        <h1 class="kop-title">CORRECTIVE MAINTENANCE LOG</h1>
        <div class="kop-works">{{ $worksTitle }}</div>
        <div class="kop-period">{{ $periodLabel }}</div>
        <div class="kop-meta">
            <div class="kop-meta-left">
                <span>Division: {{ $firstDivision }}</span>
                <span>Dept : {{ $firstDept }}</span>
            </div>
            <div class="kop-meta-right">
                <div>Total Incident: <b>{{ $items->count() }}</b></div>
                <div>Dicetak: {{ now()->translatedFormat('d M Y H:i') }} ({{ auth()->user()->name ?? 'System' }})</div>
            </div>
        </div>
    </div>

    <table>
        <colgroup>
            <col style="width:2.5%;">  {{-- No --}}
            <col style="width:5.5%;">  {{-- No. Ticket --}}
            <col style="width:6%;">    {{-- Date of Breakdown --}}
            <col style="width:5.5%;">  {{-- Elevator --}}
            <col style="width:15%;">   {{-- Description of Malfunction --}}
            <col style="width:9%;">    {{-- Indicator At Panel --}}
            <col style="width:5%;">    {{-- Error Code --}}
            <col style="width:4.8%;">  {{-- Time Out --}}
            <col style="width:4.8%;">  {{-- Time Return --}}
            <col style="width:6%;">    {{-- Date Repair Completion --}}
            <col style="width:16.9%;"> {{-- Type of Corrective Action --}}
            <col style="width:5.5%;">  {{-- PIC KPR --}}
            <col style="width:5.5%;">  {{-- PIC BSL --}}
            <col style="width:2.66%;"> {{-- Pic 1 --}}
            <col style="width:2.67%;"> {{-- Pic 2 --}}
            <col style="width:2.67%;"> {{-- Pic 3 --}}
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>No. Ticket</th>
                <th>Date of Breakdown</th>
                <th>Elevator</th>
                <th>Description of Malfunction</th>
                <th>Indicator At Panel</th>
                <th>Error Code</th>
                <th>Time Out of Service</th>
                <th>Time of Return to Service</th>
                <th>Date of Repair Completion</th>
                <th>Type of Corrective Action</th>
                <th>PIC KPR</th>
                <th>{{ $vendorPicHeader }}</th>
                <th>Picture 1</th>
                <th>Picture 2</th>
                <th>Picture 3</th>
            </tr>
        </thead>
        <tbody>
            @foreach($groupedCallbacks as $catKey => $group)
                <tr class="sec-row">
                    <td colspan="3">{{ $catKey }}</td>
                    <td colspan="13" style="background:#f8fafc; font-weight:400; color:#64748b;">
                        {{ $group['meta']['desc'] ?? '' }}
                    </td>
                </tr>
                @forelse($group['rows'] as $idx => $row)
                    @php
                        $uri1 = $row->pictureDataUri(1);
                        $uri2 = $row->pictureDataUri(2);
                        $uri3 = $row->pictureDataUri(3);
                    @endphp
                    <tr>
                        <td class="c">{{ $idx + 1 }}</td>
                        <td class="c">{{ $row->no_ticket ?? '—' }}</td>
                        <td class="mono">{{ $fmtDate($row->date_of_breakdown) }}</td>
                        <td class="c"><b>{{ $row->elevator_unit }}</b>@if(!$brandMeta)<br><small>{{ $row->brand_label }}</small>@endif</td>
                        <td>{{ $row->description_of_malfunction }}</td>
                        <td>{{ $row->indicator_at_panel ?? '—' }}</td>
                        <td class="c">{{ $row->error_code ?? '—' }}</td>
                        <td class="mono">{{ $fmtTime($row->time_out_of_service) }}</td>
                        <td class="mono">{{ $fmtTime($row->time_of_return_to_service) }}</td>
                        <td class="mono">{{ $fmtDate($row->date_of_repair_completion) }}</td>
                        <td>{{ $row->type_of_corrective_action ?? '—' }}</td>
                        <td>{{ $row->pic_kpr ?? '—' }}</td>
                        <td>{{ $row->pic_bsl ?? '—' }}</td>
                        <td class="c">@if($uri1)<img src="{{ $uri1 }}" alt="P1" class="pic-thumb">@else — @endif</td>
                        <td class="c">@if($uri2)<img src="{{ $uri2 }}" alt="P2" class="pic-thumb">@else — @endif</td>
                        <td class="c">@if($uri3)<img src="{{ $uri3 }}" alt="P3" class="pic-thumb">@else — @endif</td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="16">Tidak ada kejadian pada kategori {{ $catKey }} di periode ini.</td>
                    </tr>
                @endforelse
            @endforeach
        </tbody>
    </table>

    <div class="sign-wrap">
        <div class="sign-city">{{ $jakartaDate }}</div>
        <div class="sign-grid">
            <div class="sign-col">
                <div class="sign-role-head">Prepared by,</div>
                <div class="sign-role-title">Spv Engineering</div>
            </div>
            <div class="sign-col">
                <div class="sign-role-head">Acknowledge by,</div>
                <div class="ack-group">
                    <div class="sign-role-title">Chief Engineering</div>
                    <div class="sign-role-title">Asst. Manager Engineering</div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
