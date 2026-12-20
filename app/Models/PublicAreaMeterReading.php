<?php

namespace App\Models;

use App\Traits\HasVerificationStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicAreaMeterReading extends Model
{
    use HasFactory, HasVerificationStatus;

    protected $table = 'public_area_meter_readings';

    protected $fillable = [
        'tanggal',
        'category',
        'meter_key',
        'meter_name',
        'unit',
        'stand_meter',
        'foto',
        'catatan',
        'user_id',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'tanggal'     => 'date',
        'stand_meter' => 'float',
        'verified_at' => 'datetime',
    ];

    /**
     * Definisi Daftar Water Meter Public Area (3 meter)
     */
    public static function waterMeters(): array
    {
        return [
            'cooling_tower' => [
                'key'      => 'cooling_tower',
                'name'     => 'Water Meter Cooling Tower 12A',
                'label'    => 'Cooling Tower 12A',
                'location' => 'Lantai 12A',
                'unit'     => 'm³',
                'color'    => '#06b6d4',
                'badge'    => 'Cooling Tower',
                'desc'     => 'Pencatatan meter air untuk operasional Cooling Tower Lantai 12A',
            ],
            'toilet_sky_lobby' => [
                'key'      => 'toilet_sky_lobby',
                'name'     => 'Water Meter Toilet Sky Lobby 11 & Mushola 12',
                'label'    => 'Toilet Sky Lobby 11 & Mushola 12',
                'location' => 'Sky Lobby Lt. 11 & Mushola Lt. 12',
                'unit'     => 'm³',
                'color'    => '#3b82f6',
                'badge'    => 'Sky Lobby & Mushola',
                'desc'     => 'Pencatatan meter air Toilet Sky Lobby Lantai 11 dan Mushola Lantai 12',
            ],
            'pantry_office' => [
                'key'      => 'pantry_office',
                'name'     => 'Water Meter Pantry Office',
                'label'    => 'Pantry Office',
                'location' => 'Area Pantry Office',
                'unit'     => 'm³',
                'color'    => '#10b981',
                'badge'    => 'Pantry Office',
                'desc'     => 'Pencatatan meter air utilitas Pantry Office',
            ],
        ];
    }

    /**
     * Definisi Daftar KWh Meter PA (11 Panel Listrik Public Area sesuai template ELECTRICITY PUBLIC AREA)
     */
    public static function kwhPaMeters(): array
    {
        return [
            'db_lift_service_brs_60' => [
                'key'          => 'db_lift_service_brs_60',
                'col'          => 'C',
                'name'         => 'DB. Lift Service/BRS Lt 60',
                'excel_header' => "DB. Lift Service/BRS \nLt 60 (GWh)",
                'label'        => 'DB. Lift Service/BRS Lt 60',
                'location'     => 'Lantai 60',
                'floor_group'  => 'Lt. 60',
                'unit'         => 'GWh',
                'decimals'     => 7,
                'num_format'   => '0.0000000',
                'color'        => '#ef4444',
                'badge'        => 'GWh · Lt. 60',
                'desc'         => 'Panel Lift Service / BRS Lantai 60 (satuan GWh)',
            ],
            'db_lift_private_brp_60' => [
                'key'          => 'db_lift_private_brp_60',
                'col'          => 'D',
                'name'         => 'DB. Lift Private BRP Lt 60',
                'excel_header' => "DB. Lift Private BRP\nLt 60 (GWh) ",
                'label'        => 'DB. Lift Private BRP Lt 60',
                'location'     => 'Lantai 60',
                'floor_group'  => 'Lt. 60',
                'unit'         => 'GWh',
                'decimals'     => 7,
                'num_format'   => '0.0000000',
                'color'        => '#f97316',
                'badge'        => 'GWh · Lt. 60',
                'desc'         => 'Panel Lift Private BRP Lantai 60 (satuan GWh)',
            ],
            'db_lp_roof_60' => [
                'key'          => 'db_lp_roof_60',
                'col'          => 'E',
                'name'         => 'DB LP ROOF Lt 60',
                'excel_header' => 'DB LP ROOF Lt 60 (kWh)',
                'label'        => 'DB LP ROOF Lt 60',
                'location'     => 'Lantai 60 (Roof)',
                'floor_group'  => 'Lt. 60',
                'unit'         => 'kWh',
                'decimals'     => 7,
                'num_format'   => '0.0000000',
                'color'        => '#eab308',
                'badge'        => 'kWh · Lt. 60',
                'desc'         => 'Panel DB LP Roof Lantai 60 (satuan kWh)',
            ],
            'db_vac_roof_60' => [
                'key'          => 'db_vac_roof_60',
                'col'          => 'F',
                'name'         => 'DB VAC ROOF Lt 60',
                'excel_header' => 'DB VAC ROOF Lt 60 (kWh)',
                'label'        => 'DB VAC ROOF Lt 60',
                'location'     => 'Lantai 60 (Roof)',
                'floor_group'  => 'Lt. 60',
                'unit'         => 'kWh',
                'decimals'     => 1,
                'num_format'   => '0.0',
                'color'        => '#f59e0b',
                'badge'        => 'kWh · Lt. 60',
                'desc'         => 'Panel DB VAC Roof Lantai 60 (satuan kWh)',
            ],
            'db_lift_hyundai_12' => [
                'key'          => 'db_lift_hyundai_12',
                'col'          => 'G',
                'name'         => 'DB Lift Hyundai Lt 12',
                'excel_header' => "DB Lift Hyundai \nLt 12 (MWh)",
                'label'        => 'DB Lift Hyundai Lt 12',
                'location'     => 'Lantai 12',
                'floor_group'  => 'Lt. 12',
                'unit'         => 'MWh',
                'decimals'     => 7,
                'num_format'   => '0.0000000',
                'color'        => '#10b981',
                'badge'        => 'MWh · Lt. 12',
                'desc'         => 'Panel DB Lift Hyundai Lantai 12 (satuan MWh)',
            ],
            'db_lampu_penerangan_12' => [
                'key'          => 'db_lampu_penerangan_12',
                'col'          => 'H',
                'name'         => 'DB Lampu Penerangan Lt 12',
                'excel_header' => 'DB Lampu Penerangan Lt 12 (kWh)',
                'label'        => 'DB Lampu Penerangan Lt 12',
                'location'     => 'Lantai 12',
                'floor_group'  => 'Lt. 12',
                'unit'         => 'kWh',
                'decimals'     => 1,
                'num_format'   => '0.0',
                'color'        => '#06b6d4',
                'badge'        => 'kWh · Lt. 12',
                'desc'         => 'Panel DB Lampu Penerangan Lantai 12 (satuan kWh)',
            ],
            'panel_lampu_facade_12' => [
                'key'          => 'panel_lampu_facade_12',
                'col'          => 'I',
                'name'         => 'Panel Lampu FACADE (Lantai 12)',
                'excel_header' => "Panel Lampu \nFACADE (Lantai 12)",
                'label'        => 'Panel Lampu FACADE (Lantai 12)',
                'location'     => 'Lantai 12',
                'floor_group'  => 'Lt. 12',
                'unit'         => 'kWh',
                'decimals'     => 1,
                'num_format'   => '0.0',
                'color'        => '#3b82f6',
                'badge'        => 'kWh · Lt. 12',
                'desc'         => 'Panel Lampu FACADE Lantai 12 (satuan kWh)',
            ],
            'mp_power_socket_11' => [
                'key'          => 'mp_power_socket_11',
                'col'          => 'J',
                'name'         => 'MP Power Socket lt 11',
                'excel_header' => 'MP Power Socket lt 11 (kWh)',
                'label'        => 'MP Power Socket lt 11',
                'location'     => 'Lantai 11',
                'floor_group'  => 'Lt. 11',
                'unit'         => 'kWh',
                'decimals'     => 1,
                'num_format'   => '0.0',
                'color'        => '#6366f1',
                'badge'        => 'kWh · Lt. 11',
                'desc'         => 'Panel MP Power Socket Lantai 11 (satuan kWh)',
            ],
            'main_panel_11' => [
                'key'          => 'main_panel_11',
                'col'          => 'K',
                'name'         => 'Main Panel (MP) Lantai 11',
                'excel_header' => 'Main Panel (MP) Lantai 11 (MWh)',
                'label'        => 'Main Panel (MP) Lantai 11',
                'location'     => 'Lantai 11',
                'floor_group'  => 'Lt. 11',
                'unit'         => 'MWh',
                'decimals'     => 7,
                'num_format'   => '0.0000000',
                'color'        => '#8b5cf6',
                'badge'        => 'MWh · Lt. 11',
                'desc'         => 'Main Panel (MP) Lantai 11 (satuan MWh)',
            ],
            'db_outdoor_ac_sky_9' => [
                'key'          => 'db_outdoor_ac_sky_9',
                'col'          => 'L',
                'name'         => 'DB Outdoor AC Sky Lobby lt 9',
                'excel_header' => 'DB Outdoor AC Sky Lobby lt 9 (kWh)',
                'label'        => 'DB Outdoor AC Sky Lobby lt 9',
                'location'     => 'Lantai 9 (Sky Lobby)',
                'floor_group'  => 'Lt. 9 & B1-10',
                'unit'         => 'kWh',
                'decimals'     => 1,
                'num_format'   => '0.0',
                'color'        => '#ec4899',
                'badge'        => 'kWh · Lt. 9',
                'desc'         => 'Panel DB Outdoor AC Sky Lobby Lantai 9 (satuan kWh)',
            ],
            'db_landing_hyundai_b1_10' => [
                'key'          => 'db_landing_hyundai_b1_10',
                'col'          => 'M',
                'name'         => 'DB Landing Hyundai Lt B1- 10',
                'excel_header' => "DB Landing Hyundai\n Lt B1- 10 (kWh)",
                'label'        => 'DB Landing Hyundai Lt B1- 10',
                'location'     => 'Lantai B1 - 10',
                'floor_group'  => 'Lt. 9 & B1-10',
                'unit'         => 'kWh',
                'decimals'     => 1,
                'num_format'   => '0.0',
                'color'        => '#14b8a6',
                'badge'        => 'kWh · B1-10',
                'desc'         => 'Panel DB Landing Hyundai Lantai B1 - 10 (satuan kWh)',
            ],
        ];
    }

    /**
     * Ambil definisi daftar meter berdasarkan kategori.
     */
    public static function metersForCategory(string $category): array
    {
        return match ($category) {
            'water'  => static::waterMeters(),
            'kwh_pa' => static::kwhPaMeters(),
            default  => static::electricityMeters(),
        };
    }

    /**
     * Ambil nilai string desimal persis dari DB/atribut tanpa konversi float IEEE-754.
     */
    public function exactStandValue(): ?string
    {
        if (! $this->exists || $this->isDirty('stand_meter')) {
            $raw = $this->attributes['stand_meter'] ?? $this->stand_meter;
        } else {
            $raw = $this->getRawOriginal('stand_meter') ?? $this->stand_meter;
        }

        return static::normalizeExactDecimal($raw);
    }

    /**
     * Normalisasi int|float|string desimal menjadi string angka persis tanpa padding 0
     * dan tanpa noise biner IEEE-754 (misal .900000000023).
     */
    public static function normalizeExactDecimal(int|float|string|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (! is_finite($value)) {
                return null;
            }
            $s = (string) $value;
        } else {
            $s = trim(str_replace(' ', '', $value));
            if ($s === '') {
                return null;
            }
        }

        // Tangani notasi ilmiah (misal 1.0E-6) agar tampil desimal biasa
        if (stripos($s, 'e') !== false && preg_match('/^([+-]?)(\d+)(?:\.(\d+))?[eE]([+-]?\d+)$/', $s, $m)) {
            $sign = $m[1] === '-' ? '-' : '';
            $digits = $m[2] . ($m[3] ?? '');
            $fracLen = isset($m[3]) ? strlen($m[3]) : 0;
            $exp = (int) $m[4] - $fracLen;

            if ($exp >= 0) {
                $s = $sign . $digits . str_repeat('0', $exp);
            } else {
                $pos = strlen($digits) + $exp;
                if ($pos <= 0) {
                    $s = $sign . '0.' . str_repeat('0', abs($pos)) . $digits;
                } else {
                    $s = $sign . substr($digits, 0, $pos) . '.' . substr($digits, $pos);
                }
            }
        }

        $s = ltrim($s, '+');
        if (str_contains($s, '.')) {
            $s = rtrim(rtrim($s, '0'), '.');
        }

        if ($s === '' || $s === '-0' || $s === '-') {
            return '0';
        }

        return $s;
    }

    public static function decimalCompare(int|float|string $a, int|float|string $b): int
    {
        $sa = static::normalizeExactDecimal($a) ?? '0';
        $sb = static::normalizeExactDecimal($b) ?? '0';

        if (function_exists('bccomp')) {
            return bccomp($sa, $sb, 12);
        }

        $fa = (float) $sa;
        $fb = (float) $sb;
        return $fa < $fb ? -1 : ($fa > $fb ? 1 : 0);
    }

    public static function decimalSub(int|float|string $a, int|float|string $b): string
    {
        $sa = static::normalizeExactDecimal($a) ?? '0';
        $sb = static::normalizeExactDecimal($b) ?? '0';

        if (function_exists('bcsub')) {
            return static::normalizeExactDecimal(bcsub($sa, $sb, 12)) ?? '0';
        }

        return static::normalizeExactDecimal(round((float) $sa - (float) $sb, 10)) ?? '0';
    }

    public static function decimalAdd(int|float|string $a, int|float|string $b): string
    {
        $sa = static::normalizeExactDecimal($a) ?? '0';
        $sb = static::normalizeExactDecimal($b) ?? '0';

        if (function_exists('bcadd')) {
            return static::normalizeExactDecimal(bcadd($sa, $sb, 12)) ?? '0';
        }

        return static::normalizeExactDecimal(round((float) $sa + (float) $sb, 10)) ?? '0';
    }

    /**
     * Format angka stand / pemakaian aktual tanpa mengubah jumlah angka di belakang koma
     * dan tanpa artefak float IEEE-754.
     */
    public static function formatActualValue(int|float|string|null $value, bool $forInput = false): string
    {
        $trimmed = static::normalizeExactDecimal($value);
        if ($trimmed === null) {
            return $forInput ? '' : '—';
        }

        if ($forInput) {
            return $trimmed;
        }

        $neg = str_starts_with($trimmed, '-');
        $unsigned = $neg ? substr($trimmed, 1) : $trimmed;
        $parts = explode('.', $unsigned, 2);

        $intPart = ltrim($parts[0], '0');
        if ($intPart === '') {
            $intPart = '0';
        }

        // Sisipkan pemisah ribuan '.' pada string integer agar aman untuk angka berapapun panjangnya
        $intFmt = strrev(implode('.', str_split(strrev($intPart), 3)));
        if ($neg && ($intFmt !== '0' || isset($parts[1]))) {
            $intFmt = '-' . $intFmt;
        }

        return isset($parts[1]) ? ($intFmt . ',' . $parts[1]) : $intFmt;
    }

    /**
     * Format angka stand / pemakaian sesuai jumlah desimal tiap meter.
     */
    public static function formatValueByPrecision(?float $value, int $decimals = 2, bool $forInput = false): string
    {
        if ($value === null) {
            return $forInput ? '' : '—';
        }

        if ($forInput) {
            return number_format($value, $decimals, '.', '');
        }

        return number_format($value, $decimals, ',', '.');
    }

    /**
     * Definisi Daftar KWh Meter Listrik Public Area
     */
    public static function electricityMeters(): array
    {
        return [
            'kwh_public_area' => [
                'key'      => 'kwh_public_area',
                'name'     => 'KWh Meter Public Area',
                'label'    => 'KWh Meter Public Area',
                'location' => 'Panel Distribusi Public Area',
                'unit'     => 'kWh',
                'color'    => '#fbbf24',
                'badge'    => 'KWh Meter',
                'desc'     => 'Pencatatan stand meteran listrik daya & penerangan public area gedung',
            ],
        ];
    }

    /**
     * Relasi ke Teknisi pencatat
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Supervisor/Admin pemverifikasi
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Ambil pencatatan sebelumnya untuk meter_key yang sama
     */
    public static function previousOf($date, string $category, string $meterKey): ?self
    {
        return static::where('category', $category)
            ->where('meter_key', $meterKey)
            ->whereDate('tanggal', '<', $date)
            ->whereNotNull('stand_meter')
            ->orderByDesc('tanggal')
            ->first();
    }

    /**
     * Ambil pencatatan berikutnya untuk meter_key yang sama
     */
    public static function nextOf($date, string $category, string $meterKey): ?self
    {
        return static::where('category', $category)
            ->where('meter_key', $meterKey)
            ->whereDate('tanggal', '>', $date)
            ->whereNotNull('stand_meter')
            ->orderBy('tanggal')
            ->first();
    }

    /**
     * Rekap data bulanan per kategori beserta kalkulasi pemakaian dan akumulatif
     */
    public static function monthWithUsage(int $year, int $month, string $category): Collection
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end   = (clone $start)->endOfMonth();

        return static::intervalWithUsage($start->toDateString(), $end->toDateString(), $category);
    }

    /**
     * Rekap data rentang interval tanggal (hingga 12 bulan) per kategori beserta kalkulasi pemakaian dan akumulatif
     */
    public static function intervalWithUsage(string $startDate, string $endDate, string $category): Collection
    {
        $rows = static::with(['user', 'verifier'])
            ->where('category', $category)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->orderBy('tanggal')
            ->get();

        // Kelompokkan per meter_key untuk menghitung selisih stand dan akumulatif
        $meters = static::metersForCategory($category);
        $prevReadings = [];
        $cumSums = [];

        foreach ($meters as $key => $meta) {
            $prevReadings[$key] = static::previousOf($startDate, $category, $key);
            $cumSums[$key] = $category === 'kwh_pa' ? '0' : 0.0;
        }

        foreach ($rows as $row) {
            $key = $row->meter_key;
            $precision = $category === 'kwh_pa' ? 12 : (int) ($meters[$key]['decimals'] ?? 2);
            $prev = $prevReadings[$key] ?? null;

            if ($category === 'kwh_pa') {
                $curExact = $row->exactStandValue();
                $prevExact = $prev?->exactStandValue();
                if ($curExact !== null && $prevExact !== null) {
                    $row->pemakaian_exact = static::decimalSub($curExact, $prevExact);
                    $row->pemakaian = (float) $row->pemakaian_exact;
                } else {
                    $row->pemakaian_exact = null;
                    $row->pemakaian = null;
                }

                if ($row->pemakaian_exact !== null) {
                    $cumSums[$key] = static::decimalAdd($cumSums[$key] ?? '0', $row->pemakaian_exact);
                    $row->cum_usage_exact = $cumSums[$key];
                    $row->cum_usage = (float) $cumSums[$key];
                } else {
                    $hasCum = static::decimalCompare($cumSums[$key] ?? '0', '0') > 0;
                    $row->cum_usage_exact = $hasCum ? $cumSums[$key] : null;
                    $row->cum_usage = $hasCum ? (float) $cumSums[$key] : null;
                }
            } else {
                if ($row->stand_meter !== null && $prev && $prev->stand_meter !== null) {
                    $row->pemakaian = round($row->stand_meter - $prev->stand_meter, $precision);
                } else {
                    $row->pemakaian = null;
                }

                if ($row->pemakaian !== null) {
                    $cumSums[$key] = round(($cumSums[$key] ?? 0) + $row->pemakaian, $precision);
                    $row->cum_usage = $cumSums[$key];
                } else {
                    $row->cum_usage = ($cumSums[$key] ?? 0) > 0 ? $cumSums[$key] : null;
                }
            }

            $prevReadings[$key] = $row;
        }

        return $rows;
    }
}
