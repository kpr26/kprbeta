@php
    $currentKategori = old('kategori', $equipment->kategori ?: ($defaultCategory ?? 'mekanikal'));
    $currentKlasifikasi = old('klasifikasi_equipment', $equipment->klasifikasi_equipment ?? '');
    $currentSpecs = old('spesifikasi_teknis', is_array($equipment->spesifikasi_teknis) ? $equipment->spesifikasi_teknis : []);
    $isEditMode = $equipment->exists;
    $autoClassifyDefault = old('auto_classify', $isEditMode ? '0' : '1');
    $activeTemplate = $currentKlasifikasi ? ($templates[$currentKlasifikasi] ?? null) : null;
    $activeCatMeta = $categories[$currentKategori] ?? reset($categories);
@endphp

@push('styles')
<style>
.eq-form-section {
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 20px;
    margin-bottom: 20px;
}
.eq-form-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.96rem;
    font-weight: 700;
    color: var(--accent);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin: 0 0 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--border);
}
.eq-form-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.eq-form-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
@media (max-width: 820px) {
    .eq-form-grid-3 {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 600px) {
    .eq-form-grid-2,
    .eq-form-grid-3 {
        grid-template-columns: 1fr;
    }
}
.eq-template-box {
    background: var(--bg-card);
    border: 1px solid var(--border-focus);
    border-radius: var(--radius-md);
    padding: 16px;
    margin-bottom: 18px;
}
.eq-template-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 12px;
}
.eq-auto-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 99px;
    font-size: 0.78rem;
    font-weight: 700;
    background: var(--bg-card-subtle);
    border: 1px solid var(--border);
    color: var(--text-primary);
}
.eq-auto-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    flex-shrink: 0;
}
.eq-spec-banner {
    background: var(--bg-card);
    border: 1px dashed var(--border-focus);
    border-radius: var(--radius-sm);
    padding: 12px 14px;
    margin-bottom: 14px;
    font-size: 0.8rem;
    color: var(--text-secondary);
}
.eq-photo-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 18px;
}
.eq-photo-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.eq-photo-preview {
    width: 100%;
    aspect-ratio: 4 / 3;
    border-radius: 10px;
    border: 1px dashed var(--border);
    background: var(--bg-dark);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
}
.eq-photo-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.eq-photo-placeholder {
    text-align: center;
    padding: 16px;
    color: var(--text-muted);
    font-size: 0.8rem;
}
.eq-photo-btn-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.eq-btn-picker {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 12px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--border);
    background: var(--bg-card-subtle);
    color: var(--text-primary);
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: all var(--transition);
}
.eq-btn-picker:hover {
    border-color: var(--accent);
    color: var(--accent);
}
</style>
@endpush

@if ($errors->any())
    <div class="status-banner warn" style="margin-bottom: 20px;">
        <span><span class="dot"></span>Terdapat <b>{{ $errors->count() }} kesalahan</b> pada isian form. Silakan periksa kolom berwarna merah di bawah ini.</span>
    </div>
@endif

{{-- 1. KLASIFIKASI TEMPLATE OTOMATIS & IDENTITAS --}}
<div class="eq-form-section">
    <h3 class="eq-form-section-title">1. Klasifikasi Otomatis, Template &amp; Identitas Equipment</h3>

    {{-- Kotak Template Klasifikasi Otomatis --}}
    <div class="eq-template-box">
        <div class="eq-template-header">
            <div>
                <div style="font-size:0.86rem; font-weight:700; color:var(--accent);">
                    Template Klasifikasi Jenis Equipment
                </div>
                <div style="font-size:0.77rem; color:var(--text-secondary);">
                    Pilih klasifikasi peralatan di bawah (atau ketik nama equipment), maka sistem otomatis menyesuaikan template input &amp; memasukkan aset ke sub-grup yang tepat.
                </div>
            </div>
            <div class="eq-auto-pill" id="eqAutoTargetPill">
                <span class="eq-auto-dot" id="eqAutoTargetDot" style="background:{{ $activeCatMeta['color'] ?? '#d4af37' }};"></span>
                <span>Sub-Grup Tujuan: <strong id="eqAutoTargetLabel" style="color:{{ $activeCatMeta['color'] ?? '#d4af37' }};">{{ $activeCatMeta['label'] ?? 'Mekanikal' }}</strong></span>
            </div>
        </div>

        <div class="eq-form-grid-2">
            <div class="field" style="margin-bottom:0;">
                <label for="klasifikasi_equipment">Pilih Klasifikasi / Jenis Equipment (Template)</label>
                <select id="klasifikasi_equipment" name="klasifikasi_equipment" class="input" onchange="onEqTemplateSelect(this.value)">
                    <option value="">-- Deteksi Otomatis dari Nama Equipment / Pilih Manual --</option>
                    @foreach($groupedTemplates as $catKey => $group)
                        <optgroup label="{{ $group['meta']['label'] }}">
                            @foreach($group['items'] as $tplKey => $tpl)
                                <option value="{{ $tplKey }}" {{ $currentKlasifikasi === $tplKey ? 'selected' : '' }}>
                                    {{ $tpl['label'] }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="hint" id="templateFeedbackHint">
                    @if($activeTemplate)
                        Template aktif: <b>{{ $activeTemplate['label'] }}</b> &rarr; Sub-Grup <b>{{ $activeCatMeta['label'] }}</b>.
                    @else
                        Contoh: memilih <i>Chiller / AHU / FCU</i> otomatis masuk ke <b>HVAC</b>, <i>MCFA / Detector</i> ke <b>Fire Alarm</b>, <i>DDC / BACnet</i> ke <b>BAS</b>.
                    @endif
                </p>
                @error('klasifikasi_equipment')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="field" style="margin-bottom:0;">
                <label for="kategori">Sub-Grup Tujuan (Otomatis / Override) <span class="req">*</span></label>
                <select id="kategori" name="kategori" class="input" required onchange="onEqManualCategoryChange(this.value)">
                    @foreach($categories as $catKey => $catMeta)
                        <option value="{{ $catKey }}" {{ $currentKategori === $catKey ? 'selected' : '' }}>
                            {{ $catMeta['label'] }}
                        </option>
                    @endforeach
                </select>
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-top:6px;">
                    <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.75rem; font-weight:600; text-transform:none; letter-spacing:0; color:var(--text-secondary); margin:0; cursor:pointer;">
                        <input type="hidden" name="auto_classify" value="0">
                        <input type="checkbox" id="auto_classify" name="auto_classify" value="1" {{ $autoClassifyDefault === '1' || $autoClassifyDefault === true ? 'checked' : '' }} onchange="onAutoClassifyToggle(this.checked)">
                        <span>Auto-Klasifikasi Sub-Grup Aktif</span>
                    </label>
                    <span class="hint" id="kategoriHint" style="margin:0;">{{ $activeCatMeta['examples'] ?? '' }}</span>
                </div>
                @error('kategori')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="eq-form-grid-3">
        <div class="field">
            <label for="nama_equipment">Nama Peralatan / Equipment <span class="req">*</span></label>
            <input type="text" id="nama_equipment" name="nama_equipment" class="input"
                value="{{ old('nama_equipment', $equipment->nama_equipment) }}"
                placeholder="{{ $activeTemplate['nama_placeholder'] ?? 'Contoh: Centrifugal Chiller Unit #1, Panel MCFA Utama, DDC Lt. 5' }}"
                oninput="onEqNameInput(this.value)" required>
            @error('nama_equipment')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="sub_sistem">Sub-Sistem / Jenis Unit</label>
            <input type="text" id="sub_sistem" name="sub_sistem" class="input" list="subSistemSuggestions"
                value="{{ old('sub_sistem', $equipment->sub_sistem) }}"
                placeholder="Terisi otomatis dari template atau ketik manual..."
                data-user-edited="{{ ($isEditMode && $equipment->sub_sistem) ? '1' : '' }}"
                oninput="this.dataset.userEdited = '1'">
            <datalist id="subSistemSuggestions">
                <option value="Chiller Plant System">
                <option value="AHU / Air Distribution">
                <option value="FCU / Zone Cooling">
                <option value="VRV / VRF / DX AC System">
                <option value="Fire Alarm Control Panel">
                <option value="Fire Detection Device">
                <option value="DDC Panel / Field Controller">
                <option value="BAS Workstation & SCADA">
                <option value="Low Voltage Main Panel">
                <option value="Clean Water Pumping System">
                <option value="Vertical Transportation (Lift)">
                <option value="Building Maintenance Unit (BMU)">
                <option value="Ventilation & Air Supply">
                <option value="Building Utility Room Facility">
            </datalist>
            @error('sub_sistem')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="kode_equipment">Kode Equipment / Asset Tag</label>
            <div style="display:flex; gap:6px;">
                <input type="text" id="kode_equipment" name="kode_equipment" class="input"
                    value="{{ old('kode_equipment', $equipment->kode_equipment) }}"
                    placeholder="Otomatis: {{ $suggestedCodes[$currentKategori] ?? 'EQ-MEK-001' }}"
                    style="text-transform:uppercase; font-family:monospace; font-weight:700;">
                @if(!$isEditMode)
                <button type="button" class="btn btn-sm" onclick="fillSuggestedCode()" title="Isi Kode Otomatis">
                    Auto
                </button>
                @endif
            </div>
            <p class="hint">Kosongkan untuk kode otomatis (<b id="suggestedCodeHint">{{ $suggestedCodes[$currentKategori] ?? 'EQ-MEK-001' }}</b>).</p>
            @error('kode_equipment')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="eq-form-grid-3" style="margin-bottom:0;">
        <div class="field" style="margin-bottom:0;">
            <label for="jumlah_unit">Jumlah Unit (Qty)</label>
            <input type="number" id="jumlah_unit" name="jumlah_unit" class="input" min="1" max="9999"
                value="{{ old('jumlah_unit', $equipment->jumlah_unit ?: 1) }}">
            <p class="hint">Default 1 unit.</p>
            @error('jumlah_unit')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>
</div>

{{-- 2. LOKASI PENEMPATAN & CAKUPAN LAYANAN --}}
<div class="eq-form-section">
    <h3 class="eq-form-section-title">2. Lokasi Penempatan &amp; Area Layanan</h3>

    <div class="eq-form-grid-3">
        <div class="field">
            <label for="lokasi">Lokasi Utama / Area <span class="req">*</span></label>
            <input type="text" id="lokasi" name="lokasi" class="input" list="eqLokasiList"
                value="{{ old('lokasi', $equipment->lokasi) }}"
                placeholder="Contoh: Rooftop Gedung, Basement 2, Ruang FCC Lobby" required>
            <datalist id="eqLokasiList">
                <option value="Rooftop / Lantai Atap">
                <option value="Basement 1">
                <option value="Basement 2">
                <option value="Ground Floor">
                <option value="Sky Lobby Lantai 11">
                <option value="Ruang FCC / Control Room">
                <option value="Ruang Chiller">
                <option value="Ruang Genset">
                <option value="Ruang Trafo & MVSB">
                <option value="Ruang Panel LVMDP">
                <option value="Ruang Pompa & GWT">
                <option value="Ruang STP">
                <option value="Shaft Mekanikal / Elektrikal">
            </datalist>
            @error('lokasi')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="lantai">Lantai / Level</label>
            <input type="text" id="lantai" name="lantai" class="input"
                value="{{ old('lantai', $equipment->lantai) }}"
                placeholder="Contoh: Basement 2, Lt. 12, Roof">
            @error('lantai')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="ruangan">Ruangan / Zona / Shaft</label>
            <input type="text" id="ruangan" name="ruangan" class="input"
                value="{{ old('ruangan', $equipment->ruangan) }}"
                placeholder="Contoh: R. AHU Utara, FCC Room, Shaft B">
            @error('ruangan')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="field" style="margin-bottom:0;">
        <label for="area_layanan">Cakupan / Area Layanan Equipment</label>
        <input type="text" id="area_layanan" name="area_layanan" class="input"
            value="{{ old('area_layanan', $equipment->area_layanan) }}"
            placeholder="Contoh: Melayani pendinginan Lt. 5 s/d Lt. 12 atau Proteksi Fire Alarm Zona Timur">
        @error('area_layanan')<p class="err">{{ $message }}</p>@enderror
    </div>
</div>

{{-- 3. SPESIFIKASI TEKNIS & NAMEPLATE --}}
<div class="eq-form-section">
    <h3 class="eq-form-section-title">3. Data Nameplate &amp; Spesifikasi Teknis Rinci</h3>

    <div class="eq-form-grid-3">
        <div class="field">
            <label for="merk">Merk / Pabrikan (Brand)</label>
            <input type="text" id="merk" name="merk" class="input"
                value="{{ old('merk', $equipment->merk) }}"
                placeholder="Contoh: York, Daikin, Notifier, Honeywell, Schneider">
            @error('merk')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="model_tipe">Model / Tipe</label>
            <input type="text" id="model_tipe" name="model_tipe" class="input"
                value="{{ old('model_tipe', $equipment->model_tipe) }}"
                placeholder="Contoh: YVWA-300, NFS2-3030, WEBs-AX">
            @error('model_tipe')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="nomor_seri">Nomor Seri (Serial Number / S/N)</label>
            <input type="text" id="nomor_seri" name="nomor_seri" class="input"
                value="{{ old('nomor_seri', $equipment->nomor_seri) }}"
                placeholder="Contoh: SN-2023-084910">
            @error('nomor_seri')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="kapasitas">Kapasitas Utama / Rating</label>
            <input type="text" id="kapasitas" name="kapasitas" class="input"
                value="{{ old('kapasitas', $equipment->kapasitas) }}"
                placeholder="{{ $activeTemplate['kapasitas_placeholder'] ?? 'Contoh: 250 TR / 4 Loop / 32 Points / 500 Lpm' }}">
            @error('kapasitas')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="daya_listrik">Daya Listrik (Power)</label>
            <input type="text" id="daya_listrik" name="daya_listrik" class="input"
                value="{{ old('daya_listrik', $equipment->daya_listrik) }}"
                placeholder="{{ $activeTemplate['daya_placeholder'] ?? 'Contoh: 18.5 kW / 24V DC / 380V 3P' }}">
            @error('daya_listrik')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="tegangan_frekuensi">Tegangan / Fasa / Frekuensi</label>
            <input type="text" id="tegangan_frekuensi" name="tegangan_frekuensi" class="input"
                value="{{ old('tegangan_frekuensi', $equipment->tegangan_frekuensi) }}"
                placeholder="Contoh: 380V / 3 Phase / 50 Hz atau 24V DC">
            @error('tegangan_frekuensi')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="tahun_pembuatan">Tahun Pembuatan</label>
            <input type="number" id="tahun_pembuatan" name="tahun_pembuatan" class="input" min="1950" max="{{ date('Y') + 2 }}"
                value="{{ old('tahun_pembuatan', $equipment->tahun_pembuatan) }}"
                placeholder="Contoh: {{ date('Y') - 2 }}">
            @error('tahun_pembuatan')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="tanggal_instalasi">Tanggal Instalasi / Commissioning</label>
            <input type="date" id="tanggal_instalasi" name="tanggal_instalasi" class="input"
                value="{{ old('tanggal_instalasi', $equipment->tanggal_instalasi?->format('Y-m-d')) }}">
            @error('tanggal_instalasi')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="estimasi_umur_tahun">Estimasi Umur Ekonomis (Tahun)</label>
            <input type="number" id="estimasi_umur_tahun" name="estimasi_umur_tahun" class="input" min="1" max="100"
                value="{{ old('estimasi_umur_tahun', $equipment->estimasi_umur_tahun) }}"
                placeholder="Contoh: 15">
            @error('estimasi_umur_tahun')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- Spesifikasi Teknis Khusus Kategori --}}
    <div style="margin-top:14px; padding-top:14px; border-top:1px dashed var(--border);">
        <div class="eq-spec-banner">
            <strong style="color:var(--accent);">Template Spesifikasi Khusus Sub-Grup (<span id="specCategoryLabel">{{ $activeCatMeta['label'] ?? 'Equipment' }}</span>):</strong>
            Parameter teknis di bawah otomatis menyesuaikan sub-grup &amp; klasifikasi equipment yang dipilih agar menjadi Digital Equipment Record yang terstandar.
        </div>

        <div id="dynamicCategorySpecsContainer" class="eq-form-grid-2">
            @foreach(($activeCatMeta['spec_fields'] ?? []) as $specKey => $specMeta)
                <div class="field">
                    <label for="spec_{{ $specKey }}">{{ $specMeta['label'] }}</label>
                    <input type="text" id="spec_{{ $specKey }}" name="spesifikasi_teknis[{{ $specKey }}]" class="input"
                        value="{{ $currentSpecs[$specKey] ?? '' }}"
                        placeholder="{{ $specMeta['placeholder'] }}">
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- 4. KONDISI, OPERASIONAL, PM & VENDOR --}}
<div class="eq-form-section">
    <h3 class="eq-form-section-title">4. Kondisi, Status Operasional, Preventive Maintenance &amp; Vendor</h3>

    <div class="eq-form-grid-3">
        <div class="field">
            <label for="kondisi">Kondisi Fisik Saat Ini <span class="req">*</span></label>
            <select id="kondisi" name="kondisi" class="input" required>
                @foreach($kondisiOptions as $kVal => $kLabel)
                    <option value="{{ $kVal }}" {{ old('kondisi', $equipment->kondisi ?: 'Baik') === $kVal ? 'selected' : '' }}>
                        {{ $kLabel }}
                    </option>
                @endforeach
            </select>
            @error('kondisi')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="status_operasional">Status Operasional <span class="req">*</span></label>
            <select id="status_operasional" name="status_operasional" class="input" required>
                @foreach($statusOptions as $sVal => $sLabel)
                    <option value="{{ $sVal }}" {{ old('status_operasional', $equipment->status_operasional ?: 'Beroperasi') === $sVal ? 'selected' : '' }}>
                        {{ $sLabel }}
                    </option>
                @endforeach
            </select>
            @error('status_operasional')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="jadwal_pm">Siklus Preventive Maintenance (PM)</label>
            <select id="jadwal_pm" name="jadwal_pm" class="input" data-user-edited="{{ ($isEditMode && $equipment->jadwal_pm) ? '1' : '' }}" onchange="this.dataset.userEdited = '1'">
                <option value="">-- Pilih Siklus PM --</option>
                @foreach($jadwalPmOptions as $pmVal => $pmLabel)
                    <option value="{{ $pmVal }}" {{ old('jadwal_pm', $equipment->jadwal_pm) === $pmVal ? 'selected' : '' }}>
                        {{ $pmLabel }}
                    </option>
                @endforeach
            </select>
            @error('jadwal_pm')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="tanggal_pm_terakhir">Tanggal PM / Service Terakhir</label>
            <input type="date" id="tanggal_pm_terakhir" name="tanggal_pm_terakhir" class="input"
                value="{{ old('tanggal_pm_terakhir', $equipment->tanggal_pm_terakhir?->format('Y-m-d')) }}">
            @error('tanggal_pm_terakhir')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="tanggal_pm_berikutnya">Jadwal PM Berikutnya</label>
            <input type="date" id="tanggal_pm_berikutnya" name="tanggal_pm_berikutnya" class="input"
                value="{{ old('tanggal_pm_berikutnya', $equipment->tanggal_pm_berikutnya?->format('Y-m-d')) }}">
            @error('tanggal_pm_berikutnya')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="masa_garansi_berakhir">Masa Garansi Berakhir</label>
            <input type="date" id="masa_garansi_berakhir" name="masa_garansi_berakhir" class="input"
                value="{{ old('masa_garansi_berakhir', $equipment->masa_garansi_berakhir?->format('Y-m-d')) }}">
            @error('masa_garansi_berakhir')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="eq-form-grid-2">
        <div class="field">
            <label for="vendor_supplier">Vendor / Kontraktor Pemelihara</label>
            <input type="text" id="vendor_supplier" name="vendor_supplier" class="input"
                value="{{ old('vendor_supplier', $equipment->vendor_supplier) }}"
                placeholder="Contoh: PT Trane Indonesia / PT Honeywell / PT Jaya Kencana">
            @error('vendor_supplier')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="kontak_vendor">Kontak / Telepon Service Vendor</label>
            <input type="text" id="kontak_vendor" name="kontak_vendor" class="input"
                value="{{ old('kontak_vendor', $equipment->kontak_vendor) }}"
                placeholder="Contoh: Bpk. Andi (0812-xxxx-xxxx)">
            @error('kontak_vendor')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="field">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:6px;">
            <label for="sparepart_kritis" style="margin:0;">Daftar Sparepart Kritis / Consumable</label>
            <button type="button" id="btnUseSparepartHint" class="btn btn-sm" style="display:{{ $activeTemplate && !empty($activeTemplate['sparepart_hint']) ? 'inline-flex' : 'none' }}; padding:3px 10px; font-size:0.72rem;" onclick="applyTemplateSparepartHint()">
                Gunakan Rekomendasi Template
            </button>
        </div>
        <textarea id="sparepart_kritis" name="sparepart_kritis" rows="2" class="input"
            placeholder="{{ $activeTemplate['sparepart_hint'] ?? 'Catat ukuran bearing, v-belt, filter, detector, battery, sensor, dll...' }}">{{ old('sparepart_kritis', $equipment->sparepart_kritis) }}</textarea>
        <p class="hint" id="sparepartTemplateHint">
            @if($activeTemplate && !empty($activeTemplate['sparepart_hint']))
                Saran sparepart template: <b>{{ $activeTemplate['sparepart_hint'] }}</b>
            @endif
        </p>
        @error('sparepart_kritis')<p class="err">{{ $message }}</p>@enderror
    </div>

    <div class="eq-form-grid-2">
        <div class="field" style="margin-bottom:0;">
            <label for="deskripsi_fungsi">Deskripsi Fungsi Equipment</label>
            <textarea id="deskripsi_fungsi" name="deskripsi_fungsi" rows="3" class="input"
                placeholder="Jelaskan fungsi utama peralatan dalam operasional gedung...">{{ old('deskripsi_fungsi', $equipment->deskripsi_fungsi) }}</textarea>
            @error('deskripsi_fungsi')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field" style="margin-bottom:0;">
            <label for="catatan_teknis">Catatan Teknis / Riwayat Perbaikan / SOP Khusus</label>
            <textarea id="catatan_teknis" name="catatan_teknis" rows="3" class="input"
                placeholder="Catat riwayat overhaul, penggantian komponen, parameter setting, atau perhatian khusus...">{{ old('catatan_teknis', $equipment->catatan_teknis) }}</textarea>
            @error('catatan_teknis')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>
</div>

{{-- 5. DOKUMENTASI FOTO DIGITAL --}}
<div class="eq-form-section">
    <h3 class="eq-form-section-title">5. Dokumentasi Foto Unit &amp; Foto Nameplate</h3>

    <div class="eq-photo-grid">
        {{-- Slot 1: Foto Fisik Unit --}}
        <div class="eq-photo-card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong style="font-size:0.9rem; color:var(--text-primary);">Foto Fisik Unit Equipment</strong>
                <span style="font-size:0.74rem; color:var(--text-muted);">Opsional (Maks 10MB)</span>
            </div>

            <div class="eq-photo-preview" id="previewBox_foto_unit">
                @if($isEditMode && $equipment->foto_unit_url)
                    <img src="{{ $equipment->foto_unit_url }}" id="imgPreview_foto_unit" alt="Foto Unit">
                @else
                    <div class="eq-photo-placeholder" id="emptyState_foto_unit">Belum ada foto unit</div>
                    <img id="imgPreview_foto_unit" style="display:none;" alt="Preview Foto Unit">
                @endif
            </div>

            <div class="eq-photo-btn-row">
                <label class="eq-btn-picker">
                    <span>Kamera</span>
                    <input type="file" id="cam_foto_unit" accept="image/*" capture="environment" style="display:none;" onchange="handleEqPhotoPick(this, 'foto_unit', 'gal_foto_unit')">
                </label>
                <label class="eq-btn-picker">
                    <span>Galeri / File</span>
                    <input type="file" id="gal_foto_unit" name="foto_unit" accept="image/*" style="display:none;" onchange="handleEqPhotoPick(this, 'foto_unit', 'cam_foto_unit')">
                </label>
            </div>

            @if($isEditMode && $equipment->foto_unit)
                <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.78rem; color:var(--danger); cursor:pointer;">
                    <input type="checkbox" name="remove_foto_unit" value="1">
                    Hapus foto unit saat ini
                </label>
            @endif
            @error('foto_unit')<p class="err">{{ $message }}</p>@enderror
        </div>

        {{-- Slot 2: Foto Nameplate --}}
        <div class="eq-photo-card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong style="font-size:0.9rem; color:var(--text-primary);">Foto Nameplate / Plat Spesifikasi</strong>
                <span style="font-size:0.74rem; color:var(--text-muted);">Opsional (Maks 10MB)</span>
            </div>

            <div class="eq-photo-preview" id="previewBox_foto_nameplate">
                @if($isEditMode && $equipment->foto_nameplate_url)
                    <img src="{{ $equipment->foto_nameplate_url }}" id="imgPreview_foto_nameplate" alt="Foto Nameplate">
                @else
                    <div class="eq-photo-placeholder" id="emptyState_foto_nameplate">Belum ada foto nameplate</div>
                    <img id="imgPreview_foto_nameplate" style="display:none;" alt="Preview Foto Nameplate">
                @endif
            </div>

            <div class="eq-photo-btn-row">
                <label class="eq-btn-picker">
                    <span>Kamera</span>
                    <input type="file" id="cam_foto_nameplate" accept="image/*" capture="environment" style="display:none;" onchange="handleEqPhotoPick(this, 'foto_nameplate', 'gal_foto_nameplate')">
                </label>
                <label class="eq-btn-picker">
                    <span>Galeri / File</span>
                    <input type="file" id="gal_foto_nameplate" name="foto_nameplate" accept="image/*" style="display:none;" onchange="handleEqPhotoPick(this, 'foto_nameplate', 'cam_foto_nameplate')">
                </label>
            </div>

            @if($isEditMode && $equipment->foto_nameplate)
                <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.78rem; color:var(--danger); cursor:pointer;">
                    <input type="checkbox" name="remove_foto_nameplate" value="1">
                    Hapus foto nameplate saat ini
                </label>
            @endif
            @error('foto_nameplate')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>
</div>

@push('scripts')
<script>
const eqCategoriesMeta = @json($categories);
const eqTemplatesMap = @json($templates);
const eqSuggestedCodes = @json($suggestedCodes);
const eqInitialSpecValues = @json($currentSpecs);
let eqCurrentSparepartSuggestion = @json($activeTemplate['sparepart_hint'] ?? '');

function syncCategoryVisuals(catKey) {
    const meta = eqCategoriesMeta[catKey];
    if (!meta) return;

    const hintEl = document.getElementById('kategoriHint');
    if (hintEl) hintEl.textContent = meta.examples || '';

    const labelEl = document.getElementById('specCategoryLabel');
    if (labelEl) labelEl.textContent = meta.label || catKey;

    const pillDot = document.getElementById('eqAutoTargetDot');
    const pillLabel = document.getElementById('eqAutoTargetLabel');
    if (pillDot) pillDot.style.background = meta.color || '#d4af37';
    if (pillLabel) {
        pillLabel.textContent = meta.label || catKey;
        pillLabel.style.color = meta.color || '#d4af37';
    }

    const nextCode = eqSuggestedCodes[catKey] || 'EQ-001';
    const codeInput = document.getElementById('kode_equipment');
    const codeHint = document.getElementById('suggestedCodeHint');
    if (codeHint) codeHint.textContent = nextCode;
    if (codeInput && !codeInput.value.trim()) {
        codeInput.placeholder = 'Otomatis: ' + nextCode;
    }

    const container = document.getElementById('dynamicCategorySpecsContainer');
    if (!container) return;

    container.querySelectorAll('input[name^="spesifikasi_teknis["]').forEach(inp => {
        const match = inp.name.match(/spesifikasi_teknis\[([^\]]+)\]/);
        if (match && inp.value.trim() !== '') {
            eqInitialSpecValues[match[1]] = inp.value;
        }
    });

    const fields = meta.spec_fields || {};
    container.innerHTML = '';

    Object.entries(fields).forEach(([specKey, specMeta]) => {
        const div = document.createElement('div');
        div.className = 'field';

        const lbl = document.createElement('label');
        lbl.setAttribute('for', 'spec_' + specKey);
        lbl.textContent = specMeta.label;

        const input = document.createElement('input');
        input.type = 'text';
        input.id = 'spec_' + specKey;
        input.name = 'spesifikasi_teknis[' + specKey + ']';
        input.className = 'input';
        input.placeholder = specMeta.placeholder || '';
        input.value = eqInitialSpecValues[specKey] || '';

        div.appendChild(lbl);
        div.appendChild(input);
        container.appendChild(div);
    });
}

function applyTemplateFields(tpl, fromAutoDetect) {
    if (!tpl) return;

    const autoCheck = document.getElementById('auto_classify');
    const catSelect = document.getElementById('kategori');

    if (autoCheck && autoCheck.checked && catSelect) {
        catSelect.value = tpl.kategori;
        syncCategoryVisuals(tpl.kategori);
    }

    const subSistemInput = document.getElementById('sub_sistem');
    if (subSistemInput && (!subSistemInput.value.trim() || !subSistemInput.dataset.userEdited)) {
        subSistemInput.value = tpl.sub_sistem || '';
    }

    const jadwalPmSelect = document.getElementById('jadwal_pm');
    if (jadwalPmSelect && tpl.jadwal_pm && (!jadwalPmSelect.value || !jadwalPmSelect.dataset.userEdited)) {
        jadwalPmSelect.value = tpl.jadwal_pm;
    }

    const namaInput = document.getElementById('nama_equipment');
    if (namaInput && tpl.nama_placeholder) namaInput.placeholder = tpl.nama_placeholder;

    const kapInput = document.getElementById('kapasitas');
    if (kapInput && tpl.kapasitas_placeholder) kapInput.placeholder = tpl.kapasitas_placeholder;

    const dayaInput = document.getElementById('daya_listrik');
    if (dayaInput && tpl.daya_placeholder) dayaInput.placeholder = tpl.daya_placeholder;

    eqCurrentSparepartSuggestion = tpl.sparepart_hint || '';
    const spArea = document.getElementById('sparepart_kritis');
    const spBtn = document.getElementById('btnUseSparepartHint');
    const spHint = document.getElementById('sparepartTemplateHint');
    if (spArea && eqCurrentSparepartSuggestion) {
        spArea.placeholder = eqCurrentSparepartSuggestion;
    }
    if (spBtn) {
        spBtn.style.display = eqCurrentSparepartSuggestion ? 'inline-flex' : 'none';
    }
    if (spHint) {
        spHint.innerHTML = eqCurrentSparepartSuggestion
            ? 'Saran sparepart template: <b>' + escapeHtml(eqCurrentSparepartSuggestion) + '</b>'
            : '';
    }

    const feedback = document.getElementById('templateFeedbackHint');
    const targetCatLabel = (eqCategoriesMeta[tpl.kategori] && eqCategoriesMeta[tpl.kategori].label) || tpl.kategori;
    if (feedback) {
        feedback.innerHTML = (fromAutoDetect ? 'Terdeteksi otomatis dari nama: ' : 'Template aktif: ')
            + '<b>' + escapeHtml(tpl.label) + '</b> &rarr; Otomatis masuk sub-grup <b>' + escapeHtml(targetCatLabel) + '</b>.';
    }
}

function onEqTemplateSelect(tplKey) {
    const tplSelect = document.getElementById('klasifikasi_equipment');
    if (tplSelect) {
        tplSelect.dataset.lockedByChoice = tplKey ? '1' : '';
    }
    const autoCheck = document.getElementById('auto_classify');
    if (tplKey && autoCheck) {
        autoCheck.checked = true;
    }
    const tpl = eqTemplatesMap[tplKey];
    if (tpl) {
        applyTemplateFields(tpl, false);
    } else {
        const feedback = document.getElementById('templateFeedbackHint');
        if (feedback) {
            feedback.textContent = 'Ketik nama equipment untuk deteksi sub-grup otomatis atau pilih kategori secara manual.';
        }
    }
}

function onEqNameInput(value) {
    const autoCheck = document.getElementById('auto_classify');
    const tplSelect = document.getElementById('klasifikasi_equipment');
    if (!autoCheck || !autoCheck.checked) return;

    const text = (value || '').toLowerCase().trim();
    if (!text) return;

    // Cari keyword terpanjang dari seluruh template
    let bestScore = 0;
    let bestTpl = null;
    Object.values(eqTemplatesMap).forEach(tpl => {
        (tpl.keywords || []).forEach(kw => {
            const kwLower = String(kw).toLowerCase();
            if (kwLower && text.includes(kwLower) && kwLower.length > bestScore) {
                bestScore = kwLower.length;
                bestTpl = tpl;
            }
        });
    });

    if (bestTpl) {
        if (tplSelect && !tplSelect.dataset.lockedByChoice) {
            tplSelect.value = bestTpl.key;
        }
        applyTemplateFields(bestTpl, true);
    }
}

function onEqManualCategoryChange(catKey) {
    // Jika user sengaja memilih Sub-Grup manual, matikan auto-override agar pilihan manual dihormati
    const autoCheck = document.getElementById('auto_classify');
    if (autoCheck) autoCheck.checked = false;
    syncCategoryVisuals(catKey);
}

function onAutoClassifyToggle(isChecked) {
    if (!isChecked) return;
    const tplSelect = document.getElementById('klasifikasi_equipment');
    const tplKey = tplSelect ? tplSelect.value : '';
    if (tplKey && eqTemplatesMap[tplKey]) {
        applyTemplateFields(eqTemplatesMap[tplKey], false);
    } else {
        const namaInput = document.getElementById('nama_equipment');
        if (namaInput) onEqNameInput(namaInput.value);
    }
}

function applyTemplateSparepartHint() {
    const spArea = document.getElementById('sparepart_kritis');
    if (!spArea || !eqCurrentSparepartSuggestion) return;
    spArea.value = eqCurrentSparepartSuggestion;
    spArea.focus();
}

function fillSuggestedCode() {
    const catSelect = document.getElementById('kategori');
    const codeInput = document.getElementById('kode_equipment');
    if (!catSelect || !codeInput) return;
    const catKey = catSelect.value;
    codeInput.value = eqSuggestedCodes[catKey] || '';
}

function handleEqPhotoPick(inputEl, fieldName, siblingId) {
    if (!inputEl.files || !inputEl.files[0]) return;

    inputEl.setAttribute('name', fieldName);
    const sibling = document.getElementById(siblingId);
    if (sibling) {
        sibling.removeAttribute('name');
        sibling.value = '';
    }

    const file = inputEl.files[0];
    const reader = new FileReader();
    reader.onload = function(e) {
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
    reader.readAsDataURL(file);
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
</script>
@endpush
