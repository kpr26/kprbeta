@extends('layouts.panel')

@php
    $brandMeta = $callback->brand_meta;
    $catMeta = $callback->category_meta;
    $exportParams = array_filter([
        'brand'   => $callback->brand,
        'periode' => $callback->date_of_breakdown?->format('Y-m'),
    ]);
@endphp

@section('title', 'Detail Call Back — ' . $callback->elevator_unit)
@section('page-title', 'Detail Kejadian Call Back (' . $callback->brand_label . ')')
@section('page-subtitle', 'Unit ' . $callback->elevator_unit . ' · ' . ($callback->date_of_breakdown?->translatedFormat('d F Y') ?? '—'))

@push('styles')
<style>
.cb-detail-kop {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 18px;
    border-radius: var(--radius-md);
    border: 1px solid var(--border);
    background: var(--bg-card-subtle);
    margin-bottom: 18px;
}
.cb-detail-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}
@media (max-width: 820px) {
    .cb-detail-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 560px) {
    .cb-detail-grid { grid-template-columns: 1fr; }
}
.cb-detail-box {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 12px 14px;
}
.cb-detail-box .lbl {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-muted);
    margin-bottom: 5px;
}
.cb-detail-box .val {
    font-size: 0.92rem;
    font-weight: 600;
    color: var(--text-primary);
    word-break: break-word;
}
.cb-photo-gallery {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
@media (max-width: 820px) {
    .cb-photo-gallery { grid-template-columns: 1fr; }
}
.cb-gallery-card {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 12px;
}
.cb-gallery-card img {
    width: 100%;
    height: 220px;
    object-fit: cover;
    border-radius: var(--radius-sm);
    border: 1px solid var(--border);
    display: block;
}
</style>
@endpush

@section('panel')
<div class="panel">
    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span class="badge" style="background:{{ $brandMeta['color'] }}22; color:{{ $brandMeta['color'] }}; border:1px solid {{ $brandMeta['color'] }}55;">
                    {{ $callback->brand_label }}
                </span>
                <span class="badge" style="background:{{ $catMeta['color'] }}22; color:{{ $catMeta['color'] }}; border:1px solid {{ $catMeta['color'] }}55;">
                    {{ $callback->category }}
                </span>
                @if($callback->is_manual_backdate)
                    <span class="badge" style="background:var(--warning-bg); color:var(--warning); border:1px solid var(--warning-border);">
                        Input Manual / Backdate
                    </span>
                @endif
            </div>
            <h2 style="margin:0;">{{ $callback->elevator_unit }} — {{ $callback->no_ticket ?: 'Tanpa No. Ticket' }}</h2>
        </div>

        <div class="btn-group">
            <a href="{{ route('callback-report.brand', $callback->brand) }}" class="btn btn-sm">← Kembali ke Daftar</a>
            <a href="{{ route('callback-report.excel', $exportParams) }}" class="btn btn-excel btn-sm">Ekspor XLS</a>
            <a href="{{ route('callback-report.pdf', $exportParams) }}" target="_blank" class="btn btn-pdf btn-sm">Ekspor PDF</a>
            @if($canManage)
                <a href="{{ route('callback-report.edit', $callback) }}" class="btn btn-primary btn-sm">Edit Data</a>
                <form method="POST" action="{{ route('callback-report.destroy', $callback) }}" style="display:inline;" onsubmit="return confirm('Hapus permanen data kejadian Call Back ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm" style="background:var(--danger-bg); color:var(--danger); border-color:var(--danger-border);">Hapus</button>
                </form>
            @endif
        </div>
    </div>

    <div class="cb-detail-kop">
        <div>
            <div style="font-size:0.75rem; color:var(--text-muted);">CORRECTIVE MAINTENANCE LOG</div>
            <div style="font-weight:700; color:var(--text-primary); font-size:0.95rem;">
                {{ $brandMeta['works_title'] ?? ('WORKS : ELEVATOR ' . strtoupper($callback->brand_label) . ' KEMPINSKI RESIDENCE') }}
            </div>
        </div>
        <div style="text-align:right; font-size:0.82rem; color:var(--text-secondary);">
            <div>Division: <b>Kempinski Private Residences</b></div>
            <div>Dept: <b>E&amp;M</b></div>
        </div>
    </div>

    <div class="cb-detail-grid">
        <div class="cb-detail-box">
            <div class="lbl">No. Ticket</div>
            <div class="val">{{ $callback->no_ticket ?: '—' }}</div>
        </div>
        <div class="cb-detail-box">
            <div class="lbl">Elevator (Unit)</div>
            <div class="val">{{ $callback->elevator_unit }}</div>
        </div>
        <div class="cb-detail-box">
            <div class="lbl">Error Code</div>
            <div class="val" style="font-family:ui-monospace, Menlo, monospace; color:var(--danger);">{{ $callback->error_code ?: '—' }}</div>
        </div>

        <div class="cb-detail-box">
            <div class="lbl">Date of Breakdown</div>
            <div class="val">{{ $callback->date_of_breakdown?->translatedFormat('d F Y') ?? '—' }}</div>
        </div>
        <div class="cb-detail-box">
            <div class="lbl">Time Out of Service → Return to Service</div>
            <div class="val">
                {{ $callback->time_out_of_service ?: '—' }} → {{ $callback->time_of_return_to_service ?: '—' }}
                <span style="display:inline-block; margin-left:6px; font-size:0.78rem; color:var(--accent);">({{ $callback->duration_label }})</span>
            </div>
        </div>
        <div class="cb-detail-box">
            <div class="lbl">Date of Repair Completion</div>
            <div class="val">{{ $callback->date_of_repair_completion?->translatedFormat('d F Y') ?? '—' }}</div>
        </div>

        <div class="cb-detail-box">
            <div class="lbl">Indicator At Panel</div>
            <div class="val">{{ $callback->indicator_at_panel ?: '—' }}</div>
        </div>
        <div class="cb-detail-box">
            <div class="lbl">PIC KPR</div>
            <div class="val">{{ $callback->pic_kpr ?: '—' }}</div>
        </div>
        <div class="cb-detail-box">
            <div class="lbl">{{ $callback->brand === 'hyundai' ? 'PIC Hyundai' : 'PIC BSL' }}</div>
            <div class="val">{{ $callback->pic_bsl ?: '—' }}</div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;" class="cb-detail-text-pair">
        <div class="cb-detail-box">
            <div class="lbl">Description of Malfunction</div>
            <div class="val" style="font-weight:400; line-height:1.6; white-space:pre-line;">{{ $callback->description_of_malfunction }}</div>
        </div>
        <div class="cb-detail-box">
            <div class="lbl">Type of Corrective Action</div>
            <div class="val" style="font-weight:400; line-height:1.6; white-space:pre-line;">{{ $callback->type_of_corrective_action ?: '—' }}</div>
        </div>
    </div>

    <h3 style="font-size:0.9rem; font-weight:700; text-transform:uppercase; color:var(--accent); margin:0 0 12px;">
        Dokumentasi Foto (Picture 1 – Picture 3)
    </h3>
    <div class="cb-photo-gallery" style="margin-bottom:20px;">
        @foreach([1, 2, 3] as $idx)
            @php $urlAttr = 'picture_' . $idx . '_url'; @endphp
            <div class="cb-gallery-card">
                <div style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); margin-bottom:8px;">Picture {{ $idx }}</div>
                @if($callback->$urlAttr)
                    <a href="{{ $callback->$urlAttr }}" target="_blank" title="Klik untuk memperbesar Picture {{ $idx }}">
                        <img src="{{ $callback->$urlAttr }}" alt="Picture {{ $idx }}">
                    </a>
                @else
                    <div style="height:140px; display:flex; align-items:center; justify-content:center; border-radius:var(--radius-sm); border:1px dashed var(--border); color:var(--text-muted); font-size:0.8rem;">
                        Tidak ada foto Picture {{ $idx }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <div style="font-size:0.78rem; color:var(--text-muted); border-top:1px solid var(--border); padding-top:12px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px;">
        <span>Diinput oleh: <b>{{ $callback->user?->name ?? 'System' }}</b> ({{ $callback->created_at?->translatedFormat('d M Y H:i') }})</span>
        @if($callback->updater)
            <span>Terakhir diperbarui oleh: <b>{{ $callback->updater->name }}</b> ({{ $callback->updated_at?->translatedFormat('d M Y H:i') }})</span>
        @endif
    </div>
</div>
@endsection
