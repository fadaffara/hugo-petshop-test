<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Profil toko dan aturan pembayaran DP. Nilai dari halaman Admin > Pengaturan (tabel settings),
 * dengan cadangan dari config/hugo.php bila belum pernah diubah.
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

    /** Nomor telepon/WhatsApp untuk ditampilkan, mis. "0812 8666 1860". */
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

    /** Besaran DP dalam persen (10-100). Default 50%. */
    public static function dpPersen(): int
    {
        $n = (int) Setting::ambil(Setting::DP_PERSEN, (string) config('hugo.dp.persen', 50));

        return max(10, min(100, $n));
    }

    /** Batas waktu bayar DP dalam jam (1-24). Default 1 jam. */
    public static function dpBatasJam(): int
    {
        $n = (int) Setting::ambil(Setting::DP_BATAS_JAM, (string) config('hugo.dp.batas_jam', 1));

        return max(1, min(24, $n));
    }

    /** Batalkan otomatis reservasi tanpa bukti DP yang lewat batas bayar. Default aktif. */
    public static function dpBatalOtomatis(): bool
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

    public static function qrisUrl(): ?string
    {
        return GambarUpload::url(Setting::ambil(Setting::QRIS_PATH));
    }

    /** Tautan resmi toko (Google Maps, Shopee, TikTok, Grab). */
    public static function tautan(string $kunci): ?string
    {
        return config("hugo.tautan.{$kunci}");
    }
}
