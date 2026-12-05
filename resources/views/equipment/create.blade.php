@extends('layouts.panel')

@section('title', 'Input Master Equipment Data')
@section('page-title', 'Input Equipment Baru')
@section('page-subtitle', 'Pencatatan Data Peralatan Gedung secara Detail ke Digital Equipment Record')

@section('panel')
<div class="panel" style="max-width: 1080px; margin: 0 auto;">
    <div class="panel-head">
        <div>
            <h2>Form Registrasi Equipment Digital</h2>
            <p>Lengkapi spesifikasi peralatan sesuai sub-grup agar menjadi Digital Equipment Record yang terinci.</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('equipment.category', $defaultCategory) }}" class="btn btn-sm">
                &larr; Kembali ke {{ $categories[$defaultCategory]['label'] ?? 'Daftar' }}
            </a>
        </div>
    </div>

    @if(!$canManage)
        <div class="status-banner warn" style="margin-bottom:20px;">
            <span>
                <span class="dot"></span>
                <b>Informasi Role Teknisi:</b> Data yang Anda simpan akan langsung masuk ke Digital Equipment Record. Pastikan seluruh spesifikasi sudah benar karena pengeditan / pembaruan data hanya dapat dilakukan oleh role <b>SPV ke atas</b>.
            </span>
        </div>
    @endif

    <form method="POST" action="{{ route('equipment.store') }}" enctype="multipart/form-data">
        @csrf

        @include('equipment._form')

        <div class="form-foot">
            <a href="{{ route('equipment.index') }}" class="btn">Batal</a>
            <button type="submit" class="btn btn-primary">
                Simpan ke Master Equipment Data
            </button>
        </div>
    </form>
</div>
@endsection
