<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipments';

    protected $fillable = [
        'user_id',
        'updated_by',
        'kategori',
        'klasifikasi_equipment',
        'kode_equipment',
        'nama_equipment',
        'sub_sistem',
        'jumlah_unit',
        'lokasi',
        'lantai',
        'ruangan',
        'area_layanan',
        'merk',
        'model_tipe',
        'nomor_seri',
        'kapasitas',
        'daya_listrik',
        'tegangan_frekuensi',
        'tahun_pembuatan',
        'tanggal_instalasi',
        'masa_garansi_berakhir',
        'estimasi_umur_tahun',
        'vendor_supplier',
        'kontak_vendor',
        'kondisi',
        'status_operasional',
        'jadwal_pm',
        'tanggal_pm_terakhir',
        'tanggal_pm_berikutnya',
        'spesifikasi_teknis',
        'sparepart_kritis',
        'deskripsi_fungsi',
        'catatan_teknis',
        'foto_unit',
        'foto_nameplate',
    ];

    protected $casts = [
        'jumlah_unit'           => 'integer',
        'tahun_pembuatan'       => 'integer',
        'estimasi_umur_tahun'   => 'integer',
        'tanggal_instalasi'     => 'date',
        'masa_garansi_berakhir' => 'date',
        'tanggal_pm_terakhir'   => 'date',
        'tanggal_pm_berikutnya' => 'date',
        'spesifikasi_teknis'    => 'array',
    ];

    /**
     * Daftar resmi 12 sub-grup Master Equipment Data beserta spesifikasi teknis khusus per disiplin ilmu.
     */
    public static function categories(): array
    {
        return [
            'mekanikal' => [
                'key'         => 'mekanikal',
                'label'       => 'Mekanikal',
                'prefix'      => 'MEK',
                'color'       => '#f59e0b',
                'short_desc'  => 'Genset Engine, Kompresor Udara, Boiler/Calorifier, Coupling, Motor & Mesin Mekanikal.',
                'examples'    => 'Diesel Genset, Air Compressor, Boiler, Heat Exchanger',
                'spec_fields' => [
                    'tipe_penggerak'     => ['label' => 'Tipe Penggerak / Engine / Coupling', 'placeholder' => 'Contoh: Diesel 4-Stroke Turbo / Direct Coupling'],
                    'fluida_refrigerant' => ['label' => 'Media / Bahan Bakar / Pelumas', 'placeholder' => 'Contoh: Solar B35 / Oli SAE 15W-40 / Udara Bertekanan'],
                    'tekanan_kerja'      => ['label' => 'Tekanan Kerja (Bar / PSI)', 'placeholder' => 'Contoh: 8.0 Bar / 116 PSI'],
                    'putaran_rpm'        => ['label' => 'Putaran Nominal (RPM)', 'placeholder' => 'Contoh: 1500 RPM'],
                    'ukuran_pipa_belt'   => ['label' => 'Filter / V-Belt / Bearing / Kapasitas Tangki', 'placeholder' => 'Contoh: Fuel Filter FF5421 / Bearing 6205-2Z'],
                ],
            ],
            'electrical' => [
                'key'         => 'electrical',
                'label'       => 'Electrical',
                'prefix'      => 'ELC',
                'color'       => '#eab308',
                'short_desc'  => 'Panel MVSB 20kV, Trafo Distribusi, Panel LVMDP, SDP, Capacitor Bank, ATS/AMF & UPS.',
                'examples'    => 'MVSB 20kV, Trafo, LVMDP, SDP, Capacitor Bank, UPS',
                'spec_fields' => [
                    'kapasitas_arus'   => ['label' => 'Arus Nominal / In (Ampere)', 'placeholder' => 'Contoh: 1600 A / 3 Phase'],
                    'breaker_proteksi' => ['label' => 'Breaker & Proteksi Utama', 'placeholder' => 'Contoh: ACB Schneider 1600A / MCCB 250A'],
                    'ukuran_kabel'     => ['label' => 'Jenis & Ukuran Kabel Feeder', 'placeholder' => 'Contoh: NYY 4x(1x240mm²)'],
                    'ip_rating'        => ['label' => 'IP Protection / Tipe Panel', 'placeholder' => 'Contoh: IP54 Free Standing'],
                    'grounding'        => ['label' => 'Sistem & Nilai Grounding', 'placeholder' => 'Contoh: Copper Busbar / 0.8 Ohm'],
                ],
            ],
            'electronic' => [
                'key'         => 'electronic',
                'label'       => 'Electronic',
                'prefix'      => 'ELN',
                'color'       => '#8b5cf6',
                'short_desc'  => 'CCTV/NVR, Access Control, Public Address / Sound System, PABX, Intercom & MATV.',
                'examples'    => 'NVR CCTV, Access Control, Sound System, PABX, MATV',
                'spec_fields' => [
                    'protokol_sistem'     => ['label' => 'Protokol / Teknologi', 'placeholder' => 'Contoh: IP PoE / SIP / Analog / RS-485'],
                    'kapasitas_channel'   => ['label' => 'Kapasitas Channel / Zone / Port', 'placeholder' => 'Contoh: 64 Channel NVR / 8 Zone PA'],
                    'catu_daya_backup'    => ['label' => 'Backup Battery / UPS', 'placeholder' => 'Contoh: UPS Rack 3kVA / Adaptor 12V DC'],
                    'alamat_jaringan'     => ['label' => 'IP Address / Node ID / VLAN', 'placeholder' => 'Contoh: 192.168.10.50 / Switch Port 24'],
                    'perangkat_terhubung' => ['label' => 'Integrasi Perangkat / Storage', 'placeholder' => 'Contoh: 32 IP Camera + 16TB HDD RAID'],
                ],
            ],
            'plumbing' => [
                'key'         => 'plumbing',
                'label'       => 'Plumbing',
                'prefix'      => 'PLB',
                'color'       => '#06b6d4',
                'short_desc'  => 'Pompa Transfer, Booster Pump, Sumpit, STP, Hydrant/Jockey Pump, GWT & Roof Tank.',
                'examples'    => 'Booster Pump, Transfer Pump, Hydrant Pump, STP, GWT',
                'spec_fields' => [
                    'jenis_media'     => ['label' => 'Jenis Media / Sistem', 'placeholder' => 'Contoh: Air Bersih / Air Kotor / Hydrant / Grey Water'],
                    'debit_aliran'    => ['label' => 'Debit / Flow Rate', 'placeholder' => 'Contoh: 500 L/min (30 m³/jam)'],
                    'head_pompa'      => ['label' => 'Total Head / Tekanan', 'placeholder' => 'Contoh: 65 Meter / 6.5 Bar'],
                    'diameter_pipa'   => ['label' => 'Diameter Inlet / Outlet Pipa', 'placeholder' => 'Contoh: Suction 4" / Discharge 3"'],
                    'tangki_pressure' => ['label' => 'Pressure Tank / Valve / Kapasitas', 'placeholder' => 'Contoh: Pressure Tank 300L / PRV 3"'],
                ],
            ],
            'elevator' => [
                'key'         => 'elevator',
                'label'       => 'Elevator',
                'prefix'      => 'ELV',
                'color'       => '#3b82f6',
                'short_desc'  => 'Passenger Lift, Service/Fire Lift, Freight Lift, Eskalator, Dumbwaiter & ARD System.',
                'examples'    => 'Passenger Lift, Service Lift, Escalator, Dumbwaiter',
                'spec_fields' => [
                    'tipe_lift'            => ['label' => 'Jenis / Fungsi Elevator', 'placeholder' => 'Contoh: Passenger Lift / Fireman Lift'],
                    'beban_orang'          => ['label' => 'Kapasitas Beban & Orang', 'placeholder' => 'Contoh: 1150 Kg / 15 Orang'],
                    'kecepatan_lift'       => ['label' => 'Kecepatan Operasional', 'placeholder' => 'Contoh: 1.75 m/s (105 m/min)'],
                    'jumlah_lantai_stops'  => ['label' => 'Lantai Layanan / Stops / Openings', 'placeholder' => 'Contoh: B2 - Lt. 20 (22 Stops / 22 Openings)'],
                    'sistem_penggerak'     => ['label' => 'Tipe Mesin & No. Riksa Uji', 'placeholder' => 'Contoh: Gearless PM MRL / Riksa Uji No. xxx'],
                ],
            ],
            'gondola' => [
                'key'         => 'gondola',
                'label'       => 'Gondola',
                'prefix'      => 'GND',
                'color'       => '#ec4899',
                'short_desc'  => 'BMU (Building Maintenance Unit), Gondola Roof Car, Monorail, & Davit Arm.',
                'examples'    => 'Gondola Roof Car, Monorail Track, Davit System',
                'spec_fields' => [
                    'tipe_sistem_gondola'   => ['label' => 'Tipe Sistem / Track', 'placeholder' => 'Contoh: Traversing Roof Car / Davit Arm'],
                    'swl_kapasitas'         => ['label' => 'Safe Working Load (SWL)', 'placeholder' => 'Contoh: 500 Kg (Maks. 2 Personil + Peralatan)'],
                    'jangkauan_lengan'      => ['label' => 'Panjang Boom / Jangkauan', 'placeholder' => 'Contoh: 4.5 Meter / Platform 3 Meter'],
                    'spesifikasi_wire_rope' => ['label' => 'Diameter & Panjang Wire Rope', 'placeholder' => 'Contoh: Ø 8.3 mm Galvanized, Panjang 120m'],
                    'izin_riksa_uji'        => ['label' => 'Sertifikat / Riksa Uji Disnaker', 'placeholder' => 'Contoh: SIA-024/K3-PAA/2026'],
                ],
            ],
            'fan' => [
                'key'         => 'fan',
                'label'       => 'Fan',
                'prefix'      => 'FAN',
                'color'       => '#10b981',
                'short_desc'  => 'Exhaust Fan, Fresh Air Fan, Pressurized Fan, Jet Fan Basement & Smoke Extract.',
                'examples'    => 'Exhaust Fan, Fresh Air Fan, Jet Fan, Pressurized Fan',
                'spec_fields' => [
                    'tipe_fan'         => ['label' => 'Jenis & Konstruksi Fan', 'placeholder' => 'Contoh: Centrifugal Backward / Axial / Jet Fan'],
                    'airflow_cfm'      => ['label' => 'Kapasitas Udara (CFM / CMH)', 'placeholder' => 'Contoh: 12.500 CFM / 21.200 CMH'],
                    'static_pressure'  => ['label' => 'Static Pressure (Pa / mmAq)', 'placeholder' => 'Contoh: 350 Pa'],
                    'sistem_drive'     => ['label' => 'Sistem Penggerak (Drive)', 'placeholder' => 'Contoh: Belt Driven / Direct Driven'],
                    'ukuran_duct_belt' => ['label' => 'Ukuran Ducting / V-Belt', 'placeholder' => 'Contoh: Duct 800x600mm / 2x Belt SPA 1320'],
                ],
            ],
            'hvac' => [
                'key'         => 'hvac',
                'label'       => 'HVAC',
                'prefix'      => 'HVC',
                'color'       => '#0ea5e9',
                'short_desc'  => 'Chiller, Cooling Tower, AHU, FCU, VRV/VRF, Split AC, & Pompa Sirkulasi HVAC.',
                'examples'    => 'Chiller, Cooling Tower, AHU, FCU, VRV/VRF, Split AC',
                'spec_fields' => [
                    'kapasitas_pendinginan' => ['label' => 'Kapasitas Pendinginan (TR / BTU / PK)', 'placeholder' => 'Contoh: 300 TR / 24.000 BTU/h / 2.5 PK'],
                    'jenis_refrigerant'     => ['label' => 'Jenis Refrigerant / Fluida Kerja', 'placeholder' => 'Contoh: R-134a / R-410A / R-32 / Chilled Water'],
                    'airflow_flowrate'      => ['label' => 'Aliran Udara / Air (CFM / GPM)', 'placeholder' => 'Contoh: 14.000 CFM / 550 GPM'],
                    'suhu_kerja'            => ['label' => 'Temperatur Supply / Return (°C)', 'placeholder' => 'Contoh: Supply 7°C / Return 12°C'],
                    'komponen_utama'        => ['label' => 'Kompresor / Filter / Valve / V-Belt', 'placeholder' => 'Contoh: Screw Compressor / Pre-Filter G4 + Medium F7 / V-Belt B48'],
                ],
            ],
            'fire-alarm' => [
                'key'         => 'fire-alarm',
                'label'       => 'Fire Alarm',
                'prefix'      => 'FAL',
                'color'       => '#ef4444',
                'short_desc'  => 'MCFA, Annunciator, Smoke/Heat Detector, Alarm Bell, MCP & Gas Suppression System.',
                'examples'    => 'MCFA, Annunciator, Smoke/Heat Detector, MCP, FM-200',
                'spec_fields' => [
                    'tipe_sistem_fa'      => ['label' => 'Tipe Sistem Fire Alarm', 'placeholder' => 'Contoh: Full Addressable / Semi-Addressable / Conventional'],
                    'kapasitas_loop_zone' => ['label' => 'Jumlah Loop / Zone / Address', 'placeholder' => 'Contoh: 4 Loop (250 Address/Loop) / 16 Zone'],
                    'perangkat_deteksi'   => ['label' => 'Jenis & Jumlah Detektor / Modul', 'placeholder' => 'Contoh: 85 Smoke, 12 Heat, 10 MCP, 10 Bell/Strobe'],
                    'backup_battery_fa'   => ['label' => 'Catu Daya Cadangan (Battery / Charger)', 'placeholder' => 'Contoh: 2x 12V 24Ah SLA + Auto Charger 24V DC'],
                    'interkoneksi_sistem' => ['label' => 'Interkoneksi (Fan / Lift / Hydrant / Damkar)', 'placeholder' => 'Contoh: Trip AHU, Lift Recall GF, Start Pressurized Fan'],
                ],
            ],
            'bas' => [
                'key'         => 'bas',
                'label'       => 'BAS',
                'prefix'      => 'BAS',
                'color'       => '#6366f1',
                'short_desc'  => 'Building Automation System: BAS Server, DDC Controller, Gateway, Sensor & Actuator.',
                'examples'    => 'BAS Server, DDC Controller, BACnet Gateway, Sensor BAS',
                'spec_fields' => [
                    'protokol_komunikasi' => ['label' => 'Protokol & Jaringan Komunikasi', 'placeholder' => 'Contoh: BACnet/IP, BACnet MSTP, Modbus RTU/TCP'],
                    'kapasitas_io_points' => ['label' => 'Kapasitas I/O Points (AI/AO/DI/DO)', 'placeholder' => 'Contoh: 16 UI, 8 AO, 12 DI, 8 DO (44 Points)'],
                    'ip_node_address'     => ['label' => 'IP Address / Node ID / MAC', 'placeholder' => 'Contoh: 192.168.100.25 / Device ID 104'],
                    'sistem_terkontrol'   => ['label' => 'Equipment / Sistem Terkontrol', 'placeholder' => 'Contoh: Chiller Plant, AHU Lt. 1-10, Pompa & Sub-Meter'],
                    'software_power'      => ['label' => 'Software Platform & Power Supply', 'placeholder' => 'Contoh: Niagara N4 / EcoStruxure / Trafo 24V AC'],
                ],
            ],
            'utility-room' => [
                'key'         => 'utility-room',
                'label'       => 'Utility Room',
                'prefix'      => 'UTR',
                'color'       => '#14b8a6',
                'short_desc'  => 'Inventaris Fasilitas & Kelengkapan Ruang Genset, Trafo, Pompa, STP, Panel, & GWT.',
                'examples'    => 'Ruang Genset, Ruang Pompa, Ruang Panel, STP, GWT',
                'spec_fields' => [
                    'fungsi_ruangan'     => ['label' => 'Fungsi Utama Ruang Utilitas', 'placeholder' => 'Contoh: Ruang Pompa Utama / Ruang Genset'],
                    'dimensi_luas'       => ['label' => 'Luas & Tinggi Ruangan', 'placeholder' => 'Contoh: 8m x 6m (48 m²), Tinggi 3.8m'],
                    'proteksi_kebakaran' => ['label' => 'Proteksi Kebakaran Ruangan', 'placeholder' => 'Contoh: 2x APAR CO2 6Kg + Thermatic FM200'],
                    'panel_terkait'      => ['label' => 'Panel Kontrol / Sub-Meter Terkait', 'placeholder' => 'Contoh: Panel PP-Pompa & Panel Exhaust'],
                    'kondisi_lingkungan' => ['label' => 'Standar Suhu, Ventilasi & Akses', 'placeholder' => 'Contoh: Suhu 24°C, AC Split 2PK, Pintu Fireproof'],
                ],
            ],
            'others' => [
                'key'         => 'others',
                'label'       => 'Others',
                'prefix'      => 'OTH',
                'color'       => '#94a3b8',
                'short_desc'  => 'Peralatan Umum, Alat Ukur Kalibrasi, APAR, Gate Barrier, Pintu Otomatis & Lainnya.',
                'examples'    => 'Thermal Camera, Power Analyzer, Gate Barrier, APAR',
                'spec_fields' => [
                    'klasifikasi_khusus' => ['label' => 'Jenis / Klasifikasi Kustom', 'placeholder' => 'Contoh: Alat Ukur Kalibrasi / Parkir / Sipil'],
                    'dimensi_fisik'      => ['label' => 'Dimensi & Berat Fisik', 'placeholder' => 'Contoh: 120 x 80 x 50 cm / 45 Kg'],
                    'material_utama'     => ['label' => 'Material / Bahan Utama', 'placeholder' => 'Contoh: Stainless Steel 304 / Mild Steel Powder Coat'],
                    'kelengkapan_unit'   => ['label' => 'Kelengkapan / Aksesoris Unit', 'placeholder' => 'Contoh: Remote, Kunci Manual, Charger, Tas'],
                    'standar_sop'        => ['label' => 'Referensi Manual / Kalibrasi', 'placeholder' => 'Contoh: Sertifikat Kalibrasi KAN / SOP-ENG-09'],
                ],
            ],
        ];
    }

    /**
     * Katalog Template & Klasifikasi Jenis Equipment untuk auto-routing ke sub-grup yang tepat.
     */
    public static function classificationTemplates(): array
    {
        return [
            // ── HVAC ──
            'hvac_chiller' => [
                'key'                   => 'hvac_chiller',
                'label'                 => 'Chiller Unit (Water / Air Cooled)',
                'kategori'              => 'hvac',
                'sub_sistem'            => 'Chiller Plant System',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Chiller Centrifugal / Screw Unit #1',
                'kapasitas_placeholder' => 'Contoh: 300 TR / 1.055 kWth',
                'daya_placeholder'      => 'Contoh: 185 kW / 380V',
                'sparepart_hint'        => 'Oli Kompresor, Oil Filter, Refrigerant R-134a, Flow Switch, Sensor NTC/Pressure',
                'keywords'              => ['chiller', 'water cooled', 'air cooled chiller', 'centrifugal chiller'],
            ],
            'hvac_cooling_tower' => [
                'key'                   => 'hvac_cooling_tower',
                'label'                 => 'Cooling Tower',
                'kategori'              => 'hvac',
                'sub_sistem'            => 'Cooling Tower System',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Cooling Tower Cell #1 Rooftop',
                'kapasitas_placeholder' => 'Contoh: 350 TR / 1050 GPM',
                'daya_placeholder'      => 'Contoh: 15 kW / 3 Phase',
                'sparepart_hint'        => 'PVC Fill/Infill, Spray Nozzle, Float Valve Make-Up, Fan Belt & Bearing',
                'keywords'              => ['cooling tower', 'menara pendingin'],
            ],
            'hvac_ahu' => [
                'key'                   => 'hvac_ahu',
                'label'                 => 'AHU (Air Handling Unit)',
                'kategori'              => 'hvac',
                'sub_sistem'            => 'AHU / Air Distribution',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: AHU-01 Lantai Lobby / Floor 5',
                'kapasitas_placeholder' => 'Contoh: 12.000 CFM / 45 TR',
                'daya_placeholder'      => 'Contoh: 11 kW / 15 HP',
                'sparepart_hint'        => 'Pre-Filter G4, Bag Filter F7, V-Belt SPA/B-Section, Pillow Block Bearing, 2-Way Valve',
                'keywords'              => ['ahu', 'air handling unit'],
            ],
            'hvac_fcu' => [
                'key'                   => 'hvac_fcu',
                'label'                 => 'FCU (Fan Coil Unit)',
                'kategori'              => 'hvac',
                'sub_sistem'            => 'FCU / Zone Cooling',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: FCU-02 Koridor Lantai 3',
                'kapasitas_placeholder' => 'Contoh: 800 CFM / 24.000 BTU/h',
                'daya_placeholder'      => 'Contoh: 180 Watt / 220V',
                'sparepart_hint'        => 'Washable Filter, Thermostat Digital, 2-Way Motorized Valve, Drain Pan Pump',
                'keywords'              => ['fcu', 'fan coil unit'],
            ],
            'hvac_ac_split_vrf' => [
                'key'                   => 'hvac_ac_split_vrf',
                'label'                 => 'AC Split / Cassette / Standing / VRV-VRF',
                'kategori'              => 'hvac',
                'sub_sistem'            => 'VRV / VRF / DX AC System',
                'jadwal_pm'             => 'Triwulan',
                'nama_placeholder'      => 'Contoh: AC Cassette Ruang Server / Outdoor VRV-01',
                'kapasitas_placeholder' => 'Contoh: 2 PK / 18.000 BTU/h atau 16 HP VRV',
                'daya_placeholder'      => 'Contoh: 1.8 kW / 220V',
                'sparepart_hint'        => 'Kapasitor Kompresor, PCB Inverter, Thermistor, Freon R-32 / R-410A, Drain Pump',
                'keywords'              => ['vrv', 'vrf', 'ac split', 'split ac', 'ac cassette', 'ac standing', 'precision ac', 'pac', 'ac ruang'],
            ],
            'hvac_pump' => [
                'key'                   => 'hvac_pump',
                'label'                 => 'Pompa Chilled / Condenser Water (CHWP / CWP)',
                'kategori'              => 'hvac',
                'sub_sistem'            => 'HVAC Circulating Pump',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: CHWP-01 / CWP-02 Ruang Chiller',
                'kapasitas_placeholder' => 'Contoh: 550 GPM @ Head 32m',
                'daya_placeholder'      => 'Contoh: 22 kW / 380V',
                'sparepart_hint'        => 'Mechanical Seal, Coupling Rubber Spider, Bearing Motor, Strainer Y-Type',
                'keywords'              => ['chwp', 'cwp', 'pompa chiller', 'pompa chilled water', 'pompa condenser'],
            ],

            // ── FIRE ALARM ──
            'fa_mcfa' => [
                'key'                   => 'fa_mcfa',
                'label'                 => 'MCFA (Main Control Fire Alarm)',
                'kategori'              => 'fire-alarm',
                'sub_sistem'            => 'Fire Alarm Control Panel',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Panel MCFA Utama FCC Lobby',
                'kapasitas_placeholder' => 'Contoh: 4 Loop Addressable (1000 Address)',
                'daya_placeholder'      => 'Contoh: 220V AC / Output 24V DC',
                'sparepart_hint'        => 'Battery SLA 12V 24Ah (2 pcs), Loop Card Module, LCD Display, Fuse 5A',
                'keywords'              => ['mcfa', 'main control fire alarm', 'panel fire alarm', 'fire alarm panel', 'facp'],
            ],
            'fa_annunciator' => [
                'key'                   => 'fa_annunciator',
                'label'                 => 'Annunciator Panel Fire Alarm',
                'kategori'              => 'fire-alarm',
                'sub_sistem'            => 'Fire Alarm Annunciator',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Annunciator Fire Alarm Pos Security',
                'kapasitas_placeholder' => 'Contoh: Remote LCD / 32 Zone Mimic',
                'daya_placeholder'      => 'Contoh: 24V DC Loop Powered',
                'sparepart_hint'        => 'Communication Board RS-485, Key Switch, Buzzer / LED Indicator',
                'keywords'              => ['annunciator', 'mimic panel fire'],
            ],
            'fa_detector' => [
                'key'                   => 'fa_detector',
                'label'                 => 'Smoke / Heat / Beam / Gas Detector',
                'kategori'              => 'fire-alarm',
                'sub_sistem'            => 'Fire Detection Device',
                'jadwal_pm'             => 'Semesteran',
                'nama_placeholder'      => 'Contoh: Grup Smoke Detector Loop 1 Lantai 1-5',
                'kapasitas_placeholder' => 'Contoh: Photoelectric Addressable / 48 Titik',
                'daya_placeholder'      => 'Contoh: 24V DC Loop',
                'sparepart_hint'        => 'Spare Smoke Detector Head, Heat ROR Detector, Base Mounting, EOL Resistor',
                'keywords'              => ['smoke detector', 'heat detector', 'beam detector', 'gas detector', 'detektor asap', 'fire alarm'],
            ],
            'fa_mcp_bell' => [
                'key'                   => 'fa_mcp_bell',
                'label'                 => 'Manual Call Point (MCP) / Alarm Bell / Horn Strobe',
                'kategori'              => 'fire-alarm',
                'sub_sistem'            => 'Notification & Initiating Device',
                'jadwal_pm'             => 'Semesteran',
                'nama_placeholder'      => 'Contoh: Alarm Bell & Break Glass Hydrant Box Lt. 3',
                'kapasitas_placeholder' => 'Contoh: 24V DC / 95 dB @ 1m',
                'daya_placeholder'      => 'Contoh: 24V DC NAC Circuit',
                'sparepart_hint'        => 'Break Glass Cadangan, Test Key MCP, Relay Control Module, Horn Strobe 24V',
                'keywords'              => ['manual call point', 'break glass', 'alarm bell', 'horn strobe', 'mcp fire'],
            ],
            'fa_suppression' => [
                'key'                   => 'fa_suppression',
                'label'                 => 'Gas Suppression / FM-200 / Novec System',
                'kategori'              => 'fire-alarm',
                'sub_sistem'            => 'Clean Agent Fire Suppression',
                'jadwal_pm'             => 'Triwulan',
                'nama_placeholder'      => 'Contoh: Sistem FM-200 Ruang Server / Trafo',
                'kapasitas_placeholder' => 'Contoh: Tabung 80 Liter / 25 Bar',
                'daya_placeholder'      => 'Contoh: Solenoid 24V DC + Releasing Panel',
                'sparepart_hint'        => 'Pressure Gauge, Solenoid Actuator, Battery Releasing Panel 12V 7Ah, Abort Switch',
                'keywords'              => ['fm200', 'fm-200', 'novec', 'gas suppression', 'fire suppression'],
            ],

            // ── BAS ──
            'bas_server' => [
                'key'                   => 'bas_server',
                'label'                 => 'BAS Central Workstation / Server BMS',
                'kategori'              => 'bas',
                'sub_sistem'            => 'BAS Workstation & SCADA',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: PC Server BAS / BMS Ruang Kontrol Engineering',
                'kapasitas_placeholder' => 'Contoh: 2500 Monitoring Points / Lisensi SCADA',
                'daya_placeholder'      => 'Contoh: 450 W / Backup UPS 2kVA',
                'sparepart_hint'        => 'SSD Backup Image, License Dongle, Battery UPS, Managed Switch Gigabit',
                'keywords'              => ['bas server', 'workstation bas', 'bms server', 'scada bas'],
            ],
            'bas_ddc' => [
                'key'                   => 'bas_ddc',
                'label'                 => 'DDC Controller Panel (Direct Digital Control)',
                'kategori'              => 'bas',
                'sub_sistem'            => 'DDC Panel / Field Controller',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Panel DDC-01 Ruang Chiller / AHU Lt. 5',
                'kapasitas_placeholder' => 'Contoh: 32 UI / 16 DO / 8 AO',
                'daya_placeholder'      => 'Contoh: Trafo Control 24V AC / 100VA',
                'sparepart_hint'        => 'Power Supply 24V AC/DC, Relay 24V, I/O Expansion Module, Battery CMOS Controller',
                'keywords'              => ['ddc', 'ddc controller', 'direct digital control', 'panel bas', 'panel bms'],
            ],
            'bas_gateway' => [
                'key'                   => 'bas_gateway',
                'label'                 => 'Gateway Protokol BAS (BACnet / Modbus / LonWorks)',
                'kategori'              => 'bas',
                'sub_sistem'            => 'BAS Communication Gateway',
                'jadwal_pm'             => 'Triwulan',
                'nama_placeholder'      => 'Contoh: Gateway Modbus-BACnet Power Meter & Chiller',
                'kapasitas_placeholder' => 'Contoh: 1200 BACnet Objects / 2 Port RS-485',
                'daya_placeholder'      => 'Contoh: 24V DC / PoE',
                'sparepart_hint'        => 'Konverter RS-485 to Ethernet, Terminating Resistor 120 Ohm, Patch Cord STP',
                'keywords'              => ['bacnet', 'modbus', 'gateway bas', 'gateway bms', 'lonworks'],
            ],
            'bas_sensor_actuator' => [
                'key'                   => 'bas_sensor_actuator',
                'label'                 => 'Field Sensor & Motorized Valve / Actuator BAS',
                'kategori'              => 'bas',
                'sub_sistem'            => 'BAS Field Instrument',
                'jadwal_pm'             => 'Triwulan',
                'nama_placeholder'      => 'Contoh: Sensor Temp/RH Ducting & Motorized Valve AHU-1',
                'kapasitas_placeholder' => 'Contoh: Sinyal 0-10V / 4-20mA',
                'daya_placeholder'      => 'Contoh: 24V AC/DC',
                'sparepart_hint'        => 'Duct Temp Sensor PT1000/NTC10K, Differential Pressure Switch, Damper/Valve Actuator 24V',
                'keywords'              => ['sensor bas', 'actuator bas', 'motorized valve bas', 'bms sensor', 'bas'],
            ],

            // ── MEKANIKAL ──
            'mek_genset' => [
                'key'                   => 'mek_genset',
                'label'                 => 'Diesel Genset / Generator Set',
                'kategori'              => 'mekanikal',
                'sub_sistem'            => 'Emergency Power Generator',
                'jadwal_pm'             => 'Mingguan',
                'nama_placeholder'      => 'Contoh: Genset Perkins / Cummins 1000 kVA',
                'kapasitas_placeholder' => 'Contoh: 1000 kVA / 800 kW Prime',
                'daya_placeholder'      => 'Contoh: 380/220V / 3 Phase / 50Hz',
                'sparepart_hint'        => 'Oil Filter, Fuel Filter, Air Filter, Coolant, Oli 15W-40, Accu Starter 24V',
                'keywords'              => ['genset', 'generator set', 'diesel generator'],
            ],
            'mek_kompresor' => [
                'key'                   => 'mek_kompresor',
                'label'                 => 'Air Compressor / Tangki Udara Tekan',
                'kategori'              => 'mekanikal',
                'sub_sistem'            => 'Compressed Air System',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Screw Air Compressor Workshop / Ruang Pompa',
                'kapasitas_placeholder' => 'Contoh: 10 Bar / Tank 500 Liter',
                'daya_placeholder'      => 'Contoh: 7.5 kW / 380V',
                'sparepart_hint'        => 'Oli Kompresor, Air/Oil Separator Filter, Safety Valve, Pressure Switch',
                'keywords'              => ['kompresor', 'compressor', 'tangki udara'],
            ],
            'mek_boiler' => [
                'key'                   => 'mek_boiler',
                'label'                 => 'Boiler / Heat Exchanger / Calorifier',
                'kategori'              => 'mekanikal',
                'sub_sistem'            => 'Thermal / Hot Water Mechanical',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Plate Heat Exchanger / Hot Water Calorifier',
                'kapasitas_placeholder' => 'Contoh: 2000 Liter / 150 kW',
                'daya_placeholder'      => 'Contoh: 30 kW / 380V',
                'sparepart_hint'        => 'Plate Gasket, Safety Relief Valve, Thermostat Controller, Anode Rod',
                'keywords'              => ['boiler', 'heat exchanger', 'calorifier', 'water heater'],
            ],

            // ── ELECTRICAL ──
            'elc_mvsb' => [
                'key'                   => 'elc_mvsb',
                'label'                 => 'Panel MVSB / Cubicle 20kV',
                'kategori'              => 'electrical',
                'sub_sistem'            => 'Medium Voltage 20kV',
                'jadwal_pm'             => 'Tahunan',
                'nama_placeholder'      => 'Contoh: Cubicle MVSB Incoming PLN / Outgoing Trafo A',
                'kapasitas_placeholder' => 'Contoh: 20 kV / 630 A',
                'daya_placeholder'      => 'Contoh: 20.000 Volt / 50 Hz',
                'sparepart_hint'        => 'Heater Cubicle, Relay Proteksi, Fuse TM, Indikator Lampu Tegangan Menengah',
                'keywords'              => ['mvsb', 'cubicle', 'kubikel', 'panel 20kv'],
            ],
            'elc_trafo' => [
                'key'                   => 'elc_trafo',
                'label'                 => 'Transformator (Trafo Distribusi)',
                'kategori'              => 'electrical',
                'sub_sistem'            => 'Step-Down Transformer',
                'jadwal_pm'             => 'Tahunan',
                'nama_placeholder'      => 'Contoh: Trafo A Dry Type 1600 kVA',
                'kapasitas_placeholder' => 'Contoh: 1600 kVA (20kV / 400V)',
                'daya_placeholder'      => 'Contoh: 20kV -> 380/220V',
                'sparepart_hint'        => 'TCU (Temperature Control Unit), Cooling Fan Trafo, Silica Gel, Oil (Oil Type)',
                'keywords'              => ['trafo', 'transformator', 'transformer'],
            ],
            'elc_lvmdp' => [
                'key'                   => 'elc_lvmdp',
                'label'                 => 'Panel LVMDP / Main Distribution Panel',
                'kategori'              => 'electrical',
                'sub_sistem'            => 'Low Voltage Main Panel',
                'jadwal_pm'             => 'Semesteran',
                'nama_placeholder'      => 'Contoh: Panel LVMDP-A Utama Gedung',
                'kapasitas_placeholder' => 'Contoh: 2500 A / Busbar Copper',
                'daya_placeholder'      => 'Contoh: 380V / 3 Phase / 50Hz',
                'sparepart_hint'        => 'Power Meter Digital, CT Metering, Surge Arrester, Pilot Lamp R-S-T, Fuse Kontrol',
                'keywords'              => ['lvmdp', 'mdp', 'main distribution panel', 'panel utama listrik'],
            ],
            'elc_sdp' => [
                'key'                   => 'elc_sdp',
                'label'                 => 'Panel SDP / Sub-Panel Lantai / Capacitor Bank / ATS',
                'kategori'              => 'electrical',
                'sub_sistem'            => 'Sub Distribution & Power Correction',
                'jadwal_pm'             => 'Semesteran',
                'nama_placeholder'      => 'Contoh: Panel SDP-Lt.5 / Panel Capacitor Bank 400 kVAR',
                'kapasitas_placeholder' => 'Contoh: 250 A atau 400 kVAR',
                'daya_placeholder'      => 'Contoh: 380V / 3 Phase',
                'sparepart_hint'        => 'MCCB, MCB, Kapasitor Bank 25/50 kVAR, Kontaktor Kapasitor, Power Factor Regulator',
                'keywords'              => ['sdp', 'sub distribution', 'capacitor bank', 'kapasitor', 'panel ats', 'panel amf', 'panel listrik', 'pp-lp'],
            ],
            'elc_ups' => [
                'key'                   => 'elc_ups',
                'label'                 => 'UPS Utama / Rectifier / Battery Bank',
                'kategori'              => 'electrical',
                'sub_sistem'            => 'Uninterruptible Power Supply',
                'jadwal_pm'             => 'Triwulan',
                'nama_placeholder'      => 'Contoh: UPS 40 kVA Ruang Server / Emergency Lighting',
                'kapasitas_placeholder' => 'Contoh: 40 kVA / 36 kW',
                'daya_placeholder'      => 'Contoh: Input/Output 380V / 3 Phase',
                'sparepart_hint'        => 'Battery VRLA 12V 100Ah, Cooling Fan DC, DC Capacitor Bus',
                'keywords'              => ['ups', 'rectifier', 'battery bank'],
            ],

            // ── ELECTRONIC ──
            'eln_cctv' => [
                'key'                   => 'eln_cctv',
                'label'                 => 'CCTV / NVR / DVR System',
                'kategori'              => 'electronic',
                'sub_sistem'            => 'Video Surveillance (CCTV)',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: NVR-01 CCTV Area Parkir & Lobby (64 Ch)',
                'kapasitas_placeholder' => 'Contoh: 64 Channel / Storage 32 TB',
                'daya_placeholder'      => 'Contoh: 220V AC / PoE Switch',
                'sparepart_hint'        => 'HDD Surveillance Enterprise, PoE Switch, RJ45 Connector, Power Supply 12V',
                'keywords'              => ['cctv', 'nvr', 'dvr', 'ip camera'],
            ],
            'eln_access_pa' => [
                'key'                   => 'eln_access_pa',
                'label'                 => 'Access Control / Turnstile / Sound System / PABX',
                'kategori'              => 'electronic',
                'sub_sistem'            => 'Security & Audio Communication',
                'jadwal_pm'             => 'Triwulan',
                'nama_placeholder'      => 'Contoh: Main Rack Public Address (PA) / Flap Barrier Lobby',
                'kapasitas_placeholder' => 'Contoh: 16 Zone Amplifier / 4 Lane Turnstile',
                'daya_placeholder'      => 'Contoh: 220V AC / Backup 24V DC',
                'sparepart_hint'        => 'Magnetic Lock, Card Reader, Power Amplifier, Microphone Paging, Solenoid Gate',
                'keywords'              => ['access control', 'turnstile', 'flap barrier', 'sound system', 'public address', 'pabx', 'intercom', 'matv'],
            ],

            // ── PLUMBING ──
            'plb_booster_transfer' => [
                'key'                   => 'plb_booster_transfer',
                'label'                 => 'Booster Pump / Transfer Pump (Air Bersih)',
                'kategori'              => 'plumbing',
                'sub_sistem'            => 'Clean Water Pumping System',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Pompa Booster Paket Grundfos #1-#3 Rooftop',
                'kapasitas_placeholder' => 'Contoh: 3 x 12 m³/jam @ Head 45m',
                'daya_placeholder'      => 'Contoh: 3 x 4.0 kW / 380V VFD',
                'sparepart_hint'        => 'Mechanical Seal Kit, Pressure Transmitter, Membrane Pressure Tank, Check Valve, VFD Inverter',
                'keywords'              => ['booster pump', 'pompa booster', 'transfer pump', 'pompa transfer', 'pompa air bersih'],
            ],
            'plb_hydrant_fire_pump' => [
                'key'                   => 'plb_hydrant_fire_pump',
                'label'                 => 'Hydrant / Jockey / Electric & Diesel Fire Pump',
                'kategori'              => 'plumbing',
                'sub_sistem'            => 'Fire Fighting Water Pump',
                'jadwal_pm'             => 'Mingguan',
                'nama_placeholder'      => 'Contoh: Electric Hydrant Pump / Diesel Fire Pump 1000 GPM',
                'kapasitas_placeholder' => 'Contoh: 1000 GPM @ 10 Bar / Jockey 25 GPM',
                'daya_placeholder'      => 'Contoh: 110 kW Electric / Diesel Engine',
                'sparepart_hint'        => 'Gland Packing / Mechanical Seal, Pressure Switch, Safety Relief Valve, Accu Fire Pump',
                'keywords'              => ['hydrant pump', 'jockey pump', 'sprinkler pump', 'fire pump', 'pompa hydrant'],
            ],
            'plb_sump_stp' => [
                'key'                   => 'plb_sump_stp',
                'label'                 => 'Sumpit / Sewage Pump / STP Equipment',
                'kategori'              => 'plumbing',
                'sub_sistem'            => 'Drainage & Wastewater (STP)',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Pompa Sumpit Basement 2 / Roots Blower STP #1',
                'kapasitas_placeholder' => 'Contoh: 400 L/min @ 15m atau 80 m³/hari',
                'daya_placeholder'      => 'Contoh: 5.5 kW / 380V',
                'sparepart_hint'        => 'Float Level Switch, V-Belt Blower, Diffuser Membrane, Submersible Cable Joint, Mechanical Seal',
                'keywords'              => ['sumpit', 'sump pump', 'sewage', 'stp', 'wwtp', 'roots blower'],
            ],
            'plb_tank_filter' => [
                'key'                   => 'plb_tank_filter',
                'label'                 => 'GWT / Roof Tank / Sand-Carbon Filter / Grease Trap',
                'kategori'              => 'plumbing',
                'sub_sistem'            => 'Water Storage & Treatment',
                'jadwal_pm'             => 'Semesteran',
                'nama_placeholder'      => 'Contoh: Ground Water Tank (GWT) Kapasitas 300 m³',
                'kapasitas_placeholder' => 'Contoh: 300 m³ / Sand Filter 10 m³/jam',
                'daya_placeholder'      => 'Contoh: Backwash Manual / Auto Multiport',
                'sparepart_hint'        => 'Media Pasir Silika, Karbon Aktif, Radar Float Valve, Level Electrode WLC',
                'keywords'              => ['gwt', 'ground water tank', 'roof tank', 'water filter', 'sand filter', 'grease trap', 'pompa'],
            ],

            // ── ELEVATOR ──
            'elv_passenger' => [
                'key'                   => 'elv_passenger',
                'label'                 => 'Passenger / Service / Fire / Freight Elevator',
                'kategori'              => 'elevator',
                'sub_sistem'            => 'Vertical Transportation (Lift)',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Passenger Lift Unit P1 / Service Lift S1',
                'kapasitas_placeholder' => 'Contoh: 1150 Kg / 15 Orang · 1.75 m/s',
                'daya_placeholder'      => 'Contoh: 18 kW Gearless VVVF / 380V',
                'sparepart_hint'        => 'Door Roller, Door Sensor Curtain, Guide Shoe Liner, Battery ARD 12V, Rope Tension',
                'keywords'              => ['elevator', 'passenger lift', 'service lift', 'freight lift', 'fire lift', 'lift'],
            ],
            'elv_escalator' => [
                'key'                   => 'elv_escalator',
                'label'                 => 'Escalator / Travelator / Dumbwaiter',
                'kategori'              => 'elevator',
                'sub_sistem'            => 'Escalator & Dumbwaiter',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Escalator GF ke Lt. 1 (Unit ES-01)',
                'kapasitas_placeholder' => 'Contoh: 6000 Pax/Jam · 0.5 m/s',
                'daya_placeholder'      => 'Contoh: 7.5 kW / 380V',
                'sparepart_hint'        => 'Handrail Belt, Comb Plate Teeth, Step Roller, Safety Skirt Brush, Step Chain',
                'keywords'              => ['escalator', 'eskalator', 'travelator', 'dumbwaiter'],
            ],

            // ── GONDOLA ──
            'gnd_bmu' => [
                'key'                   => 'gnd_bmu',
                'label'                 => 'Gondola Roof Car / Monorail / Davit System (BMU)',
                'kategori'              => 'gondola',
                'sub_sistem'            => 'Building Maintenance Unit (BMU)',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Gondola Roof Car Sisi Utara (BMU-01)',
                'kapasitas_placeholder' => 'Contoh: SWL 500 Kg (2 Personil)',
                'daya_placeholder'      => 'Contoh: 4.5 kW / 380V 3 Phase',
                'sparepart_hint'        => 'Wire Rope Ø8.3mm, Overspeed Safety Lock, Limit Switch Hoist, Pendant Control, Hydraulic Oil',
                'keywords'              => ['gondola', 'bmu', 'roof car', 'davit', 'monorail gondola'],
            ],

            // ── FAN ──
            'fan_exhaust_supply' => [
                'key'                   => 'fan_exhaust_supply',
                'label'                 => 'Exhaust Fan / Fresh Air / Supply Air Fan',
                'kategori'              => 'fan',
                'sub_sistem'            => 'Ventilation & Air Supply',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Exhaust Fan Toilet Lobby / Fresh Air Fan FAF-01',
                'kapasitas_placeholder' => 'Contoh: 8.500 CFM / 250 Pa',
                'daya_placeholder'      => 'Contoh: 3.0 kW / 380V',
                'sparepart_hint'        => 'V-Belt SPA/SPZ, Bearing Motor, Pillow Block Bearing, Flexible Canvas Duct',
                'keywords'              => ['exhaust fan', 'fresh air fan', 'supply fan', 'inline fan', 'fan toilet', 'fan kitchen'],
            ],
            'fan_pressurized_jet' => [
                'key'                   => 'fan_pressurized_jet',
                'label'                 => 'Pressurized Fan / Jet Fan / Smoke Extract Fan',
                'kategori'              => 'fan',
                'sub_sistem'            => 'Life Safety & Carpark Ventilation',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Pressurized Fan Tangga Darurat PF-1 / Jet Fan B1',
                'kapasitas_placeholder' => 'Contoh: 24.000 CFM @ 450 Pa',
                'daya_placeholder'      => 'Contoh: 15 kW (Fire Rated 250°C/2 Jam)',
                'sparepart_hint'        => 'Differential Pressure Sensor, Motorized Fire Damper, V-Belt High Temp, Bearing Motor',
                'keywords'              => ['pressurized fan', 'jet fan', 'smoke fan', 'smoke extract', 'fan tangga darurat'],
            ],

            // ── UTILITY ROOM ──
            'utr_ruang_utilitas' => [
                'key'                   => 'utr_ruang_utilitas',
                'label'                 => 'Inventaris Ruang Utilitas (Genset/Trafo/Panel/Pompa/STP)',
                'kategori'              => 'utility-room',
                'sub_sistem'            => 'Building Utility Room Facility',
                'jadwal_pm'             => 'Bulanan',
                'nama_placeholder'      => 'Contoh: Ruang Panel LVMDP & Trafo Basement 1',
                'kapasitas_placeholder' => 'Contoh: Luas 45 m² · Pintu Fireproof',
                'daya_placeholder'      => 'Contoh: Penerangan Emergency + Exhaust + APAR',
                'sparepart_hint'        => 'Lampu Emergency, Door Closer, Gembok/Access Card, APAR CO2, Thermometer Hygrometer',
                'keywords'              => ['utility room', 'uttility room', 'ruang utilitas', 'ruang genset', 'ruang pompa', 'ruang trafo', 'ruang panel', 'ruang chiller', 'ruang stp'],
            ],

            // ── OTHERS ──
            'oth_general' => [
                'key'                   => 'oth_general',
                'label'                 => 'APAR / Alat Ukur / Gate Barrier / Peralatan Umum',
                'kategori'              => 'others',
                'sub_sistem'            => 'General & Support Equipment',
                'jadwal_pm'             => 'Semesteran',
                'nama_placeholder'      => 'Contoh: Gate Barrier Masuk Parkir / Fluke Thermal Camera',
                'kapasitas_placeholder' => 'Contoh: Boom 4m / 1.5s atau APAR Powder 6Kg',
                'daya_placeholder'      => 'Contoh: 220V AC / Battery Rechargeable',
                'sparepart_hint'        => 'Loop Detector, Spring Arm Barrier, Kalibrasi Alat, Isi Ulang Media APAR',
                'keywords'              => ['apar', 'gate barrier', 'palang parkir', 'alat ukur', 'thermal camera', 'multimeter', 'kalibrasi', 'lainnya', 'others'],
            ],
        ];
    }

    /**
     * Kelompokkan template klasifikasi berdasarkan sub-grup untuk tampilan dropdown terstruktur.
     */
    public static function groupedClassificationTemplates(): array
    {
        $categories = static::categories();
        $grouped = [];

        foreach ($categories as $catKey => $catMeta) {
            $items = [];
            foreach (static::classificationTemplates() as $tpl) {
                if ($tpl['kategori'] === $catKey) {
                    $items[$tpl['key']] = $tpl;
                }
            }
            if (count($items) > 0) {
                $grouped[$catKey] = [
                    'meta'  => $catMeta,
                    'items' => $items,
                ];
            }
        }

        return $grouped;
    }

    /**
     * Cari template berdasarkan key atau label.
     */
    public static function findTemplate(?string $raw): ?array
    {
        if (! $raw) {
            return null;
        }

        $trimmed = trim($raw);
        $templates = static::classificationTemplates();
        if (isset($templates[$trimmed])) {
            return $templates[$trimmed];
        }

        $lower = mb_strtolower($trimmed);
        foreach ($templates as $tpl) {
            if (mb_strtolower($tpl['label']) === $lower) {
                return $tpl;
            }
        }

        return null;
    }

    /**
     * Deteksi otomatis sub-grup & template dari teks nama equipment / sub-sistem berdasarkan keyword terpanjang.
     */
    public static function inferCategoryFromText(?string $nama, ?string $subSistem = null): ?array
    {
        $haystack = mb_strtolower(trim(($nama ?? '') . ' ' . ($subSistem ?? '')));
        if ($haystack === '') {
            return null;
        }

        $bestScore = 0;
        $bestTemplate = null;

        foreach (static::classificationTemplates() as $tpl) {
            foreach ($tpl['keywords'] ?? [] as $kw) {
                $kwLower = mb_strtolower($kw);
                if ($kwLower !== '' && str_contains($haystack, $kwLower)) {
                    $score = mb_strlen($kwLower);
                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestTemplate = $tpl;
                    }
                }
            }
        }

        return $bestTemplate;
    }

    /**
     * Resolusi input slug/nama sub-grup ke key kanonik yang valid (mendukung alias seperti uttility-room, bms, ac).
     */
    public static function resolveCategoryKey(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $normalized = Str::slug(trim($raw));

        $aliases = [
            'uttility-room'              => 'utility-room',
            'uttility'                   => 'utility-room',
            'utility'                    => 'utility-room',
            'utilityroom'                => 'utility-room',
            'mechanical'                 => 'mekanikal',
            'elektrikal'                 => 'electrical',
            'elektronik'                 => 'electronic',
            'lainnya'                    => 'others',
            'tata-udara'                 => 'hvac',
            'ac'                         => 'hvac',
            'firealarm'                  => 'fire-alarm',
            'fire'                       => 'fire-alarm',
            'mcfa'                       => 'fire-alarm',
            'bms'                        => 'bas',
            'building-automation'        => 'bas',
            'building-automation-system' => 'bas',
        ];

        $resolved = $aliases[$normalized] ?? $normalized;
        $categories = static::categories();

        return array_key_exists($resolved, $categories) ? $resolved : null;
    }

    /**
     * Dapatkan daftar kondisi fisik peralatan.
     */
    public static function kondisiOptions(): array
    {
        return [
            'Baik'            => 'Baik',
            'Perlu Perhatian' => 'Perlu Perhatian',
            'Rusak Ringan'    => 'Rusak Ringan',
            'Rusak Berat'     => 'Rusak Berat',
        ];
    }

    /**
     * Dapatkan daftar status operasional peralatan.
     */
    public static function statusOperasionalOptions(): array
    {
        return [
            'Beroperasi'      => 'Beroperasi (Aktif)',
            'Standby'         => 'Standby / Cadangan',
            'Dalam Perbaikan' => 'Dalam Perbaikan / Maintenance',
            'Non-Aktif'       => 'Non-Aktif / Rusak',
        ];
    }

    /**
     * Dapatkan daftar siklus jadwal Preventive Maintenance (PM).
     */
    public static function jadwalPmOptions(): array
    {
        return [
            'Harian'         => 'Harian (Daily Check)',
            'Mingguan'       => 'Mingguan (Weekly)',
            'Bulanan'        => 'Bulanan (Monthly)',
            'Triwulan'       => 'Per 3 Bulan (Quarterly)',
            'Semesteran'     => 'Per 6 Bulan (Semi-Annual)',
            'Tahunan'        => 'Tahunan (Annual / Overhaul)',
            'Sesuai Kondisi' => 'Condition-Based / Insidentil',
        ];
    }

    /**
     * Generate kode unik otomatis berikutnya berdasarkan kategori (contoh: EQ-HVC-001, EQ-FAL-001, EQ-BAS-001).
     */
    public static function generateNextCode(string $kategori): string
    {
        $categories = static::categories();
        $prefix = $categories[$kategori]['prefix'] ?? 'EQP';
        $patternPrefix = "EQ-{$prefix}-";

        $existingCodes = static::where('kode_equipment', 'like', $patternPrefix . '%')
            ->pluck('kode_equipment');

        $maxNumber = 0;
        foreach ($existingCodes as $code) {
            if (preg_match('/^' . preg_quote($patternPrefix, '/') . '(\d+)$/i', $code, $m)) {
                $num = (int) $m[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        do {
            $candidate = $patternPrefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = static::where('kode_equipment', $candidate)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getKategoriMetaAttribute(): array
    {
        $cats = static::categories();

        return $cats[$this->kategori] ?? $cats['others'];
    }

    public function getKategoriLabelAttribute(): string
    {
        return $this->kategori_meta['label'] ?? ucfirst((string) $this->kategori);
    }

    public function getKlasifikasiLabelAttribute(): ?string
    {
        if (! $this->klasifikasi_equipment) {
            return null;
        }

        $tpl = static::findTemplate($this->klasifikasi_equipment);

        return $tpl['label'] ?? $this->klasifikasi_equipment;
    }

    public function getFotoUnitUrlAttribute(): ?string
    {
        return $this->foto_unit ? asset('storage/' . $this->foto_unit) : null;
    }

    public function getFotoNameplateUrlAttribute(): ?string
    {
        return $this->foto_nameplate ? asset('storage/' . $this->foto_nameplate) : null;
    }

    /**
     * Status jatuh tempo Preventive Maintenance.
     */
    public function getPmDueStatusAttribute(): array
    {
        if (! $this->tanggal_pm_berikutnya) {
            return [
                'state' => 'none',
                'label' => 'Belum Dijadwalkan',
                'color' => 'muted',
            ];
        }

        $today = today();
        $due = $this->tanggal_pm_berikutnya->copy()->startOfDay();
        $diff = (int) $today->diffInDays($due, false);

        if ($diff < 0) {
            return [
                'state' => 'overdue',
                'label' => 'Terlambat ' . abs($diff) . ' Hari',
                'color' => 'danger',
            ];
        }

        if ($diff === 0) {
            return [
                'state' => 'today',
                'label' => 'Jadwal PM Hari Ini',
                'color' => 'warning',
            ];
        }

        if ($diff <= 14) {
            return [
                'state' => 'soon',
                'label' => $diff . ' Hari Lagi',
                'color' => 'warning',
            ];
        }

        return [
            'state' => 'ok',
            'label' => $due->translatedFormat('d M Y'),
            'color' => 'success',
        ];
    }

    /**
     * Ambil daftar spesifikasi teknis khusus kategori yang sudah terisi dengan label terbaca.
     */
    public function getFilledSpesifikasiTeknisAttribute(): array
    {
        $raw = is_array($this->spesifikasi_teknis) ? $this->spesifikasi_teknis : [];
        $schema = $this->kategori_meta['spec_fields'] ?? [];
        $items = [];

        foreach ($schema as $key => $meta) {
            $val = isset($raw[$key]) ? trim((string) $raw[$key]) : '';
            if ($val !== '') {
                $items[] = [
                    'key'   => $key,
                    'label' => $meta['label'],
                    'value' => $val,
                ];
            }
        }

        foreach ($raw as $key => $val) {
            if (! array_key_exists($key, $schema) && trim((string) $val) !== '') {
                $items[] = [
                    'key'   => $key,
                    'label' => Str::headline((string) $key),
                    'value' => trim((string) $val),
                ];
            }
        }

        return $items;
    }

    /**
     * Scope query filter pencarian multi-kolom, kategori, kondisi, dan status operasional.
     */
    public function scopeFilter($query, array $filters)
    {
        if (! empty($filters['kategori']) && $filters['kategori'] !== 'all') {
            $resolved = static::resolveCategoryKey((string) $filters['kategori']);
            if ($resolved) {
                $query->where('kategori', $resolved);
            }
        }

        if (! empty($filters['kondisi']) && $filters['kondisi'] !== 'all') {
            $query->where('kondisi', $filters['kondisi']);
        }

        if (! empty($filters['status_operasional']) && $filters['status_operasional'] !== 'all') {
            $query->where('status_operasional', $filters['status_operasional']);
        }

        if (! empty($filters['lokasi'])) {
            $lok = trim((string) $filters['lokasi']);
            $query->where(function ($q) use ($lok) {
                $q->where('lokasi', 'like', "%{$lok}%")
                    ->orWhere('lantai', 'like', "%{$lok}%")
                    ->orWhere('ruangan', 'like', "%{$lok}%");
            });
        }

        if (! empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('kode_equipment', 'like', "%{$s}%")
                    ->orWhere('nama_equipment', 'like', "%{$s}%")
                    ->orWhere('klasifikasi_equipment', 'like', "%{$s}%")
                    ->orWhere('sub_sistem', 'like', "%{$s}%")
                    ->orWhere('merk', 'like', "%{$s}%")
                    ->orWhere('model_tipe', 'like', "%{$s}%")
                    ->orWhere('nomor_seri', 'like', "%{$s}%")
                    ->orWhere('lokasi', 'like', "%{$s}%")
                    ->orWhere('lantai', 'like', "%{$s}%")
                    ->orWhere('ruangan', 'like', "%{$s}%")
                    ->orWhere('vendor_supplier', 'like', "%{$s}%");
            });
        }

        return $query;
    }
}
