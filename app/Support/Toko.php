<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Profil toko & aturan pembayaran. Nilai dari Admin > Pengaturan (tabel settings),
 * dengan cadangan config/hugo.php.
 */
class Toko
{
    public static function nama(): string
    {
        return (string) Setting::ambil(Setting::TOKO_NAMA, config('hugo.nama'));
    }

    public static function alamat(): string
    {
        return (string) Setting::ambil(Setting::TOKO_ALAMAT, config('hugo.alamat'));
    }

    public static function telepon(): string
    {
        return (string) Setting::ambil(Setting::TOKO_TELEPON, config('hugo.telepon'));
    }

    public static function email(): ?string
    {
        return Setting::ambil(Setting::TOKO_EMAIL, config('hugo.email'));
    }

    public static function jamBuka(): string
    {
        return (string) Setting::ambil(Setting::TOKO_JAM_BUKA, config('hugo.jam_buka'));
    }

    /** Persentase DP global (0-100). Default 50. */
    public static function dpPersen(): int
    {
        $n = (int) Setting::ambil(Setting::DP_PERSEN, (string) config('hugo.dp.persen', 50));

        return max(0, min(100, $n));
    }

    /** Batas waktu bayar (jam). Default 1. */
    public static function batasBayarJam(): int
    {
        $n = (int) Setting::ambil(Setting::DP_BATAS_JAM, (string) config('hugo.dp.batas_jam', 1));

        return max(1, min(48, $n));
    }

    public static function batalOtomatis(): bool
    {
        return Setting::ambil(Setting::DP_BATAL_OTOMATIS, '1') === '1';
    }

    /** @return array{bank:string,nomor:string,atas_nama:string} */
    public static function rekening(): array
    {
        return [
            'bank' => (string) Setting::ambil(Setting::REKENING_BANK, config('hugo.rekening.bank')),
            'nomor' => (string) Setting::ambil(Setting::REKENING_NOMOR, config('hugo.rekening.nomor')),
            'atas_nama' => (string) Setting::ambil(Setting::REKENING_NAMA, config('hugo.rekening.atas_nama')),
        ];
    }

    public static function rekeningTeks(): string
    {
        $r = self::rekening();

        return "{$r['bank']} · {$r['nomor']} · a.n. {$r['atas_nama']}";
    }

    public static function qrisPath(): ?string
    {
        return Setting::ambil(Setting::QRIS_PATH);
    }

    public static function qrisUrl(): ?string
    {
        return GambarUpload::url(self::qrisPath());
    }

    public static function notifAktif(string $kunci, bool $default = true): bool
    {
        return Setting::ambil($kunci, $default ? '1' : '0') === '1';
    }

    public static function tautan(string $kunci): ?string
    {
        return config("hugo.tautan.{$kunci}");
    }

    /** Tautan wa.me dengan pesan awal. */
    public static function wa(?string $pesan = null): string
    {
        $url = 'https://wa.me/' . config('hugo.wa_admin');

        return $pesan ? $url . '?text=' . rawurlencode($pesan) : $url;
    }
}
