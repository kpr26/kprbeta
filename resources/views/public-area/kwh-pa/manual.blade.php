@extends('layouts.panel')

@php
    $selectedDateCarbon = \Carbon\Carbon::parse($tanggal);
@endphp

@section('title', 'Input Terlewat kWh Meter PA')
@section('page-title', 'Input Terlewat (Back Date) — kWh Meter PA')
@section('page-subtitle', 'Akses SPV Engineering & Super Admin — Lengkapi atau koreksi stand 11 panel listrik Public Area untuk tanggal lampau')

@section('panel')
<form method="POST" action="{{ route('public-area.kwh-pa.manual.store') }}" enctype="multipart/form-data" class="panel" id="manual-kwhpa-form">
    @csrf

    <div class="panel-head" style="align-items:flex-start; flex-wrap:wrap; gap:14px;">
        <div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span class="badge badge-warning" style="font-size:0.74rem;">SPV &amp; Super Admin</span>
                <h2 style="margin:0;">Input Manual Tanggal Terlewat — kWh Meter PA</h2>
            </div>
            <p style="color:var(--text-secondary); margin:4px 0 0; font-size:0.86rem;">
                Isi panel yang terlewat pada tanggal terpilih. Sistem menampilkan <b>Acuan Stand Sebelumnya &amp; Sesudahnya</b> agar angka satuan (GWh / MWh / kWh) tetap akurat.
            </p>
        </div>
        <div class="btn-group">
            <a href="{{ route('public-area.kwh-pa.index') }}" class="btn btn-sm">
                ← Kembali ke kWh Meter PA
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom:18px;">
            <div>
                <strong>Periksa kembali input Anda:</strong>
                <ul style="margin:6px 0 0 18px; padding:0;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Pemilih Tanggal --}}
    <div style="background:var(--bg-card-subtle); border:1px solid var(--border); border-radius:12px; padding:16px 18px; margin-bottom:20px;">
        <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
            <div style="flex:1; min-width:220px; max-width:300px;">
                <label for="manual_tanggal" style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); display:block; margin-bottom:6px; text-transform:uppercase;">
                    Tanggal Pencatatan <span style="color:#ef4444;">*</span>
                </label>
                <input type="date" id="manual_tanggal" name="tanggal" class="input"
                    value="{{ old('tanggal', $tanggal) }}" max="{{ today()->toDateString() }}" required
                    style="font-weight:700; font-size:0.95rem;">
            </div>
            <div style="font-size:0.84rem; color:var(--text-secondary);">
                Hari: <b id="manual-date-label" style="color:var(--text-primary);">{{ $selectedDateCarbon->translatedFormat('l, d F Y') }}</b>
                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:2px;">Mengubah tanggal otomatis memuat acuan stand sebelum &amp; sesudahnya di semua panel.</div>
            </div>
        </div>
    </div>

    {{-- Grid 11 Panel Meter --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:16px;">
        @foreach($meters as $key => $meta)
            @php
                $cur = $existing->get($key);
                $prev = $prevReadings[$key] ?? null;
                $next = $nextReadings[$key] ?? null;
                $curRaw = old("stands.{$key}", $cur?->stand_meter !== null ? \App\Models\PublicAreaMeterReading::formatActualValue((float) $cur->stand_meter, true) : '');
                $prevRaw = $prev?->stand_meter !== null ? \App\Models\PublicAreaMeterReading::formatActualValue((float) $prev->stand_meter, true) : null;
                $prevFmt = $prev?->stand_meter !== null ? \App\Models\PublicAreaMeterReading::formatActualValue((float) $prev->stand_meter) : null;
                $nextFmt = $next?->stand_meter !== null ? \App\Models\PublicAreaMeterReading::formatActualValue((float) $next->stand_meter) : null;
            @endphp

            <div class="kwhpa-manual-card" data-meter-key="{{ $key }}" style="background:var(--bg-card); border:1px solid {{ $meta['color'] }}44; border-top:4px solid {{ $meta['color'] }}; border-radius:12px; padding:16px; display:flex; flex-direction:column; gap:12px;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                        <span class="badge" style="background:{{ $meta['color'] }}22; color:{{ $meta['color'] }}; border:1px solid {{ $meta['color'] }}55; font-size:0.72rem; font-weight:700;">
                            {{ $meta['badge'] }}
                        </span>
                        <span style="font-size:0.72rem; color:var(--text-muted); font-weight:700;">Kolom {{ $meta['col'] }}</span>
                    </div>
                    <h3 style="margin:6px 0 2px; font-size:1rem; font-weight:700; color:var(--text-primary);">{{ $meta['name'] }}</h3>
                    <div style="font-size:0.74rem; color:var(--text-muted);">{{ $meta['desc'] }}</div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; background:var(--bg-card-subtle); padding:10px; border-radius:8px; border:1px solid var(--border);">
                    <div>
                        <div style="font-size:0.66rem; color:var(--text-muted); text-transform:uppercase;">Sebelumnya</div>
                        <div class="prev-date" style="font-size:0.74rem; color:var(--text-secondary);">{{ $prev ? $prev->tanggal->format('d/m/Y') : '—' }}</div>
                        <div class="prev-stand" style="font-size:0.82rem; font-weight:700; color:#10b981; font-variant-numeric:tabular-nums;">
                            {{ $prevFmt ? "{$prevFmt} {$meta['unit']}" : '—' }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size:0.66rem; color:var(--text-muted); text-transform:uppercase;">Sesudahnya</div>
                        <div class="next-date" style="font-size:0.74rem; color:var(--text-secondary);">{{ $next ? $next->tanggal->format('d/m/Y') : '—' }}</div>
                        <div class="next-stand" style="font-size:0.82rem; font-weight:700; color:var(--purple); font-variant-numeric:tabular-nums;">
                            {{ $nextFmt ? "{$nextFmt} {$meta['unit']}" : '—' }}
                        </div>
                    </div>
                </div>

                <div class="field" style="margin:0;">
                    <label style="font-size:0.74rem; text-transform:uppercase; font-weight:700; color:var(--text-secondary);">
                        Nilai Stand ({{ $meta['unit'] }})
                    </label>
                    <div style="position:relative;">
                        <input type="text" inputmode="decimal" name="stands[{{ $key }}]" class="input kwhpa-manual-input"
                            value="{{ $curRaw }}"
                            placeholder="{{ $prevRaw ?: 'Masukkan angka aktual panel' }}"
                            style="padding-right:62px; font-weight:700; font-variant-numeric:tabular-nums;">
                        <span style="position:absolute; right:10px; top:50%; transform:translateY(-50%); font-size:0.76rem; font-weight:800; color:{{ $meta['color'] }};">
                            {{ $meta['unit'] }}
                        </span>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                    <div>
                        <label style="font-size:0.72rem; color:var(--text-muted); display:block; margin-bottom:4px;">Foto (Opsional)</label>
                        <input type="file" name="fotos[{{ $key }}]" accept="image/*" class="input" style="font-size:0.74rem; padding:6px;">
                    </div>
                    <div>
                        <label style="font-size:0.72rem; color:var(--text-muted); display:block; margin-bottom:4px;">Catatan</label>
                        <input type="text" name="catatan[{{ $key }}]" class="input kwhpa-manual-note" value="{{ old("catatan.{$key}", $cur?->catatan) }}" placeholder="Opsional..." style="font-size:0.78rem; padding:7px 9px;">
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="form-foot" style="margin-top:22px;">
        <a href="{{ route('public-area.kwh-pa.index') }}" class="btn">Kembali</a>
        <button type="submit" class="btn btn-primary">
            Simpan Data Tanggal Terpilih
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const dateInput = document.getElementById('manual_tanggal');
    const dateLabel = document.getElementById('manual-date-label');
    if (!dateInput) return;

    dateInput.addEventListener('change', async function () {
        const tgl = this.value;
        if (!tgl) return;

        try {
            const dt = new Date(tgl + 'T00:00:00');
            if (dateLabel && !isNaN(dt.getTime())) {
                dateLabel.textContent = dt.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
            }
        } catch (e) {}

        try {
            const url = @json(route('public-area.kwh-pa.manual.reference')) + '?tanggal=' + encodeURIComponent(tgl);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            const meters = json.meters || {};

            document.querySelectorAll('.kwhpa-manual-card').forEach(card => {
                const key = card.dataset.meterKey;
                const info = meters[key];
                if (!info) return;

                const prevDate = card.querySelector('.prev-date');
                const prevStand = card.querySelector('.prev-stand');
                const nextDate = card.querySelector('.next-date');
                const nextStand = card.querySelector('.next-stand');
                const inp = card.querySelector('.kwhpa-manual-input');
                const note = card.querySelector('.kwhpa-manual-note');

                if (prevDate) prevDate.textContent = info.prev_date || '—';
                if (prevStand) prevStand.textContent = info.prev_stand_fmt ? (info.prev_stand_fmt + ' ' + info.unit) : '—';
                if (nextDate) nextDate.textContent = info.next_date || '—';
                if (nextStand) nextStand.textContent = info.next_stand_fmt ? (info.next_stand_fmt + ' ' + info.unit) : '—';
                if (inp) inp.value = info.existing_stand_raw || '';
                if (note) note.value = info.existing_notes || '';
            });
        } catch (err) {
            console.warn('Gagal memuat acuan tanggal:', err);
        }
    });
})();
</script>
@endpush
