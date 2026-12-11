@extends('layouts.panel')

@section('title', 'Edit Call Back Report')
@section('page-title', 'Edit Call Back Report — ' . $callback->elevator_unit)
@section('page-subtitle', 'Pembaruan Data Corrective Maintenance Log (' . $callback->brand_label . ')')

@section('panel')
<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Edit Kejadian Call Back ({{ $callback->brand_label }} — {{ $callback->elevator_unit }})</h2>
            <p>Khusus SPV &amp; Super Admin. Terakhir diperbarui: {{ $callback->updated_at?->translatedFormat('d M Y H:i') ?? '—' }}</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('callback-report.show', $callback) }}" class="btn btn-sm">Detail Kejadian</a>
            <form method="POST" action="{{ route('callback-report.destroy', $callback) }}" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus permanen data Call Back ini?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm" style="background:var(--danger-bg); color:var(--danger); border-color:var(--danger-border);">
                    Hapus Permanen
                </button>
            </form>
        </div>
    </div>

    @include('callback-report._form', [
        'formAction'  => route('callback-report.update', $callback),
        'formMethod'  => 'PUT',
        'submitLabel' => 'Perbarui Call Back Report',
    ])
</div>
@endsection
