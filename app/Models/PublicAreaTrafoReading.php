<?php

namespace App\Models;

use App\Traits\HasVerificationStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicAreaTrafoReading extends Model
{
    use HasFactory, HasVerificationStatus;

    protected $table = 'public_area_trafo_readings';

    protected $fillable = [
        'tanggal',

        // Trafo A
        'trafo_a_suhu_ch1',
        'trafo_a_suhu_ch2',
        'trafo_a_suhu_ch3',
        'trafo_a_status',
        'trafo_a_noise',
        'trafo_a_vrt_status',
        'trafo_a_vrt_mode',
        'trafo_a_foto_tcu',
        'trafo_a_others',

        // Trafo B
        'trafo_b_suhu_ch1',
        'trafo_b_suhu_ch2',
        'trafo_b_suhu_ch3',
        'trafo_b_status',
        'trafo_b_noise',
        'trafo_b_vrt_status',
        'trafo_b_vrt_mode',
        'trafo_b_foto_tcu',
        'trafo_b_others',

        // System Pendingin Ruangan (AC)
        'ac_status',
        'ac_mode',
        'ac_unit_beroperasi',
        'ac_set_point_suhu',
        'ac_suhu_ruangan',
        'ac_foto_remote',
        'ac_others',

        // Catatan & Verifikasi
        'catatan',
        'user_id',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'tanggal'            => 'date',
        'trafo_a_suhu_ch1'   => 'float',
        'trafo_a_suhu_ch2'   => 'float',
        'trafo_a_suhu_ch3'   => 'float',
        'trafo_b_suhu_ch1'   => 'float',
        'trafo_b_suhu_ch2'   => 'float',
        'trafo_b_suhu_ch3'   => 'float',
        'ac_unit_beroperasi' => 'integer',
        'ac_set_point_suhu'  => 'float',
        'ac_suhu_ruangan'    => 'float',
        'verified_at'        => 'datetime',
    ];

    /**
     * Hitung suhu maksimum di antara Ch1, Ch2, dan Ch3 pada Trafo A
     */
    public function maxSuhuTrafoA(): ?float
    {
        $temps = array_filter([
            $this->trafo_a_suhu_ch1,
            $this->trafo_a_suhu_ch2,
            $this->trafo_a_suhu_ch3,
        ], fn ($v) => $v !== null && $v !== '');

        return count($temps) ? max($temps) : null;
    }

    /**
     * Hitung suhu maksimum di antara Ch1, Ch2, dan Ch3 pada Trafo B
     */
    public function maxSuhuTrafoB(): ?float
    {
        $temps = array_filter([
            $this->trafo_b_suhu_ch1,
            $this->trafo_b_suhu_ch2,
            $this->trafo_b_suhu_ch3,
        ], fn ($v) => $v !== null && $v !== '');

        return count($temps) ? max($temps) : null;
    }

    /**
     * Evaluasi status batas suhu (Threshold) Trafo A berdasarkan aturan:
     * - TRIP: ≥ 135 °C
     * - ALARM: ≥ 120 °C
     * - FAN ON: ≥ 90 °C
     * - FAN OFF: < 70 °C
     */
    public function thresholdTrafoA(): array
    {
        return self::calculateThreshold($this->maxSuhuTrafoA());
    }

    /**
     * Evaluasi status batas suhu (Threshold) Trafo B
     */
    public function thresholdTrafoB(): array
    {
        return self::calculateThreshold($this->maxSuhuTrafoB());
    }

    /**
     * Logika evaluasi status ambang batas suhu trafo
     */
    public static function calculateThreshold(?float $maxTemp): array
    {
        if ($maxTemp === null) {
            return [
                'level'  => 'none',
                'label'  => '—',
                'color'  => 'var(--text-muted)',
                'bg'     => 'transparent',
                'border' => 'var(--border)',
                'desc'   => 'Belum ada data suhu',
            ];
        }

        if ($maxTemp >= 135.0) {
            return [
                'level'  => 'trip',
                'label'  => 'TRIP (≥135°C)',
                'color'  => '#ef4444',
                'bg'     => 'rgba(239, 68, 68, 0.15)',
                'border' => '#ef4444',
                'desc'   => 'Bahaya Kritis! Suhu mencapai titik TRIP',
            ];
        }

        if ($maxTemp >= 120.0) {
            return [
                'level'  => 'alarm',
                'label'  => 'ALARM (≥120°C)',
                'color'  => '#f97316',
                'bg'     => 'rgba(249, 115, 22, 0.15)',
                'border' => '#f97316',
                'desc'   => 'Peringatan Suhu Tinggi! Alarm aktif',
            ];
        }

        if ($maxTemp >= 90.0) {
            return [
                'level'  => 'fan_on',
                'label'  => 'FAN ON (≥90°C)',
                'color'  => '#eab308',
                'bg'     => 'rgba(234, 179, 8, 0.15)',
                'border' => '#eab308',
                'desc'   => 'Suhu tinggi, kipas pendingin wajib menyala',
            ];
        }

        if ($maxTemp < 70.0) {
            return [
                'level'  => 'fan_off',
                'label'  => 'FAN OFF (<70°C)',
                'color'  => '#10b981',
                'bg'     => 'rgba(16, 185, 129, 0.15)',
                'border' => '#10b981',
                'desc'   => 'Suhu normal dingin, kipas pendingin mati',
            ];
        }

        // 70.0 s/d 89.9 °C
        return [
            'level'  => 'normal',
            'label'  => 'NORMAL (70–89°C)',
            'color'  => '#38bdf8',
            'bg'     => 'rgba(56, 189, 248, 0.15)',
            'border' => '#38bdf8',
            'desc'   => 'Suhu operasional standar berjalan normal',
        ];
    }

    /**
     * Scope untuk mengambil pembacaan berdasarkan bulan & tahun
     */
    public function scopeForMonth($query, int $year, int $month)
    {
        return $query->whereYear('tanggal', $year)
                     ->whereMonth('tanggal', $month);
    }

    /**
     * Scope untuk rentang interval tanggal
     */
    public function scopeForInterval($query, string $startDate, string $endDate)
    {
        return $query->whereDate('tanggal', '>=', $startDate)
                     ->whereDate('tanggal', '<=', $endDate);
    }

    /**
     * Cari pembacaan terakhir sebelum tanggal tertentu
     */
    public static function previousOf(string $tanggal): ?self
    {
        return static::whereDate('tanggal', '<', $tanggal)
                     ->latest('tanggal')
                     ->first();
    }

    /**
     * Cari pembacaan sesudah tanggal tertentu
     */
    public static function nextOf(string $tanggal): ?self
    {
        return static::whereDate('tanggal', '>', $tanggal)
                     ->orderBy('tanggal')
                     ->first();
    }

    /**
     * Relasi ke Teknisi pencatat
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Verifikator (Supervisor / Super Admin)
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
