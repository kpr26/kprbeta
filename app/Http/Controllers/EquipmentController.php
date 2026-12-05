<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EquipmentController extends Controller
{
    /**
     * Pastikan hanya role SPV ke atas dan Teknisi yang dapat melihat Master Equipment Data.
     */
    protected function authorizeView(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->canViewEquipment(),
            403,
            'Akses Ditolak: Menu Master Equipment Data hanya dapat diakses oleh role SPV ke atas dan Teknisi.'
        );
    }

    /**
     * Pastikan hanya role SPV ke atas dan Teknisi yang dapat menginput data equipment baru.
     */
    protected function authorizeInput(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->canInputEquipment(),
            403,
            'Akses Ditolak: Anda tidak memiliki izin untuk menginput Master Equipment Data.'
        );
    }

    /**
     * Pastikan hanya role SPV ke atas (Eng Spv, GM, Super Admin) yang dapat mengedit atau menghapus.
     */
    protected function authorizeManage(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && $user->canManageEquipment(),
            403,
            'Akses Ditolak: Hanya role SPV ke atas (Supervisor, GM, Admin) yang dapat mengedit atau menghapus data equipment.'
        );
    }

    /**
     * Tampilkan halaman utama Master Equipment Data (Semua Sub-Grup).
     */
    public function index(Request $request)
    {
        $this->authorizeView();

        return $this->renderListing($request, null);
    }

    /**
     * Tampilkan Master Equipment Data difilter berdasarkan sub-grup kategori tertentu.
     */
    public function category(Request $request, string $kategori)
    {
        $this->authorizeView();

        $resolved = Equipment::resolveCategoryKey($kategori);
        if (! $resolved) {
            abort(404, 'Sub-grup equipment tidak ditemukan.');
        }

        return $this->renderListing($request, $resolved);
    }

    /**
     * Shared helper listing untuk index semua kategori maupun halaman sub-grup tertentu.
     */
    protected function renderListing(Request $request, ?string $forcedCategory = null)
    {
        $user = Auth::user();
        $categories = Equipment::categories();

        $selectedCategory = $forcedCategory;
        if (! $selectedCategory && $request->filled('kategori') && $request->input('kategori') !== 'all') {
            $selectedCategory = Equipment::resolveCategoryKey($request->input('kategori'));
        }

        $filters = [
            'kategori'           => $selectedCategory ?? 'all',
            'search'             => $request->query('search'),
            'kondisi'            => $request->query('kondisi', 'all'),
            'status_operasional' => $request->query('status_operasional', 'all'),
            'lokasi'             => $request->query('lokasi'),
        ];

        $query = Equipment::with(['user', 'updater'])
            ->filter($filters)
            ->orderBy('kategori')
            ->orderBy('kode_equipment')
            ->orderByDesc('id');

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 10;
        }

        $equipments = $query->paginate($perPage)->withQueryString();

        // Hitung statistik KPI untuk scope aktif (semua atau sub-grup aktif)
        $statsQuery = Equipment::query();
        if ($selectedCategory) {
            $statsQuery->where('kategori', $selectedCategory);
        }

        $dueThreshold = today()->addDays(14)->toDateString();

        $summary = [
            'total_records' => (clone $statsQuery)->count(),
            'total_units'   => (int) ((clone $statsQuery)->sum('jumlah_unit') ?: 0),
            'kondisi_baik'  => (clone $statsQuery)->where('kondisi', 'Baik')->count(),
            'perhatian'     => (clone $statsQuery)->whereIn('kondisi', ['Perlu Perhatian', 'Rusak Ringan', 'Rusak Berat'])->count(),
            'beroperasi'    => (clone $statsQuery)->where('status_operasional', 'Beroperasi')->count(),
            'pm_due'        => (clone $statsQuery)->whereNotNull('tanggal_pm_berikutnya')->whereDate('tanggal_pm_berikutnya', '<=', $dueThreshold)->count(),
        ];

        // Ringkasan per sub-grup untuk kartu navigasi & badge jumlah
        $rawCategoryStats = Equipment::selectRaw('kategori, COUNT(*) as total_items, SUM(jumlah_unit) as total_qty')
            ->groupBy('kategori')
            ->get()
            ->keyBy('kategori');

        $rawAttentionStats = Equipment::whereIn('kondisi', ['Perlu Perhatian', 'Rusak Ringan', 'Rusak Berat'])
            ->selectRaw('kategori, COUNT(*) as attn_count')
            ->groupBy('kategori')
            ->pluck('attn_count', 'kategori');

        $categoryStats = [];
        foreach ($categories as $key => $meta) {
            $row = $rawCategoryStats->get($key);
            $categoryStats[$key] = [
                'meta'       => $meta,
                'count'      => (int) ($row->total_items ?? 0),
                'total_qty'  => (int) ($row->total_qty ?? 0),
                'attention'  => (int) ($rawAttentionStats->get($key) ?? 0),
            ];
        }

        return view('equipment.index', [
            'equipments'         => $equipments,
            'categories'         => $categories,
            'categoryStats'      => $categoryStats,
            'forcedCategory'     => $forcedCategory,
            'selectedCategory'   => $selectedCategory,
            'activeCategoryMeta' => $selectedCategory ? ($categories[$selectedCategory] ?? null) : null,
            'filters'            => $filters,
            'summary'            => $summary,
            'kondisiOptions'     => Equipment::kondisiOptions(),
            'statusOptions'      => Equipment::statusOperasionalOptions(),
            'canManage'          => $user->canManageEquipment(),
            'canInput'           => $user->canInputEquipment(),
        ]);
    }

    /**
     * Form input data equipment baru (SPV ke atas & Teknisi).
     */
    public function create(Request $request)
    {
        $this->authorizeInput();

        $categories = Equipment::categories();
        $requestedCat = Equipment::resolveCategoryKey($request->query('kategori'));
        $defaultCategory = $requestedCat ?: 'mekanikal';

        $suggestedCodes = [];
        foreach (array_keys($categories) as $key) {
            $suggestedCodes[$key] = Equipment::generateNextCode($key);
        }

        $equipment = new Equipment([
            'kategori'           => $defaultCategory,
            'jumlah_unit'        => 1,
            'kondisi'            => 'Baik',
            'status_operasional' => 'Beroperasi',
        ]);

        return view('equipment.create', [
            'equipment'        => $equipment,
            'categories'       => $categories,
            'groupedTemplates' => Equipment::groupedClassificationTemplates(),
            'templates'        => Equipment::classificationTemplates(),
            'defaultCategory'  => $defaultCategory,
            'suggestedCodes'   => $suggestedCodes,
            'kondisiOptions'   => Equipment::kondisiOptions(),
            'statusOptions'    => Equipment::statusOperasionalOptions(),
            'jadwalPmOptions'  => Equipment::jadwalPmOptions(),
            'canManage'        => Auth::user()->canManageEquipment(),
        ]);
    }

    /**
     * Simpan data equipment baru ke database (SPV ke atas & Teknisi).
     */
    public function store(Request $request)
    {
        $this->authorizeInput();

        $validated = $this->validatePayload($request);
        $kategori = $validated['kategori'];
        $template = Equipment::findTemplate($validated['klasifikasi_equipment'] ?? null);

        $subSistem = $this->nullableTrim($validated['sub_sistem'] ?? null);
        if ($subSistem === null && $template) {
            $subSistem = $template['sub_sistem'] ?? null;
        }

        $jadwalPm = $this->nullableTrim($validated['jadwal_pm'] ?? null);
        if ($jadwalPm === null && $template) {
            $jadwalPm = $template['jadwal_pm'] ?? null;
        }

        $kode = trim((string) ($validated['kode_equipment'] ?? ''));
        if ($kode === '') {
            $kode = Equipment::generateNextCode($kategori);
        } else {
            $kode = Str::upper($kode);
        }

        $fotoUnitPath = $this->handlePhotoUpload($request, 'foto_unit', 'unit');
        $fotoNameplatePath = $this->handlePhotoUpload($request, 'foto_nameplate', 'nameplate');

        $equipment = Equipment::create([
            'user_id'               => Auth::id(),
            'updated_by'            => Auth::id(),
            'kategori'              => $kategori,
            'klasifikasi_equipment' => $template ? $template['key'] : $this->nullableTrim($validated['klasifikasi_equipment'] ?? null),
            'kode_equipment'        => $kode,
            'nama_equipment'        => trim($validated['nama_equipment']),
            'sub_sistem'            => $subSistem,
            'jumlah_unit'           => (int) ($validated['jumlah_unit'] ?? 1),
            'lokasi'                => trim($validated['lokasi']),
            'lantai'                => $this->nullableTrim($validated['lantai'] ?? null),
            'ruangan'               => $this->nullableTrim($validated['ruangan'] ?? null),
            'area_layanan'          => $this->nullableTrim($validated['area_layanan'] ?? null),
            'merk'                  => $this->nullableTrim($validated['merk'] ?? null),
            'model_tipe'            => $this->nullableTrim($validated['model_tipe'] ?? null),
            'nomor_seri'            => $this->nullableTrim($validated['nomor_seri'] ?? null),
            'kapasitas'             => $this->nullableTrim($validated['kapasitas'] ?? null),
            'daya_listrik'          => $this->nullableTrim($validated['daya_listrik'] ?? null),
            'tegangan_frekuensi'    => $this->nullableTrim($validated['tegangan_frekuensi'] ?? null),
            'tahun_pembuatan'       => $validated['tahun_pembuatan'] ?? null,
            'tanggal_instalasi'     => $validated['tanggal_instalasi'] ?? null,
            'masa_garansi_berakhir' => $validated['masa_garansi_berakhir'] ?? null,
            'estimasi_umur_tahun'   => $validated['estimasi_umur_tahun'] ?? null,
            'vendor_supplier'       => $this->nullableTrim($validated['vendor_supplier'] ?? null),
            'kontak_vendor'         => $this->nullableTrim($validated['kontak_vendor'] ?? null),
            'kondisi'               => $validated['kondisi'],
            'status_operasional'    => $validated['status_operasional'],
            'jadwal_pm'             => $jadwalPm,
            'tanggal_pm_terakhir'   => $validated['tanggal_pm_terakhir'] ?? null,
            'tanggal_pm_berikutnya' => $validated['tanggal_pm_berikutnya'] ?? null,
            'spesifikasi_teknis'    => $this->cleanSpecs($request->input('spesifikasi_teknis', [])),
            'sparepart_kritis'      => $this->nullableTrim($validated['sparepart_kritis'] ?? null),
            'deskripsi_fungsi'      => $this->nullableTrim($validated['deskripsi_fungsi'] ?? null),
            'catatan_teknis'        => $this->nullableTrim($validated['catatan_teknis'] ?? null),
            'foto_unit'             => $fotoUnitPath,
            'foto_nameplate'        => $fotoNameplatePath,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'redirect' => route('equipment.show', $equipment),
                'message'  => "Data equipment \"{$equipment->nama_equipment}\" ({$equipment->kode_equipment}) berhasil disimpan ke Master Equipment Data.",
            ]);
        }

        return redirect()->route('equipment.show', $equipment)
            ->with('success', "Data equipment \"{$equipment->nama_equipment}\" ({$equipment->kode_equipment}) berhasil disimpan ke Master Equipment Data.");
    }

    /**
     * Tampilkan Digital Equipment Record secara rinci (SPV ke atas & Teknisi).
     */
    public function show(Equipment $equipment)
    {
        $this->authorizeView();

        $equipment->load(['user', 'updater']);

        return view('equipment.show', [
            'equipment' => $equipment,
            'canManage' => Auth::user()->canManageEquipment(),
            'canInput'  => Auth::user()->canInputEquipment(),
        ]);
    }

    /**
     * Form edit data equipment (KHUSUS role SPV ke atas).
     */
    public function edit(Equipment $equipment)
    {
        $this->authorizeManage();

        $categories = Equipment::categories();
        $suggestedCodes = [];
        foreach (array_keys($categories) as $key) {
            $suggestedCodes[$key] = $equipment->kode_equipment;
        }

        return view('equipment.edit', [
            'equipment'        => $equipment,
            'categories'       => $categories,
            'groupedTemplates' => Equipment::groupedClassificationTemplates(),
            'templates'        => Equipment::classificationTemplates(),
            'defaultCategory'  => $equipment->kategori,
            'suggestedCodes'   => $suggestedCodes,
            'kondisiOptions'   => Equipment::kondisiOptions(),
            'statusOptions'    => Equipment::statusOperasionalOptions(),
            'jadwalPmOptions'  => Equipment::jadwalPmOptions(),
            'canManage'        => true,
        ]);
    }

    /**
     * Perbarui data equipment (KHUSUS role SPV ke atas).
     */
    public function update(Request $request, Equipment $equipment)
    {
        $this->authorizeManage();

        $validated = $this->validatePayload($request, $equipment->id);
        $kategori = $validated['kategori'];
        $template = Equipment::findTemplate($validated['klasifikasi_equipment'] ?? null);

        $kode = trim((string) ($validated['kode_equipment'] ?? ''));
        if ($kode === '') {
            $kode = $equipment->kode_equipment ?: Equipment::generateNextCode($kategori);
        } else {
            $kode = Str::upper($kode);
        }

        $updateData = [
            'updated_by'            => Auth::id(),
            'kategori'              => $kategori,
            'klasifikasi_equipment' => $template ? $template['key'] : $this->nullableTrim($validated['klasifikasi_equipment'] ?? null),
            'kode_equipment'        => $kode,
            'nama_equipment'        => trim($validated['nama_equipment']),
            'sub_sistem'            => $this->nullableTrim($validated['sub_sistem'] ?? null),
            'jumlah_unit'           => (int) ($validated['jumlah_unit'] ?? 1),
            'lokasi'                => trim($validated['lokasi']),
            'lantai'                => $this->nullableTrim($validated['lantai'] ?? null),
            'ruangan'               => $this->nullableTrim($validated['ruangan'] ?? null),
            'area_layanan'          => $this->nullableTrim($validated['area_layanan'] ?? null),
            'merk'                  => $this->nullableTrim($validated['merk'] ?? null),
            'model_tipe'            => $this->nullableTrim($validated['model_tipe'] ?? null),
            'nomor_seri'            => $this->nullableTrim($validated['nomor_seri'] ?? null),
            'kapasitas'             => $this->nullableTrim($validated['kapasitas'] ?? null),
            'daya_listrik'          => $this->nullableTrim($validated['daya_listrik'] ?? null),
            'tegangan_frekuensi'    => $this->nullableTrim($validated['tegangan_frekuensi'] ?? null),
            'tahun_pembuatan'       => $validated['tahun_pembuatan'] ?? null,
            'tanggal_instalasi'     => $validated['tanggal_instalasi'] ?? null,
            'masa_garansi_berakhir' => $validated['masa_garansi_berakhir'] ?? null,
            'estimasi_umur_tahun'   => $validated['estimasi_umur_tahun'] ?? null,
            'vendor_supplier'       => $this->nullableTrim($validated['vendor_supplier'] ?? null),
            'kontak_vendor'         => $this->nullableTrim($validated['kontak_vendor'] ?? null),
            'kondisi'               => $validated['kondisi'],
            'status_operasional'    => $validated['status_operasional'],
            'jadwal_pm'             => $this->nullableTrim($validated['jadwal_pm'] ?? null),
            'tanggal_pm_terakhir'   => $validated['tanggal_pm_terakhir'] ?? null,
            'tanggal_pm_berikutnya' => $validated['tanggal_pm_berikutnya'] ?? null,
            'spesifikasi_teknis'    => $this->cleanSpecs($request->input('spesifikasi_teknis', [])),
            'sparepart_kritis'      => $this->nullableTrim($validated['sparepart_kritis'] ?? null),
            'deskripsi_fungsi'      => $this->nullableTrim($validated['deskripsi_fungsi'] ?? null),
            'catatan_teknis'        => $this->nullableTrim($validated['catatan_teknis'] ?? null),
        ];

        // Handle Foto Unit (hapus atau ganti)
        if ($request->boolean('remove_foto_unit') && ! $request->hasFile('foto_unit')) {
            if ($equipment->foto_unit) {
                Storage::disk('public')->delete($equipment->foto_unit);
            }
            $updateData['foto_unit'] = null;
        } elseif ($request->hasFile('foto_unit')) {
            if ($equipment->foto_unit) {
                Storage::disk('public')->delete($equipment->foto_unit);
            }
            $updateData['foto_unit'] = $this->handlePhotoUpload($request, 'foto_unit', 'unit');
        }

        // Handle Foto Nameplate (hapus atau ganti)
        if ($request->boolean('remove_foto_nameplate') && ! $request->hasFile('foto_nameplate')) {
            if ($equipment->foto_nameplate) {
                Storage::disk('public')->delete($equipment->foto_nameplate);
            }
            $updateData['foto_nameplate'] = null;
        } elseif ($request->hasFile('foto_nameplate')) {
            if ($equipment->foto_nameplate) {
                Storage::disk('public')->delete($equipment->foto_nameplate);
            }
            $updateData['foto_nameplate'] = $this->handlePhotoUpload($request, 'foto_nameplate', 'nameplate');
        }

        $equipment->update($updateData);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'redirect' => route('equipment.show', $equipment),
                'message'  => "Data equipment \"{$equipment->nama_equipment}\" berhasil diperbarui.",
            ]);
        }

        return redirect()->route('equipment.show', $equipment)
            ->with('success', "Data equipment \"{$equipment->nama_equipment}\" ({$equipment->kode_equipment}) berhasil diperbarui.");
    }

    /**
     * Hapus data equipment secara permanen (KHUSUS role SPV ke atas).
     */
    public function destroy(Equipment $equipment)
    {
        $this->authorizeManage();

        $kategori = $equipment->kategori;
        $nama = $equipment->nama_equipment;
        $kode = $equipment->kode_equipment;

        if ($equipment->foto_unit) {
            Storage::disk('public')->delete($equipment->foto_unit);
        }
        if ($equipment->foto_nameplate) {
            Storage::disk('public')->delete($equipment->foto_nameplate);
        }

        $equipment->delete();

        return redirect()->route('equipment.category', $kategori)
            ->with('success', "Data equipment \"{$nama}\" ({$kode}) berhasil dihapus dari Master Equipment Data.");
    }

    /**
     * Ekspor Rekap Master Equipment Data ke Excel (KHUSUS role SPV ke atas).
     */
    public function exportExcel(Request $request)
    {
        $this->authorizeManage();

        [$rows, $activeCategoryMeta] = $this->queryForExport($request);
        $catSlug = $activeCategoryMeta ? $activeCategoryMeta['key'] : 'semua-kategori';
        $filename = 'Master_Equipment_Data_' . Str::slug($catSlug, '_') . '_' . now()->format('Ymd') . '.xls';

        return response()->view('equipment.export-excel', compact('rows', 'activeCategoryMeta'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    /**
     * Ekspor Rekap Master Equipment Data ke PDF / Halaman Cetak A4 (KHUSUS role SPV ke atas).
     */
    public function exportPdf(Request $request)
    {
        $this->authorizeManage();

        [$rows, $activeCategoryMeta] = $this->queryForExport($request);

        return view('equipment.export-pdf', compact('rows', 'activeCategoryMeta'));
    }

    /**
     * Query bersama untuk export Excel & PDF sesuai filter aktif.
     */
    protected function queryForExport(Request $request): array
    {
        $categories = Equipment::categories();
        $selectedCat = null;
        if ($request->filled('kategori') && $request->input('kategori') !== 'all') {
            $selectedCat = Equipment::resolveCategoryKey($request->input('kategori'));
        }

        $filters = [
            'kategori'           => $selectedCat ?? 'all',
            'search'             => $request->query('search'),
            'kondisi'            => $request->query('kondisi', 'all'),
            'status_operasional' => $request->query('status_operasional', 'all'),
            'lokasi'             => $request->query('lokasi'),
        ];

        $rows = Equipment::with(['user', 'updater'])
            ->filter($filters)
            ->orderBy('kategori')
            ->orderBy('kode_equipment')
            ->get();

        $activeCategoryMeta = $selectedCat ? ($categories[$selectedCat] ?? null) : null;

        return [$rows, $activeCategoryMeta];
    }

    /**
     * Validasi form payload create / update equipment.
     */
    protected function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $rawKategori = $request->input('kategori');
        $rawKlasifikasi = $request->input('klasifikasi_equipment');
        $template = Equipment::findTemplate($rawKlasifikasi);

        $autoClassify = $request->boolean('auto_classify', false);
        $isExplicitAuto = ($rawKategori === 'auto' || $rawKategori === null || trim((string) $rawKategori) === '');

        // Klasifikasi otomatis ke sub-grup sesuai jenis/template equipment
        if ($isExplicitAuto || ($template && $request->boolean('auto_classify', true))) {
            if ($template) {
                $request->merge(['kategori' => $template['kategori']]);
            } else {
                $inferred = Equipment::inferCategoryFromText(
                    $request->input('nama_equipment'),
                    $request->input('sub_sistem')
                );
                if ($inferred) {
                    $request->merge([
                        'kategori'              => $inferred['kategori'],
                        'klasifikasi_equipment' => $rawKlasifikasi ?: $inferred['key'],
                    ]);
                } elseif ($isExplicitAuto) {
                    $request->merge(['kategori' => 'others']);
                }
            }
        } elseif ($autoClassify) {
            $inferred = Equipment::inferCategoryFromText(
                $request->input('nama_equipment'),
                $request->input('sub_sistem')
            );
            if ($inferred) {
                $request->merge([
                    'kategori'              => $inferred['kategori'],
                    'klasifikasi_equipment' => $rawKlasifikasi ?: $inferred['key'],
                ]);
            }
        }

        $resolvedKategori = Equipment::resolveCategoryKey($request->input('kategori'));
        if ($resolvedKategori) {
            $request->merge(['kategori' => $resolvedKategori]);
        }

        if ($request->filled('kode_equipment')) {
            $request->merge(['kode_equipment' => Str::upper(trim((string) $request->input('kode_equipment')))]);
        }

        $validCategories = array_keys(Equipment::categories());
        $validKondisi = array_keys(Equipment::kondisiOptions());
        $validStatus = array_keys(Equipment::statusOperasionalOptions());

        $uniqueRule = Rule::unique('equipments', 'kode_equipment');
        if ($ignoreId !== null) {
            $uniqueRule = $uniqueRule->ignore($ignoreId);
        }

        return $request->validate([
            'kategori'              => ['required', 'string', Rule::in($validCategories)],
            'klasifikasi_equipment' => ['nullable', 'string', 'max:120'],
            'kode_equipment'        => ['nullable', 'string', 'max:60', $uniqueRule],
            'nama_equipment'        => ['required', 'string', 'max:255'],
            'sub_sistem'            => ['nullable', 'string', 'max:120'],
            'jumlah_unit'           => ['nullable', 'integer', 'min:1', 'max:9999'],
            'lokasi'                => ['required', 'string', 'max:255'],
            'lantai'                => ['nullable', 'string', 'max:80'],
            'ruangan'               => ['nullable', 'string', 'max:120'],
            'area_layanan'          => ['nullable', 'string', 'max:255'],
            'merk'                  => ['nullable', 'string', 'max:120'],
            'model_tipe'            => ['nullable', 'string', 'max:150'],
            'nomor_seri'            => ['nullable', 'string', 'max:150'],
            'kapasitas'             => ['nullable', 'string', 'max:150'],
            'daya_listrik'          => ['nullable', 'string', 'max:100'],
            'tegangan_frekuensi'    => ['nullable', 'string', 'max:100'],
            'tahun_pembuatan'       => ['nullable', 'integer', 'min:1950', 'max:' . (date('Y') + 2)],
            'tanggal_instalasi'     => ['nullable', 'date'],
            'masa_garansi_berakhir' => ['nullable', 'date'],
            'estimasi_umur_tahun'   => ['nullable', 'integer', 'min:1', 'max:100'],
            'vendor_supplier'       => ['nullable', 'string', 'max:150'],
            'kontak_vendor'         => ['nullable', 'string', 'max:120'],
            'kondisi'               => ['required', 'string', Rule::in($validKondisi)],
            'status_operasional'    => ['required', 'string', Rule::in($validStatus)],
            'jadwal_pm'             => ['nullable', 'string', 'max:60'],
            'tanggal_pm_terakhir'   => ['nullable', 'date'],
            'tanggal_pm_berikutnya' => ['nullable', 'date'],
            'spesifikasi_teknis'    => ['nullable', 'array'],
            'spesifikasi_teknis.*'  => ['nullable', 'string', 'max:255'],
            'sparepart_kritis'      => ['nullable', 'string', 'max:3000'],
            'deskripsi_fungsi'      => ['nullable', 'string', 'max:3000'],
            'catatan_teknis'        => ['nullable', 'string', 'max:5000'],
            'foto_unit'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'foto_nameplate'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'kategori.required'           => 'Sub-grup kategori equipment wajib dipilih.',
            'kategori.in'                 => 'Sub-grup kategori equipment tidak valid.',
            'kode_equipment.unique'       => 'Kode Equipment tersebut sudah terdaftar pada aset lain.',
            'nama_equipment.required'     => 'Nama equipment / peralatan wajib diisi.',
            'lokasi.required'             => 'Lokasi penempatan equipment wajib diisi.',
            'kondisi.required'            => 'Kondisi fisik equipment wajib dipilih.',
            'status_operasional.required' => 'Status operasional equipment wajib dipilih.',
            'foto_unit.image'             => 'Foto unit harus berupa file gambar (JPG, PNG, atau WEBP).',
            'foto_unit.max'               => 'Ukuran foto unit maksimal 10 MB.',
            'foto_nameplate.image'        => 'Foto nameplate harus berupa file gambar (JPG, PNG, atau WEBP).',
            'foto_nameplate.max'          => 'Ukuran foto nameplate maksimal 10 MB.',
        ]);
    }

    /**
     * Proses upload foto unit / nameplate secara aman dan resize otomatis jika resolusi terlalu besar.
     */
    protected function handlePhotoUpload(Request $request, string $field, string $subdir): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);
        if (! $file || ! $file->isValid()) {
            return null;
        }

        $folder = "equipments/{$subdir}";
        Storage::disk('public')->makeDirectory($folder);

        // Jika ekstensi GD tersedia, optimalkan dimensi agar tajam namun hemat storage
        if (extension_loaded('gd')) {
            try {
                $rawBytes = @file_get_contents($file->getRealPath());
                $src = $rawBytes ? @imagecreatefromstring($rawBytes) : false;
                if ($src !== false) {
                    $w = imagesx($src);
                    $h = imagesy($src);
                    $maxW = 1600;

                    if ($w > $maxW && $w > 0 && $h > 0) {
                        $newW = $maxW;
                        $newH = (int) round($h * ($maxW / $w));
                        $resized = imagecreatetruecolor($newW, $newH);
                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                        imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
                        imagedestroy($src);
                        $src = $resized;
                    }

                    $filename = $folder . '/' . date('Ymd_His') . '_' . Str::random(8) . '.jpg';
                    ob_start();
                    imagejpeg($src, null, 88);
                    $jpegData = ob_get_clean();
                    imagedestroy($src);

                    if ($jpegData && strlen($jpegData) > 0) {
                        Storage::disk('public')->put($filename, $jpegData);
                        return $filename;
                    }
                }
            } catch (\Throwable $e) {
                // Fallback ke penyimpanan langsung jika GD gagal memproses gambar spesifik
            }
        }

        return $file->store($folder, 'public');
    }

    protected function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    protected function cleanSpecs(mixed $specs): ?array
    {
        if (! is_array($specs)) {
            return null;
        }

        $cleaned = [];
        foreach ($specs as $k => $v) {
            if (! is_string($k)) {
                continue;
            }
            $val = trim((string) $v);
            if ($val !== '') {
                $cleaned[Str::slug($k, '_')] = $val;
            }
        }

        return count($cleaned) > 0 ? $cleaned : null;
    }
}
