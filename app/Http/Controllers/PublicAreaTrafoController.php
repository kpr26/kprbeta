<?php

namespace App\Http\Controllers;

use App\Models\PublicAreaTrafoReading;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicAreaTrafoController extends Controller
{
    /**
     * Pastikan role General Manager (GM) diblokir dari seluruh menu Trafo
     */
    protected function checkGmAccess(): void
    {
        if (auth()->check() && auth()->user()->isGm()) {
            abort(403, 'Akses ke menu Logsheet Trafo tidak diizinkan untuk role General Manager.');
        }
    }

    /**
     * Parse interval tanggal (maksimal 12 bulan / 366 hari)
     */
    protected function parseInterval(Request $request): array
    {
        $today = Carbon::today();
        $preset = $request->input('preset');

        if ($preset === '3m') {
            $startDate = $today->copy()->subMonths(3)->startOfDay();
            $endDate   = $today->copy()->endOfDay();
        } elseif ($preset === '6m') {
            $startDate = $today->copy()->subMonths(6)->startOfDay();
            $endDate   = $today->copy()->endOfDay();
        } elseif ($preset === '12m' || $preset === '1y') {
            $startDate = $today->copy()->subYear()->startOfDay();
            $endDate   = $today->copy()->endOfDay();
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate   = Carbon::parse($request->input('end_date'))->endOfDay();
        } elseif ($request->filled('period') || $request->filled('periode')) {
            $p = $request->input('period') ?: $request->input('periode');
            try {
                $d = Carbon::createFromFormat('Y-m', $p);
                $startDate = $d->copy()->startOfMonth();
                $endDate   = $d->copy()->endOfMonth();
            } catch (\Exception $e) {
                $startDate = $today->copy()->startOfMonth();
                $endDate   = $today->copy()->endOfMonth();
            }
        } elseif ($request->filled('year') && $request->filled('month')) {
            $d = Carbon::createFromDate((int)$request->input('year'), (int)$request->input('month'), 1);
            $startDate = $d->copy()->startOfMonth();
            $endDate   = $d->copy()->endOfMonth();
        } else {
            // Default: Bulan ini
            $startDate = $today->copy()->startOfMonth();
            $endDate   = $today->copy()->endOfDay();
        }

        if ($startDate->gt($endDate)) {
            $tmp = $startDate;
            $startDate = $endDate->copy()->startOfDay();
            $endDate = $tmp->endOfDay();
        }

        // Batasi rentang maksimal 12 bulan (366 hari)
        if ($startDate->diffInDays($endDate) > 366) {
            $startDate = $endDate->copy()->subDays(366)->startOfDay();
        }

        return [$startDate, $endDate];
    }

    /**
     * Tampilan Utama Sub Menu Trafo & Sistem Pendingin Ruangan
     */
    public function index(Request $request): View
    {
        $this->checkGmAccess();

        $today = Carbon::today();
        [$startDate, $endDate] = $this->parseInterval($request);
        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();
        $preset = $request->input('preset', '');
        $year  = (int) $startDate->year;
        $month = (int) $startDate->month;

        // Data hari ini & data sebelumnya untuk acuan
        $todayReading = PublicAreaTrafoReading::whereDate('tanggal', $today)->first();
        $prevReading  = PublicAreaTrafoReading::whereDate('tanggal', '<', $today)
            ->latest('tanggal')
            ->first();

        // Data riwayat rentang interval terpilih
        $rows = PublicAreaTrafoReading::with(['user', 'verifier'])
            ->forInterval($startDateStr, $endDateStr)
            ->orderBy('tanggal', 'desc')
            ->get();

        // Hitung Metrik Statistik & Threshold Alert
        $ascRows = $rows->sortBy('tanggal')->values();
        $chartLabels      = [];
        $chartTrafoA      = [];
        $chartTrafoB      = [];
        $chartSuhuRuang   = [];
        $chartTrafoACh1   = [];
        $chartTrafoACh2   = [];
        $chartTrafoACh3   = [];
        $chartTrafoBCh1   = [];
        $chartTrafoBCh2   = [];
        $chartTrafoBCh3   = [];
        $chartTrafoAStat  = [];
        $chartTrafoBStat  = [];
        $chartAcSetPoint  = [];

        $allTempsA = [];
        $allTempsB = [];
        $allSuhuRuang = [];
        $countTrip = 0;
        $countAlarm = 0;
        $countFanOn = 0;

        foreach ($ascRows as $r) {
            $chartLabels[] = $r->tanggal->translatedFormat('d M');

            $maxA = $r->maxSuhuTrafoA();
            $maxB = $r->maxSuhuTrafoB();
            $chartTrafoA[]     = $maxA !== null ? round($maxA, 1) : null;
            $chartTrafoB[]     = $maxB !== null ? round($maxB, 1) : null;
            $chartSuhuRuang[]  = $r->ac_suhu_ruangan !== null ? round($r->ac_suhu_ruangan, 1) : null;
            $chartTrafoACh1[]  = $r->trafo_a_suhu_ch1 !== null ? round((float) $r->trafo_a_suhu_ch1, 1) : null;
            $chartTrafoACh2[]  = $r->trafo_a_suhu_ch2 !== null ? round((float) $r->trafo_a_suhu_ch2, 1) : null;
            $chartTrafoACh3[]  = $r->trafo_a_suhu_ch3 !== null ? round((float) $r->trafo_a_suhu_ch3, 1) : null;
            $chartTrafoBCh1[]  = $r->trafo_b_suhu_ch1 !== null ? round((float) $r->trafo_b_suhu_ch1, 1) : null;
            $chartTrafoBCh2[]  = $r->trafo_b_suhu_ch2 !== null ? round((float) $r->trafo_b_suhu_ch2, 1) : null;
            $chartTrafoBCh3[]  = $r->trafo_b_suhu_ch3 !== null ? round((float) $r->trafo_b_suhu_ch3, 1) : null;
            $chartTrafoAStat[] = $r->trafo_a_status;
            $chartTrafoBStat[] = $r->trafo_b_status;
            $chartAcSetPoint[] = $r->ac_set_point_suhu !== null ? round((float) $r->ac_set_point_suhu, 1) : null;

            if ($maxA !== null) $allTempsA[] = $maxA;
            if ($maxB !== null) $allTempsB[] = $maxB;
            if ($r->ac_suhu_ruangan !== null) $allSuhuRuang[] = $r->ac_suhu_ruangan;

            $highest = max($maxA ?? 0, $maxB ?? 0);
            if ($highest >= 135.0) {
                $countTrip++;
            } elseif ($highest >= 120.0) {
                $countAlarm++;
            } elseif ($highest >= 90.0) {
                $countFanOn++;
            }
        }

        $avgSuhuA = count($allTempsA) ? round(array_sum($allTempsA) / count($allTempsA), 1) : null;
        $maxSuhuA = count($allTempsA) ? round(max($allTempsA), 1) : null;
        $minSuhuA = count($allTempsA) ? round(min($allTempsA), 1) : null;

        $avgSuhuB = count($allTempsB) ? round(array_sum($allTempsB) / count($allTempsB), 1) : null;
        $maxSuhuB = count($allTempsB) ? round(max($allTempsB), 1) : null;
        $minSuhuB = count($allTempsB) ? round(min($allTempsB), 1) : null;

        $avgSuhuRuang = count($allSuhuRuang) ? round(array_sum($allSuhuRuang) / count($allSuhuRuang), 1) : null;
        $maxSuhuRuang = count($allSuhuRuang) ? round(max($allSuhuRuang), 1) : null;
        $minSuhuRuang = count($allSuhuRuang) ? round(min($allSuhuRuang), 1) : null;

        $stats = [
            'total_hari'     => $rows->count(),
            'avg_suhu_a'     => $avgSuhuA,
            'max_suhu_a'     => $maxSuhuA,
            'min_suhu_a'     => $minSuhuA,
            'avg_suhu_b'     => $avgSuhuB,
            'max_suhu_b'     => $maxSuhuB,
            'min_suhu_b'     => $minSuhuB,
            'avg_suhu_ruang' => $avgSuhuRuang,
            'max_suhu_ruang' => $maxSuhuRuang,
            'min_suhu_ruang' => $minSuhuRuang,
            'count_trip'     => $countTrip,
            'count_alarm'    => $countAlarm,
            'count_fan_on'   => $countFanOn,
        ];

        $chartDetail = [
            'labels'       => $chartLabels,
            'trafoA'       => $chartTrafoA,
            'trafoB'       => $chartTrafoB,
            'suhuRuang'    => $chartSuhuRuang,
            'trafoACh1'    => $chartTrafoACh1,
            'trafoACh2'    => $chartTrafoACh2,
            'trafoACh3'    => $chartTrafoACh3,
            'trafoBCh1'    => $chartTrafoBCh1,
            'trafoBCh2'    => $chartTrafoBCh2,
            'trafoBCh3'    => $chartTrafoBCh3,
            'trafoAStatus' => $chartTrafoAStat,
            'trafoBStatus' => $chartTrafoBStat,
            'acSetPoint'   => $chartAcSetPoint,
        ];

        return view('public-area.trafo.index', compact(
            'todayReading',
            'prevReading',
            'rows',
            'stats',
            'chartLabels',
            'chartTrafoA',
            'chartTrafoB',
            'chartSuhuRuang',
            'chartDetail',
            'startDate',
            'endDate',
            'preset',
            'year',
            'month'
        ));
    }

    /**
     * Tampilan Form Input Logsheet Trafo
     */
    public function create(Request $request): View|RedirectResponse
    {
        $this->checkGmAccess();

        $canManage = auth()->user()->isSuperAdmin() || auth()->user()->isSupervisor() || auth()->user()->isAdmin();
        $targetDate = $request->input('tanggal', Carbon::today()->toDateString());

        if (! $canManage && $targetDate !== Carbon::today()->toDateString()) {
            return redirect()->route('public-area.trafo.index')
                ->with('warning', 'Teknisi hanya dapat mencatat untuk tanggal hari ini.');
        }

        $existing = PublicAreaTrafoReading::whereDate('tanggal', $targetDate)->first();
        if ($existing && ! auth()->user()->isSuperAdmin()) {
            return redirect()->route('public-area.trafo.show', $existing)
                ->with('status', 'Logsheet Trafo tanggal ini sudah dicatat. Hanya Super Admin yang dapat mengubah data yang sudah tersimpan.');
        }

        $reading = $existing ?? new PublicAreaTrafoReading(['tanggal' => $targetDate]);
        $prevReading = PublicAreaTrafoReading::whereDate('tanggal', '<', $targetDate)->latest('tanggal')->first();

        return view('public-area.trafo.create', [
            'reading'     => $reading,
            'prevReading' => $prevReading,
            'tanggal'     => $targetDate,
            'canManage'   => $canManage,
            'isEdit'      => (bool) $existing,
        ]);
    }

    /**
     * Simpan Data Pencatatan Trafo
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->checkGmAccess();

        $canManage = auth()->user()->isSuperAdmin() || auth()->user()->isSupervisor() || auth()->user()->isAdmin();
        $targetDate = $request->input('tanggal', Carbon::today()->toDateString());

        if (! $canManage && $targetDate !== Carbon::today()->toDateString()) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Teknisi hanya dapat mencatat untuk tanggal hari ini.'], 403);
            }
            return back()->withInput()->withErrors(['tanggal' => 'Teknisi hanya dapat mencatat untuk tanggal hari ini.']);
        }

        $rules = [
            'tanggal'            => 'required|date',
            // Trafo A
            'trafo_a_suhu_ch1'   => 'required|numeric|min:0|max:200',
            'trafo_a_suhu_ch2'   => 'required|numeric|min:0|max:200',
            'trafo_a_suhu_ch3'   => 'required|numeric|min:0|max:200',
            'trafo_a_status'     => 'required|string|in:Aktif,Non aktif',
            'trafo_a_noise'      => 'nullable|string|in:Normal,Abnormal',
            'trafo_a_vrt_status' => 'required|string|in:Normal,Abnormal',
            'trafo_a_vrt_mode'   => 'required|string|in:Auto,Manual',
            'trafo_a_foto_tcu'   => 'nullable|image|max:10240',
            'trafo_a_others'     => 'nullable|string|max:500',

            // Trafo B
            'trafo_b_suhu_ch1'   => 'required|numeric|min:0|max:200',
            'trafo_b_suhu_ch2'   => 'required|numeric|min:0|max:200',
            'trafo_b_suhu_ch3'   => 'required|numeric|min:0|max:200',
            'trafo_b_status'     => 'required|string|in:Aktif,Non aktif',
            'trafo_b_noise'      => 'nullable|string|in:Normal,Abnormal',
            'trafo_b_vrt_status' => 'required|string|in:Normal,Abnormal',
            'trafo_b_vrt_mode'   => 'required|string|in:Auto,Manual',
            'trafo_b_foto_tcu'   => 'nullable|image|max:10240',
            'trafo_b_others'     => 'nullable|string|max:500',

            // AC
            'ac_status'          => 'required|string|in:On,Off',
            'ac_mode'            => 'required|string|in:Auto,Cool,Dry,Fan',
            'ac_unit_beroperasi' => 'required|integer|in:1,2,3,4',
            'ac_set_point_suhu'  => 'required|numeric|min:10|max:40',
            'ac_suhu_ruangan'    => 'required|numeric|min:10|max:50',
            'ac_foto_remote'     => 'nullable|image|max:10240',
            'ac_others'          => 'nullable|string|max:500',

            'catatan'            => 'nullable|string|max:1000',
        ];

        $existing = PublicAreaTrafoReading::whereDate('tanggal', $targetDate)->first();

        if ($existing && ! auth()->user()->isSuperAdmin()) {
            $msg = 'Data logsheet Trafo tanggal ini sudah dicatat. Hanya Super Admin yang dapat mengubah data yang sudah tersimpan.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg], 403);
            }

            abort(403, $msg);
        }

        // Foto TCU A, B, dan Remote AC wajib diisi jika baru (belum pernah ada foto tersimpan)
        if (! $existing || ! $existing->trafo_a_foto_tcu) {
            $rules['trafo_a_foto_tcu'] = 'required|image|max:10240';
        }
        if (! $existing || ! $existing->trafo_b_foto_tcu) {
            $rules['trafo_b_foto_tcu'] = 'required|image|max:10240';
        }
        if (! $existing || ! $existing->ac_foto_remote) {
            $rules['ac_foto_remote'] = 'required|image|max:10240';
        }

        $validated = $request->validate($rules);

        $reading = $existing ?? new PublicAreaTrafoReading();
        $reading->tanggal            = $targetDate;
        $reading->user_id            = auth()->id();

        // Trafo A
        $reading->trafo_a_suhu_ch1   = $validated['trafo_a_suhu_ch1'];
        $reading->trafo_a_suhu_ch2   = $validated['trafo_a_suhu_ch2'];
        $reading->trafo_a_suhu_ch3   = $validated['trafo_a_suhu_ch3'];
        $reading->trafo_a_status     = $validated['trafo_a_status'];
        $reading->trafo_a_noise      = $validated['trafo_a_noise'] ?? 'Normal';
        $reading->trafo_a_vrt_status = $validated['trafo_a_vrt_status'];
        $reading->trafo_a_vrt_mode   = $validated['trafo_a_vrt_mode'];
        $reading->trafo_a_others     = $validated['trafo_a_others'] ?? null;

        // Trafo B
        $reading->trafo_b_suhu_ch1   = $validated['trafo_b_suhu_ch1'];
        $reading->trafo_b_suhu_ch2   = $validated['trafo_b_suhu_ch2'];
        $reading->trafo_b_suhu_ch3   = $validated['trafo_b_suhu_ch3'];
        $reading->trafo_b_status     = $validated['trafo_b_status'];
        $reading->trafo_b_noise      = $validated['trafo_b_noise'] ?? 'Normal';
        $reading->trafo_b_vrt_status = $validated['trafo_b_vrt_status'];
        $reading->trafo_b_vrt_mode   = $validated['trafo_b_vrt_mode'];
        $reading->trafo_b_others     = $validated['trafo_b_others'] ?? null;

        // AC
        $reading->ac_status          = $validated['ac_status'];
        $reading->ac_mode            = $validated['ac_mode'];
        $reading->ac_unit_beroperasi = (int) $validated['ac_unit_beroperasi'];
        $reading->ac_set_point_suhu  = $validated['ac_set_point_suhu'];
        $reading->ac_suhu_ruangan    = $validated['ac_suhu_ruangan'];
        $reading->ac_others          = $validated['ac_others'] ?? null;

        $reading->catatan            = $validated['catatan'] ?? null;

        // Upload Foto TCU Trafo A
        if ($request->hasFile('trafo_a_foto_tcu')) {
            if ($reading->trafo_a_foto_tcu && Storage::disk('public')->exists($reading->trafo_a_foto_tcu)) {
                Storage::disk('public')->delete($reading->trafo_a_foto_tcu);
            }
            $reading->trafo_a_foto_tcu = $request->file('trafo_a_foto_tcu')->store('public_area/trafo', 'public');
        }

        // Upload Foto TCU Trafo B
        if ($request->hasFile('trafo_b_foto_tcu')) {
            if ($reading->trafo_b_foto_tcu && Storage::disk('public')->exists($reading->trafo_b_foto_tcu)) {
                Storage::disk('public')->delete($reading->trafo_b_foto_tcu);
            }
            $reading->trafo_b_foto_tcu = $request->file('trafo_b_foto_tcu')->store('public_area/trafo', 'public');
        }

        // Upload Foto Remote AC
        if ($request->hasFile('ac_foto_remote')) {
            if ($reading->ac_foto_remote && Storage::disk('public')->exists($reading->ac_foto_remote)) {
                Storage::disk('public')->delete($reading->ac_foto_remote);
            }
            $reading->ac_foto_remote = $request->file('ac_foto_remote')->store('public_area/trafo', 'public');
        }

        // Aturan verifikasi:
        // Jika diinput oleh admin/spv atau merupakan input backdate manual, langsung terverifikasi
        $isToday = $targetDate === Carbon::today()->toDateString();
        $isTech = auth()->user()->role === 'teknisi';

        if (! $isTech || ! $isToday) {
            $reading->verified_at = now();
            $reading->verified_by = auth()->id();
        } else {
            $reading->verified_at = null;
            $reading->verified_by = null;
        }

        $reading->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data Logsheet Trafo berhasil disimpan.',
                'target'  => route('public-area.trafo.index'),
                'data'    => $reading,
            ]);
        }

        return redirect()->route('public-area.trafo.index')
            ->with('status', 'Logsheet Trafo & Sistem Pendingin Ruangan tanggal ' . Carbon::parse($targetDate)->translatedFormat('d F Y') . ' berhasil disimpan.');
    }

    /**
     * Tampilan Detail Logsheet Trafo
     */
    public function show(PublicAreaTrafoReading $reading): View
    {
        $this->checkGmAccess();

        $reading->load(['user', 'verifier']);
        $prevReading = PublicAreaTrafoReading::whereDate('tanggal', '<', $reading->tanggal)->latest('tanggal')->first();
        $nextReading = PublicAreaTrafoReading::whereDate('tanggal', '>', $reading->tanggal)->orderBy('tanggal')->first();

        return view('public-area.trafo.show', compact('reading', 'prevReading', 'nextReading'));
    }

    /**
     * Form Edit Logsheet Trafo (Khusus Super Admin)
     */
    public function edit(PublicAreaTrafoReading $reading): View|RedirectResponse
    {
        $this->checkGmAccess();

        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Hanya Super Admin yang memiliki hak akses untuk mengedit hasil logsheet.');

        $canManage = true;
        $prevReading = PublicAreaTrafoReading::whereDate('tanggal', '<', $reading->tanggal)->latest('tanggal')->first();

        return view('public-area.trafo.create', [
            'reading'     => $reading,
            'prevReading' => $prevReading,
            'tanggal'     => $reading->tanggal->toDateString(),
            'canManage'   => $canManage,
            'isEdit'      => true,
        ]);
    }

    /**
     * Update Data Logsheet Trafo (Khusus Super Admin)
     */
    public function update(Request $request, PublicAreaTrafoReading $reading): JsonResponse|RedirectResponse
    {
        $this->checkGmAccess();
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Hanya Super Admin yang memiliki hak akses untuk mengedit hasil logsheet.');

        return $this->store($request);
    }

    /**
     * Verifikasi Logsheet Trafo (Supervisor / Super Admin)
     */
    public function verify(PublicAreaTrafoReading $reading): RedirectResponse
    {
        $this->checkGmAccess();

        $canManage = auth()->user()->isSuperAdmin() || auth()->user()->isSupervisor() || auth()->user()->isAdmin();
        if (! $canManage) {
            return back()->with('warning', 'Hanya Supervisor atau Admin yang dapat memverifikasi logsheet.');
        }

        $reading->update([
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        return back()->with('status', 'Logsheet Trafo tanggal ' . $reading->tanggal->translatedFormat('d F Y') . ' telah berhasil diverifikasi.');
    }

    /**
     * Bulk Verifikasi (Super Admin)
     */
    public function bulkVerify(Request $request): RedirectResponse
    {
        $this->checkGmAccess();

        if (! auth()->user()->isSuperAdmin()) {
            return back()->with('warning', 'Hanya Super Admin yang memiliki hak akses Bulk Verification.');
        }

        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('warning', 'Pilih minimal satu data untuk diverifikasi.');
        }

        $readings = PublicAreaTrafoReading::whereIn('id', $ids)->get();
        if ($readings->isEmpty()) {
            return back()->with('warning', 'Tidak ada data yang ditemukan.');
        }

        // Validasi batasan rentang tanggal maksimal 1 bulan
        $dates = $readings->pluck('tanggal')->map(fn($d) => Carbon::parse($d)->toDateString())->unique()->values();
        if ($dates->count() > 1) {
            $minDate = Carbon::parse($dates->min());
            $maxDate = Carbon::parse($dates->max());
            if ($minDate->diffInDays($maxDate) > 31) {
                return back()->with('warning', 'Bulk Action dibatasi maksimal rentang 1 bulan kalender (31 hari).');
            }
        }

        $count = 0;
        foreach ($readings as $r) {
            if ($r->needsVerification()) {
                $r->update([
                    'verified_at' => now(),
                    'verified_by' => auth()->id(),
                ]);
                $count++;
            }
        }

        return back()->with('status', "Berhasil memverifikasi {$count} data Logsheet Trafo terpilih.");
    }

    /**
     * Hapus Data Logsheet Trafo beserta File Foto (Khusus Super Admin)
     */
    public function destroy(PublicAreaTrafoReading $reading): RedirectResponse
    {
        $this->checkGmAccess();

        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Hanya Super Admin yang memiliki hak untuk menghapus data logsheet.');

        $tgl = $reading->tanggal->translatedFormat('d F Y');

        // Hapus foto jika ada di disk public
        if ($reading->trafo_a_foto_tcu && Storage::disk('public')->exists($reading->trafo_a_foto_tcu)) {
            Storage::disk('public')->delete($reading->trafo_a_foto_tcu);
        }
        if ($reading->trafo_b_foto_tcu && Storage::disk('public')->exists($reading->trafo_b_foto_tcu)) {
            Storage::disk('public')->delete($reading->trafo_b_foto_tcu);
        }
        if ($reading->ac_foto_remote && Storage::disk('public')->exists($reading->ac_foto_remote)) {
            Storage::disk('public')->delete($reading->ac_foto_remote);
        }

        $reading->delete();

        return redirect()->route('public-area.trafo.index')
            ->with('status', "Logsheet Trafo tanggal {$tgl} berhasil dihapus.");
    }

    /**
     * Bulk Hapus Data Logsheet Trafo (Super Admin)
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $this->checkGmAccess();

        if (! auth()->user()->isSuperAdmin()) {
            return back()->with('warning', 'Hanya Super Admin yang memiliki hak akses Bulk Delete.');
        }

        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('warning', 'Pilih minimal satu data untuk dihapus.');
        }

        $readings = PublicAreaTrafoReading::whereIn('id', $ids)->get();
        if ($readings->isEmpty()) {
            return back()->with('warning', 'Tidak ada data yang ditemukan.');
        }

        // Validasi batasan rentang tanggal maksimal 1 bulan
        $dates = $readings->pluck('tanggal')->map(fn($d) => Carbon::parse($d)->toDateString())->unique()->values();
        if ($dates->count() > 1) {
            $minDate = Carbon::parse($dates->min());
            $maxDate = Carbon::parse($dates->max());
            if ($minDate->diffInDays($maxDate) > 31) {
                return back()->with('warning', 'Bulk Action dibatasi maksimal rentang 1 bulan kalender (31 hari).');
            }
        }

        $count = 0;
        foreach ($readings as $r) {
            if ($r->trafo_a_foto_tcu && Storage::disk('public')->exists($r->trafo_a_foto_tcu)) {
                Storage::disk('public')->delete($r->trafo_a_foto_tcu);
            }
            if ($r->trafo_b_foto_tcu && Storage::disk('public')->exists($r->trafo_b_foto_tcu)) {
                Storage::disk('public')->delete($r->trafo_b_foto_tcu);
            }
            if ($r->ac_foto_remote && Storage::disk('public')->exists($r->ac_foto_remote)) {
                Storage::disk('public')->delete($r->ac_foto_remote);
            }
            $r->delete();
            $count++;
        }

        return back()->with('status', "Berhasil menghapus permanen {$count} data Logsheet Trafo terpilih.");
    }

    /**
     * Form Manual Back Date (Khusus Super Admin)
     */
    public function createManual(Request $request): View
    {
        $this->checkGmAccess();

        if (! auth()->user()->isSuperAdmin()) {
            abort(403, 'Akses khusus Super Admin.');
        }

        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $reading = PublicAreaTrafoReading::whereDate('tanggal', $tanggal)->first() ?? new PublicAreaTrafoReading(['tanggal' => $tanggal]);
        $prevReading = PublicAreaTrafoReading::whereDate('tanggal', '<', $tanggal)->latest('tanggal')->first();
        $nextReading = PublicAreaTrafoReading::whereDate('tanggal', '>', $tanggal)->orderBy('tanggal')->first();

        return view('public-area.manual.trafo', [
            'reading'     => $reading,
            'prevReading' => $prevReading,
            'nextReading' => $nextReading,
            'tanggal'     => $tanggal,
        ]);
    }

    /**
     * Simpan Manual Back Date (Khusus Super Admin)
     */
    public function storeManual(Request $request): RedirectResponse
    {
        $this->checkGmAccess();

        if (! auth()->user()->isSuperAdmin()) {
            abort(403, 'Akses khusus Super Admin.');
        }

        return $this->store($request);
    }

    /**
     * Referensi API untuk Form Manual (Mengambil data sebelum dan sesudah tanggal terpilih)
     */
    public function referenceManual(Request $request): JsonResponse
    {
        $this->checkGmAccess();

        $tanggal = $request->input('tanggal', Carbon::today()->toDateString());
        $current = PublicAreaTrafoReading::with('user')->whereDate('tanggal', $tanggal)->first();
        $prev    = PublicAreaTrafoReading::whereDate('tanggal', '<', $tanggal)->latest('tanggal')->first();
        $next    = PublicAreaTrafoReading::whereDate('tanggal', '>', $tanggal)->orderBy('tanggal')->first();

        return response()->json([
            'tanggal'      => $tanggal,
            'current'      => $current ? [
                'id'                 => $current->id,
                'user_name'          => $current->user?->name ?? 'Admin',
                'trafo_a_suhu_ch1'   => $current->trafo_a_suhu_ch1,
                'trafo_a_suhu_ch2'   => $current->trafo_a_suhu_ch2,
                'trafo_a_suhu_ch3'   => $current->trafo_a_suhu_ch3,
                'trafo_a_status'     => $current->trafo_a_status,
                'trafo_a_noise'      => $current->trafo_a_noise,
                'trafo_a_vrt_status' => $current->trafo_a_vrt_status,
                'trafo_a_vrt_mode'   => $current->trafo_a_vrt_mode,
                'trafo_b_suhu_ch1'   => $current->trafo_b_suhu_ch1,
                'trafo_b_suhu_ch2'   => $current->trafo_b_suhu_ch2,
                'trafo_b_suhu_ch3'   => $current->trafo_b_suhu_ch3,
                'trafo_b_status'     => $current->trafo_b_status,
                'trafo_b_noise'      => $current->trafo_b_noise,
                'trafo_b_vrt_status' => $current->trafo_b_vrt_status,
                'trafo_b_vrt_mode'   => $current->trafo_b_vrt_mode,
                'ac_status'          => $current->ac_status,
                'ac_mode'            => $current->ac_mode,
                'ac_unit_beroperasi' => $current->ac_unit_beroperasi,
                'ac_set_point_suhu'  => $current->ac_set_point_suhu,
                'ac_suhu_ruangan'    => $current->ac_suhu_ruangan,
                'created_at'         => $current->created_at?->format('H:i') . ' WIB',
            ] : null,
            'prev'         => $prev ? [
                'tanggal'            => $prev->tanggal->toDateString(),
                'tanggal_formatted'  => $prev->tanggal->translatedFormat('d M Y'),
                'trafo_a_max'        => $prev->maxSuhuTrafoA(),
                'trafo_b_max'        => $prev->maxSuhuTrafoB(),
            ] : null,
            'next'         => $next ? [
                'tanggal'            => $next->tanggal->toDateString(),
                'tanggal_formatted'  => $next->tanggal->translatedFormat('d M Y'),
            ] : null,
        ]);
    }

    /**
     * Export Excel Logsheet Trafo
     */
    public function exportExcel(Request $request)
    {
        $this->checkGmAccess();

        [$startDate, $endDate] = $this->parseInterval($request);
        $rows = PublicAreaTrafoReading::with(['user', 'verifier'])
            ->forInterval($startDate->toDateString(), $endDate->toDateString())
            ->orderBy('tanggal', 'asc')
            ->get();

        $filename = 'Logsheet_Trafo_' . $startDate->format('Ymd') . '_' . $endDate->format('Ymd') . '.xls';

        return response()->view('public-area.trafo.export-excel', [
            'rows'      => $rows,
            'startDate' => $startDate,
            'endDate'   => $endDate,
        ], 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Export PDF Logsheet Trafo
     */
    public function exportPdf(Request $request): View
    {
        $this->checkGmAccess();

        [$startDate, $endDate] = $this->parseInterval($request);
        $rows = PublicAreaTrafoReading::with(['user', 'verifier'])
            ->forInterval($startDate->toDateString(), $endDate->toDateString())
            ->orderBy('tanggal', 'asc')
            ->get();

        return view('public-area.trafo.export-pdf', [
            'rows'      => $rows,
            'startDate' => $startDate,
            'endDate'   => $endDate,
        ]);
    }
}
