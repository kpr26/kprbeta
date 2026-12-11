<?php

namespace App\Http\Controllers;

use App\Models\ElevatorCallback;
use App\Services\ExcelReaderService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CallbackReportController extends Controller
{
    /**
     * Semua role terautentikasi boleh mengakses & melihat Call Back Report.
     */
    protected function authorizeView(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->canViewCallbackReport(),
            403,
            'Anda harus login untuk mengakses Call Back Report.'
        );
    }

    /**
     * Teknisi, SPV, dan Super Admin dapat menginput data kejadian Call Back baru.
     */
    protected function authorizeInput(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->canInputCallbackReport(),
            403,
            'Akses Ditolak: Anda tidak memiliki izin untuk menginput Call Back Report.'
        );
    }

    /**
     * HANYA role SPV dan Super Admin yang dapat mengedit atau menghapus data Call Back Report.
     */
    protected function authorizeManage(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->canManageCallbackReport(),
            403,
            'Akses Ditolak: Hanya role Supervisor (SPV) dan Super Admin yang berwenang mengedit atau menghapus Call Back Report.'
        );
    }

    /**
     * HANYA Super Admin yang dapat mengakses Bulk Input Excel & Input Manual Kejadian Terlewat.
     */
    protected function authorizeSuperAdmin(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->isSuperAdmin(),
            403,
            'Akses Ditolak: Fitur ini khusus untuk role Super Admin.'
        );
    }

    /**
     * Halaman utama Call Back Report: Summary Executive (Grafik & Tabel per Merk dan Unit Lift).
     */
    public function index(Request $request)
    {
        $this->authorizeView();

        return $this->renderSummary($request);
    }

    /**
     * Halaman sub-grup spesifik: Schindler atau Hyundai.
     */
    public function brand(Request $request, string $brand)
    {
        $this->authorizeView();

        $resolved = ElevatorCallback::resolveBrandKey($brand);
        if (! $resolved) {
            abort(404, 'Sub-grup Call Back Report tidak ditemukan.');
        }

        return $this->renderListing($request, $resolved);
    }

    /**
     * Ambil daftar periode bulan tersedia & tentukan periode aktif berdasarkan query.
     */
    protected function resolvePeriodContext(Request $request, ?string $selectedBrand = null): array
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', date_of_breakdown)"
            : "DATE_FORMAT(date_of_breakdown, '%Y-%m')";

        $availablePeriods = ElevatorCallback::query()
            ->when($selectedBrand, fn ($q) => $q->where('brand', $selectedBrand))
            ->selectRaw("{$monthExpr} as ym")
            ->distinct()
            ->orderByDesc('ym')
            ->pluck('ym')
            ->filter()
            ->values();

        $periode = $request->query('periode');
        if ($periode === null) {
            $currentYm = now()->format('Y-m');
            $hasCurrentMonth = $availablePeriods->contains($currentYm);
            $periode = $hasCurrentMonth || $availablePeriods->isEmpty() ? $currentYm : $availablePeriods->first();
        }

        return [$availablePeriods, $periode];
    }

    /**
     * Format durasi menit menjadi label jam & menit yang mudah dibaca.
     */
    protected function formatMinutesLabel(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }
        if ($minutes <= 0) {
            return '0 mnt';
        }

        $hrs = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return $hrs > 0 ? "{$hrs}j {$mins}m" : "{$mins} mnt";
    }

    /**
     * Render halaman Summary Executive Call Back Report (Grafik + Tabel Terpisah Schindler & Hyundai per Unit Lift).
     */
    protected function renderSummary(Request $request)
    {
        $user = Auth::user();
        $brands = ElevatorCallback::brands();
        $categories = ElevatorCallback::categories();

        [$availablePeriods, $periode] = $this->resolvePeriodContext($request, null);

        $filters = [
            'brand'   => 'all',
            'periode' => $periode,
        ];

        $items = ElevatorCallback::query()
            ->filter(['periode' => $periode])
            ->orderBy('date_of_breakdown', 'asc')
            ->orderBy('time_out_of_service', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (ElevatorCallback $row) {
                $row->setAttribute(
                    'normalized_unit',
                    ElevatorCallback::normalizeUnit($row->brand, $row->elevator_unit)
                );

                return $row;
            });

        $brandSummaries = [];
        $unitChartPayloads = [];
        $rankingRows = [];

        foreach ($brands as $bKey => $bMeta) {
            $bItems = $items->where('brand', $bKey)->values();
            $officialUnits = $bMeta['default_units'];

            // Sertakan unit tambahan jika ada data historis lama di luar daftar standar
            $extraUnits = $bItems->pluck('normalized_unit')
                ->filter(fn ($u) => $u !== '' && ! in_array($u, $officialUnits, true))
                ->unique()
                ->values()
                ->all();
            $allUnitsForBrand = array_merge($officialUnits, $extraUnits);

            $unitRows = [];
            $brandTotal = $bItems->count();
            $brandDowntimeTotal = 0;
            $brandDowntimeCount = 0;

            foreach ($allUnitsForBrand as $unitName) {
                $uItems = $bItems->where('normalized_unit', $unitName)->values();
                $uDurations = $uItems->map(fn ($r) => $r->duration_minutes)->filter(fn ($m) => $m !== null);
                $uTotalMins = (int) $uDurations->sum();
                $uAvgMins = $uDurations->count() > 0 ? (int) round($uDurations->avg()) : null;

                $brandDowntimeTotal += $uTotalMins;
                $brandDowntimeCount += $uDurations->count();

                $lastItem = $uItems->sortByDesc(fn ($r) => ($r->date_of_breakdown?->format('Y-m-d') ?? '') . ' ' . ($r->time_out_of_service ?? ''))->first();
                $uCount = $uItems->count();

                $rowData = [
                    'unit'                 => $unitName,
                    'breakdowns'           => $uItems->where('category', 'BREAKDOWNS')->count(),
                    'inconveniences'       => $uItems->where('category', 'INCONVENIENCES')->count(),
                    'entrapments'          => $uItems->where('category', 'ENTRAPMENTS')->count(),
                    'internal'             => $uItems->where('category', 'Internal Problem')->count(),
                    'total'                => $uCount,
                    'share_pct'            => $brandTotal > 0 ? round(($uCount / $brandTotal) * 100, 1) : 0,
                    'total_downtime_mins'  => $uTotalMins,
                    'total_downtime_label' => $uDurations->count() > 0 ? $this->formatMinutesLabel($uTotalMins) : '—',
                    'avg_downtime_label'   => $this->formatMinutesLabel($uAvgMins),
                    'last_incident_date'   => $lastItem?->date_of_breakdown?->translatedFormat('d M Y'),
                    'last_malfunction'     => $lastItem ? Str::limit((string) $lastItem->description_of_malfunction, 65) : null,
                ];

                $unitRows[] = $rowData;

                if ($uCount > 0 || in_array($unitName, $officialUnits, true)) {
                    $rankingRows[] = [
                        'label'   => "{$unitName} ({$bMeta['label']})",
                        'unit'    => $unitName,
                        'brand'   => $bMeta['label'],
                        'color'   => $bMeta['color'],
                        'minutes' => $uTotalMins,
                        'count'   => $uCount,
                    ];
                }
            }

            $topUnit = collect($unitRows)->sortByDesc('total')->first();
            $brandAvgMins = $brandDowntimeCount > 0 ? (int) round($brandDowntimeTotal / $brandDowntimeCount) : null;

            $brandSummaries[$bKey] = [
                'meta'                 => $bMeta,
                'total'                => $brandTotal,
                'breakdowns'           => $bItems->where('category', 'BREAKDOWNS')->count(),
                'inconveniences'       => $bItems->where('category', 'INCONVENIENCES')->count(),
                'entrapments'          => $bItems->where('category', 'ENTRAPMENTS')->count(),
                'internal'             => $bItems->where('category', 'Internal Problem')->count(),
                'total_downtime_mins'  => $brandDowntimeTotal,
                'total_downtime_label' => $brandDowntimeCount > 0 ? $this->formatMinutesLabel($brandDowntimeTotal) : '—',
                'avg_downtime_label'   => $this->formatMinutesLabel($brandAvgMins),
                'top_unit'             => ($topUnit && $topUnit['total'] > 0) ? $topUnit['unit'] : '—',
                'top_unit_count'       => $topUnit['total'] ?? 0,
                'unit_rows'            => $unitRows,
            ];

            $unitChartPayloads[$bKey] = [
                'labels'         => array_column($unitRows, 'unit'),
                'breakdowns'     => array_column($unitRows, 'breakdowns'),
                'inconveniences' => array_column($unitRows, 'inconveniences'),
                'entrapments'    => array_column($unitRows, 'entrapments'),
                'internal'       => array_column($unitRows, 'internal'),
                'totals'         => array_column($unitRows, 'total'),
                'downtimeMins'   => array_column($unitRows, 'total_downtime_mins'),
            ];
        }

        // Tren bulanan 12 bulan terakhir (lintas seluruh histori yang tercatat)
        $allHistory = ElevatorCallback::query()
            ->orderBy('date_of_breakdown', 'asc')
            ->get();

        $monthlyTrend = $allHistory
            ->groupBy(fn ($r) => $r->date_of_breakdown?->format('Y-m') ?: 'unknown')
            ->reject(fn ($grp, $ym) => $ym === 'unknown')
            ->sortKeys()
            ->take(-12)
            ->map(function ($grp, $ym) {
                $dt = Carbon::createFromFormat('Y-m', $ym);
                $durs = $grp->map(fn ($r) => $r->duration_minutes)->filter(fn ($m) => $m !== null);
                $totalMins = (int) $durs->sum();

                return [
                    'ym'                  => $ym,
                    'label'               => $dt->translatedFormat('M Y'),
                    'full_label'          => $dt->translatedFormat('F Y'),
                    'schindler'           => $grp->where('brand', 'schindler')->count(),
                    'hyundai'             => $grp->where('brand', 'hyundai')->count(),
                    'breakdowns'          => $grp->where('category', 'BREAKDOWNS')->count(),
                    'inconveniences'      => $grp->where('category', 'INCONVENIENCES')->count(),
                    'entrapments'         => $grp->where('category', 'ENTRAPMENTS')->count(),
                    'internal'            => $grp->where('category', 'Internal Problem')->count(),
                    'total'               => $grp->count(),
                    'total_downtime_mins' => $totalMins,
                    'total_downtime_label'=> $durs->count() > 0 ? $this->formatMinutesLabel($totalMins) : '—',
                ];
            })
            ->values();

        $allDurations = $items->map(fn ($r) => $r->duration_minutes)->filter(fn ($m) => $m !== null);
        $totalDowntimeAll = (int) $allDurations->sum();
        $avgDowntimeAll = $allDurations->count() > 0 ? (int) round($allDurations->avg()) : null;
        $overallHotspot = collect($rankingRows)->sortByDesc('count')->first();

        $summary = [
            'total'                => $items->count(),
            'breakdowns'           => $items->where('category', 'BREAKDOWNS')->count(),
            'inconveniences'       => $items->where('category', 'INCONVENIENCES')->count(),
            'entrapments'          => $items->where('category', 'ENTRAPMENTS')->count(),
            'internal'             => $items->where('category', 'Internal Problem')->count(),
            'schindler'            => $brandSummaries['schindler']['total'] ?? 0,
            'hyundai'              => $brandSummaries['hyundai']['total'] ?? 0,
            'total_downtime_label' => $allDurations->count() > 0 ? $this->formatMinutesLabel($totalDowntimeAll) : '—',
            'avg_duration'         => $this->formatMinutesLabel($avgDowntimeAll),
            'hotspot_unit'         => ($overallHotspot && $overallHotspot['count'] > 0) ? $overallHotspot['unit'] : '—',
            'hotspot_brand'        => ($overallHotspot && $overallHotspot['count'] > 0) ? $overallHotspot['brand'] : '',
            'hotspot_count'        => $overallHotspot['count'] ?? 0,
        ];

        $sortedDowntime = collect($rankingRows)
            ->sortByDesc(fn ($r) => [$r['minutes'], $r['count']])
            ->values();

        $chartData = [
            'monthlyTrend' => [
                'labels'        => $monthlyTrend->pluck('label')->values()->all(),
                'schindler'     => $monthlyTrend->pluck('schindler')->values()->all(),
                'hyundai'       => $monthlyTrend->pluck('hyundai')->values()->all(),
                'total'         => $monthlyTrend->pluck('total')->values()->all(),
                'downtimeHours' => $monthlyTrend->map(fn ($m) => round($m['total_downtime_mins'] / 60, 1))->values()->all(),
            ],
            'schindlerUnits' => $unitChartPayloads['schindler'],
            'hyundaiUnits'   => $unitChartPayloads['hyundai'],
            'downtimeRanking'=> [
                'labels'  => $sortedDowntime->pluck('label')->values()->all(),
                'minutes' => $sortedDowntime->pluck('minutes')->values()->all(),
                'counts'  => $sortedDowntime->pluck('count')->values()->all(),
                'colors'  => $sortedDowntime->pluck('color')->values()->all(),
            ],
            'categoryDoughnut' => [
                'labels' => ['BREAKDOWNS', 'INCONVENIENCES', 'ENTRAPMENTS', 'Internal Problem'],
                'counts' => [
                    $summary['breakdowns'],
                    $summary['inconveniences'],
                    $summary['entrapments'],
                    $summary['internal'],
                ],
                'colors' => ['#ef4444', '#f59e0b', '#c084fc', '#38bdf8'],
            ],
        ];

        return view('callback-report.summary', [
            'brands'           => $brands,
            'categories'       => $categories,
            'filters'          => $filters,
            'availablePeriods' => $availablePeriods,
            'summary'          => $summary,
            'brandSummaries'   => $brandSummaries,
            'monthlyTrend'     => $monthlyTrend->reverse()->values(),
            'chartData'        => $chartData,
            'canManage'        => $user->canManageCallbackReport(),
            'canInput'         => $user->canInputCallbackReport(),
            'isSuperAdmin'     => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Helper render listing bergaya Corrective Maintenance Log (4 section: BREAKDOWNS, INCONVENIENCES, ENTRAPMENTS, Internal Problem).
     */
    protected function renderListing(Request $request, ?string $forcedBrand = null)
    {
        $user = Auth::user();
        $brands = ElevatorCallback::brands();
        $categories = ElevatorCallback::categories();

        $selectedBrand = $forcedBrand;
        if (! $selectedBrand && $request->filled('brand') && $request->input('brand') !== 'all') {
            $selectedBrand = ElevatorCallback::resolveBrandKey($request->input('brand'));
        }

        [$availablePeriods, $periode] = $this->resolvePeriodContext($request, $selectedBrand);

        $filters = [
            'brand'         => $selectedBrand ?? 'all',
            'periode'       => $periode,
            'category'      => $request->query('category', 'all'),
            'elevator_unit' => $request->query('elevator_unit', 'all'),
            'search'        => $request->query('search'),
        ];

        $items = ElevatorCallback::with(['user', 'updater'])
            ->filter($filters)
            ->orderBy('date_of_breakdown', 'asc')
            ->orderBy('time_out_of_service', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Kelompokkan ke 4 section persis template Excel (BREAKDOWNS, INCONVENIENCES, ENTRAPMENTS, Internal Problem)
        $groupedCallbacks = [];
        foreach ($categories as $catKey => $catMeta) {
            if ($filters['category'] !== 'all' && $filters['category'] !== $catKey) {
                continue;
            }
            $groupedCallbacks[$catKey] = [
                'meta' => $catMeta,
                'rows' => $items->where('category', $catKey)->values(),
            ];
        }

        // Daftar unit elevator resmi untuk filter dropdown (Schindler & Hyundai)
        $elevatorUnits = collect(ElevatorCallback::allowedUnits($selectedBrand));

        // Hitung ringkasan KPI
        $durations = $items->map(fn ($r) => $r->duration_minutes)->filter(fn ($m) => $m !== null);
        $avgDurationMins = $durations->count() > 0 ? (int) round($durations->avg()) : null;

        $summary = [
            'total'          => $items->count(),
            'breakdowns'     => $items->where('category', 'BREAKDOWNS')->count(),
            'inconveniences' => $items->where('category', 'INCONVENIENCES')->count(),
            'entrapments'    => $items->where('category', 'ENTRAPMENTS')->count(),
            'internal'       => $items->where('category', 'Internal Problem')->count(),
            'schindler'      => $items->where('brand', 'schindler')->count(),
            'hyundai'        => $items->where('brand', 'hyundai')->count(),
            'avg_duration'   => $avgDurationMins !== null
                ? (intdiv($avgDurationMins, 60) > 0 ? intdiv($avgDurationMins, 60) . 'j ' . ($avgDurationMins % 60) . 'm' : ($avgDurationMins % 60) . ' mnt')
                : '—',
        ];

        // Ringkasan per sub-grup merk (Schindler & Hyundai)
        $brandStats = [];
        foreach ($brands as $bKey => $bMeta) {
            $bQuery = ElevatorCallback::where('brand', $bKey);
            if ($periode && $periode !== 'all' && preg_match('/^\d{4}-\d{2}$/', $periode)) {
                [$y, $m] = array_map('intval', explode('-', $periode));
                $bQuery->whereYear('date_of_breakdown', $y)->whereMonth('date_of_breakdown', $m);
            }
            $brandStats[$bKey] = [
                'meta'       => $bMeta,
                'count'      => (clone $bQuery)->count(),
                'breakdowns' => (clone $bQuery)->where('category', 'BREAKDOWNS')->count(),
            ];
        }

        return view('callback-report.index', [
            'items'            => $items,
            'groupedCallbacks' => $groupedCallbacks,
            'brands'           => $brands,
            'brandStats'       => $brandStats,
            'categories'       => $categories,
            'forcedBrand'      => $forcedBrand,
            'selectedBrand'    => $selectedBrand,
            'activeBrandMeta'  => $selectedBrand ? ($brands[$selectedBrand] ?? null) : null,
            'filters'          => $filters,
            'availablePeriods' => $availablePeriods,
            'elevatorUnits'    => $elevatorUnits,
            'summary'          => $summary,
            'canManage'        => $user->canManageCallbackReport(),
            'canInput'         => $user->canInputCallbackReport(),
            'isSuperAdmin'     => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Form input Call Back baru (Teknisi, SPV, Super Admin).
     */
    public function create(Request $request)
    {
        $this->authorizeInput();

        $user = Auth::user();
        $brands = ElevatorCallback::brands();
        $requestedBrand = ElevatorCallback::resolveBrandKey($request->query('brand')) ?? 'schindler';

        $callback = new ElevatorCallback([
            'brand'                     => $requestedBrand,
            'category'                  => 'BREAKDOWNS',
            'date_of_breakdown'         => today(),
            'date_of_repair_completion' => today(),
            'division'                  => 'Kempinski Private Residences',
            'dept'                      => 'E&M',
        ]);

        return view('callback-report.create', [
            'callback'       => $callback,
            'brands'         => $brands,
            'categories'     => ElevatorCallback::categories(),
            'defaultBrand'   => $requestedBrand,
            'canManage'      => $user->canManageCallbackReport(),
            'isTeknisi'      => $user->role === 'teknisi',
            'isManualMode'   => false,
        ]);
    }

    /**
     * Simpan Call Back baru (Teknisi hanya tanggal hari ini; SPV & Super Admin bebas <= today).
     */
    public function store(Request $request)
    {
        $this->authorizeInput();

        $user = Auth::user();
        $isTeknisi = $user->role === 'teknisi';

        $validated = $this->validateCallback($request, $isTeknisi, false);
        $callback = $this->persistCallback($request, $validated, new ElevatorCallback(), false);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'redirect' => route('callback-report.show', $callback),
                'message'  => "Data Call Back Lift {$callback->brand_label} ({$callback->elevator_unit}) berhasil dicatat.",
            ]);
        }

        return redirect()->route('callback-report.brand', [
            'brand'   => $callback->brand,
            'periode' => $callback->date_of_breakdown->format('Y-m'),
        ])->with('success', "Data Call Back Lift {$callback->brand_label} ({$callback->elevator_unit}) berhasil disimpan.");
    }

    /**
     * Detail 1 kejadian Call Back + galeri 3 foto (Semua role).
     */
    public function show(ElevatorCallback $callback)
    {
        $this->authorizeView();
        $callback->load(['user', 'updater']);

        return view('callback-report.show', [
            'callback'  => $callback,
            'canManage' => Auth::user()->canManageCallbackReport(),
            'canInput'  => Auth::user()->canInputCallbackReport(),
        ]);
    }

    /**
     * Form edit kejadian Call Back berformat kolom Excel (HANYA SPV & Super Admin).
     */
    public function edit(ElevatorCallback $callback)
    {
        $this->authorizeManage();

        return view('callback-report.edit', [
            'callback'     => $callback,
            'brands'       => ElevatorCallback::brands(),
            'categories'   => ElevatorCallback::categories(),
            'defaultBrand' => $callback->brand,
            'canManage'    => true,
            'isTeknisi'    => false,
            'isManualMode' => $callback->is_manual_backdate,
        ]);
    }

    /**
     * Perbarui data kejadian Call Back (HANYA SPV & Super Admin — mendukung form lengkap & inline edit spreadsheet).
     */
    public function update(Request $request, ElevatorCallback $callback)
    {
        $this->authorizeManage();

        $validated = $this->validateCallback($request, false, true);
        $this->persistCallback($request, $validated, $callback, $callback->is_manual_backdate);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'redirect' => route('callback-report.brand', [
                    'brand'   => $callback->brand,
                    'periode' => $callback->date_of_breakdown->format('Y-m'),
                ]),
                'message'  => "Data Call Back Lift {$callback->brand_label} ({$callback->elevator_unit}) berhasil diperbarui.",
            ]);
        }

        return redirect()->route('callback-report.brand', [
            'brand'   => $callback->brand,
            'periode' => $callback->date_of_breakdown->format('Y-m'),
        ])->with('success', "Data Call Back Lift {$callback->brand_label} ({$callback->elevator_unit}) berhasil diperbarui.");
    }

    /**
     * Hapus data kejadian Call Back (HANYA SPV & Super Admin).
     */
    public function destroy(ElevatorCallback $callback)
    {
        $this->authorizeManage();

        $brand = $callback->brand;
        $periode = $callback->date_of_breakdown?->format('Y-m') ?: now()->format('Y-m');
        $unit = $callback->elevator_unit;

        foreach (['picture_1', 'picture_2', 'picture_3'] as $picField) {
            if ($callback->$picField) {
                Storage::disk('public')->delete($callback->$picField);
            }
        }

        $callback->delete();

        return redirect()->route('callback-report.brand', ['brand' => $brand, 'periode' => $periode])
            ->with('success', "Kejadian Call Back ({$unit}) berhasil dihapus permanen.");
    }

    /**
     * Ekspor Laporan Call Back Report ke Microsoft Excel (.xls) sesuai template terlampir (Semua role).
     */
    public function exportExcel(Request $request)
    {
        $this->authorizeView();

        [$groupedCallbacks, $periodLabel, $brandMeta, $endOfPeriodDate, $items] = $this->buildReportDataset($request);

        $brandSlug = $brandMeta ? $brandMeta['key'] : 'semua_lift';
        $periodeFile = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('periode', ''))
            ? $request->query('periode')
            : now()->format('Y-m');
        $filename = 'CallBack_Report_' . ucfirst($brandSlug) . '_' . $periodeFile . '.xls';

        return response()->view('callback-report.export-excel', compact(
            'groupedCallbacks',
            'periodLabel',
            'brandMeta',
            'endOfPeriodDate',
            'items'
        ))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }

    /**
     * Ekspor Laporan Call Back Report ke PDF / Cetak A4 Landscape persis template terlampir (Semua role).
     */
    public function exportPdf(Request $request)
    {
        $this->authorizeView();

        [$groupedCallbacks, $periodLabel, $brandMeta, $endOfPeriodDate, $items] = $this->buildReportDataset($request);

        return view('callback-report.export-pdf', compact(
            'groupedCallbacks',
            'periodLabel',
            'brandMeta',
            'endOfPeriodDate',
            'items'
        ));
    }

    /**
     * Form Input Manual 1 per 1 Kejadian Call Back Terlewat (KHUSUS Super Admin).
     */
    public function manualCreate(Request $request)
    {
        $this->authorizeSuperAdmin();

        $brands = ElevatorCallback::brands();
        $requestedBrand = ElevatorCallback::resolveBrandKey($request->query('brand')) ?? 'schindler';
        $defaultDate = $request->query('date', now()->subDay()->toDateString());
        if (strtotime($defaultDate) > strtotime(today()->toDateString())) {
            $defaultDate = today()->toDateString();
        }

        $callback = new ElevatorCallback([
            'brand'                     => $requestedBrand,
            'category'                  => 'BREAKDOWNS',
            'date_of_breakdown'         => $defaultDate,
            'date_of_repair_completion' => $defaultDate,
            'division'                  => 'Kempinski Private Residences',
            'dept'                      => 'E&M',
        ]);

        return view('callback-report.manual', [
            'callback'       => $callback,
            'brands'         => $brands,
            'categories'     => ElevatorCallback::categories(),
            'defaultBrand'   => $requestedBrand,
            'canManage'      => true,
            'isTeknisi'      => false,
            'isManualMode'   => true,
        ]);
    }

    /**
     * Simpan Input Manual 1 per 1 Kejadian Terlewat (KHUSUS Super Admin).
     */
    public function manualStore(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $this->validateCallback($request, false, false);
        $callback = $this->persistCallback($request, $validated, new ElevatorCallback(), true);

        return redirect()->route('callback-report.manual', [
            'brand' => $callback->brand,
            'date'  => $callback->date_of_breakdown->toDateString(),
        ])->with('success', "Kejadian terlewat tanggal {$callback->date_of_breakdown->format('d/m/Y')} ({$callback->brand_label} - {$callback->elevator_unit}) berhasil disimpan.");
    }

    /**
     * Halaman Bulk Input History dari File Excel (KHUSUS Super Admin).
     */
    public function bulkCreate(Request $request)
    {
        $this->authorizeSuperAdmin();

        return view('callback-report.bulk', [
            'brands'       => ElevatorCallback::brands(),
            'defaultBrand' => ElevatorCallback::resolveBrandKey($request->query('brand')) ?? 'schindler',
            'currentYear'  => (int) date('Y'),
            'currentMonth' => (int) date('n'),
        ]);
    }

    /**
     * Unduh Template Excel (.xlsx) resmi untuk Bulk Input Call Back Report (KHUSUS Super Admin).
     */
    public function downloadBulkTemplate(Request $request, ExcelReaderService $excelReader)
    {
        $this->authorizeSuperAdmin();

        $brand = ElevatorCallback::resolveBrandKey($request->query('brand')) ?? 'schindler';
        $year = (int) $request->query('year', date('Y'));
        $month = (int) $request->query('month', date('n'));
        if ($month < 1 || $month > 12) {
            $month = (int) date('n');
        }

        $xlsx = $excelReader->generateCallbackTemplateXlsx($brand, $year, $month);
        $filename = sprintf('Template_CallBack_Report_%s_%04d_%02d.xlsx', ucfirst($brand), $year, $month);

        return response($xlsx, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Proses Import File Excel History Call Back (KHUSUS Super Admin).
     * Mendukung format template Corrective Maintenance Log resmi (.xlsx / .xls / .csv).
     */
    public function bulkStore(Request $request, ExcelReaderService $excelReader)
    {
        $this->authorizeSuperAdmin();

        $request->validate([
            'brand'              => ['required', 'string', Rule::in(array_keys(ElevatorCallback::brands()))],
            'default_month'      => ['required', 'integer', 'min:1', 'max:12'],
            'default_year'       => ['required', 'integer', 'min:2015', 'max:' . (date('Y') + 2)],
            'override_period'    => ['nullable', 'boolean'],
            'skip_duplicates'    => ['nullable', 'boolean'],
            'file'               => ['required', 'file', 'max:10240'],
        ], [
            'brand.required' => 'Sub-grup Elevator (Schindler / Hyundai) wajib dipilih.',
            'file.required'  => 'Silakan pilih file Excel (.xlsx, .xls, atau .csv) terlebih dahulu.',
            'file.max'       => 'Ukuran file maksimal 10 MB.',
        ]);

        $brand = $request->input('brand');
        $defaultYear = (int) $request->input('default_year');
        $defaultMonth = (int) $request->input('default_month');
        $skipDuplicates = $request->boolean('skip_duplicates', true);

        $file = $request->file('file');
        try {
            $rows = $excelReader->parse($file->getRealPath(), $file->getClientOriginalName());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Gagal membaca file Excel: ' . $e->getMessage()])->withInput();
        }

        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File Excel kosong atau tidak memiliki cukup baris data.'])->withInput();
        }

        // Deteksi periode bulan/tahun dari isi file (misal "NOVEMBER 2026" di Row 5), kecuali user mengunci periode form
        if (! $request->boolean('override_period')) {
            $detectedPeriod = ExcelReaderService::detectMonthYearFromRows($rows);
            if ($detectedPeriod) {
                $defaultYear = $detectedPeriod['year'];
                $defaultMonth = $detectedPeriod['month'];
            }
        }

        // Kop laporan seragam: Kempinski Private Residences & Dept E&M
        $division = 'Kempinski Private Residences';
        $dept = 'E&M';

        // Cari baris Header Kolom Tabel (mengandung Date of Breakdown / Description of Malfunction / Elevator)
        $headerIdx = null;
        for ($i = 0; $i < min(count($rows), 20); $i++) {
            $rowJoined = strtolower(implode(' | ', $rows[$i] ?? []));
            if (
                str_contains($rowJoined, 'description')
                || str_contains($rowJoined, 'breakdown')
                || (str_contains($rowJoined, 'elevator') && str_contains($rowJoined, 'ticket'))
            ) {
                $headerIdx = $i;
                break;
            }
        }

        if ($headerIdx === null) {
            return back()->withErrors([
                'file' => 'Baris header tabel (No, No. Ticket, Date of Breakdown, Elevator, Description of Malfunction...) tidak ditemukan di file Excel. Silakan unduh dan gunakan template yang tersedia.',
            ])->withInput();
        }

        // Pemetaan index kolom dinamis berdasarkan header baris tersebut
        $headerRow = $rows[$headerIdx];
        $colMap = [
            'no'          => 0,
            'no_ticket'   => 1,
            'date_down'   => 2,
            'elevator'    => 3,
            'description' => 4,
            'indicator'   => 5,
            'error_code'  => 6,
            'time_out'    => 7,
            'time_return' => 8,
            'date_repair' => 9,
            'action'      => 10,
            'pic_kpr'     => 11,
            'pic_bsl'     => 12,
            'category'    => null,
            'brand'       => null,
        ];

        foreach ($headerRow as $idx => $hdr) {
            $h = strtolower(preg_replace('/\s+/', ' ', trim((string) $hdr)));
            if ($h === 'no') {
                $colMap['no'] = $idx;
            } elseif (str_contains($h, 'ticket')) {
                $colMap['no_ticket'] = $idx;
            } elseif (str_contains($h, 'date of breakdown') || $h === 'tanggal') {
                $colMap['date_down'] = $idx;
            } elseif ($h === 'elevator' || str_contains($h, 'unit')) {
                $colMap['elevator'] = $idx;
            } elseif (str_contains($h, 'malfunction') || str_contains($h, 'description')) {
                $colMap['description'] = $idx;
            } elseif (str_contains($h, 'indicator')) {
                $colMap['indicator'] = $idx;
            } elseif (str_contains($h, 'error code')) {
                $colMap['error_code'] = $idx;
            } elseif (str_contains($h, 'out of service') || str_contains($h, 'time out')) {
                $colMap['time_out'] = $idx;
            } elseif (str_contains($h, 'return to service') || str_contains($h, 'time return')) {
                $colMap['time_return'] = $idx;
            } elseif (str_contains($h, 'completion') || str_contains($h, 'repair')) {
                $colMap['date_repair'] = $idx;
            } elseif (str_contains($h, 'corrective') || str_contains($h, 'action')) {
                $colMap['action'] = $idx;
            } elseif (str_contains($h, 'pic kpr')) {
                $colMap['pic_kpr'] = $idx;
            } elseif (str_contains($h, 'pic bsl') || str_contains($h, 'pic hyundai') || str_contains($h, 'pic vendor')) {
                $colMap['pic_bsl'] = $idx;
            } elseif (str_contains($h, 'category') || str_contains($h, 'kategori')) {
                $colMap['category'] = $idx;
            } elseif (str_contains($h, 'brand') || str_contains($h, 'merk')) {
                $colMap['brand'] = $idx;
            }
        }

        $currentCategory = 'BREAKDOWNS';
        $importedCount = 0;
        $skippedDuplicateCount = 0;
        $importedDates = [];

        for ($i = $headerIdx + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (! is_array($row) || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $firstNonEmpty = '';
            for ($c = 0; $c <= 3; $c++) {
                if (trim((string) ($row[$c] ?? '')) !== '') {
                    $firstNonEmpty = trim((string) $row[$c]);
                    break;
                }
            }

            $rowJoinedLower = strtolower(implode(' ', $row));

            // Stop jika menyentuh area footer tanda tangan Excel
            if (
                preg_match('/^(jakarta,|prepared by|acknowledge by|spv engineering|chief engineering|asst\.?\s*manager)/i', $firstNonEmpty)
                || str_contains($rowJoinedLower, 'prepared by')
                || str_contains($rowJoinedLower, 'acknowledge by')
            ) {
                break;
            }

            // Cek apakah baris adalah header section kategori: BREAKDOWNS / INCONVENIENCES / ENTRAPMENTS / Internal Problem
            $maybeCategory = ElevatorCallback::resolveCategory($row[0] ?? '');
            $elevatorVal = trim((string) ($row[$colMap['elevator']] ?? ''));
            $descVal = trim((string) ($row[$colMap['description']] ?? ''));

            if ($maybeCategory && $elevatorVal === '' && $descVal === '') {
                $currentCategory = $maybeCategory;
                continue;
            }

            // Baris valid harus memiliki minimal unit elevator dan deskripsi kerusakan
            if ($elevatorVal === '' && $descVal === '') {
                continue;
            }
            if ($descVal === '' && $elevatorVal !== '') {
                $descVal = '-';
            }

            $dateDown = ExcelReaderService::parseCallbackDate($row[$colMap['date_down']] ?? null, $defaultYear, $defaultMonth);
            if (! $dateDown) {
                continue;
            }

            $dateRepair = ExcelReaderService::parseCallbackDate($row[$colMap['date_repair']] ?? null, $defaultYear, $defaultMonth) ?? $dateDown;
            $timeOut = ExcelReaderService::parseTime($row[$colMap['time_out']] ?? null);
            $timeReturn = ExcelReaderService::parseTime($row[$colMap['time_return']] ?? null);

            $rowCategory = $currentCategory;
            if ($colMap['category'] !== null && trim((string) ($row[$colMap['category']] ?? '')) !== '') {
                $rowCategory = ElevatorCallback::resolveCategory($row[$colMap['category']]) ?? $currentCategory;
            }

            $rowBrand = $brand;
            if ($colMap['brand'] !== null && trim((string) ($row[$colMap['brand']] ?? '')) !== '') {
                $rowBrand = ElevatorCallback::resolveBrandKey($row[$colMap['brand']]) ?? $brand;
            }

            $elevatorVal = ElevatorCallback::normalizeUnit($rowBrand, $elevatorVal);

            $ticketVal = $this->nullableTrim($row[$colMap['no_ticket']] ?? null);
            $indicatorVal = $this->nullableTrim($row[$colMap['indicator']] ?? null);
            $errorCodeVal = $this->nullableTrim($row[$colMap['error_code']] ?? null);
            $actionVal = $this->nullableTrim($row[$colMap['action']] ?? null);
            $picKprVal = $this->nullableTrim($row[$colMap['pic_kpr']] ?? null);
            $picBslVal = $this->nullableTrim($row[$colMap['pic_bsl']] ?? null);

            if ($skipDuplicates) {
                $dupQuery = ElevatorCallback::where('brand', $rowBrand)
                    ->whereDate('date_of_breakdown', $dateDown)
                    ->where('elevator_unit', $elevatorVal)
                    ->where('description_of_malfunction', $descVal);

                if ($timeOut !== null) {
                    $dupQuery->where('time_out_of_service', $timeOut);
                }
                if ($dupQuery->exists()) {
                    $skippedDuplicateCount++;
                    continue;
                }
            }

            ElevatorCallback::create([
                'user_id'                   => Auth::id(),
                'updated_by'                => Auth::id(),
                'brand'                     => $rowBrand,
                'category'                  => $rowCategory,
                'no_ticket'                 => $ticketVal,
                'date_of_breakdown'         => $dateDown,
                'elevator_unit'             => $elevatorVal ?: '-',
                'description_of_malfunction'=> $descVal,
                'indicator_at_panel'        => $indicatorVal,
                'error_code'                => $errorCodeVal,
                'time_out_of_service'       => $timeOut,
                'time_of_return_to_service' => $timeReturn,
                'date_of_repair_completion' => $dateRepair,
                'type_of_corrective_action' => $actionVal,
                'pic_kpr'                   => $picKprVal,
                'pic_bsl'                   => $picBslVal,
                'division'                  => $division,
                'dept'                      => $dept,
                'is_manual_backdate'        => true,
            ]);

            $importedCount++;
            $importedDates[] = $dateDown;
        }

        if ($importedCount === 0 && $skippedDuplicateCount === 0) {
            return back()->withErrors([
                'file' => 'Tidak ada baris data Call Back yang valid di dalam file Excel. Pastikan kolom Elevator, Date of Breakdown, dan Description of Malfunction terisi.',
            ])->withInput();
        }

        $targetPeriode = count($importedDates) > 0
            ? substr(min($importedDates), 0, 7)
            : sprintf('%04d-%02d', $defaultYear, $defaultMonth);

        $brandLabel = ElevatorCallback::brands()[$brand]['label'] ?? ucfirst($brand);
        $msg = "Bulk Input Berhasil: {$importedCount} kejadian Call Back Lift {$brandLabel} berhasil diimpor ke sistem.";
        if ($skippedDuplicateCount > 0) {
            $msg .= " ({$skippedDuplicateCount} baris identik dilewati untuk mencegah duplikasi).";
        }

        return redirect()->route('callback-report.brand', [
            'brand'   => $brand,
            'periode' => $targetPeriode,
        ])->with('success', $msg);
    }

    /**
     * Siapkan dataset terkelompok untuk Export Excel & PDF sesuai template Corrective Maintenance Log.
     */
    protected function buildReportDataset(Request $request): array
    {
        $brands = ElevatorCallback::brands();
        $categories = ElevatorCallback::categories();

        $selectedBrand = null;
        if ($request->filled('brand') && $request->input('brand') !== 'all') {
            $selectedBrand = ElevatorCallback::resolveBrandKey($request->input('brand'));
        }

        $periode = $request->query('periode', now()->format('Y-m'));
        $filters = [
            'brand'         => $selectedBrand ?? 'all',
            'periode'       => $periode,
            'category'      => $request->query('category', 'all'),
            'elevator_unit' => $request->query('elevator_unit', 'all'),
            'search'        => $request->query('search'),
        ];

        $items = ElevatorCallback::with(['user', 'updater'])
            ->filter($filters)
            ->orderBy('date_of_breakdown', 'asc')
            ->orderBy('time_out_of_service', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $groupedCallbacks = [];
        foreach ($categories as $catKey => $catMeta) {
            if ($filters['category'] !== 'all' && $filters['category'] !== $catKey) {
                continue;
            }
            $groupedCallbacks[$catKey] = [
                'meta' => $catMeta,
                'rows' => $items->where('category', $catKey)->values(),
            ];
        }

        if ($periode && $periode !== 'all' && preg_match('/^(\d{4})-(\d{2})$/', $periode, $m)) {
            $cDate = Carbon::createFromDate((int) $m[1], (int) $m[2], 1);
            $periodLabel = strtoupper($cDate->locale('en')->format('F Y'));
            $endOfPeriodDate = $cDate->copy()->endOfMonth();
        } else {
            $periodLabel = 'ALL PERIODS';
            $endOfPeriodDate = now();
        }

        $brandMeta = $selectedBrand ? ($brands[$selectedBrand] ?? null) : null;

        return [$groupedCallbacks, $periodLabel, $brandMeta, $endOfPeriodDate, $items];
    }

    /**
     * Validasi payload form create, edit, inline edit, dan manual backdate.
     */
    protected function validateCallback(Request $request, bool $restrictTeknisiToday = false, bool $isUpdate = false): array
    {
        $resolvedBrand = ElevatorCallback::resolveBrandKey($request->input('brand'));
        if ($resolvedBrand) {
            $request->merge(['brand' => $resolvedBrand]);
        }

        if ($request->filled('elevator_unit')) {
            $request->merge([
                'elevator_unit' => ElevatorCallback::normalizeUnit($resolvedBrand, $request->input('elevator_unit')),
            ]);
        }

        $rawCat = $request->input('category');
        if ($resolvedCat = ElevatorCallback::resolveCategory($rawCat)) {
            $request->merge(['category' => $resolvedCat]);
        }

        // Normalisasi format jam "16.00" atau "16:00"
        foreach (['time_out_of_service', 'time_of_return_to_service'] as $timeField) {
            if ($request->filled($timeField)) {
                $parsedTime = ExcelReaderService::parseTime($request->input($timeField));
                if ($parsedTime !== null) {
                    $request->merge([$timeField => $parsedTime]);
                }
            }
        }

        $dateRules = ['required', 'date'];
        if ($restrictTeknisiToday) {
            $dateRules[] = 'date_equals:' . today()->toDateString();
        } else {
            $dateRules[] = 'before_or_equal:today';
        }

        $allowedUnits = ElevatorCallback::allowedUnits($resolvedBrand);

        $validated = $request->validate([
            'brand'                      => ['required', 'string', Rule::in(array_keys(ElevatorCallback::brands()))],
            'category'                   => ['required', 'string', Rule::in(array_keys(ElevatorCallback::categories()))],
            'no_ticket'                  => ['nullable', 'string', 'max:100'],
            'date_of_breakdown'          => $dateRules,
            'elevator_unit'              => ['required', 'string', 'max:120', Rule::in($allowedUnits)],
            'description_of_malfunction' => ['required', 'string', 'max:5000'],
            'indicator_at_panel'         => ['nullable', 'string', 'max:255'],
            'error_code'                 => ['nullable', 'string', 'max:150'],
            'time_out_of_service'        => ['nullable', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'time_of_return_to_service'  => ['nullable', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'date_of_repair_completion'  => ['nullable', 'date'],
            'type_of_corrective_action'  => ['nullable', 'string', 'max:5000'],
            'pic_kpr'                    => ['nullable', 'string', 'max:150'],
            'pic_bsl'                    => ['nullable', 'string', 'max:150'],
            'picture_1'                  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'picture_2'                  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'picture_3'                  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'brand.required'                      => 'Sub-grup Elevator (Schindler / Hyundai) wajib dipilih.',
            'category.required'                   => 'Kategori kejadian wajib dipilih.',
            'date_of_breakdown.required'          => 'Tanggal kejadian (Date of Breakdown) wajib diisi.',
            'date_of_breakdown.date_equals'       => 'Teknisi hanya dapat menginput kejadian Call Back untuk hari ini. Untuk tanggal terlewat, hubungi Super Admin.',
            'date_of_breakdown.before_or_equal'   => 'Tanggal kejadian tidak boleh melebihi hari ini.',
            'elevator_unit.required'              => 'Unit Elevator wajib dipilih.',
            'elevator_unit.in'                    => 'Unit Elevator tidak sesuai dengan sub-grup merk yang dipilih (' . implode(', ', $allowedUnits) . ').',
            'time_out_of_service.regex'           => 'Format Time Out of Service harus jam 24 jam (HH:MM), contoh 16:00.',
            'time_of_return_to_service.regex'     => 'Format Time of Return to Service harus jam 24 jam (HH:MM), contoh 18:42.',
            'description_of_malfunction.required' => 'Description of Malfunction wajib diisi.',
            'picture_1.image'                     => 'Picture 1 harus berupa gambar (jpg, png, webp).',
            'picture_2.image'                     => 'Picture 2 harus berupa gambar (jpg, png, webp).',
            'picture_3.image'                     => 'Picture 3 harus berupa gambar (jpg, png, webp).',
        ]);

        return $validated;
    }

    /**
     * Simpan atau perbarui model ElevatorCallback beserta 3 lampiran foto.
     */
    protected function persistCallback(Request $request, array $validated, ElevatorCallback $callback, bool $isManualBackdate): ElevatorCallback
    {
        $isNew = ! $callback->exists;
        if ($isNew) {
            $callback->user_id = Auth::id();
        }
        $callback->updated_by = Auth::id();

        $callback->brand = $validated['brand'];
        $callback->category = $validated['category'];
        $callback->no_ticket = $this->nullableTrim($validated['no_ticket'] ?? null);
        $callback->date_of_breakdown = $validated['date_of_breakdown'];
        $callback->elevator_unit = trim($validated['elevator_unit']);
        $callback->description_of_malfunction = trim($validated['description_of_malfunction']);
        $callback->indicator_at_panel = $this->nullableTrim($validated['indicator_at_panel'] ?? null);
        $callback->error_code = $this->nullableTrim($validated['error_code'] ?? null);
        $callback->time_out_of_service = $this->nullableTrim($validated['time_out_of_service'] ?? null);
        $callback->time_of_return_to_service = $this->nullableTrim($validated['time_of_return_to_service'] ?? null);
        $callback->date_of_repair_completion = $validated['date_of_repair_completion'] ?? $validated['date_of_breakdown'];
        $callback->type_of_corrective_action = $this->nullableTrim($validated['type_of_corrective_action'] ?? null);
        $callback->pic_kpr = $this->nullableTrim($validated['pic_kpr'] ?? null);
        $callback->pic_bsl = $this->nullableTrim($validated['pic_bsl'] ?? null);
        $callback->division = 'Kempinski Private Residences';
        $callback->dept = 'E&M';
        $callback->is_manual_backdate = $isManualBackdate;

        foreach (['picture_1', 'picture_2', 'picture_3'] as $picField) {
            if ($request->boolean('remove_' . $picField) && ! $request->hasFile($picField)) {
                if ($callback->$picField) {
                    Storage::disk('public')->delete($callback->$picField);
                }
                $callback->$picField = null;
            } elseif ($request->hasFile($picField)) {
                if ($callback->$picField) {
                    Storage::disk('public')->delete($callback->$picField);
                }
                $callback->$picField = $this->handlePhotoUpload($request, $picField);
            }
        }

        $callback->save();

        return $callback;
    }

    protected function handlePhotoUpload(Request $request, string $field): ?string
    {
        $file = $request->file($field);
        if (! $file || ! $file->isValid()) {
            return null;
        }

        $folder = 'callbacks';
        Storage::disk('public')->makeDirectory($folder);

        if (extension_loaded('gd')) {
            try {
                $rawBytes = @file_get_contents($file->getRealPath());
                $src = $rawBytes ? @imagecreatefromstring($rawBytes) : false;
                if ($src !== false) {
                    $w = imagesx($src);
                    $h = imagesy($src);
                    $maxW = 1400;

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

                    $filename = $folder . '/' . $field . '_' . date('Ymd_His') . '_' . Str::random(6) . '.jpg';
                    ob_start();
                    imagejpeg($src, null, 85);
                    $jpegData = ob_get_clean();
                    imagedestroy($src);

                    if ($jpegData && strlen($jpegData) > 0) {
                        Storage::disk('public')->put($filename, $jpegData);

                        return $filename;
                    }
                }
            } catch (\Throwable $e) {
                // Fallback ke simpan langsung jika GD gagal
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
}
