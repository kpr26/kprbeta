<?php

namespace App\Http\Controllers;

use App\Models\PublicAreaMeterReading;
use App\Services\ExcelReaderService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicAreaKwhPaController extends Controller
{
    public const CATEGORY = 'kwh_pa';

    protected function authorizeInput(): void
    {
        abort_unless(
            auth()->check() && auth()->user()->canInputKwhPa(),
            403,
            'Akses Ditolak: Anda tidak memiliki izin untuk menginput kWh Meter PA (role GM hanya dapat melihat).'
        );
    }

    protected function authorizeManage(): void
    {
        abort_unless(
            auth()->check() && auth()->user()->canManageKwhPa(),
            403,
            'Akses Ditolak: Hanya role SPV Engineering dan Super Admin yang berwenang mengedit atau melakukan input tanggal terlewat.'
        );
    }

    protected function authorizeExport(): void
    {
        abort_unless(
            auth()->check() && auth()->user()->canExportKwhPa(),
            403,
            'Akses Ditolak: Role Teknisi hanya berwenang melakukan penginputan data.'
        );
    }

    /**
     * Parse interval filter (default: bulan berjalan atau periode yang dipilih, maks 12 bulan).
     */
    protected function parseInterval(Request $request): array
    {
        $today = Carbon::today();
        $preset = $request->input('preset');

        if ($preset === '3m') {
            $startDate = $today->copy()->subMonths(3)->startOfDay();
            $endDate = $today->copy()->endOfDay();
        } elseif ($preset === '6m') {
            $startDate = $today->copy()->subMonths(6)->startOfDay();
            $endDate = $today->copy()->endOfDay();
        } elseif ($preset === '12m' || $preset === '1y') {
            $startDate = $today->copy()->subYear()->startOfDay();
            $endDate = $today->copy()->endOfDay();
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate = Carbon::parse($request->input('end_date'))->endOfDay();
        } elseif ($request->filled('periode') || $request->filled('period')) {
            $p = $request->input('periode') ?: $request->input('period');
            try {
                $d = Carbon::createFromFormat('Y-m', $p);
                $startDate = $d->copy()->startOfMonth();
                $endDate = $d->copy()->endOfMonth();
            } catch (\Throwable $e) {
                $startDate = $today->copy()->startOfMonth();
                $endDate = $today->copy()->endOfMonth();
            }
        } else {
            $startDate = $today->copy()->startOfMonth();
            $endDate = $today->copy()->endOfMonth();
        }

        if ($startDate->gt($endDate)) {
            $tmp = $startDate;
            $startDate = $endDate->copy()->startOfDay();
            $endDate = $tmp->endOfDay();
        }

        if ($startDate->diffInDays($endDate) > 366) {
            $startDate = $endDate->copy()->subDays(366)->startOfDay();
        }

        return [$startDate, $endDate];
    }

    /**
     * Halaman utama kWh Meter PA (dapat dilihat & dibuka semua role).
     */
    public function index(Request $request): View
    {
        $meters = PublicAreaMeterReading::kwhPaMeters();
        $todayStr = today()->toDateString();

        [$startDate, $endDate] = $this->parseInterval($request);
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();
        $preset = $request->input('preset', '');
        $periode = $startDate->format('Y-m');

        $todayReadings = PublicAreaMeterReading::where('category', self::CATEGORY)
            ->whereDate('tanggal', $todayStr)
            ->get()
            ->keyBy('meter_key');

        $prevReadings = [];
        foreach ($meters as $key => $meta) {
            $prevReadings[$key] = PublicAreaMeterReading::previousOf($todayStr, self::CATEGORY, $key);
        }

        $rows = PublicAreaMeterReading::intervalWithUsage($startDateStr, $endDateStr, self::CATEGORY);

        // Ringkasan statistik per panel meter
        $summaryPerMeter = [];
        foreach ($meters as $key => $meta) {
            $meterRows = $rows->where('meter_key', $key)->values();
            $usages = $meterRows->pluck('pemakaian')->filter(fn ($v) => $v !== null && $v >= 0);
            $totalUsageExact = '0';
            foreach ($meterRows as $mr) {
                $uExact = $mr->pemakaian_exact ?? ($mr->pemakaian !== null ? (string) $mr->pemakaian : null);
                if ($uExact !== null && PublicAreaMeterReading::decimalCompare($uExact, '0') > 0) {
                    $totalUsageExact = PublicAreaMeterReading::decimalAdd($totalUsageExact, $uExact);
                }
            }
            $latest = $meterRows->sortByDesc('tanggal')->first() ?? $prevReadings[$key];

            $summaryPerMeter[$key] = [
                'count'      => $meterRows->count(),
                'totalUsage' => $totalUsageExact,
                'avgUsage'   => $usages->count() > 0 ? round((float) $usages->avg(), 12) : 0,
                'latest'     => $latest,
            ];
        }

        // Susun tabel matriks harian (Tanggal x 11 Panel) seperti file Excel lampiran
        $readingsByDate = $rows->groupBy(fn ($r) => $r->tanggal->format('Y-m-d'));
        $recordedDatesDesc = $readingsByDate->keys()->sortDesc()->values();

        // Data grafik tren pemakaian harian (dikelompokkan per satuan kWh & MWh/GWh agar skala proporsional)
        $ascDates = $readingsByDate->keys()->sort()->values();
        $chartLabels = [];
        $chartKwhDaily = [];
        $chartGwhMwhSeries = [];

        foreach ($ascDates as $d) {
            $dayGroup = $readingsByDate->get($d)->keyBy('meter_key');
            $chartLabels[] = Carbon::parse($d)->translatedFormat('d M');

            $sumKwhDay = 0.0;
            foreach ($meters as $mKey => $meta) {
                $r = $dayGroup->get($mKey);
                $usage = $r?->pemakaian;
                if ($meta['unit'] === 'kWh' && ($meta['decimals'] ?? 1) <= 2 && $usage !== null && $usage > 0) {
                    $sumKwhDay += $usage;
                }
            }
            $chartKwhDaily[] = round($sumKwhDay, 2);
        }

        $panelComparison = [];
        foreach ($meters as $mKey => $meta) {
            if ($meta['unit'] === 'kWh' && ($meta['decimals'] ?? 1) <= 2) {
                $panelComparison[] = [
                    'label' => $meta['label'],
                    'value' => $summaryPerMeter[$mKey]['totalUsage'] ?? 0,
                    'color' => $meta['color'],
                ];
            }
        }

        $chartData = [
            'labels'          => $chartLabels,
            'kwhDailyTotal'   => $chartKwhDaily,
            'panelComparison' => $panelComparison,
        ];

        $user = auth()->user();

        return view('public-area.kwh-pa.index', [
            'meters'            => $meters,
            'todayReadings'     => $todayReadings,
            'prevReadings'      => $prevReadings,
            'rows'              => $rows->sortByDesc('tanggal')->values(),
            'readingsByDate'    => $readingsByDate,
            'recordedDatesDesc' => $recordedDatesDesc,
            'summaryPerMeter'   => $summaryPerMeter,
            'chartData'         => $chartData,
            'startDate'         => $startDate,
            'endDate'           => $endDate,
            'preset'            => $preset,
            'periode'           => $periode,
            'canInput'          => $user->canInputKwhPa(),
            'canManage'         => $user->canManageKwhPa(),
            'canExport'         => $user->canExportKwhPa(),
            'isTeknisi'         => $user->role === 'teknisi',
            'isSuperAdmin'      => $user->isSuperAdmin(),
            'isGm'              => $user->isGm(),
        ]);
    }

    /**
     * Form input satuan untuk 1 panel kWh Meter PA (Teknisi hari ini, SPV, Super Admin).
     */
    public function create(Request $request, string $meterKey): View|RedirectResponse
    {
        $this->authorizeInput();

        $meters = PublicAreaMeterReading::kwhPaMeters();
        if (! isset($meters[$meterKey])) {
            abort(404, 'Panel kWh Meter PA tidak ditemukan.');
        }

        $meter = $meters[$meterKey];
        $todayStr = today()->toDateString();

        $existing = PublicAreaMeterReading::where('category', self::CATEGORY)
            ->where('meter_key', $meterKey)
            ->whereDate('tanggal', $todayStr)
            ->first();

        if ($existing && ! auth()->user()->canManageKwhPa()) {
            return redirect()->route('public-area.kwh-pa.index')
                ->with('warning', "Stand {$meter['name']} hari ini sudah dicatat. Hanya SPV atau Super Admin yang dapat mengedit.");
        }

        $reading = $existing ?? new PublicAreaMeterReading([
            'category'  => self::CATEGORY,
            'meter_key' => $meterKey,
            'tanggal'   => today(),
        ]);

        $last = PublicAreaMeterReading::previousOf($todayStr, self::CATEGORY, $meterKey);

        return view('public-area.kwh-pa.create', compact('meter', 'meterKey', 'reading', 'last'));
    }

    /**
     * Simpan input 1 panel kWh Meter PA (Teknisi hanya input hari ini baru; SPV & Super Admin boleh edit/backdate).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeInput();

        $canManage = auth()->user()->canManageKwhPa();
        $meters = PublicAreaMeterReading::kwhPaMeters();

        if ($request->has('stand_meter')) {
            $norm = $this->normalizeDecimalInput($request->input('stand_meter'));
            if ($norm !== null) {
                $request->merge(['stand_meter' => $norm]);
            }
        }

        $data = $request->validate([
            'meter_key'          => 'required|string|in:' . implode(',', array_keys($meters)),
            'stand_meter'        => 'required|numeric|min:0',
            'foto'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'catatan'            => 'nullable|string|max:1000',
            'tanggal_pencatatan' => 'nullable|date|before_or_equal:today',
            'allow_reset'        => 'nullable|boolean',
        ], [
            'meter_key.required'   => 'Panel kWh Meter PA wajib dipilih.',
            'meter_key.in'         => 'Panel kWh Meter PA tidak valid.',
            'stand_meter.required' => 'Nilai stand meter wajib diisi.',
            'stand_meter.numeric'  => 'Nilai stand meter harus berupa angka yang valid.',
            'stand_meter.min'      => 'Nilai stand meter tidak boleh negatif.',
            'foto.image'           => 'File lampiran harus berupa gambar (JPG, PNG, WEBP).',
            'foto.max'             => 'Ukuran foto maksimal 10 MB.',
        ]);

        $meterKey = $data['meter_key'];
        $meta = $meters[$meterKey];
        $targetDate = $data['tanggal_pencatatan'] ?? today()->toDateString();

        if (! $canManage && $targetDate !== today()->toDateString()) {
            $msg = 'Teknisi hanya dapat menginput pencatatan untuk tanggal hari ini.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $msg], 403);
            }
            abort(403, $msg);
        }

        $existing = PublicAreaMeterReading::where('category', self::CATEGORY)
            ->where('meter_key', $meterKey)
            ->whereDate('tanggal', $targetDate)
            ->first();

        if ($existing && ! $canManage) {
            $msg = "Data {$meta['name']} hari ini sudah tercatat. Hanya SPV atau Super Admin yang dapat mengedit data tersimpan.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $msg], 403);
            }
            abort(403, $msg);
        }

        $isSuperAdmin = auth()->user()->isSuperAdmin();
        if (! $isSuperAdmin && (! $existing || ! $existing->foto) && ! $request->hasFile('foto')) {
            $msg = "Foto fisik panel {$meta['name']} wajib dilampirkan (kamera langsung atau galeri/file).";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->withInput()->withErrors(['foto' => $msg]);
        }

        $standStr = PublicAreaMeterReading::normalizeExactDecimal($data['stand_meter']) ?? '0';
        $prev = PublicAreaMeterReading::previousOf($targetDate, self::CATEGORY, $meterKey);
        $prevStr = $prev?->exactStandValue();
        $allowReset = $canManage && $request->boolean('allow_reset');

        if ($prev && $prevStr !== null && PublicAreaMeterReading::decimalCompare($standStr, $prevStr) < 0 && ! $allowReset) {
            $prevFmt = PublicAreaMeterReading::formatActualValue($prevStr);
            $msg = "Nilai {$meta['label']} tidak boleh lebih kecil dari stand acuan sebelumnya ({$prevFmt} {$meta['unit']} pada {$prev->tanggal->format('d/m/Y')}).";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->withInput()->withErrors(['stand_meter' => $msg]);
        }

        $reading = $existing ?? new PublicAreaMeterReading();
        $reading->tanggal = $targetDate;
        $reading->category = self::CATEGORY;
        $reading->meter_key = $meterKey;
        $reading->meter_name = $meta['name'];
        $reading->unit = $meta['unit'];
        $reading->stand_meter = $standStr;
        $reading->catatan = $data['catatan'] ?? null;
        $reading->user_id = $existing?->user_id ?? auth()->id();

        $isToday = $targetDate === today()->toDateString();
        if (! $canManage && $isToday) {
            if (! $existing || ! $reading->verified_at) {
                $reading->verified_at = null;
                $reading->verified_by = null;
            }
        } else {
            $reading->verified_at = now();
            $reading->verified_by = auth()->id();
        }

        if ($request->hasFile('foto')) {
            if ($reading->foto && Storage::disk('public')->exists($reading->foto)) {
                Storage::disk('public')->delete($reading->foto);
            }
            $reading->foto = $request->file('foto')->store("public_area/kwh_pa/{$meterKey}", 'public');
        }

        $reading->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Stand {$meta['label']} ({$meta['unit']}) berhasil disimpan.",
                'target'  => route('public-area.kwh-pa.index'),
                'data'    => $reading,
            ]);
        }

        return redirect()->route('public-area.kwh-pa.index')
            ->with('status', "Stand {$meta['label']} berhasil disimpan!");
    }

    /**
     * Halaman Detail 1 Pencatatan kWh Meter PA (dapat dibuka semua role).
     */
    public function show(PublicAreaMeterReading $reading): View
    {
        abort_unless($reading->category === self::CATEGORY, 404, 'Data kWh Meter PA tidak ditemukan.');

        $reading->load(['user', 'verifier']);
        $meters = PublicAreaMeterReading::kwhPaMeters();
        $meta = $meters[$reading->meter_key] ?? [
            'label'    => $reading->meter_name,
            'location' => 'Public Area',
            'unit'     => $reading->unit ?? 'kWh',
            'decimals' => 2,
            'color'    => '#eab308',
        ];
        $prev = PublicAreaMeterReading::previousOf($reading->tanggal->toDateString(), self::CATEGORY, $reading->meter_key);
        $curStr = $reading->exactStandValue();
        $prevStr = $prev?->exactStandValue();
        $pemakaian = ($prevStr !== null && $curStr !== null)
            ? PublicAreaMeterReading::decimalSub($curStr, $prevStr)
            : null;

        return view('public-area.kwh-pa.show', compact('reading', 'meta', 'prev', 'pemakaian'));
    }

    /**
     * Form Edit Pencatatan kWh Meter PA (SPV & Super Admin).
     */
    public function edit(PublicAreaMeterReading $reading): View
    {
        $this->authorizeManage();
        abort_unless($reading->category === self::CATEGORY, 404, 'Data kWh Meter PA tidak ditemukan.');

        $meters = PublicAreaMeterReading::kwhPaMeters();
        $meterKey = $reading->meter_key;
        $meter = $meters[$meterKey] ?? [
            'key'      => $meterKey,
            'name'     => $reading->meter_name,
            'label'    => $reading->meter_name,
            'location' => 'Public Area',
            'unit'     => $reading->unit ?? 'kWh',
            'decimals' => 2,
            'color'    => '#eab308',
        ];

        $last = PublicAreaMeterReading::where('category', self::CATEGORY)
            ->where('meter_key', $meterKey)
            ->where('id', '!=', $reading->id)
            ->whereDate('tanggal', '<', $reading->tanggal->toDateString())
            ->whereNotNull('stand_meter')
            ->latest('tanggal')
            ->first();

        return view('public-area.kwh-pa.edit', compact('reading', 'meter', 'meterKey', 'last'));
    }

    /**
     * Simpan perubahan Edit kWh Meter PA (SPV & Super Admin).
     */
    public function update(Request $request, PublicAreaMeterReading $reading): RedirectResponse
    {
        $this->authorizeManage();
        abort_unless($reading->category === self::CATEGORY, 404, 'Data kWh Meter PA tidak ditemukan.');

        if ($request->has('stand_meter')) {
            $norm = $this->normalizeDecimalInput($request->input('stand_meter'));
            if ($norm !== null) {
                $request->merge(['stand_meter' => $norm]);
            }
        }

        $request->validate([
            'tanggal'     => ['required', 'date', 'before_or_equal:today'],
            'stand_meter' => ['required', 'numeric', 'min:0'],
            'foto'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'catatan'     => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal.required'     => 'Tanggal pencatatan wajib diisi.',
            'stand_meter.required' => 'Stand meter wajib diisi.',
            'stand_meter.numeric'  => 'Stand meter harus berupa angka yang valid.',
            'foto.image'           => 'File lampiran harus berupa gambar (JPG, PNG, WEBP).',
        ]);

        $tanggal = $request->input('tanggal');
        $conflict = PublicAreaMeterReading::where('category', self::CATEGORY)
            ->where('meter_key', $reading->meter_key)
            ->whereDate('tanggal', $tanggal)
            ->where('id', '!=', $reading->id)
            ->exists();

        if ($conflict) {
            return back()->withErrors(['tanggal' => "Pencatatan untuk {$reading->meter_name} pada tanggal tersebut sudah ada."])->withInput();
        }

        $reading->tanggal = $tanggal;
        $reading->stand_meter = PublicAreaMeterReading::normalizeExactDecimal($request->input('stand_meter')) ?? '0';
        $reading->catatan = $request->input('catatan');
        $reading->verified_at = now();
        $reading->verified_by = auth()->id();
        $reading->save();

        return redirect()->route('public-area.kwh-pa.index', ['start_date' => Carbon::parse($tanggal)->startOfMonth()->toDateString(), 'end_date' => Carbon::parse($tanggal)->endOfMonth()->toDateString()])
            ->with('status', "Data {$reading->meter_name} tanggal {$reading->tanggal->format('d/m/Y')} berhasil diperbarui.");
    }

    /**
     * Verifikasi pencatatan kWh Meter PA (SPV & Super Admin).
     */
    public function verify(PublicAreaMeterReading $reading): RedirectResponse
    {
        $this->authorizeManage();
        abort_unless($reading->category === self::CATEGORY, 404);

        $reading->update([
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        return back()->with('status', "Pencatatan {$reading->meter_name} tanggal {$reading->tanggal->format('d/m/Y')} telah diverifikasi.");
    }

    /**
     * Hapus pencatatan kWh Meter PA (SPV & Super Admin).
     */
    public function destroy(PublicAreaMeterReading $reading): RedirectResponse
    {
        $this->authorizeManage();
        abort_unless($reading->category === self::CATEGORY, 404);

        if ($reading->foto && Storage::disk('public')->exists($reading->foto)) {
            Storage::disk('public')->delete($reading->foto);
        }
        $reading->delete();

        return redirect()->route('public-area.kwh-pa.index')
            ->with('status', 'Data pencatatan kWh Meter PA berhasil dihapus.');
    }

    /**
     * Form Input Manual Tanggal Terlewat (Backdate) untuk 11 Panel sekaligus (SPV & Super Admin).
     */
    public function createManual(Request $request): View
    {
        $this->authorizeManage();

        $meters = PublicAreaMeterReading::kwhPaMeters();
        $tanggal = $request->input('tanggal', today()->subDay()->toDateString());
        if ($tanggal > today()->toDateString()) {
            $tanggal = today()->toDateString();
        }

        $existing = PublicAreaMeterReading::where('category', self::CATEGORY)
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('meter_key');

        $prevReadings = [];
        $nextReadings = [];
        foreach ($meters as $key => $meta) {
            $prevReadings[$key] = PublicAreaMeterReading::previousOf($tanggal, self::CATEGORY, $key);
            $nextReadings[$key] = PublicAreaMeterReading::nextOf($tanggal, self::CATEGORY, $key);
        }

        return view('public-area.kwh-pa.manual', compact(
            'meters',
            'tanggal',
            'existing',
            'prevReadings',
            'nextReadings'
        ));
    }

    /**
     * Simpan Input Manual Tanggal Terlewat kWh Meter PA (SPV & Super Admin).
     */
    public function storeManual(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $meters = PublicAreaMeterReading::kwhPaMeters();

        $rawStands = $request->input('stands', []);
        if (is_array($rawStands)) {
            foreach ($rawStands as $k => $v) {
                $norm = $this->normalizeDecimalInput($v);
                if ($norm !== null) {
                    $rawStands[$k] = $norm;
                }
            }
            $request->merge(['stands' => $rawStands]);
        }

        $request->validate([
            'tanggal'   => ['required', 'date', 'before_or_equal:today'],
            'stands'    => ['required', 'array'],
            'stands.*'  => ['nullable', 'numeric', 'min:0'],
            'fotos'     => ['nullable', 'array'],
            'fotos.*'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'catatan'   => ['nullable', 'array'],
            'catatan.*' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.required'        => 'Tanggal pencatatan wajib dipilih.',
            'tanggal.before_or_equal' => 'Tanggal pencatatan tidak boleh melebihi hari ini.',
            'stands.*.numeric'        => 'Nilai stand harus berupa angka yang valid.',
        ]);

        $tanggal = $request->input('tanggal');
        $stands = $request->input('stands', []);
        $catatan = $request->input('catatan', []);
        $savedCount = 0;

        foreach ($meters as $key => $meta) {
            $val = $stands[$key] ?? null;
            if ($val === null || trim((string) $val) === '') {
                continue;
            }

            $standStr = PublicAreaMeterReading::normalizeExactDecimal($val) ?? '0';

            $existing = PublicAreaMeterReading::where('category', self::CATEGORY)
                ->where('meter_key', $key)
                ->whereDate('tanggal', $tanggal)
                ->first();

            $fotoPath = $existing?->foto;
            if ($request->hasFile("fotos.{$key}")) {
                if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                    Storage::disk('public')->delete($fotoPath);
                }
                $fotoPath = $request->file("fotos.{$key}")->store("public_area/kwh_pa/{$key}", 'public');
            }

            PublicAreaMeterReading::updateOrCreate(
                [
                    'tanggal'   => $tanggal,
                    'category'  => self::CATEGORY,
                    'meter_key' => $key,
                ],
                [
                    'meter_name'  => $meta['name'],
                    'unit'        => $meta['unit'],
                    'stand_meter' => $standStr,
                    'foto'        => $fotoPath,
                    'catatan'     => $catatan[$key] ?? $existing?->catatan,
                    'user_id'     => $existing?->user_id ?? auth()->id(),
                    'verified_at' => now(),
                    'verified_by' => auth()->id(),
                ]
            );
            $savedCount++;
        }

        if ($savedCount === 0) {
            return back()->withErrors(['stands' => 'Isi minimal satu angka panel kWh Meter PA sebelum menyimpan.'])->withInput();
        }

        return redirect()->route('public-area.kwh-pa.manual', ['tanggal' => $tanggal])
            ->with('status', "Berhasil menyimpan {$savedCount} data kWh Meter PA untuk tanggal " . Carbon::parse($tanggal)->translatedFormat('d F Y') . '.');
    }

    /**
     * AJAX Reference untuk memuat acuan stand sebelum & sesudah pada tanggal terlewat (SPV & Super Admin).
     */
    public function referenceManual(Request $request): JsonResponse
    {
        $this->authorizeManage();

        $tanggal = $request->input('tanggal', today()->toDateString());
        $meters = PublicAreaMeterReading::kwhPaMeters();

        $existing = PublicAreaMeterReading::where('category', self::CATEGORY)
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('meter_key');

        $payload = [];
        foreach ($meters as $key => $meta) {
            $prev = PublicAreaMeterReading::previousOf($tanggal, self::CATEGORY, $key);
            $next = PublicAreaMeterReading::nextOf($tanggal, self::CATEGORY, $key);
            $cur = $existing->get($key);

            $curExact = $cur?->exactStandValue();
            $prevExact = $prev?->exactStandValue();
            $nextExact = $next?->exactStandValue();

            $payload[$key] = [
                'unit'               => $meta['unit'],
                'existing_stand'     => $cur?->stand_meter,
                'existing_stand_raw' => $curExact !== null ? PublicAreaMeterReading::formatActualValue($curExact, true) : '',
                'existing_foto'      => $cur?->foto ? asset('storage/' . $cur->foto) : null,
                'existing_notes'     => $cur?->catatan,
                'prev_date'          => $prev?->tanggal?->format('d/m/Y'),
                'prev_stand'         => $prev?->stand_meter,
                'prev_stand_fmt'     => $prevExact !== null ? PublicAreaMeterReading::formatActualValue($prevExact) : null,
                'next_date'          => $next?->tanggal?->format('d/m/Y'),
                'next_stand'         => $next?->stand_meter,
                'next_stand_fmt'     => $nextExact !== null ? PublicAreaMeterReading::formatActualValue($nextExact) : null,
            ];
        }

        return response()->json([
            'tanggal' => $tanggal,
            'meters'  => $payload,
        ]);
    }

    /**
     * Export Excel (.xlsx) kWh Meter PA persis sesuai template ELECTRICITY PUBLIC AREA terlampir.
     */
    public function exportExcel(Request $request, ExcelReaderService $excelReader)
    {
        $this->authorizeExport();

        [$startDate, $endDate] = $this->parseInterval($request);
        $meters = PublicAreaMeterReading::kwhPaMeters();

        $rows = PublicAreaMeterReading::intervalWithUsage(
            $startDate->toDateString(),
            $endDate->toDateString(),
            self::CATEGORY
        );

        $usageSummary = [];
        foreach ($meters as $key => $meta) {
            $mRows = $rows->where('meter_key', $key)->sortBy('tanggal')->values();
            $totalUsageExact = '0';
            foreach ($mRows as $mr) {
                $uExact = $mr->pemakaian_exact ?? ($mr->pemakaian !== null ? (string) $mr->pemakaian : null);
                if ($uExact !== null && PublicAreaMeterReading::decimalCompare($uExact, '0') > 0) {
                    $totalUsageExact = PublicAreaMeterReading::decimalAdd($totalUsageExact, $uExact);
                }
            }
            $usageSummary[$key] = [
                'first'      => $mRows->first(),
                'last'       => $mRows->last(),
                'totalUsage' => $totalUsageExact,
                'count'      => $mRows->count(),
            ];
        }

        $xlsxBinary = $excelReader->generateKwhPaExportXlsx($startDate, $endDate, $rows, $usageSummary);
        $filename = 'Electricity_Public_Area_' . $startDate->format('Y_m') . '.xlsx';

        return response($xlsxBinary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Normalisasi input angka desimal (mendukung koma `,` atau titik `.` dari keyboard HP/desktop).
     */
    protected function normalizeDecimalInput(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }

        $str = str_replace(' ', '', $str);
        $hasDot = str_contains($str, '.');
        $hasComma = str_contains($str, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasComma) {
            $str = str_replace(',', '.', $str);
        }

        return $str;
    }
}
