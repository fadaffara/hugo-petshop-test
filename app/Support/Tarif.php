<?php

namespace App\Support;

/**
 * Aturan tarif resmi Hugo Petshop.
 *
 * Pet Hotel anjing ditentukan berat badan:
 *   Small  < 4 kg      => harga_kecil  (Rp 40.000 / hari)
 *   Medium 4 - 10 kg   => harga_sedang (Rp 60.000 / hari)
 *   Large  > 10 kg     => harga_besar  (Rp 80.000 / hari)
 * Kucing memakai harga paket (Rp 45.000 / hari).
 *
 * Batas yang sama dipakai di resources/js/dashboard/komponen.js (ukuranAnjing) supaya
 * harga yang dilihat pelanggan sama dengan yang dihitung server.
 */
class Tarif
{
    public const SMALL = 'small';
    public const MEDIUM = 'medium';
    public const LARGE = 'large';

    public const BATAS_SMALL = 4.0;   // < 4 kg
    public const BATAS_LARGE = 10.0;  // > 10 kg

    public const LABEL = [
        self::SMALL => 'Small (< 4 kg)',
        self::MEDIUM => 'Medium (4–10 kg)',
        self::LARGE => 'Large (> 10 kg)',
    ];

    /** Nama kolom harga per ukuran di tabel services. */
    public const KOLOM = [
        self::SMALL => 'harga_kecil',
        self::MEDIUM => 'harga_sedang',
        self::LARGE => 'harga_besar',
    ];

    public static function ukuranAnjing(?float $beratKg): ?string
    {
        if ($beratKg === null || $beratKg <= 0) {
            return null;
        }

        return match (true) {
            $beratKg < self::BATAS_SMALL => self::SMALL,
            $beratKg > self::BATAS_LARGE => self::LARGE,
            default => self::MEDIUM,
        };
    }

    /** Ukuran hanya relevan untuk anjing (tarif Pet Hotel). */
    public static function ukuran(?string $jenisHewan, ?float $beratKg): ?string
    {
        return $jenisHewan === 'anjing' ? self::ukuranAnjing($beratKg) : null;
    }

    public static function label(?string $ukuran): ?string
    {
        return $ukuran ? (self::LABEL[$ukuran] ?? null) : null;
    }

    /** "4,5 kg" (tanpa nol di belakang koma). */
    public static function berat(?float $kg): ?string
    {
        if ($kg === null) {
            return null;
        }

        return rtrim(rtrim(number_format($kg, 2, ',', '.'), '0'), ',') . ' kg';
    }
}
