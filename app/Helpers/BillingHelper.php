<?php

namespace App\Helpers;

class BillingHelper
{
    /**
     * Format angka stand meter / pemakaian tanpa menambahkan angka 0 otomatis di belakang koma.
     * Menggunakan format Indonesia (pemisah ribuan titik, pemisah desimal koma).
     *
     * Contoh:
     * 93       => "93" (bukan "93,00" atau "93,000")
     * 4512.2   => "4.512,2" (bukan "4.512,20")
     * 0.6      => "0,6" (bukan "0,60")
     * 71.64    => "71,64"
     * 375.535  => "375,535"
     * 12.3456  => "12,3456"
     */
    public static function formatMeter($v, int $maxDecimals = 4): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        $flt = (float) $v;
        $str = number_format($flt, $maxDecimals, ',', '.');
        $str = rtrim(rtrim($str, '0'), ',');
        return $str === '' ? '0' : $str;
    }

    /**
     * Format nilai desimal bersih standar internasional (titik sebagai desimal, tanpa trailing zero).
     * Cocok untuk pengisian value input HTML atau data CSV.
     *
     * Contoh:
     * 93       => "93"
     * 4512.2   => "4512.2"
     * 0.6      => "0.6"
     * 375.535  => "375.535"
     */
    public static function formatRaw($v, int $maxDecimals = 4): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $flt = (float) $v;
        $str = number_format($flt, $maxDecimals, '.', '');
        $str = rtrim(rtrim($str, '0'), '.');
        return $str === '' ? '0' : $str;
    }

    /**
     * Bangun Executive Summary anomali pemakaian listrik (kenaikan/penurunan drastis vs bulan lalu).
     */
    public static function buildEnergyAnomalySummary(int $year, int $month, $tenants, $currentReadingsGrouped): array
    {
        $prevDate  = \Carbon\Carbon::create($year, $month, 1)->subMonth();
        $prevYear  = $prevDate->year;
        $prevMonth = $prevDate->month;

        $tenantMap = $tenants->keyBy('id');
        $tenantIds = $tenantMap->keys()->all();

        $prevReadings = \App\Models\TenantEnergyReading::where('periode_tahun', $prevYear)
            ->where('periode_bulan', $prevMonth)
            ->whereIn('tenant_id', $tenantIds)
            ->get()
            ->keyBy(fn ($r) => $r->tenant_id . '-' . ($r->meter_type ?? 'regular'));

        $items     = [];
        $upCount   = 0;
        $downCount = 0;

        foreach ($currentReadingsGrouped as $tenantId => $tReadings) {
            $tenant = $tenantMap->get($tenantId);
            if (! $tenant) {
                continue;
            }
            foreach ($tReadings as $curr) {
                $meterType = $curr->meter_type ?? 'regular';
                $prev = $prevReadings->get($tenantId . '-' . $meterType);
                if (! $prev) {
                    continue;
                }

                $currUse = (float) $curr->pemakaian;
                $prevUse = (float) $prev->pemakaian;
                $diff    = round($currUse - $prevUse, 4);
                $pct     = $prevUse > 0 ? round(($diff / $prevUse) * 100, 1) : null;

                $isUp   = ($pct !== null && $pct >= 100 && $diff >= 100) || ($prevUse == 0 && $currUse >= 200) || $diff >= 2000;
                $isDown = ($pct !== null && $pct <= -50 && abs($diff) >= 100) || ($prevUse >= 100 && $currUse == 0) || $diff <= -2000;

                if (! $isUp && ! $isDown) {
                    continue;
                }

                if ($isUp) {
                    $upCount++;
                } else {
                    $downCount++;
                }

                $items[] = (object) [
                    'tenant'      => $tenant,
                    'meter_type'  => $meterType,
                    'direction'   => $isUp ? 'up' : 'down',
                    'stand_awal'  => (float) $curr->stand_awal,
                    'stand_akhir' => (float) $curr->stand_akhir,
                    'prev_usage'  => $prevUse,
                    'curr_usage'  => $currUse,
                    'diff'        => $diff,
                    'pct'         => $pct,
                    'foto_url'    => $curr->foto_url,
                    'petugas'     => $curr->user?->name ?? '—',
                    'tanggal'     => $curr->tanggal_catat?->format('d/m/Y') ?? '—',
                    'catatan'     => $curr->catatan,
                ];
            }
        }

        usort($items, fn ($a, $b) => abs($b->diff) <=> abs($a->diff));

        return [
            'total'      => count($items),
            'up_count'   => $upCount,
            'down_count' => $downCount,
            'prev_label' => self::namaBulan($prevMonth) . ' ' . $prevYear,
            'items'      => $items,
        ];
    }

    /**
     * Bangun Executive Summary anomali pemakaian air (kenaikan/penurunan drastis vs bulan lalu).
     */
    public static function buildWaterAnomalySummary(int $year, int $month, $tenants, $currentReadingsKeyed): array
    {
        $prevDate  = \Carbon\Carbon::create($year, $month, 1)->subMonth();
        $prevYear  = $prevDate->year;
        $prevMonth = $prevDate->month;

        $tenantMap = $tenants->keyBy('id');
        $tenantIds = $tenantMap->keys()->all();

        $prevReadings = \App\Models\TenantWaterReading::where('periode_tahun', $prevYear)
            ->where('periode_bulan', $prevMonth)
            ->whereIn('tenant_id', $tenantIds)
            ->get()
            ->keyBy('tenant_id');

        $items     = [];
        $upCount   = 0;
        $downCount = 0;

        foreach ($currentReadingsKeyed as $tenantId => $curr) {
            $tenant = $tenantMap->get($tenantId);
            if (! $tenant) {
                continue;
            }
            $prev = $prevReadings->get($tenantId);
            if (! $prev) {
                continue;
            }

            $currUse = (float) $curr->pemakaian;
            $prevUse = (float) $prev->pemakaian;
            $diff    = round($currUse - $prevUse, 4);
            $pct     = $prevUse > 0 ? round(($diff / $prevUse) * 100, 1) : null;

            $isUp   = ($pct !== null && $pct >= 100 && $diff >= 5) || ($prevUse == 0 && $currUse >= 10) || $diff >= 25;
            $isDown = ($pct !== null && $pct <= -50 && abs($diff) >= 5) || ($prevUse >= 5 && $currUse == 0) || $diff <= -25;

            if (! $isUp && ! $isDown) {
                continue;
            }

            if ($isUp) {
                $upCount++;
            } else {
                $downCount++;
            }

            $items[] = (object) [
                'tenant'      => $tenant,
                'direction'   => $isUp ? 'up' : 'down',
                'stand_awal'  => (float) $curr->stand_awal,
                'stand_akhir' => (float) $curr->stand_akhir,
                'prev_usage'  => $prevUse,
                'curr_usage'  => $currUse,
                'diff'        => $diff,
                'pct'         => $pct,
                'foto_url'    => $curr->foto_url,
                'petugas'     => $curr->user?->name ?? '—',
                'tanggal'     => $curr->tanggal_catat?->format('d/m/Y') ?? '—',
                'catatan'     => $curr->catatan,
            ];
        }

        usort($items, fn ($a, $b) => abs($b->diff) <=> abs($a->diff));

        return [
            'total'      => count($items),
            'up_count'   => $upCount,
            'down_count' => $downCount,
            'prev_label' => self::namaBulan($prevMonth) . ' ' . $prevYear,
            'items'      => $items,
        ];
    }

    private static function namaBulan(int $month): string
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ][$month] ?? (string) $month;
    }
}
