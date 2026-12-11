@php
    $firstDivision = 'Kempinski Private Residences';
    $firstDept = 'E&M';
    $worksTitle = $brandMeta['works_title'] ?? 'WORKS : ELEVATOR KEMPINSKI RESIDENCE (SCHINDLER & HYUNDAI)';
    $vendorPicHeader = $brandMeta['pic_column_label'] ?? 'PIC BSL / Hyundai';
    $jakartaDate = 'Jakarta, ' . $endOfPeriodDate->day . ' ' . $endOfPeriodDate->locale('en')->format('F Y');
    $fmtTime = function (?string $t): string {
        if (! $t) {
            return '';
        }
        $norm = \App\Services\ExcelReaderService::parseTime($t) ?? substr($t, 0, 5);

        return str_replace(':', '.', $norm);
    };
    $fmtDate = fn ($d) => $d ? $d->format('d/m/Y') : '';
@endphp
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Calibri, Arial, sans-serif; font-size: 10pt; color: #000000; }
    table { border-collapse: collapse; }
    th, td { border: 1px solid #000000; padding: 5px 7px; font-family: Calibri, Arial, sans-serif; font-size: 10pt; vertical-align: top; }
    th { background: #C5E0B4; color: #000000; font-weight: bold; text-align: center; vertical-align: middle; }
    .kop { border: 0 !important; font-weight: bold; padding: 3px 6px; }
    .sec-title { background: #E2EFDA; font-weight: bold; text-align: left; vertical-align: middle; }
    .sec-fill { background: #F8FAFC; }
    .c { text-align: center; }
    .txt { mso-number-format: "\@"; }
    .sign { border: 0 !important; padding: 3px 6px; }
</style>
</head>
<body>
<table>
    <tr>
        <td colspan="16" class="kop" style="height:10px;"></td>
    </tr>
    <tr>
        <td colspan="4" class="kop"></td>
        <td colspan="7" class="kop c" style="font-size:13pt;">CORRECTIVE MAINTENANCE LOG</td>
        <td colspan="5" class="kop"></td>
    </tr>
    <tr>
        <td colspan="4" class="kop">Division: {{ $firstDivision }}</td>
        <td colspan="7" class="kop c" style="font-size:11pt;">{{ $worksTitle }}</td>
        <td colspan="5" class="kop"></td>
    </tr>
    <tr>
        <td colspan="4" class="kop">Dept : {{ $firstDept }}</td>
        <td colspan="7" class="kop c" style="font-size:11pt;">{{ $periodLabel }}</td>
        <td colspan="5" class="kop"></td>
    </tr>
    <tr>
        <th style="width:40px;">No</th>
        <th style="width:95px;">No. Ticket</th>
        <th style="width:105px;">Date of Breakdown</th>
        <th style="width:95px;">Elevator</th>
        <th style="width:240px;">Description of Malfunction</th>
        <th style="width:160px;">Indicator At Panel</th>
        <th style="width:90px;">Error Code</th>
        <th style="width:95px;">Time Out of Service</th>
        <th style="width:105px;">Time of Return to Service</th>
        <th style="width:110px;">Date of Repair Completion</th>
        <th style="width:280px;">Type of Corrective Action</th>
        <th style="width:110px;">PIC KPR</th>
        <th style="width:110px;">{{ $vendorPicHeader }}</th>
        <th style="width:95px;">Picture 1</th>
        <th style="width:95px;">Picture 2</th>
        <th style="width:95px;">Picture 3</th>
    </tr>

    @foreach($groupedCallbacks as $catKey => $group)
        <tr>
            <td colspan="3" class="sec-title">{{ $catKey }}</td>
            <td colspan="13" class="sec-fill"></td>
        </tr>
        @forelse($group['rows'] as $idx => $row)
            <tr>
                <td class="c">{{ $idx + 1 }}</td>
                <td class="txt c">{{ $row->no_ticket ?? '' }}</td>
                <td class="c">{{ $fmtDate($row->date_of_breakdown) }}</td>
                <td class="c">{{ $row->elevator_unit }}@if(!$brandMeta) ({{ $row->brand_label }})@endif</td>
                <td>{{ $row->description_of_malfunction }}</td>
                <td>{{ $row->indicator_at_panel ?? '' }}</td>
                <td class="txt c">{{ $row->error_code ?? '' }}</td>
                <td class="txt c">{{ $fmtTime($row->time_out_of_service) }}</td>
                <td class="txt c">{{ $fmtTime($row->time_of_return_to_service) }}</td>
                <td class="c">{{ $fmtDate($row->date_of_repair_completion) }}</td>
                <td>{{ $row->type_of_corrective_action ?? '' }}</td>
                <td>{{ $row->pic_kpr ?? '' }}</td>
                <td>{{ $row->pic_bsl ?? '' }}</td>
                <td class="c">
                    @if($row->picture_1_url)
                        <a href="{{ $row->picture_1_url }}">Picture 1</a>
                    @endif
                </td>
                <td class="c">
                    @if($row->picture_2_url)
                        <a href="{{ $row->picture_2_url }}">Picture 2</a>
                    @endif
                </td>
                <td class="c">
                    @if($row->picture_3_url)
                        <a href="{{ $row->picture_3_url }}">Picture 3</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td class="c">&nbsp;</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        @endforelse
    @endforeach

    <tr><td colspan="16" class="sign" style="height:18px;"></td></tr>
    <tr>
        <td colspan="3" class="sign"></td>
        <td colspan="4" class="sign">{{ $jakartaDate }}</td>
        <td colspan="9" class="sign"></td>
    </tr>
    <tr>
        <td colspan="3" class="sign"></td>
        <td colspan="3" class="sign">Prepared by,</td>
        <td colspan="6" class="sign">Acknowledge by,</td>
        <td colspan="4" class="sign"></td>
    </tr>
    <tr><td colspan="16" class="sign" style="height:48px;"></td></tr>
    <tr>
        <td colspan="3" class="sign"></td>
        <td colspan="3" class="sign" style="font-weight:bold;">Spv Engineering</td>
        <td colspan="3" class="sign" style="font-weight:bold;">Chief Engineering</td>
        <td colspan="4" class="sign" style="font-weight:bold;">Asst. Manager Engineering</td>
        <td colspan="3" class="sign"></td>
    </tr>
</table>
</body>
</html>
