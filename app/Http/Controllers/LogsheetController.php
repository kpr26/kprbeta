<?php

namespace App\Http\Controllers;

use App\Models\MeterReading;
use App\Services\ExcelReaderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LogsheetController extends Controller
{
    /** Rekap bulanan. */
    public function index(Request $request)
    {
        [$year, $month] = $this->period($request);
        $rows    = MeterReading::monthWithUsage($year, $month);
        $summary = $this->summary($rows);
        $today   = MeterReading::whereDate('tanggal', today())->first();

        // Data grafik harian (mengacu langsung dari tabel pemakaian & akumulatif)
        $chartData = [
            'labels'      => $rows->map(fn ($r) => $r->tanggal->format('d'))->values(),
            'dates'       => $rows->map(fn ($r) => $r->tanggal->translatedFormat('d M'))->values(),
            'bp'          => $rows->map(fn ($r) => (float)($r->pakai_bp ?? 0))->values(),
            'lbp'         => $rows->map(fn ($r) => (float)($r->pakai_lbp ?? 0))->values(),
            'total_kwh'   => $rows->map(fn ($r) => (float)($r->pakai_kwh ?? 0))->values(),
            'cum_bp'      => $rows->map(fn ($r) => (float)($r->cum_bp ?? 0))->values(),
            'cum_lbp'     => $rows->map(fn ($r) => (float)($r->cum_lbp ?? 0))->values(),
            'cum_kwh'     => $rows->map(fn ($r) => (float)($r->cum_kwh ?? 0))->values(),
            'air'         => $rows->map(fn ($r) => (float)($r->pakai_air ?? 0))->values(),
            'cum_air'     => $rows->map(fn ($r) => (float)($r->cum_air ?? 0))->values(),
        ];

        // KPI & metrik performa untuk bahan paparan manajemen
        $countKwh = $rows->filter(fn ($r) => $r->pakai_kwh !== null)->count();
        $countAir = $rows->filter(fn ($r) => $r->pakai_air !== null)->count();
        $peakKwhRow = $rows->whereNotNull('pakai_kwh')->sortByDesc('pakai_kwh')->first();
        $peakAirRow = $rows->whereNotNull('pakai_air')->sortByDesc('pakai_air')->first();

        $kpi = [
            'total_kwh'   => $summary['kwh'] ?? 0,
            'total_bp'    => $summary['bp'] ?? 0,
            'total_lbp'   => $summary['lbp'] ?? 0,
            'total_air'   => $summary['air'] ?? 0,
            'avg_kwh'     => $countKwh > 0 ? round(($summary['kwh'] ?? 0) / $countKwh, 2) : 0,
            'avg_air'     => $countAir > 0 ? round(($summary['air'] ?? 0) / $countAir, 2) : 0,
            'peak_kwh'    => $peakKwhRow ? [
                'tanggal' => $peakKwhRow->tanggal->translatedFormat('d F Y'),
                'nilai'   => $peakKwhRow->pakai_kwh,
            ] : null,
            'peak_air'    => $peakAirRow ? [
                'tanggal' => $peakAirRow->tanggal->translatedFormat('d F Y'),
                'nilai'   => $peakAirRow->pakai_air,
            ] : null,
            'pct_bp'      => ($summary['kwh'] > 0) ? round((($summary['bp'] ?? 0) / $summary['kwh']) * 100, 1) : 0,
            'pct_lbp'     => ($summary['kwh'] > 0) ? round((($summary['lbp'] ?? 0) / $summary['kwh']) * 100, 1) : 0,
        ];

        // Standarisasi paginasi: Urutkan rows secara descending (tanggal terkini di halaman 1 / terdepan)
        // Konsisten dengan LVSB dan MVSB
        $rows = $rows->sortByDesc('tanggal')->values();

        return view('logsheet.index', compact('rows', 'summary', 'year', 'month', 'today', 'chartData', 'kpi'));
    }

    /** Halaman Hub / Menu Pilihan Logsheet (Khusus Mobile/Teknisi) */
    public function hub()
    {
        $today = MeterReading::whereDate('tanggal', today())->first();
        $prevElec = MeterReading::previousElectricOf(today()->toDateString());
        $prevWater = MeterReading::previousWaterOf(today()->toDateString());

        return view('logsheet.hub', compact('today', 'prevElec', 'prevWater'));
    }

    public function create()
    {
        // Jika teknisi membuka menu input, arahkan ke Hub pemilihan meter
        if (Auth::user()->role === 'teknisi') {
            return redirect()->route('logsheet.hub');
        }

        $last  = MeterReading::orderByDesc('tanggal')->first();
        $today = MeterReading::whereDate('tanggal', today())->first();
        return view('logsheet.form', [
            'reading' => new MeterReading(['tanggal' => today()]),
            'last'    => $last,
            'today'   => $today,
        ]);
    }

    /** Halaman Input Khusus Listrik (kWh Meter) */
    public function createListrik()
    {
        $today = MeterReading::whereDate('tanggal', today())->first();

        // Teknisi tidak dapat mengedit / membuka form jika stand listrik hari ini sudah tercatat
        if (Auth::user()->role === 'teknisi' && $today && $today->foto_kwh) {
            return redirect()->route('logsheet.hub')->with('warning', 'Stand listrik hari ini sudah berhasil diinput. Akun teknisi tidak dapat mengedit atau mengubah data yang sudah masuk.');
        }

        $last  = MeterReading::previousElectricOf(today()->addDay()->toDateString());
        return view('logsheet.form-listrik', [
            'reading' => $today ?? new MeterReading(['tanggal' => today()]),
            'last'    => $last,
            'today'   => $today,
        ]);
    }

    /** Simpan Input Khusus Listrik */
    public function storeListrik(Request $request)
    {
        $canManage = in_array(Auth::user()->role, ['admin', 'eng_admin', 'eng_spv'], true);

        // Dukungan tanggal pencatatan offline (maksimal 3 hari ke belakang s/d hari ini)
        $recordDate = today()->toDateString();
        if ($request->filled('tanggal_pencatatan')) {
            try {
                $parsedDate = \Carbon\Carbon::parse($request->input('tanggal_pencatatan'))->toDateString();
                if ($parsedDate >= today()->subDays(3)->toDateString() && $parsedDate <= today()->toDateString()) {
                    $recordDate = $parsedDate;
                }
            } catch (\Exception $e) {
                // Gunakan hari ini jika parsing gagal
            }
        }

        $todayRecord = MeterReading::whereDate('tanggal', $recordDate)->first();
        $isExisting = $todayRecord && $todayRecord->foto_kwh;

        // Teknisi dilarang memperbarui / menimpa logsheet listrik yang sudah diinput
        if (Auth::user()->role === 'teknisi' && $isExisting) {
            $msg = 'Role Teknisi tidak memiliki hak akses untuk merubah atau mengedit data logsheet yang sudah diinput.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        $isAmr = $request->has('stand_bp') || $request->has('stand_total');

        if ($isAmr) {
            $data = $request->validate([
                'stand_bp'           => 'required|numeric|min:0',
                'stand_lbp1'         => 'required|numeric|min:0',
                'stand_lbp2'         => 'required|numeric|min:0',
                'stand_total'        => 'required|numeric|min:0',
                'foto_kwh'           => ($isExisting ? 'nullable' : 'required') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
                'catatan'            => 'nullable|string|max:1000',
                'tanggal_pencatatan' => 'nullable|date',
            ], [
                'stand_bp.required'    => 'Stand BP (Beban Puncak) wajib diisi.',
                'stand_lbp1.required'  => 'Stand LBP 1 wajib diisi.',
                'stand_lbp2.required'  => 'Stand LBP 2 wajib diisi.',
                'stand_total.required' => 'Stand Total wajib diisi.',
                'foto_kwh.required'    => 'Foto fisik meteran AMR PLN T33N wajib diunggah sebagai bukti.',
                'image'                => 'File harus berupa gambar (jpg, png, webp).',
                'max'                  => 'Ukuran foto maksimal 5 MB.',
            ]);

            // Cek stand tidak boleh lebih kecil dari stand listrik sebelumnya
            $prev = MeterReading::previousElectricOf($recordDate);
            if ($prev) {
                $checks = [
                    'stand_bp'    => ['field' => 'stand_bp', 'label' => 'Stand BP'],
                    'stand_lbp1'  => ['field' => 'stand_lbp1', 'label' => 'Stand LBP 1'],
                    'stand_lbp2'  => ['field' => 'stand_lbp2', 'label' => 'Stand LBP 2'],
                    'stand_total' => ['field' => 'stand_total', 'label' => 'Stand Total'],
                ];

                foreach ($checks as $key => $conf) {
                    if ($prev->{$conf['field']} !== null && $data[$key] < $prev->{$conf['field']}) {
                        $msg = $conf['label'] . ' tidak boleh lebih kecil dari sebelumnya (' . number_format($prev->{$conf['field']}, 2, ',', '.') . ' kWh).';
                        if ($request->expectsJson() || $request->wantsJson()) {
                            return response()->json([
                                'success' => false,
                                'message' => $msg,
                                'errors'  => [$key => [$msg]]
                            ], 422);
                        }
                        return back()->withInput()->withErrors([$key => $msg]);
                    }
                }
            }

            $record = MeterReading::firstOrNew(['tanggal' => $recordDate]);
            $record->user_id = Auth::id();
            $record->stand_bp = $data['stand_bp'];
            $record->stand_lbp1 = $data['stand_lbp1'];
            $record->stand_lbp2 = $data['stand_lbp2'];
            $record->stand_total = $data['stand_total'];
            // Sinkronisasi stand_wbp & stand_lwbp untuk kompatibilitas data historis
            $record->stand_wbp = $data['stand_bp'];
            $record->stand_lwbp = round($data['stand_lbp1'] + $data['stand_lbp2'], 2);
        } else {
            $data = $request->validate([
                'stand_lwbp'         => 'required|numeric|min:0',
                'stand_wbp'          => 'required|numeric|min:0',
                'foto_kwh'           => ($isExisting ? 'nullable' : 'required') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
                'catatan'            => 'nullable|string|max:1000',
                'tanggal_pencatatan' => 'nullable|date',
            ], [
                'stand_lwbp.required' => 'Stand kWh LWBP wajib diisi.',
                'stand_wbp.required'  => 'Stand kWh WBP wajib diisi.',
                'foto_kwh.required'   => 'Foto kWh meter wajib diunggah sebagai bukti.',
                'image'               => 'File harus berupa gambar (jpg, png, webp).',
                'max'                 => 'Ukuran foto maksimal 5 MB.',
            ]);

            $prev = MeterReading::previousElectricOf($recordDate);
            if ($prev) {
                if ($prev->stand_lwbp !== null && $data['stand_lwbp'] < $prev->stand_lwbp) {
                    $msg = 'Stand LWBP tidak boleh lebih kecil dari sebelumnya (' . number_format($prev->stand_lwbp, 2, ',', '.') . ').';
                    if ($request->expectsJson() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => $msg,
                            'errors'  => ['stand_lwbp' => [$msg]]
                        ], 422);
                    }
                    return back()->withInput()->withErrors(['stand_lwbp' => $msg]);
                }
                if ($prev->stand_wbp !== null && $data['stand_wbp'] < $prev->stand_wbp) {
                    $msg = 'Stand WBP tidak boleh lebih kecil dari sebelumnya (' . number_format($prev->stand_wbp, 2, ',', '.') . ').';
                    if ($request->expectsJson() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => $msg,
                            'errors'  => ['stand_wbp' => [$msg]]
                        ], 422);
                    }
                    return back()->withInput()->withErrors(['stand_wbp' => $msg]);
                }
            }

            $record = MeterReading::firstOrNew(['tanggal' => $recordDate]);
            $record->user_id = Auth::id();
            $record->stand_lwbp = $data['stand_lwbp'];
            $record->stand_wbp = $data['stand_wbp'];
            $record->stand_bp = $data['stand_wbp'];
            $record->stand_lbp1 = $data['stand_lwbp'];
            $record->stand_lbp2 = 0;
            $record->stand_total = round($data['stand_lwbp'] + $data['stand_wbp'], 2);
        }

        if ($request->hasFile('foto_kwh')) {
            if ($record->foto_kwh) {
                Storage::disk('public')->delete($record->foto_kwh);
            }
            $record->foto_kwh = $request->file('foto_kwh')->store('logsheet', 'public');
        }
        if (!empty($data['catatan'])) {
            $record->catatan = $record->catatan 
                ? $record->catatan . ' | [AMR PLN T33N]: ' . $data['catatan'] 
                : $data['catatan'];
        }

        $isTeknisi = Auth::user()->role === 'teknisi';
        $isToday   = $recordDate === today()->toDateString();
        if ($isTeknisi && $isToday) {
            if (! $record->exists || ! $record->verified_at) {
                $record->verified_at = null;
                $record->verified_by = null;
            }
        } else {
            // Data input admin atau backdate otomatis terverifikasi
            $record->verified_at = now();
            $record->verified_by = Auth::id();
        }

        $record->save();

        $targetRoute = Auth::user()->role === 'teknisi' ? route('logsheet.hub') : route('logsheet.index');
        $successMsg = 'Logsheet AMR PLN T33N tanggal ' . \Carbon\Carbon::parse($recordDate)->translatedFormat('d M Y') . ' berhasil disimpan.';

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'target'  => $targetRoute,
                'id'      => $record->id,
                'type'    => 'listrik'
            ]);
        }

        return redirect($targetRoute)->with('success', $successMsg);
    }

    /** Halaman Input Khusus Air (Water Meter) */
    public function createAir()
    {
        $today = MeterReading::whereDate('tanggal', today())->first();

        // Teknisi tidak dapat mengedit / membuka form jika stand air hari ini sudah tercatat
        if (Auth::user()->role === 'teknisi' && $today && $today->foto_air) {
            return redirect()->route('logsheet.hub')->with('warning', 'Stand air hari ini sudah berhasil diinput. Akun teknisi tidak dapat mengedit atau mengubah data yang sudah masuk.');
        }

        $last  = MeterReading::previousWaterOf(today()->addDay()->toDateString());
        return view('logsheet.form-air', [
            'reading' => $today ?? new MeterReading(['tanggal' => today()]),
            'last'    => $last,
            'today'   => $today,
        ]);
    }

    /** Simpan Input Khusus Air */
    public function storeAir(Request $request)
    {
        $canManage = in_array(Auth::user()->role, ['admin', 'eng_admin', 'eng_spv'], true);

        // Dukungan tanggal pencatatan offline (maksimal 3 hari ke belakang s/d hari ini)
        $recordDate = today()->toDateString();
        if ($request->filled('tanggal_pencatatan')) {
            try {
                $parsedDate = \Carbon\Carbon::parse($request->input('tanggal_pencatatan'))->toDateString();
                if ($parsedDate >= today()->subDays(3)->toDateString() && $parsedDate <= today()->toDateString()) {
                    $recordDate = $parsedDate;
                }
            } catch (\Exception $e) {
                // Gunakan hari ini jika parsing gagal
            }
        }

        $todayRecord = MeterReading::whereDate('tanggal', $recordDate)->first();
        $isExisting = $todayRecord && $todayRecord->foto_air;

        // Teknisi dilarang memperbarui / menimpa logsheet air yang sudah diinput
        if (Auth::user()->role === 'teknisi' && $isExisting) {
            $msg = 'Role Teknisi tidak memiliki hak akses untuk merubah atau mengedit data logsheet yang sudah diinput.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        $data = $request->validate([
            'stand_air'          => 'required|numeric|min:0',
            'foto_air'           => ($isExisting ? 'nullable' : 'required') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
            'catatan'            => 'nullable|string|max:1000',
            'tanggal_pencatatan' => 'nullable|date',
        ], [
            'stand_air.required' => 'Stand Water Meter wajib diisi.',
            'foto_air.required'  => 'Foto water meter wajib diunggah sebagai bukti.',
            'image'              => 'File harus berupa gambar (jpg, png, webp).',
            'max'                => 'Ukuran foto maksimal 5 MB.',
        ]);

        // Cek stand tidak boleh lebih kecil dari stand air sebelumnya
        $prev = MeterReading::previousWaterOf($recordDate);
        if ($prev && $data['stand_air'] < $prev->stand_air) {
            $msg = 'Stand Air tidak boleh lebih kecil dari sebelumnya (' . number_format($prev->stand_air, 2, ',', '.') . ').';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors'  => ['stand_air' => [$msg]]
                ], 422);
            }
            return back()->withInput()->withErrors(['stand_air' => $msg]);
        }

        $record = MeterReading::firstOrNew(['tanggal' => $recordDate]);
        $record->user_id = Auth::id();
        $record->stand_air = $data['stand_air'];
        if ($request->hasFile('foto_air')) {
            if ($record->foto_air) {
                Storage::disk('public')->delete($record->foto_air);
            }
            $record->foto_air = $request->file('foto_air')->store('logsheet', 'public');
        }
        if (!empty($data['catatan'])) {
            $record->catatan = $record->catatan 
                ? $record->catatan . ' | [Air]: ' . $data['catatan'] 
                : $data['catatan'];
        }

        $isTeknisi = Auth::user()->role === 'teknisi';
        $isToday   = $recordDate === today()->toDateString();
        if ($isTeknisi && $isToday) {
            if (! $record->exists || ! $record->verified_at) {
                $record->verified_at = null;
                $record->verified_by = null;
            }
        } else {
            // Data input admin atau backdate otomatis terverifikasi
            $record->verified_at = now();
            $record->verified_by = Auth::id();
        }

        $record->save();

        $targetRoute = Auth::user()->role === 'teknisi' ? route('logsheet.hub') : route('logsheet.index');
        $successMsg = 'Logsheet Air tanggal ' . \Carbon\Carbon::parse($recordDate)->translatedFormat('d M Y') . ' berhasil disimpan.';

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'target'  => $targetRoute,
                'id'      => $record->id,
                'type'    => 'air'
            ]);
        }

        return redirect($targetRoute)->with('success', $successMsg);
    }

    /** Halaman Input Manual Khusus Listrik (Super Admin - Tanggal Terlewat) */
    public function createManualListrik(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Akses khusus Super Admin.');

        $tanggal = $request->input('tanggal', now()->subDay()->format('Y-m-d'));
        if (strtotime($tanggal) > strtotime(today()->toDateString())) {
            $tanggal = today()->toDateString();
        }

        $reading = MeterReading::whereDate('tanggal', $tanggal)->first() ?? new MeterReading(['tanggal' => $tanggal]);
        $prev = MeterReading::previousElectricOf($tanggal);
        $next = MeterReading::nextElectricOf($tanggal);

        return view('logsheet.manual-listrik', compact('reading', 'tanggal', 'prev', 'next'));
    }

    /** Simpan Input Manual Khusus AMR PLN T33N (Super Admin - Tanggal Terlewat) */
    public function storeManualListrik(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Akses khusus Super Admin.');

        $isAmr = $request->has('stand_bp') || $request->has('stand_total');

        if ($isAmr) {
            $data = $request->validate([
                'tanggal'     => 'required|date|before_or_equal:today',
                'stand_bp'    => 'required|numeric|min:0',
                'stand_lbp1'  => 'required|numeric|min:0',
                'stand_lbp2'  => 'required|numeric|min:0',
                'stand_total' => 'required|numeric|min:0',
                'foto_kwh'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
                'catatan'     => 'nullable|string|max:1000',
            ], [
                'tanggal.required'        => 'Tanggal pencatatan wajib dipilih.',
                'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
                'stand_bp.required'       => 'Stand BP (Beban Puncak) wajib diisi.',
                'stand_lbp1.required'     => 'Stand LBP 1 wajib diisi.',
                'stand_lbp2.required'     => 'Stand LBP 2 wajib diisi.',
                'stand_total.required'    => 'Stand Total wajib diisi.',
                'foto_kwh.image'          => 'File bukti harus berupa gambar (jpg, png, webp).',
                'foto_kwh.max'            => 'Ukuran foto maksimal 5 MB.',
            ]);

            $prev = MeterReading::previousElectricOf($data['tanggal']);
            $next = MeterReading::nextElectricOf($data['tanggal']);

            $errors = [];
            $checkFields = [
                'stand_bp'    => 'Stand BP',
                'stand_lbp1'  => 'Stand LBP 1',
                'stand_lbp2'  => 'Stand LBP 2',
                'stand_total' => 'Stand Total',
            ];

            if ($prev) {
                $prevDate = $prev->tanggal->translatedFormat('d/m/Y');
                foreach ($checkFields as $f => $lbl) {
                    if ($prev->$f !== null && $data[$f] < $prev->$f) {
                        $errors[$f] = "{$lbl} tidak boleh lebih kecil dari pencatatan sebelumnya pada tanggal {$prevDate} (" . number_format($prev->$f, 2, ',', '.') . " kWh).";
                    }
                }
            }
            if ($next) {
                $nextDate = $next->tanggal->translatedFormat('d/m/Y');
                foreach ($checkFields as $f => $lbl) {
                    if ($next->$f !== null && $data[$f] > $next->$f) {
                        $errors[$f] = "{$lbl} tidak boleh lebih besar dari pencatatan berikutnya pada tanggal {$nextDate} (" . number_format($next->$f, 2, ',', '.') . " kWh).";
                    }
                }
            }

            if (!empty($errors)) {
                return back()->withInput()->withErrors($errors);
            }

            $record = MeterReading::whereDate('tanggal', $data['tanggal'])->first() ?? new MeterReading(['tanggal' => $data['tanggal']]);
            if (! $record->exists) {
                $record->user_id = Auth::id();
            }
            $record->stand_bp    = $data['stand_bp'];
            $record->stand_lbp1  = $data['stand_lbp1'];
            $record->stand_lbp2  = $data['stand_lbp2'];
            $record->stand_total = $data['stand_total'];
            $record->stand_wbp   = $data['stand_bp'];
            $record->stand_lwbp  = round($data['stand_lbp1'] + $data['stand_lbp2'], 2);
        } else {
            $data = $request->validate([
                'tanggal'    => 'required|date|before_or_equal:today',
                'stand_lwbp' => 'required|numeric|min:0',
                'stand_wbp'  => 'required|numeric|min:0',
                'foto_kwh'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
                'catatan'    => 'nullable|string|max:1000',
            ], [
                'tanggal.required'        => 'Tanggal pencatatan wajib dipilih.',
                'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
                'stand_lwbp.required'     => 'Stand kWh LWBP wajib diisi.',
                'stand_wbp.required'      => 'Stand kWh WBP wajib diisi.',
                'foto_kwh.image'          => 'File bukti harus berupa gambar (jpg, png, webp).',
                'foto_kwh.max'            => 'Ukuran foto maksimal 5 MB.',
            ]);

            $prev = MeterReading::previousElectricOf($data['tanggal']);
            $next = MeterReading::nextElectricOf($data['tanggal']);

            $errors = [];
            if ($prev) {
                $prevDate = $prev->tanggal->translatedFormat('d/m/Y');
                if ($prev->stand_lwbp !== null && $data['stand_lwbp'] < $prev->stand_lwbp) {
                    $errors['stand_lwbp'] = "Stand LWBP tidak boleh lebih kecil dari pencatatan sebelumnya pada tanggal {$prevDate} (" . number_format($prev->stand_lwbp, 2, ',', '.') . " kWh).";
                }
                if ($prev->stand_wbp !== null && $data['stand_wbp'] < $prev->stand_wbp) {
                    $errors['stand_wbp'] = "Stand WBP tidak boleh lebih kecil dari pencatatan sebelumnya pada tanggal {$prevDate} (" . number_format($prev->stand_wbp, 2, ',', '.') . " kWh).";
                }
            }
            if ($next) {
                $nextDate = $next->tanggal->translatedFormat('d/m/Y');
                if ($next->stand_lwbp !== null && $data['stand_lwbp'] > $next->stand_lwbp) {
                    $errors['stand_lwbp'] = "Stand LWBP tidak boleh lebih besar dari pencatatan berikutnya pada tanggal {$nextDate} (" . number_format($next->stand_lwbp, 2, ',', '.') . " kWh).";
                }
                if ($next->stand_wbp !== null && $data['stand_wbp'] > $next->stand_wbp) {
                    $errors['stand_wbp'] = "Stand WBP tidak boleh lebih besar dari pencatatan berikutnya pada tanggal {$nextDate} (" . number_format($next->stand_wbp, 2, ',', '.') . " kWh).";
                }
            }

            if (!empty($errors)) {
                return back()->withInput()->withErrors($errors);
            }

            $record = MeterReading::whereDate('tanggal', $data['tanggal'])->first() ?? new MeterReading(['tanggal' => $data['tanggal']]);
            if (! $record->exists) {
                $record->user_id = Auth::id();
            }
            $record->stand_lwbp  = $data['stand_lwbp'];
            $record->stand_wbp   = $data['stand_wbp'];
            $record->stand_bp    = $data['stand_wbp'];
            $record->stand_lbp1  = $data['stand_lwbp'];
            $record->stand_lbp2  = 0;
            $record->stand_total = round($data['stand_lwbp'] + $data['stand_wbp'], 2);
        }

        if ($request->hasFile('foto_kwh')) {
            if ($record->foto_kwh) {
                Storage::disk('public')->delete($record->foto_kwh);
            }
            $record->foto_kwh = $request->file('foto_kwh')->store('logsheet', 'public');
        }

        if (!empty($data['catatan'])) {
            $record->catatan = $record->catatan 
                ? $record->catatan . ' | [Manual AMR PLN]: ' . $data['catatan'] 
                : $data['catatan'];
        }

        $record->verified_at = now();
        $record->verified_by = Auth::id();
        $record->save();

        $periode = date('Y-m', strtotime($data['tanggal']));
        $formattedDate = \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y');
        return redirect()->route('logsheet.index', ['periode' => $periode])
            ->with('success', "Logsheet AMR PLN T33N manual tanggal {$formattedDate} berhasil disimpan.");
    }

    /** Halaman Input Manual Khusus Air (Super Admin - Tanggal Terlewat) */
    public function createManualAir(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Akses khusus Super Admin.');

        $tanggal = $request->input('tanggal', now()->subDay()->format('Y-m-d'));
        if (strtotime($tanggal) > strtotime(today()->toDateString())) {
            $tanggal = today()->toDateString();
        }

        $reading = MeterReading::whereDate('tanggal', $tanggal)->first() ?? new MeterReading(['tanggal' => $tanggal]);
        $prev = MeterReading::previousWaterOf($tanggal);
        $next = MeterReading::nextWaterOf($tanggal);

        return view('logsheet.manual-air', compact('reading', 'tanggal', 'prev', 'next'));
    }

    /** Simpan Input Manual Khusus Air (Super Admin - Tanggal Terlewat) */
    public function storeManualAir(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Akses khusus Super Admin.');

        $data = $request->validate([
            'tanggal'   => 'required|date|before_or_equal:today',
            'stand_air' => 'required|numeric|min:0',
            'foto_air'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'catatan'   => 'nullable|string|max:1000',
        ], [
            'tanggal.required'        => 'Tanggal pencatatan wajib dipilih.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
            'stand_air.required'      => 'Stand Water Meter (m³) wajib diisi.',
            'foto_air.image'          => 'File bukti harus berupa gambar (jpg, png, webp).',
            'foto_air.max'            => 'Ukuran foto maksimal 5 MB.',
        ]);

        $prev = MeterReading::previousWaterOf($data['tanggal']);
        $next = MeterReading::nextWaterOf($data['tanggal']);

        $errors = [];
        if ($prev) {
            $prevDate = $prev->tanggal->translatedFormat('d/m/Y');
            if ($data['stand_air'] < $prev->stand_air) {
                $errors['stand_air'] = "Stand Air tidak boleh lebih kecil dari pencatatan sebelumnya pada tanggal {$prevDate} (" . number_format($prev->stand_air, 2, ',', '.') . " m³).";
            }
        }
        if ($next) {
            $nextDate = $next->tanggal->translatedFormat('d/m/Y');
            if ($data['stand_air'] > $next->stand_air) {
                $errors['stand_air'] = "Stand Air tidak boleh lebih besar dari pencatatan berikutnya pada tanggal {$nextDate} (" . number_format($next->stand_air, 2, ',', '.') . " m³).";
            }
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors($errors);
        }

        $record = MeterReading::whereDate('tanggal', $data['tanggal'])->first() ?? new MeterReading(['tanggal' => $data['tanggal']]);
        if (! $record->exists) {
            $record->user_id = Auth::id();
        }
        $record->stand_air = $data['stand_air'];

        if ($request->hasFile('foto_air')) {
            if ($record->foto_air) {
                Storage::disk('public')->delete($record->foto_air);
            }
            $record->foto_air = $request->file('foto_air')->store('logsheet', 'public');
        }

        if (!empty($data['catatan'])) {
            $record->catatan = $record->catatan 
                ? $record->catatan . ' | [Manual Air]: ' . $data['catatan'] 
                : $data['catatan'];
        }

        $record->verified_at = now();
        $record->verified_by = Auth::id();
        $record->save();

        $periode = date('Y-m', strtotime($data['tanggal']));
        $formattedDate = \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y');
        return redirect()->route('logsheet.index', ['periode' => $periode])
            ->with('success', "Logsheet Air manual tanggal {$formattedDate} berhasil disimpan.");
    }

    /** Halaman Form Bulk Input Manual Khusus Water Meter Gedung (Super Admin - File Excel) */
    public function createBulkAir(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Akses khusus Super Admin.');

        $currentYear = (int)date('Y');
        $currentMonth = (int)date('n');

        return view('logsheet.bulk-air', compact('currentYear', 'currentMonth'));
    }

    /** Unduh Template File Excel (.xlsx) untuk Bulk Input Water Meter Gedung */
    public function downloadBulkAirTemplate(Request $request, ExcelReaderService $excelReader)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Akses khusus Super Admin.');

        $year = (int)$request->input('year', date('Y'));
        $month = (int)$request->input('month', date('n'));
        if ($month < 1 || $month > 12) {
            $month = (int)date('n');
        }

        $xlsxContent = $excelReader->generateMainWaterTemplateXlsx($year, $month);
        $filename = sprintf('Template_Bulk_Input_Water_Meter_%04d_%02d.xlsx', $year, $month);

        return response($xlsxContent, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /** Proses File Excel Bulk Input Manual Water Meter Gedung (1 Bulan Langsung Terverifikasi) */
    public function storeBulkAir(Request $request, ExcelReaderService $excelReader)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Akses khusus Super Admin.');

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ], [
            'file.required' => 'Silakan pilih file Excel (.xlsx, .xls, atau .csv) terlebih dahulu.',
            'file.max'      => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('file');

        try {
            $rows = $excelReader->parse($file->getRealPath(), $file->getClientOriginalName());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Gagal membaca file Excel: ' . $e->getMessage()])->withInput();
        }

        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File Excel kosong atau tidak memiliki baris data (minimal 1 baris header dan 1 baris data).'])->withInput();
        }

        // Deteksi Kolom Header (Baris 0)
        $header = $rows[0] ?? [];
        $colDate = null;
        $colWater = null;

        foreach ($header as $colIdx => $colName) {
            $nameLower = strtolower(trim((string)$colName));
            if (preg_match('/tanggal|date|tgl/i', $nameLower) && $colDate === null) {
                $colDate = $colIdx;
            } elseif (preg_match('/water|air|transfer|pump|b1|main/i', $nameLower) && $colWater === null) {
                $colWater = $colIdx;
            }
        }

        // Fallback default index (0=Tanggal, 1=Water Meter)
        if ($colDate === null) $colDate = 0;
        if ($colWater === null) $colWater = 1;

        $processedDates = [];
        $savedCount = 0;
        $skippedRows = 0;
        $emptyCells = 0;

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rawDate = $row[$colDate] ?? null;
            if ($rawDate === null || trim((string)$rawDate) === '') {
                $skippedRows++;
                continue;
            }

            $dateStr = ExcelReaderService::parseDate($rawDate);
            if (! $dateStr) {
                $skippedRows++;
                continue;
            }

            $rawVal = $row[$colWater] ?? null;
            if ($rawVal === null || trim((string)$rawVal) === '') {
                $emptyCells++;
                continue; // Tetap lanjut jika sel kosong
            }

            $standVal = ExcelReaderService::parseDecimal($rawVal);
            if ($standVal === null) {
                $emptyCells++;
                continue;
            }

            // Simpan data stand air ke tabel meter_readings
            $record = MeterReading::whereDate('tanggal', $dateStr)->first() ?? new MeterReading(['tanggal' => $dateStr]);
            if (! $record->exists) {
                $record->user_id = Auth::id();
            }

            $record->stand_air = $standVal;
            $record->verified_at = now(); // Langsung terverifikasi tanpa perlu verifikasi manual
            $record->verified_by = Auth::id();

            $noteTag = '[Bulk Input Excel Air]';
            if (empty($record->catatan)) {
                $record->catatan = $noteTag;
            } elseif (!str_contains($record->catatan, $noteTag)) {
                $record->catatan .= ' | ' . $noteTag;
            }

            $record->save();
            $processedDates[] = $dateStr;
            $savedCount++;
        }

        if (count($processedDates) === 0 || $savedCount === 0) {
            return back()->withErrors(['file' => 'Tidak ditemukan data tanggal atau nilai stand water meter yang valid di dalam file Excel. Silakan periksa kembali file Anda atau unduh template yang disediakan.'])->withInput();
        }

        sort($processedDates);
        $minDate = $processedDates[0];
        $maxDate = end($processedDates);
        $minFormatted = \Carbon\Carbon::parse($minDate)->format('d/m/Y');
        $maxFormatted = \Carbon\Carbon::parse($maxDate)->format('d/m/Y');
        $uniqueDatesCount = count(array_unique($processedDates));
        $periode = date('Y-m', strtotime($minDate));

        $msg = "Berhasil melakukan Bulk Input: {$savedCount} data Stand Water Meter Gedung dari {$uniqueDatesCount} baris tanggal berhasil disimpan dan langsung terverifikasi (Periode: {$minFormatted} s/d {$maxFormatted}).";
        if ($emptyCells > 0) {
            $msg .= " ({$emptyCells} sel kosong dilewati dan dapat dikoreksi/dilengkapi secara manual pada riwayat logsheet).";
        }

        return redirect()->route('logsheet.index', ['periode' => $periode])
            ->with('success', $msg)
            ->with('status', $msg);
    }

    /** Referensi Data Acuan Sebelum & Sesudah Tanggal Terpilih (AJAX API) */
    public function referenceManual(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        $tanggal = $request->input('tanggal', today()->toDateString());
        $type = $request->input('type', 'listrik');

        $record = MeterReading::with('user')->whereDate('tanggal', $tanggal)->first();
        $dateCarbon = \Carbon\Carbon::parse($tanggal);

        if ($type === 'air') {
            $prev = MeterReading::previousWaterOf($tanggal);
            $next = MeterReading::nextWaterOf($tanggal);

            return response()->json([
                'tanggal' => $tanggal,
                'tanggal_formatted' => $dateCarbon->translatedFormat('l, d F Y'),
                'is_today' => $dateCarbon->isToday(),
                'exists' => $record && $record->stand_air !== null,
                'current' => $record ? [
                    'id' => $record->id,
                    'stand_air' => $record->stand_air,
                    'foto_air_url' => $record->foto_air ? asset('storage/' . $record->foto_air) : null,
                    'catatan' => $record->catatan,
                    'user_name' => $record->user->name ?? '-',
                    'created_at' => $record->created_at?->format('H:i'),
                ] : null,
                'prev' => $prev ? [
                    'tanggal' => $prev->tanggal->format('Y-m-d'),
                    'tanggal_formatted' => $prev->tanggal->translatedFormat('d F Y'),
                    'stand_air' => $prev->stand_air,
                    'stand_air_fmt' => number_format($prev->stand_air, 2, ',', '.'),
                ] : null,
                'next' => $next ? [
                    'tanggal' => $next->tanggal->format('Y-m-d'),
                    'tanggal_formatted' => $next->tanggal->translatedFormat('d F Y'),
                    'stand_air' => $next->stand_air,
                    'stand_air_fmt' => number_format($next->stand_air, 2, ',', '.'),
                ] : null,
            ]);
        } else {
            $prev = MeterReading::previousElectricOf($tanggal);
            $next = MeterReading::nextElectricOf($tanggal);

            $fmt = fn ($v) => $v !== null ? number_format($v, 2, ',', '.') : '—';

            return response()->json([
                'tanggal' => $tanggal,
                'tanggal_formatted' => $dateCarbon->translatedFormat('l, d F Y'),
                'is_today' => $dateCarbon->isToday(),
                'exists' => $record && ($record->stand_total !== null || $record->stand_bp !== null || $record->stand_lwbp !== null || $record->stand_wbp !== null),
                'current' => $record ? [
                    'id' => $record->id,
                    'stand_bp' => $record->stand_bp ?? $record->stand_wbp,
                    'stand_lbp1' => $record->stand_lbp1,
                    'stand_lbp2' => $record->stand_lbp2,
                    'stand_total' => $record->stand_total,
                    'stand_lwbp' => $record->stand_lwbp,
                    'stand_wbp' => $record->stand_wbp,
                    'foto_kwh_url' => $record->foto_kwh ? asset('storage/' . $record->foto_kwh) : null,
                    'catatan' => $record->catatan,
                    'user_name' => $record->user->name ?? '-',
                    'created_at' => $record->created_at?->format('H:i'),
                ] : null,
                'prev' => $prev ? [
                    'tanggal' => $prev->tanggal->format('Y-m-d'),
                    'tanggal_formatted' => $prev->tanggal->translatedFormat('d F Y'),
                    'stand_bp' => $prev->stand_bp ?? $prev->stand_wbp,
                    'stand_bp_fmt' => $fmt($prev->stand_bp ?? $prev->stand_wbp),
                    'stand_lbp1' => $prev->stand_lbp1,
                    'stand_lbp1_fmt' => $fmt($prev->stand_lbp1),
                    'stand_lbp2' => $prev->stand_lbp2,
                    'stand_lbp2_fmt' => $fmt($prev->stand_lbp2),
                    'stand_total' => $prev->stand_total,
                    'stand_total_fmt' => $fmt($prev->stand_total),
                    'stand_lwbp' => $prev->stand_lwbp,
                    'stand_lwbp_fmt' => $fmt($prev->stand_lwbp),
                    'stand_wbp' => $prev->stand_wbp,
                    'stand_wbp_fmt' => $fmt($prev->stand_wbp),
                ] : null,
                'next' => $next ? [
                    'tanggal' => $next->tanggal->format('Y-m-d'),
                    'tanggal_formatted' => $next->tanggal->translatedFormat('d F Y'),
                    'stand_bp' => $next->stand_bp ?? $next->stand_wbp,
                    'stand_bp_fmt' => $fmt($next->stand_bp ?? $next->stand_wbp),
                    'stand_lbp1' => $next->stand_lbp1,
                    'stand_lbp1_fmt' => $fmt($next->stand_lbp1),
                    'stand_lbp2' => $next->stand_lbp2,
                    'stand_lbp2_fmt' => $fmt($next->stand_lbp2),
                    'stand_total' => $next->stand_total,
                    'stand_total_fmt' => $fmt($next->stand_total),
                    'stand_lwbp' => $next->stand_lwbp,
                    'stand_lwbp_fmt' => $fmt($next->stand_lwbp),
                    'stand_wbp' => $next->stand_wbp,
                    'stand_wbp_fmt' => $fmt($next->stand_wbp),
                ] : null,
            ]);
        }
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id']  = Auth::id();
        if ($request->hasFile('foto_kwh')) {
            $data['foto_kwh'] = $request->file('foto_kwh')->store('logsheet', 'public');
        }
        if ($request->hasFile('foto_air')) {
            $data['foto_air'] = $request->file('foto_air')->store('logsheet', 'public');
        }

        MeterReading::create($data);

        return redirect()->route('logsheet.index')->with('success', 'Logsheet tanggal ' . date('d/m/Y', strtotime($data['tanggal'])) . ' berhasil disimpan.');
    }

    public function show(MeterReading $logsheet)
    {
        $prev = MeterReading::previousOf($logsheet->tanggal);
        $prevElec = MeterReading::previousElectricOf($logsheet->tanggal);
        $prevWater = MeterReading::previousWaterOf($logsheet->tanggal);
        return view('logsheet.show', [
            'r' => $logsheet->load('user', 'verifier'),
            'prev' => $prev,
            'prevElec' => $prevElec,
            'prevWater' => $prevWater,
        ]);
    }

    public function edit(MeterReading $logsheet)
    {
        $this->authorizeEdit($logsheet);
        $last = MeterReading::previousOf($logsheet->tanggal);
        return view('logsheet.form', ['reading' => $logsheet, 'last' => $last]);
    }

    public function update(Request $request, MeterReading $logsheet)
    {
        $this->authorizeEdit($logsheet);
        $data = $this->validated($request, $logsheet);

        foreach (['foto_kwh', 'foto_air'] as $f) {
            if ($request->hasFile($f)) {
                if (! empty($logsheet->$f)) {
                    Storage::disk('public')->delete($logsheet->$f);
                }
                $data[$f] = $request->file($f)->store('logsheet', 'public');
            }
        }
        // Data berubah → hanya input teknisi pada hari berjalan yang membutuhkan verifikasi ulang
        $isTeknisi = Auth::user()->role === 'teknisi';
        $isToday   = $logsheet->tanggal?->toDateString() === today()->toDateString();
        if ($isTeknisi && $isToday) {
            $data['verified_at'] = null;
            $data['verified_by'] = null;
        } else {
            $data['verified_at'] = now();
            $data['verified_by'] = Auth::id();
        }

        $logsheet->update($data);

        return redirect()->route('logsheet.index')->with('success', 'Logsheet berhasil diperbarui.');
    }

    public function destroy(MeterReading $logsheet)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'superadmin', 'eng_admin', 'eng_spv'], true), 403, 'Role Teknisi tidak memiliki hak akses untuk menghapus data logsheet.');
        
        $filesToDelete = array_values(array_filter([$logsheet->foto_kwh, $logsheet->foto_air]));
        if (! empty($filesToDelete)) {
            Storage::disk('public')->delete($filesToDelete);
        }

        $tanggalStr = $logsheet->tanggal ? $logsheet->tanggal->translatedFormat('d F Y') : 'terpilih';
        $logsheet->delete();

        return redirect()->route('logsheet.index')->with('success', 'Logsheet tanggal ' . $tanggalStr . ' berhasil dihapus.');
    }

    /** Verifikasi: tandai data sudah dicrosscheck dengan foto (Admin, Eng Admin, Eng Spv). */
    public function verify(MeterReading $logsheet)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'superadmin', 'eng_admin', 'eng_spv'], true), 403);
        $logsheet->update(['verified_at' => now(), 'verified_by' => Auth::id()]);
        return back()->with('success', 'Logsheet ' . $logsheet->tanggal->format('d/m/Y') . ' telah diverifikasi.');
    }

    /**
     * Verifikasi Masal Logsheet (Khusus Super Admin, Maksimal 1 Bulan).
     */
    public function bulkVerify(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak melakukan verifikasi masal.');

        $ids = $request->input('ids');
        if (!is_array($ids) || empty($ids)) {
            return back()->with('warning', 'Pilih minimal satu data logsheet untuk diverifikasi.');
        }

        $readings = MeterReading::whereIn('id', $ids)->get();
        if ($readings->isEmpty()) {
            return back()->with('warning', 'Data logsheet yang dipilih tidak ditemukan.');
        }

        // Batasan rentang maksimal 1 bulan (31 hari)
        $dates = $readings->pluck('tanggal')->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())->unique()->values();
        $minDate = $dates->min();
        $maxDate = $dates->max();

        if ($minDate && $maxDate) {
            $diffDays = \Carbon\Carbon::parse($minDate)->diffInDays(\Carbon\Carbon::parse($maxDate));
            if ($diffDays > 31) {
                return back()->with('error', 'Verifikasi masal dibatasi maksimal untuk rentang 1 bulan (31 hari).');
            }
        }

        $now = now();
        $adminId = Auth::id();
        $updatedCount = 0;

        foreach ($readings as $reading) {
            $reading->update([
                'verified_at' => $now,
                'verified_by' => $adminId,
            ]);
            $updatedCount++;
        }

        $periode = $request->input('periode', $minDate ? \Carbon\Carbon::parse($minDate)->format('Y-m') : now()->format('Y-m'));
        $msg = "Berhasil memverifikasi {$updatedCount} data logsheet secara masal.";

        return redirect()->route('logsheet.index', ['periode' => $periode])
            ->with('success', $msg)
            ->with('status', $msg);
    }

    /**
     * Hapus Masal Logsheet (Khusus Super Admin, Maksimal 1 Bulan).
     */
    public function bulkDestroy(Request $request)
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak melakukan penghapusan masal.');

        $ids = $request->input('ids');
        if (!is_array($ids) || empty($ids)) {
            return back()->with('warning', 'Pilih minimal satu data logsheet untuk dihapus.');
        }

        $readings = MeterReading::whereIn('id', $ids)->get();
        if ($readings->isEmpty()) {
            return back()->with('warning', 'Data logsheet yang dipilih tidak ditemukan.');
        }

        // Batasan rentang maksimal 1 bulan (31 hari)
        $dates = $readings->pluck('tanggal')->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())->unique()->values();
        $minDate = $dates->min();
        $maxDate = $dates->max();

        if ($minDate && $maxDate) {
            $diffDays = \Carbon\Carbon::parse($minDate)->diffInDays(\Carbon\Carbon::parse($maxDate));
            if ($diffDays > 31) {
                return back()->with('error', 'Penghapusan masal dibatasi maksimal untuk rentang 1 bulan (31 hari) demi keamanan data.');
            }
        }

        $deletedCount = 0;
        $filesToDelete = [];

        foreach ($readings as $reading) {
            if ($reading->foto_kwh) {
                $filesToDelete[] = $reading->foto_kwh;
            }
            if ($reading->foto_air) {
                $filesToDelete[] = $reading->foto_air;
            }
            $reading->delete();
            $deletedCount++;
        }

        if (! empty($filesToDelete)) {
            Storage::disk('public')->delete(array_values(array_filter($filesToDelete)));
        }

        $periode = $request->input('periode', $minDate ? \Carbon\Carbon::parse($minDate)->format('Y-m') : now()->format('Y-m'));
        $msg = "Berhasil menghapus {$deletedCount} data logsheet secara permanen beserta lampiran fotonya.";

        return redirect()->route('logsheet.index', ['periode' => $periode])
            ->with('success', $msg)
            ->with('status', $msg);
    }

    /** Export Excel (.xls) */
    public function exportExcel(Request $request)
    {
        [$year, $month] = $this->period($request);
        $rows    = MeterReading::monthWithUsage($year, $month);
        $summary = $this->summary($rows);
        $html    = view('logsheet.export-excel', compact('rows', 'summary', 'year', 'month'))->render();

        return response($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="Logsheet_%04d-%02d.xls"', $year, $month),
        ]);
    }

    /** Export PDF (halaman cetak → Simpan sebagai PDF) */
    public function exportPdf(Request $request)
    {
        [$year, $month] = $this->period($request);
        $rows    = MeterReading::monthWithUsage($year, $month);
        $summary = $this->summary($rows);
        return view('logsheet.export-pdf', compact('rows', 'summary', 'year', 'month'));
    }

    // ── Helpers ───────────────────────────────────────

    private function period(Request $request): array
    {
        $p = $request->input('periode', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $p)) {
            $p = now()->format('Y-m');
        }
        return array_map('intval', explode('-', $p));
    }

    private function summary($rows): array
    {
        $bp = $rows->sum(fn ($r) => $r->pakai_bp ?? 0);
        $lbp = $rows->sum(fn ($r) => $r->pakai_lbp ?? 0);
        $kwh = $rows->sum(fn ($r) => $r->pakai_kwh ?? 0);
        $air = $rows->sum(fn ($r) => $r->pakai_air ?? 0);

        return [
            'bp'     => round($bp, 2),
            'lbp'    => round($lbp, 2),
            'lbp1'   => round($rows->sum('pakai_lbp1'), 2),
            'lbp2'   => round($rows->sum('pakai_lbp2'), 2),
            'lwbp'   => round($rows->sum('pakai_lwbp'), 2),
            'wbp'    => round($rows->sum('pakai_wbp'), 2),
            'total'  => round($rows->sum('pakai_total'), 2),
            'kwh'    => round($kwh, 2),
            'air'    => round($air, 2),
            'jumlah' => $rows->count(),
        ];
    }

    private function authorizeEdit(MeterReading $r): void
    {
        $u = Auth::user();
        if (in_array($u->role, ['admin', 'eng_admin', 'eng_spv'], true)) return;
        if ($u->role === 'teknisi') {
            abort(403, 'Role Teknisi hanya memiliki hak akses untuk memasukan data logsheet dan tidak dapat merubah atau mengedit data.');
        }
        if ($r->user_id !== $u->id || ! $r->tanggal->isToday()) {
            abort(403, 'Pengguna hanya dapat mengubah logsheet miliknya pada hari yang sama.');
        }
    }

    private function validated(Request $request, ?MeterReading $current = null): array
    {
        $canManage = in_array(Auth::user()->role, ['admin', 'eng_admin', 'eng_spv'], true);
        $foto      = ($current ? 'nullable' : 'required') . '|image|mimes:jpg,jpeg,png,webp|max:5120';

        $data = $request->validate([
            'tanggal'     => ['required', 'date', 'before_or_equal:today',
                              'unique:meter_readings,tanggal' . ($current ? ',' . $current->id : '')],
            'stand_bp'    => 'nullable|numeric|min:0',
            'stand_lbp1'  => 'nullable|numeric|min:0',
            'stand_lbp2'  => 'nullable|numeric|min:0',
            'stand_total' => 'nullable|numeric|min:0',
            'stand_lwbp'  => 'nullable|numeric|min:0',
            'stand_wbp'   => 'nullable|numeric|min:0',
            'stand_air'   => 'required|numeric|min:0',
            'foto_kwh'    => $foto,
            'foto_air'    => $foto,
            'catatan'     => 'nullable|string|max:1000',
        ], [
            'tanggal.unique'          => 'Logsheet untuk tanggal ini sudah diinput.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
            'stand_air.required'      => 'Stand water meter wajib diisi.',
            'foto_kwh.required'       => 'Foto meteran listrik wajib diunggah sebagai bukti.',
            'foto_air.required'       => 'Foto water meter wajib diunggah sebagai bukti.',
            'image'                   => 'File harus berupa gambar (jpg, png, webp).',
            'max'                     => 'Ukuran foto maksimal 5 MB.',
        ]);

        // Jika input menggunakan AMR PLN T33N, sinkronkan ke stand_wbp dan stand_lwbp
        if (isset($data['stand_bp']) && $data['stand_bp'] !== null) {
            $data['stand_wbp'] = $data['stand_bp'];
        }
        if (isset($data['stand_lbp1'], $data['stand_lbp2']) && $data['stand_lbp1'] !== null && $data['stand_lbp2'] !== null) {
            $data['stand_lwbp'] = round($data['stand_lbp1'] + $data['stand_lbp2'], 2);
        }

        // Teknisi hanya boleh input untuk hari ini
        if (! $canManage && $data['tanggal'] !== today()->toDateString()) {
            back()->withInput()->withErrors(['tanggal' => 'Teknisi hanya dapat menginput logsheet hari ini.'])->throwResponse();
        }

        // Stand meter tidak boleh mundur / melompati pencatatan berikutnya
        $prev   = MeterReading::previousOf($data['tanggal']);
        $next   = MeterReading::nextOf($data['tanggal']);
        $labels = ['stand_bp' => 'Stand BP', 'stand_lbp1' => 'Stand LBP 1', 'stand_lbp2' => 'Stand LBP 2', 'stand_total' => 'Stand Total', 'stand_air' => 'Air'];
        $errors = [];
        foreach ($labels as $k => $label) {
            if (! isset($data[$k]) || $data[$k] === null) continue;
            if ($prev && $prev->$k !== null && $data[$k] < $prev->$k) {
                $errors[$k] = "Stand $label tidak boleh lebih kecil dari pencatatan sebelumnya (" . number_format($prev->$k, 2, ',', '.') . ').';
            } elseif ($next && $next->$k !== null && $data[$k] > $next->$k) {
                $errors[$k] = "Stand $label tidak boleh lebih besar dari pencatatan berikutnya (" . number_format($next->$k, 2, ',', '.') . ').';
            }
        }
        if ($errors) {
            back()->withInput()->withErrors($errors)->throwResponse();
        }

        return $data;
    }
}
