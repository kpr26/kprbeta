@extends('layouts.panel')

@section('title', 'Edit Equipment — ' . $equipment->kode_equipment)
@section('page-title', 'Edit Master Equipment Data')
@section('page-subtitle', $equipment->kode_equipment . ' · ' . $equipment->nama_equipment . ' (' . $equipment->kategori_label . ')')

@section('panel')
<div class="panel" style="max-width: 1080px; margin: 0 auto;">
    <div class="panel-head">
        <div>
            <h2>Edit Equipment Record #{{ $equipment->kode_equipment }}</h2>
            <p>Akses khusus Supervisor (SPV) ke atas untuk pembaruan data spesifikasi &amp; riwayat teknis peralatan.</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('equipment.show', $equipment) }}" class="btn btn-sm">
                &larr; Lihat Record Detail
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('equipment.update', $equipment) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @include('equipment._form')

        <div class="form-foot">
            <a href="{{ route('equipment.show', $equipment) }}" class="btn">Batal</a>
            <button type="submit" class="btn btn-primary">
                Simpan Perubahan Equipment
            </button>
        </div>
    </form>
</div>
@endsection
