<?php

namespace App\Support;

use Carbon\Carbon;

/** Aturan tarif & ukuran Pet Hotel. Harus sama dengan resources/js/hugo/tarif.js. */
class Tarif
{
    public const LABEL_UKURAN = [
        'small' => 'Anjing Small (< 4 kg)',
        'medium' => 'Anjing Medium (4–10 kg)',
        'large' => 'Anjing Large (> 10 kg)',
        'kucing' => 'Kucing',
    ];

    public const LABEL_PENDEK = [
        'small' => 'Small (< 4 kg)',
        'medium' => 'Medium (4–10 kg)',
        'large' => 'Large (> 10 kg)',
        'kucing' => 'Kucing',
    ];

    /** Ukuran Pet Hotel: kucing selalu "kucing"; anjing < 4 small, 4-10 medium, > 10 large. */
    public static function ukuran(string $jenis, float|string|null $beratKg): string
    {
        if ($jenis === 'kucing') {
            return 'kucing';
        }

        $kg = (float) $beratKg;

        return $kg < 4 ? 'small' : ($kg > 10 ? 'large' : 'medium');
    }

    /**
     * Jumlah hari Pet Hotel. Check-in hari ini s/d check-out besok maks 12.00 = 1 hari;
     * check-out lewat batas (default 12.00) menambah 1 hari.
     */
    public static function jumlahHari(string $checkIn, string $checkOut, ?string $jamCheckout, string $batas = '12:00'): int
    {
        $hari = Carbon::parse($checkIn)->startOfDay()->diffInDays(Carbon::parse($checkOut)->startOfDay());
        $hari = max(1, (int) $hari);

        if ($jamCheckout && substr($jamCheckout, 0, 5) > substr($batas, 0, 5)) {
            $hari++;
        }

        return $hari;
    }

    /** DP = persen x total, dibulatkan ke atas (bilangan bulat, sama dengan JS). */
    public static function dp(int $total, int $persen): int
    {
        $persen = max(0, min(100, $persen));

        return intdiv($total * $persen + 99, 100);
    }
}
