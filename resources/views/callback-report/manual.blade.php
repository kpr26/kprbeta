@extends('layouts.panel')

@section('title', 'Input Manual Call Back (Terlewat)')
@section('page-title', 'Manual Call Back Report (Tanggal Terlewat)')
@section('page-subtitle', 'Fitur Khusus Super Admin untuk Melengkapi Kejadian Lampau 1 per 1')

@section('panel')
<div class="panel">
    <div class="panel-head">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span class="badge" style="background:var(--warning-bg); color:var(--warning); border:1px solid var(--warning-border); font-size:0.74rem; padding:4px 8px;">
                    ★ Khusus Super Admin
                </span>
                <h2 style="margin:0;">Input Manual 1 per 1 Kejadian Terlewat</h2>
            </div>
            <p>Catat kejadian Call Back Elevator Schindler atau Hyundai pada tanggal lampau secara satuan, atau gunakan fitur Bulk Input Excel untuk upload banyak data sekaligus.</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('callback-report.bulk', ['brand' => $defaultBrand]) }}" class="btn btn-excel btn-sm">
                Bulk Input Excel →
            </a>
            <a href="{{ route('callback-report.brand', $defaultBrand) }}" class="btn btn-sm">
                Lihat Laporan
            </a>
        </div>
    </div>

    @include('callback-report._form', [
        'formAction'  => route('callback-report.manual.store'),
        'formMethod'  => 'POST',
        'submitLabel' => 'Simpan Kejadian Terlewat',
    ])
</div>
@endsection
