<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    /**
     * Pastikan hanya role Super Admin dan Supervisor yang dapat mengelola data tenant
     */
    private function authorizeTenantManager(): void
    {
        $user = auth()->user();
        if (! $user || ! $user->canManageTenants()) {
            abort(403, 'Akses Ditolak: Fitur Kelola Tenant hanya dapat diakses oleh role Super Admin dan Supervisor.');
        }
    }

    /**
     * Tampilkan daftar tenant (Master Data Tenant)
     */
    public function index(Request $request)
    {
        $this->authorizeTenantManager();

        $search = $request->input('search');
        $lantai = $request->input('lantai');
        $status = $request->input('status', 'all');

        $query = Tenant::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_tenant', 'like', "%{$search}%")
                  ->orWhere('kode_tenant', 'like', "%{$search}%")
                  ->orWhere('nomor_unit', 'like', "%{$search}%")
                  ->orWhere('nomor_meter_listrik', 'like', "%{$search}%")
                  ->orWhere('nomor_meter_air', 'like', "%{$search}%");
            });
        }

        if (!empty($lantai) && $lantai !== 'all') {
            $query->where('lantai', $lantai);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $perPageInput = $request->input('per_page', 10);
        $perPage = ($perPageInput === 'all' || (int)$perPageInput >= 1000) ? 1000 : (int)$perPageInput;
        if ($perPage <= 0) {
            $perPage = 10;
        }

        $tenants = $query->orderByRaw('CAST(lantai AS UNSIGNED), lantai, nomor_unit')
                         ->orderBy('nama_tenant')
                         ->paginate($perPage)
                         ->withQueryString();

        $allLantai = Tenant::select('lantai')
            ->distinct()
            ->whereNotNull('lantai')
            ->orderByRaw('CAST(lantai AS UNSIGNED), lantai')
            ->pluck('lantai');

        $stats = [
            'total'    => Tenant::count(),
            'active'   => Tenant::where('is_active', true)->count(),
            'inactive' => Tenant::where('is_active', false)->count(),
        ];

        return view('billing.tenants.index', compact('tenants', 'allLantai', 'stats', 'search', 'lantai', 'status'));
    }

    /**
     * Form tambah tenant baru
     */
    public function create()
    {
        $this->authorizeTenantManager();

        return view('billing.tenants.create');
    }

    /**
     * Simpan tenant baru
     */
    public function store(Request $request)
    {
        $this->authorizeTenantManager();

        $validated = $request->validate([
            'nama_tenant'         => 'required|string|max:255',
            'kode_tenant'         => 'nullable|string|max:50|unique:tenants,kode_tenant',
            'lantai'              => 'required|string|max:50',
            'nomor_unit'          => 'nullable|string|max:50',
            'nomor_meter_listrik' => 'nullable|string|max:100',
            'nomor_meter_air'     => 'nullable|string|max:100',
            'faktor_kali_listrik' => 'nullable|numeric|min:0.0001',
            'faktor_kali_air'     => 'nullable|numeric|min:0.0001',
            'daya_listrik_va'     => 'nullable|integer|min:0',
            'daya_listrik'        => 'nullable|numeric|min:0',
            'has_ev_charger'      => 'nullable|boolean',
            'daya_ev'             => 'nullable|numeric|min:0',
            'nomor_meter_ev'      => 'nullable|string|max:100',
            'kontak_person'       => 'nullable|string|max:255',
            'no_telepon'          => 'nullable|string|max:50',
            'email'               => 'nullable|email|max:255',
            'is_active'           => 'nullable|boolean',
            'catatan'             => 'nullable|string',
        ]);

        $validated['is_active']      = $request->has('is_active');
        $validated['has_ev_charger'] = $request->has('has_ev_charger');
        $validated['faktor_kali_listrik'] = $validated['faktor_kali_listrik'] ?? 1.0000;
        $validated['faktor_kali_air']     = $validated['faktor_kali_air'] ?? 1.0000;

        if ($request->filled('daya_listrik')) {
            $validated['daya_listrik']    = (float) $validated['daya_listrik'];
            $validated['daya_listrik_va'] = (int) round($validated['daya_listrik'] * 1000);
        } elseif ($request->filled('daya_listrik_va')) {
            $validated['daya_listrik_va'] = (int) $validated['daya_listrik_va'];
            $validated['daya_listrik']    = round($validated['daya_listrik_va'] / 1000, 2);
        }

        $tenant = Tenant::create($validated);

        return redirect()->route('billing.tenants.index')
            ->with('success', "Tenant '{$tenant->nama_tenant}' berhasil ditambahkan ke sistem.");
    }

    /**
     * Detail tenant & riwayat konsumsi listrik dan air (dengan navigasi unit berurutan dan opsi paginasi)
     */
    public function show(Tenant $tenant)
    {
        $this->authorizeTenantManager();

        // Ambil seluruh tenant terurut dari nomor terkecil terlebih dahulu (Lantai & Unit)
        $orderedTenants = Tenant::orderByRaw('CAST(lantai AS UNSIGNED), lantai, nomor_unit')
            ->get(['id', 'nama_tenant', 'lantai', 'nomor_unit', 'kode_tenant']);

        $totalTenants  = $orderedTenants->count();
        $currentIndex  = $orderedTenants->search(fn ($t) => $t->id === $tenant->id);
        $currentNumber = ($currentIndex !== false) ? $currentIndex + 1 : 1;

        $prevTenant  = ($currentIndex !== false && $currentIndex > 0) ? $orderedTenants->get($currentIndex - 1) : null;
        $nextTenant  = ($currentIndex !== false && $currentIndex < $totalTenants - 1) ? $orderedTenants->get($currentIndex + 1) : null;
        $firstTenant = $orderedTenants->first();
        $lastTenant  = $orderedTenants->last();

        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $distinctMonthExpr = $driver === 'sqlite'
            ? "COUNT(DISTINCT (periode_tahun || '-' || periode_bulan)) as total"
            : "COUNT(DISTINCT CONCAT(periode_tahun, '-', periode_bulan)) as total";

        $totalEnergyMonths = (int) ($tenant->energyReadings()
            ->reorder()
            ->selectRaw($distinctMonthExpr)
            ->value('total') ?? 0);

        $totalWaterMonths = (int) ($tenant->waterReadings()
            ->reorder()
            ->selectRaw($distinctMonthExpr)
            ->value('total') ?? 0);

        $energyReadings = $tenant->energyReadings()
            ->with(['user'])
            ->take(48)
            ->get();

        $waterReadings = $tenant->waterReadings()
            ->with(['user'])
            ->take(24)
            ->get();

        $showEvColumns = (bool) ($tenant->has_ev_charger || $energyReadings->where('meter_type', 'ev')->isNotEmpty());

        // Kelompokkan riwayat listrik berdasarkan periode (YYYY-MM) sehingga Reguler & EV berdampingan per bulan
        $groupedEnergy = $energyReadings
            ->groupBy(fn ($r) => sprintf('%04d-%02d', $r->periode_tahun, $r->periode_bulan))
            ->sortKeysDesc()
            ->take(24)
            ->values();

        $energyMonthlyRows = [];
        $groupedCount = $groupedEnergy->count();
        foreach ($groupedEnergy as $idx => $group) {
            $reg = $group->first(fn ($r) => ($r->meter_type ?? 'regular') !== 'ev');
            $ev  = $group->first(fn ($r) => ($r->meter_type ?? 'regular') === 'ev');
            $sample = $reg ?? $ev;

            $prevGroup = $idx + 1 < $groupedCount ? $groupedEnergy->get($idx + 1) : null;
            $prevReg = $prevGroup ? $prevGroup->first(fn ($r) => ($r->meter_type ?? 'regular') !== 'ev') : null;
            $prevEv  = $prevGroup ? $prevGroup->first(fn ($r) => ($r->meter_type ?? 'regular') === 'ev') : null;

            $regUse = $reg ? (float) $reg->pemakaian : null;
            $evUse  = $ev ? (float) $ev->pemakaian : null;
            $totUse = ($regUse !== null || $evUse !== null) ? round(($regUse ?? 0) + ($evUse ?? 0), 4) : null;

            $prevRegUse = $prevReg ? (float) $prevReg->pemakaian : null;
            $prevEvUse  = $prevEv ? (float) $prevEv->pemakaian : null;
            $prevTotUse = ($prevRegUse !== null || $prevEvUse !== null) ? round(($prevRegUse ?? 0) + ($prevEvUse ?? 0), 4) : null;

            $regDiff = ($regUse !== null && $prevRegUse !== null) ? round($regUse - $prevRegUse, 4) : null;
            $regPct  = $regDiff !== null ? ($prevRegUse > 0 ? round(($regDiff / $prevRegUse) * 100, 1) : ($regDiff > 0 ? 100.0 : 0.0)) : null;

            $evDiff = ($evUse !== null && $prevEvUse !== null) ? round($evUse - $prevEvUse, 4) : null;
            $evPct  = $evDiff !== null ? ($prevEvUse > 0 ? round(($evDiff / $prevEvUse) * 100, 1) : ($evDiff > 0 ? 100.0 : 0.0)) : null;

            $totDiff = ($totUse !== null && $prevTotUse !== null) ? round($totUse - $prevTotUse, 4) : null;
            $totPct  = $totDiff !== null ? ($prevTotUse > 0 ? round(($totDiff / $prevTotUse) * 100, 1) : ($totDiff > 0 ? 100.0 : 0.0)) : null;

            $energyMonthlyRows[] = (object) [
                'periode_label' => $sample->periode_label,
                'periode_short' => mb_substr($sample->nama_bulan, 0, 3) . ' ' . $sample->periode_tahun,
                'periode_tahun' => $sample->periode_tahun,
                'periode_bulan' => $sample->periode_bulan,
                'regular'       => $reg,
                'ev'            => $ev,
                'reg_diff'      => $regDiff,
                'reg_pct'       => $regPct,
                'ev_diff'       => $evDiff,
                'ev_pct'        => $evPct,
                'total_kwh'     => $totUse,
                'total_diff'    => $totDiff,
                'total_pct'     => $totPct,
                'tanggal_catat' => $reg?->tanggal_catat ?? $ev?->tanggal_catat,
                'petugas'       => $reg?->user?->name ?? $ev?->user?->name ?? '—',
            ];
        }

        // Hitung trend bulanan untuk Air
        $waterMonthlyRows = [];
        $waterCount = $waterReadings->count();
        foreach ($waterReadings as $idx => $wr) {
            $prevWr = $idx + 1 < $waterCount ? $waterReadings->get($idx + 1) : null;
            $wUse = (float) $wr->pemakaian;
            $prevWUse = $prevWr ? (float) $prevWr->pemakaian : null;
            $wDiff = $prevWUse !== null ? round($wUse - $prevWUse, 4) : null;
            $wPct  = $wDiff !== null ? ($prevWUse > 0 ? round(($wDiff / $prevWUse) * 100, 1) : ($wDiff > 0 ? 100.0 : 0.0)) : null;

            $waterMonthlyRows[] = (object) [
                'reading'       => $wr,
                'periode_label' => $wr->periode_label,
                'periode_short' => mb_substr($wr->nama_bulan, 0, 3) . ' ' . $wr->periode_tahun,
                'diff'          => $wDiff,
                'pct'           => $wPct,
            ];
        }

        return view('billing.tenants.show', compact(
            'tenant',
            'energyReadings',
            'waterReadings',
            'totalEnergyMonths',
            'totalWaterMonths',
            'showEvColumns',
            'energyMonthlyRows',
            'waterMonthlyRows',
            'orderedTenants',
            'totalTenants',
            'currentNumber',
            'prevTenant',
            'nextTenant',
            'firstTenant',
            'lastTenant'
        ));
    }

    /**
     * Form edit tenant
     */
    public function edit(Tenant $tenant)
    {
        $this->authorizeTenantManager();

        return view('billing.tenants.edit', compact('tenant'));
    }

    /**
     * Perbarui data tenant
     */
    public function update(Request $request, Tenant $tenant)
    {
        $this->authorizeTenantManager();

        $validated = $request->validate([
            'nama_tenant'         => 'required|string|max:255',
            'kode_tenant'         => 'nullable|string|max:50|unique:tenants,kode_tenant,' . $tenant->id,
            'lantai'              => 'required|string|max:50',
            'nomor_unit'          => 'nullable|string|max:50',
            'nomor_meter_listrik' => 'nullable|string|max:100',
            'nomor_meter_air'     => 'nullable|string|max:100',
            'faktor_kali_listrik' => 'nullable|numeric|min:0.0001',
            'faktor_kali_air'     => 'nullable|numeric|min:0.0001',
            'daya_listrik_va'     => 'nullable|integer|min:0',
            'daya_listrik'        => 'nullable|numeric|min:0',
            'has_ev_charger'      => 'nullable|boolean',
            'daya_ev'             => 'nullable|numeric|min:0',
            'nomor_meter_ev'      => 'nullable|string|max:100',
            'kontak_person'       => 'nullable|string|max:255',
            'no_telepon'          => 'nullable|string|max:50',
            'email'               => 'nullable|email|max:255',
            'is_active'           => 'nullable|boolean',
            'catatan'             => 'nullable|string',
        ]);

        $validated['is_active']      = $request->has('is_active');
        $validated['has_ev_charger'] = $request->has('has_ev_charger');
        $validated['faktor_kali_listrik'] = $validated['faktor_kali_listrik'] ?? 1.0000;
        $validated['faktor_kali_air']     = $validated['faktor_kali_air'] ?? 1.0000;

        if ($request->filled('daya_listrik')) {
            $validated['daya_listrik']    = (float) $validated['daya_listrik'];
            $validated['daya_listrik_va'] = (int) round($validated['daya_listrik'] * 1000);
        } elseif ($request->filled('daya_listrik_va')) {
            $validated['daya_listrik_va'] = (int) $validated['daya_listrik_va'];
            $validated['daya_listrik']    = round($validated['daya_listrik_va'] / 1000, 2);
        }

        $tenant->update($validated);

        // Sinkronkan perubahan daya ke pencatatan listrik periode aktif & ke depan
        // agar perhitungan minimum jam nyala (40 jam) dan ekspor tagihan langsung mengikuti daya terpasang terbaru.
        $activeSetting = \App\Models\BillingPeriodSetting::current();
        $activeYear    = (int) ($activeSetting->active_year ?? now()->year);
        $activeMonth   = (int) ($activeSetting->active_month ?? now()->month);

        if ($tenant->daya_listrik !== null) {
            \App\Models\TenantEnergyReading::where('tenant_id', $tenant->id)
                ->where(function ($q) {
                    $q->where('meter_type', 'regular')->orWhereNull('meter_type');
                })
                ->where(function ($q) use ($activeYear, $activeMonth) {
                    $q->where('periode_tahun', '>', $activeYear)
                      ->orWhere(function ($sub) use ($activeYear, $activeMonth) {
                          $sub->where('periode_tahun', $activeYear)
                              ->where('periode_bulan', '>=', $activeMonth);
                      });
                })
                ->update(['daya' => (float) $tenant->daya_listrik]);
        }

        if ($tenant->has_ev_charger && $tenant->daya_ev !== null) {
            \App\Models\TenantEnergyReading::where('tenant_id', $tenant->id)
                ->where('meter_type', 'ev')
                ->where(function ($q) use ($activeYear, $activeMonth) {
                    $q->where('periode_tahun', '>', $activeYear)
                      ->orWhere(function ($sub) use ($activeYear, $activeMonth) {
                          $sub->where('periode_tahun', $activeYear)
                              ->where('periode_bulan', '>=', $activeMonth);
                      });
                })
                ->update(['daya' => (float) $tenant->daya_ev]);
        }

        return redirect()->route('billing.tenants.index')
            ->with('success', "Data tenant '{$tenant->nama_tenant}' berhasil diperbarui (Daya & Min Jam Nyala 40 Jam ikut tersinkron).");
    }

    /**
     * Hapus tenant
     */
    public function destroy(Tenant $tenant)
    {
        $this->authorizeTenantManager();

        $nama = $tenant->nama_tenant;
        $tenant->delete();

        return redirect()->route('billing.tenants.index')
            ->with('success', "Tenant '{$nama}' berhasil dihapus dari sistem.");
    }
}
