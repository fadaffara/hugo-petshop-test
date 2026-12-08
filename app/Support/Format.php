<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class Format
{
    /** 85000 => "Rp 85.000" */
    public static function rupiah(int|float $angka): string
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }

    /** "2026-12-05" => "Sabtu, 5 Desember 2026" */
    public static function tanggal(CarbonInterface|string $tanggal): string
    {
        return Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j F Y');
    }

    /** "0812-3456-7890" / "+62 812 3456 7890" / "81234567890" => "6281234567890". Aman dipanggil berulang. */
    public static function nomorWa(string $nomor): string
    {
        $digit = preg_replace('/\D+/', '', $nomor);

        if (str_starts_with($digit, '0')) {
            return '62' . substr($digit, 1);
        }

        return str_starts_with($digit, '8') ? '62' . $digit : $digit;
    }

    /** "6281234567890" => "0812 3456 7890" untuk tampilan. */
    public static function nomorWaTampil(string $nomor): string
    {
        $digit = self::nomorWa($nomor);
        $lokal = str_starts_with($digit, '62') ? '0' . substr($digit, 2) : $digit;

        return trim(chunk_split($lokal, 4, ' '));
    }
}
