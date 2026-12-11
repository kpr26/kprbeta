@extends('layouts.panel')

@section('title', 'Input Call Back Report')
@section('page-title', 'Input Call Back Report Elevator')
@section('page-subtitle', 'Pencatatan Kejadian Error / Callback Elevator Schindler & Hyundai')

@section('panel')
<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Input Call Back Report</h2>
            <p>Format kolom disesuaikan langsung dengan Corrective Maintenance Log (Schindler &amp; Hyundai).</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('callback-report.brand', $defaultBrand) }}" class="btn btn-sm">
                Lihat Laporan {{ $brands[$defaultBrand]['label'] ?? '' }}
            </a>
        </div>
    </div>

    @include('callback-report._form', [
        'formAction'  => route('callback-report.store'),
        'formMethod'  => 'POST',
        'submitLabel' => 'Simpan Call Back Report',
    ])
</div>
@endsection
