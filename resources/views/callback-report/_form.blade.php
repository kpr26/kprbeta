@php
    $currentBrand = old('brand', $callback->brand ?: ($defaultBrand ?? 'schindler'));
    $currentCategory = old('category', $callback->category ?: 'BREAKDOWNS');
    $isEditMode = $callback->exists;
    $dateBreakdownVal = old('date_of_breakdown', $callback->date_of_breakdown?->format('Y-m-d') ?? today()->toDateString());
    $dateRepairVal = old('date_of_repair_completion', $callback->date_of_repair_completion?->format('Y-m-d') ?? $dateBreakdownVal);
    $timeOutVal = \App\Services\ExcelReaderService::parseTime(old('time_out_of_service', $callback->time_out_of_service)) ?? '';
    $timeReturnVal = \App\Services\ExcelReaderService::parseTime(old('time_of_return_to_service', $callback->time_of_return_to_service)) ?? '';
    $brandsJson = collect($brands)->mapWithKeys(fn ($meta, $key) => [
        $key => [
            'label'         => $meta['label'],
            'vendor_pic'    => $meta['vendor_pic'],
            'default_units' => $meta['default_units'],
            'color'         => $meta['color'],
        ],
    ]);
@endphp

@push('styles')
<style>
.cb-form-section {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 20px;
    margin-bottom: 18px;
}
.cb-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--accent);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin: 0 0 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--border);
}
.cb-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.cb-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.cb-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
@media (max-width: 960px) {
    .cb-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .cb-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    .cb-grid-2, .cb-grid-3, .cb-grid-4 { grid-template-columns: 1fr; }
}
.cb-brand-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 16px;
}
@media (max-width: 600px) {
    .cb-brand-grid { grid-template-columns: 1fr; }
}
.cb-brand-card {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 16px;
    border-radius: var(--radius-md);
    border: 1.5px solid var(--border);
    background: var(--bg-card);
    cursor: pointer;
    transition: all var(--transition);
}
.cb-brand-card input {
    position: absolute;
    opacity: 0;
}
.cb-brand-card:hover {
    border-color: var(--border-focus);
}
.cb-brand-card.is-selected-schindler {
    border-color: #dc2626;
    background: rgba(220, 38, 38, 0.1);
    box-shadow: 0 0 0 1px rgba(220, 38, 38, 0.3);
}
.cb-brand-card.is-selected-hyundai {
    border-color: #2563eb;
    background: rgba(37, 99, 235, 0.1);
    box-shadow: 0 0 0 1px rgba(37, 99, 235, 0.3);
}
.cb-cat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 16px;
}
@media (max-width: 820px) {
    .cb-cat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 500px) {
    .cb-cat-grid { grid-template-columns: 1fr; }
}
.cb-cat-card {
    position: relative;
    padding: 11px 12px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--border);
    background: var(--bg-card);
    cursor: pointer;
    transition: all var(--transition);
}
.cb-cat-card input {
    position: absolute;
    opacity: 0;
}
.cb-cat-card.is-selected {
    border-color: var(--accent);
    background: rgba(212, 175, 55, 0.1);
    box-shadow: 0 0 0 1px rgba(212, 175, 55, 0.35);
}
.cb-notice-box {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    border-radius: var(--radius-sm);
    font-size: 0.82rem;
    margin-bottom: 16px;
}
.cb-notice-info {
    background: var(--info-bg);
    border: 1px solid var(--info-border);
    color: var(--text-primary);
}
.cb-notice-warning {
    background: var(--warning-bg);
    border: 1px solid var(--warning-border);
    color: var(--text-primary);
}
.cb-duration-preview {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 99px;
    font-size: 0.78rem;
    font-weight: 700;
    background: var(--bg-card);
    border: 1px solid var(--border);
    color: var(--accent);
}
.cb-photo-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
@media (max-width: 820px) {
    .cb-photo-grid { grid-template-columns: 1fr; }
}
.cb-photo-card {
    background: var(--bg-card);
    border: 1px dashed var(--border);
    border-radius: var(--radius-md);
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cb-photo-preview {
    position: relative;
    height: 170px;
    border-radius: var(--radius-sm);
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}
.cb-photo-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.cb-photo-placeholder {
    font-size: 0.8rem;
    color: var(--text-muted);
    text-align: center;
    padding: 12px;
}
.cb-photo-btn-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.cb-btn-picker {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 10px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--border);
    background: var(--bg-card-subtle);
    color: var(--text-primary);
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: all var(--transition);
}
.cb-btn-picker:hover {
    border-color: var(--accent);
    color: var(--accent);
}
.cb-time-quick-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 6px;
}
.cb-time-chip {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 99px;
    border: 1px solid var(--border);
    background: var(--bg-card);
    color: var(--text-secondary);
    font-size: 0.72rem;
    font-weight: 600;
    cursor: pointer;
    transition: all var(--transition);
}
.cb-time-chip:hover {
    border-color: var(--accent);
    color: var(--accent);
}
</style>
@endpush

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

@if($isTeknisi)
<div class="cb-notice-box cb-notice-info">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:18px; height:18px; color:var(--info); flex-shrink:0; margin-top:2px;">
        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd"/>
    </svg>
    <div>
        <strong>Aturan Input Teknisi:</strong> Kejadian Call Back hanya dapat dicatat untuk <b>tanggal hari ini ({{ today()->translatedFormat('d F Y') }})</b>. Pengeditan data setelah disimpan hanya dilakukan oleh <b>SPV Engineering / Super Admin</b>.
    </div>
</div>
@elseif($isManualMode)
<div class="cb-notice-box cb-notice-warning">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:18px; height:18px; color:var(--warning); flex-shrink:0; margin-top:2px;">
        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/>
    </svg>
    <div>
        <strong>Mode Input Manual Kejadian Terlewat (Khusus Super Admin):</strong> Anda dapat memilih tanggal breakdown lampau (1 per 1) untuk melengkapi riwayat kejadian Call Back Lift Schindler / Hyundai.
    </div>
</div>
@endif

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data">
    @csrf
    @if(strtoupper($formMethod ?? 'POST') !== 'POST')
        @method($formMethod)
    @endif

    {{-- SECTION 1: SUB-GRUP LIFT & KATEGORI KEJADIAN --}}
    <div class="cb-form-section">
        <h3 class="cb-section-title">1. Sub-Grup Lift, Kategori Section &amp; Identitas Unit</h3>

        <label style="display:block; font-size:0.78rem; font-weight:700; text-transform:uppercase; color:var(--text-secondary); margin-bottom:8px;">
            Sub-Grup Merk Elevator <span style="color:var(--danger);">*</span>
        </label>
        <div class="cb-brand-grid" id="cbBrandGrid">
            @foreach($brands as $bKey => $bMeta)
                @php
                    $isSel = $currentBrand === $bKey;
                    $selClass = $isSel ? 'is-selected-' . $bKey : '';
                @endphp
                <label class="cb-brand-card {{ $selClass }}" data-brand="{{ $bKey }}">
                    <input type="radio" name="brand" value="{{ $bKey }}" {{ $isSel ? 'checked' : '' }} onchange="onCbBrandChange('{{ $bKey }}')">
                    @include('callback-report._brand_logo', ['brand' => $bKey, 'size' => 24])
                    <div>
                        <div style="font-weight:700; font-size:0.95rem; color:var(--text-primary);">{{ $bMeta['full_label'] }}</div>
                        <div style="font-size:0.76rem; color:var(--text-muted);">{{ $bMeta['vendor_pic'] }}</div>
                    </div>
                </label>
            @endforeach
        </div>
        @error('brand')<p class="err">{{ $message }}</p>@enderror

        <label style="display:block; font-size:0.78rem; font-weight:700; text-transform:uppercase; color:var(--text-secondary); margin-bottom:8px;">
            Kategori Kejadian (Section Excel) <span style="color:var(--danger);">*</span>
        </label>
        <div class="cb-cat-grid" id="cbCatGrid">
            @foreach($categories as $cKey => $cMeta)
                @php $isCatSel = $currentCategory === $cKey; @endphp
                <label class="cb-cat-card {{ $isCatSel ? 'is-selected' : '' }}" data-cat="{{ $cKey }}">
                    <input type="radio" name="category" value="{{ $cKey }}" {{ $isCatSel ? 'checked' : '' }} onchange="onCbCatChange()">
                    <div style="display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                        <span style="width:8px; height:8px; border-radius:50%; background:{{ $cMeta['color'] }}; flex-shrink:0;"></span>
                        <span style="font-weight:700; font-size:0.82rem; color:var(--text-primary);">{{ $cMeta['label'] }}</span>
                    </div>
                    <div style="font-size:0.72rem; color:var(--text-muted); line-height:1.35;">{{ $cMeta['desc'] }}</div>
                </label>
            @endforeach
        </div>
        @error('category')<p class="err">{{ $message }}</p>@enderror

        <div class="cb-grid-2">
            <div class="field">
                @php
                    $selectedUnitVal = \App\Models\ElevatorCallback::normalizeUnit(
                        $currentBrand,
                        old('elevator_unit', $callback->elevator_unit)
                    );
                    $initialUnits = $brands[$currentBrand]['default_units'] ?? [];
                @endphp
                <label for="elevator_unit">Elevator (Unit Lift) <span style="color:var(--danger);">*</span></label>
                <select id="elevator_unit" name="elevator_unit" class="input" required>
                    <option value="">-- Pilih Unit Elevator --</option>
                    @foreach($initialUnits as $unitOpt)
                        <option value="{{ $unitOpt }}" {{ $selectedUnitVal === $unitOpt ? 'selected' : '' }}>{{ $unitOpt }}</option>
                    @endforeach
                </select>
                <p class="hint" id="cbUnitHint">Unit tersedia: {{ implode(', ', $initialUnits) }}</p>
                @error('elevator_unit')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="no_ticket">No. Ticket</label>
                <input type="text" id="no_ticket" name="no_ticket" class="input"
                    value="{{ old('no_ticket', $callback->no_ticket) }}"
                    placeholder="Opsional (Mis. INC-2026-001)">
                @error('no_ticket')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- SECTION 2: WAKTU BREAKDOWN & PERBAIKAN --}}
    <div class="cb-form-section">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:16px; padding-bottom:10px; border-bottom:1px solid var(--border);">
            <h3 class="cb-section-title" style="margin:0; padding:0; border:none;">2. Tanggal &amp; Jam Breakdown / Return to Service</h3>
            <span class="cb-duration-preview" id="cbDurationPreview">Durasi: {{ $callback->exists ? $callback->duration_label : '—' }}</span>
        </div>

        <div class="cb-grid-4">
            <div class="field">
                <label for="date_of_breakdown">Date of Breakdown <span style="color:var(--danger);">*</span></label>
                <input type="date" id="date_of_breakdown" name="date_of_breakdown" class="input" required
                    value="{{ $dateBreakdownVal }}"
                    max="{{ today()->toDateString() }}"
                    @if($isTeknisi) readonly style="opacity:0.85; cursor:not-allowed;" @endif
                    onchange="syncCompletionDateIfEmpty(); updateCbDurationPreview();">
                @if($isTeknisi)
                    <p class="hint">Dikunci otomatis ke tanggal hari ini untuk role Teknisi.</p>
                @endif
                @error('date_of_breakdown')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="time_out_of_service">Time Out of Service</label>
                <input type="time" id="time_out_of_service" name="time_out_of_service" class="input" step="60"
                    value="{{ $timeOutVal }}"
                    onchange="updateCbDurationPreview()" oninput="updateCbDurationPreview()">
                <div class="cb-time-quick-row">
                    <button type="button" class="cb-time-chip" onclick="setCbTimeNow('time_out_of_service')">Sekarang</button>
                    <button type="button" class="cb-time-chip" onclick="openCbTimePicker('time_out_of_service')">Pilih Jam</button>
                    <button type="button" class="cb-time-chip" onclick="clearCbTime('time_out_of_service')">Kosongkan</button>
                </div>
                <p class="hint">Format otomatis 24 jam (HH:MM) — seragam saat diekspor.</p>
                @error('time_out_of_service')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="time_of_return_to_service">Time of Return to Service</label>
                <input type="time" id="time_of_return_to_service" name="time_of_return_to_service" class="input" step="60"
                    value="{{ $timeReturnVal }}"
                    onchange="updateCbDurationPreview()" oninput="updateCbDurationPreview()">
                <div class="cb-time-quick-row">
                    <button type="button" class="cb-time-chip" onclick="addCbReturnOffset(15)">+15m</button>
                    <button type="button" class="cb-time-chip" onclick="addCbReturnOffset(30)">+30m</button>
                    <button type="button" class="cb-time-chip" onclick="addCbReturnOffset(60)">+1j</button>
                    <button type="button" class="cb-time-chip" onclick="setCbTimeNow('time_of_return_to_service')">Sekarang</button>
                    <button type="button" class="cb-time-chip" onclick="clearCbTime('time_of_return_to_service')">Kosongkan</button>
                </div>
                <p class="hint">Pilih cepat durasi dari Time Out atau ketuk jam sekarang.</p>
                @error('time_of_return_to_service')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="date_of_repair_completion">Date of Repair Completion</label>
                <input type="date" id="date_of_repair_completion" name="date_of_repair_completion" class="input"
                    value="{{ $dateRepairVal }}"
                    onchange="updateCbDurationPreview()">
                <p class="hint">Tanggal selesai perbaikan.</p>
                @error('date_of_repair_completion')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- SECTION 3: DETAIL GANGGUAN, KODE ERROR & CORRECTIVE ACTION --}}
    <div class="cb-form-section">
        <h3 class="cb-section-title">3. Deskripsi Kerusakan, Error Code, Tindakan &amp; PIC</h3>

        <div class="cb-grid-2">
            <div class="field">
                <label for="description_of_malfunction">Description of Malfunction <span style="color:var(--danger);">*</span></label>
                <textarea id="description_of_malfunction" name="description_of_malfunction" rows="3" class="input" required
                    placeholder="Contoh: Lift Stop di lt. 44 kemudian open door, tetapi tdk ada lift yang keluar saat ditekan...">{{ old('description_of_malfunction', $callback->description_of_malfunction) }}</textarea>
                @error('description_of_malfunction')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="type_of_corrective_action">Type of Corrective Action</label>
                <textarea id="type_of_corrective_action" name="type_of_corrective_action" rows="3" class="input"
                    placeholder="Contoh: Cleaning Vane Sensor, Adjust landing door switch, Reset system & test running...">{{ old('type_of_corrective_action', $callback->type_of_corrective_action) }}</textarea>
                @error('type_of_corrective_action')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="cb-grid-4">
            <div class="field">
                <label for="indicator_at_panel">Indicator At Panel</label>
                <input type="text" id="indicator_at_panel" name="indicator_at_panel" class="input"
                    value="{{ old('indicator_at_panel', $callback->indicator_at_panel) }}"
                    placeholder="Contoh: Safety Circuit Open / Out of Service">
                @error('indicator_at_panel')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="error_code">Error Code</label>
                <input type="text" id="error_code" name="error_code" class="input" style="font-family:ui-monospace, Menlo, monospace;"
                    value="{{ old('error_code', $callback->error_code) }}"
                    placeholder="Contoh: 0305 / F41 / E12">
                @error('error_code')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="pic_kpr">PIC KPR</label>
                <input type="text" id="pic_kpr" name="pic_kpr" class="input"
                    value="{{ old('pic_kpr', $callback->pic_kpr) }}"
                    placeholder="Nama teknisi / pengawas KPR">
                @error('pic_kpr')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="pic_bsl" id="labelPicBsl">{{ $currentBrand === 'hyundai' ? 'PIC Hyundai' : 'PIC BSL' }}</label>
                <input type="text" id="pic_bsl" name="pic_bsl" class="input"
                    value="{{ old('pic_bsl', $callback->pic_bsl) }}"
                    placeholder="{{ $currentBrand === 'hyundai' ? 'Nama teknisi Hyundai' : 'Nama teknisi BSL' }}">
                @error('pic_bsl')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- SECTION 4: DOKUMENTASI FOTO (PICTURE 1, 2, 3) --}}
    <div class="cb-form-section">
        <h3 class="cb-section-title">4. Dokumentasi Foto Kejadian (Picture 1, Picture 2, Picture 3)</h3>

        <div class="cb-photo-grid">
            @foreach([1 => 'Picture 1 (Kondisi Awal / Panel)', 2 => 'Picture 2 (Proses / Temuan)', 3 => 'Picture 3 (Hasil Akhir / Normal)'] as $idx => $slotTitle)
                @php
                    $field = 'picture_' . $idx;
                    $urlAttr = 'picture_' . $idx . '_url';
                @endphp
                <div class="cb-photo-card">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <strong style="font-size:0.84rem; color:var(--text-primary);">{{ $slotTitle }}</strong>
                        <span style="font-size:0.72rem; color:var(--text-muted);">Opsional</span>
                    </div>

                    <div class="cb-photo-preview">
                        @if($isEditMode && $callback->$urlAttr)
                            <img src="{{ $callback->$urlAttr }}" id="imgPreview_{{ $field }}" alt="Picture {{ $idx }}">
                        @else
                            <div class="cb-photo-placeholder" id="emptyState_{{ $field }}">Belum ada foto Picture {{ $idx }}</div>
                            <img id="imgPreview_{{ $field }}" style="display:none;" alt="Preview Picture {{ $idx }}">
                        @endif
                    </div>

                    <div class="cb-photo-btn-row">
                        <label class="cb-btn-picker">
                            <span>Kamera</span>
                            <input type="file" id="cam_{{ $field }}" accept="image/*" capture="environment" style="display:none;" onchange="handleCbPhotoPick(this, '{{ $field }}', 'gal_{{ $field }}')">
                        </label>
                        <label class="cb-btn-picker">
                            <span>Galeri / File</span>
                            <input type="file" id="gal_{{ $field }}" name="{{ $field }}" accept="image/*" style="display:none;" onchange="handleCbPhotoPick(this, '{{ $field }}', 'cam_{{ $field }}')">
                        </label>
                    </div>

                    @if($isEditMode && $callback->$field)
                        <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.76rem; color:var(--danger); cursor:pointer;">
                            <input type="checkbox" name="remove_{{ $field }}" value="1">
                            Hapus Picture {{ $idx }} saat ini
                        </label>
                    @endif
                    @error($field)<p class="err">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </div>

    <div style="display:flex; justify-content:flex-end; align-items:center; gap:10px; flex-wrap:wrap; margin-top:20px;">
        <a href="{{ route('callback-report.brand', $currentBrand) }}" class="btn">Batal / Kembali</a>
        <button type="submit" class="btn btn-primary">{{ $submitLabel ?? 'Simpan Call Back Report' }}</button>
    </div>
</form>

@push('scripts')
<script>
const cbBrandsMeta = @json($brandsJson);

function onCbBrandChange(brandKey) {
    document.querySelectorAll('#cbBrandGrid .cb-brand-card').forEach(el => {
        el.classList.remove('is-selected-schindler', 'is-selected-hyundai');
        if (el.dataset.brand === brandKey) {
            el.classList.add('is-selected-' + brandKey);
        }
    });

    const meta = cbBrandsMeta[brandKey];
    if (!meta) return;

    const unitSelect = document.getElementById('elevator_unit');
    const units = meta.default_units || [];
    if (unitSelect) {
        const prevVal = unitSelect.value;
        unitSelect.innerHTML = '';

        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = '-- Pilih Unit Elevator --';
        unitSelect.appendChild(emptyOpt);

        units.forEach(u => {
            const opt = document.createElement('option');
            opt.value = u;
            opt.textContent = u;
            if (prevVal === u) {
                opt.selected = true;
            }
            unitSelect.appendChild(opt);
        });
    }

    const hint = document.getElementById('cbUnitHint');
    if (hint) {
        hint.textContent = 'Unit tersedia: ' + units.join(', ');
    }

    const picLabel = document.getElementById('labelPicBsl');
    if (picLabel) {
        picLabel.textContent = brandKey === 'hyundai' ? 'PIC Hyundai' : 'PIC BSL';
    }

    const picInput = document.getElementById('pic_bsl');
    if (picInput) {
        picInput.placeholder = brandKey === 'hyundai' ? 'Nama teknisi Hyundai' : 'Nama teknisi BSL';
    }
}

function onCbCatChange() {
    document.querySelectorAll('#cbCatGrid .cb-cat-card').forEach(el => {
        const rad = el.querySelector('input[type="radio"]');
        el.classList.toggle('is-selected', Boolean(rad && rad.checked));
    });
}

function syncCompletionDateIfEmpty() {
    const bd = document.getElementById('date_of_breakdown');
    const comp = document.getElementById('date_of_repair_completion');
    if (bd && comp && (!comp.value || comp.value < bd.value)) {
        comp.value = bd.value;
    }
}

function padCb2(n) {
    return String(n).padStart(2, '0');
}

function setCbTimeNow(fieldId) {
    const el = document.getElementById(fieldId);
    if (!el) return;
    const now = new Date();
    el.value = padCb2(now.getHours()) + ':' + padCb2(now.getMinutes());
    updateCbDurationPreview();
}

function clearCbTime(fieldId) {
    const el = document.getElementById(fieldId);
    if (!el) return;
    el.value = '';
    updateCbDurationPreview();
}

function openCbTimePicker(fieldId) {
    const el = document.getElementById(fieldId);
    if (!el) return;
    el.focus();
    if (typeof el.showPicker === 'function') {
        try {
            el.showPicker();
        } catch (e) {}
    }
}

function addCbReturnOffset(offsetMins) {
    const outEl = document.getElementById('time_out_of_service');
    const retEl = document.getElementById('time_of_return_to_service');
    const bdEl = document.getElementById('date_of_breakdown');
    const compEl = document.getElementById('date_of_repair_completion');
    if (!retEl) return;

    let baseMins = parseCbTimeToMinutes(outEl?.value);
    if (baseMins === null) {
        const now = new Date();
        baseMins = now.getHours() * 60 + now.getMinutes();
        if (outEl) {
            outEl.value = padCb2(now.getHours()) + ':' + padCb2(now.getMinutes());
        }
    }

    const totalMins = baseMins + offsetMins;
    const dayOffset = Math.floor(totalMins / 1440);
    const wrappedMins = totalMins % 1440;
    retEl.value = padCb2(Math.floor(wrappedMins / 60)) + ':' + padCb2(wrappedMins % 60);

    if (dayOffset > 0 && bdEl?.value && compEl) {
        const dt = new Date(bdEl.value + 'T00:00:00');
        dt.setDate(dt.getDate() + dayOffset);
        compEl.value = dt.getFullYear() + '-' + padCb2(dt.getMonth() + 1) + '-' + padCb2(dt.getDate());
    }

    updateCbDurationPreview();
}

function parseCbTimeToMinutes(raw) {
    if (!raw) return null;
    const cleaned = String(raw).trim().replace('.', ':');
    const m = cleaned.match(/^(\d{1,2}):(\d{1,2})$/);
    if (!m) return null;
    const h = parseInt(m[1], 10);
    const min = parseInt(m[2], 10);
    if (h < 0 || h > 23 || min < 0 || min > 59) return null;
    return h * 60 + min;
}

function updateCbDurationPreview() {
    const pill = document.getElementById('cbDurationPreview');
    if (!pill) return;

    const dOut = document.getElementById('date_of_breakdown')?.value;
    const dIn = document.getElementById('date_of_repair_completion')?.value || dOut;
    const tOut = parseCbTimeToMinutes(document.getElementById('time_out_of_service')?.value);
    const tIn = parseCbTimeToMinutes(document.getElementById('time_of_return_to_service')?.value);

    if (!dOut || tOut === null || tIn === null) {
        pill.textContent = 'Durasi: —';
        return;
    }

    const startMs = new Date(dOut + 'T00:00:00').getTime() + tOut * 60000;
    let endMs = new Date((dIn || dOut) + 'T00:00:00').getTime() + tIn * 60000;
    if (endMs < startMs && (dIn === dOut || !dIn)) {
        endMs += 86400000;
    }

    if (endMs < startMs) {
        pill.textContent = 'Durasi: — (cek tanggal/jam)';
        return;
    }

    const totalMins = Math.round((endMs - startMs) / 60000);
    const hrs = Math.floor(totalMins / 60);
    const mins = totalMins % 60;
    pill.textContent = hrs > 0
        ? `Durasi: ${hrs} jam ${mins} mnt (${totalMins} mnt)`
        : `Durasi: ${mins} menit`;
}

function handleCbPhotoPick(inputEl, fieldName, siblingId) {
    if (!inputEl.files || !inputEl.files[0]) return;

    inputEl.setAttribute('name', fieldName);
    const sibling = document.getElementById(siblingId);
    if (sibling) {
        sibling.removeAttribute('name');
        sibling.value = '';
    }

    const reader = new FileReader();
    reader.onload = function (e) {
        const img = document.getElementById('imgPreview_' + fieldName);
        const empty = document.getElementById('emptyState_' + fieldName);
        if (img) {
            img.src = e.target.result;
            img.style.display = 'block';
        }
        if (empty) {
            empty.style.display = 'none';
        }
    };
    reader.readAsDataURL(inputEl.files[0]);
}

document.addEventListener('DOMContentLoaded', function () {
    const activeBrand = document.querySelector('#cbBrandGrid input[type="radio"]:checked');
    if (activeBrand) onCbBrandChange(activeBrand.value);
    updateCbDurationPreview();
});
</script>
@endpush
