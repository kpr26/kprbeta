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
}
