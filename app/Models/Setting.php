<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Pengaturan toko (key-value). Dibaca lewat Setting::ambil(), diubah lewat Setting::simpan().
 * Semua baris dibaca sekali per request (tabelnya kecil), lalu disimpan di memori.
 */
class Setting extends Model
{
    /** Path (disk "public") gambar QR Code QRIS toko. */
    public const QRIS_PATH = 'qris_path';

    /** Path (disk "public") logo toko. Kosong = public/images/logo-hugo.* atau SVG bawaan. */
    public const LOGO_PATH = 'logo_path';

    // Profil toko
    public const TOKO_NAMA = 'toko_nama';
    public const TOKO_ALAMAT = 'toko_alamat';
    public const TOKO_TELEPON = 'toko_telepon';
    public const TOKO_EMAIL = 'toko_email';
    public const TOKO_JAM_BUKA = 'toko_jam_buka';

    // Pembayaran DP
    public const DP_PERSEN = 'dp_persen';
    public const DP_BATAS_JAM = 'dp_batas_jam';
    public const DP_BATAL_OTOMATIS = 'dp_batal_otomatis';
    public const REKENING_BANK = 'rekening_bank';
    public const REKENING_NOMOR = 'rekening_nomor';
    public const REKENING_NAMA = 'rekening_nama';

    // Notifikasi email ke admin (toggle di Pengaturan)
    public const NOTIF_RESERVASI_BARU = 'notif_reservasi_baru';
    public const NOTIF_BUKTI_DIUPLOAD = 'notif_bukti_diupload';
    public const NOTIF_DIBATALKAN = 'notif_dibatalkan';
    public const NOTIF_RINGKASAN_HARIAN = 'notif_ringkasan_harian';

    protected $fillable = ['key', 'value'];

    /** @var array<string,?string>|null */
    private static ?array $cache = null;

    public static function ambil(string $key, ?string $default = null): ?string
    {
        $nilai = static::semua()[$key] ?? null;

        return filled($nilai) ? $nilai : $default;
    }

    public static function simpan(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        static::$cache = null;
    }

    /** @param array<string,?string> $nilai */
    public static function simpanBanyak(array $nilai): void
    {
        foreach ($nilai as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        static::$cache = null;
    }

    /** @return array<string,?string> */
    public static function semua(): array
    {
        if (static::$cache === null) {
            try {
                static::$cache = static::query()->pluck('value', 'key')->all();
            } catch (Throwable) {
                // tabel belum dimigrasi (mis. saat `php artisan migrate` pertama kali): pakai default
                static::$cache = [];
            }
        }

        return static::$cache;
    }

    public static function lupakanCache(): void
    {
        static::$cache = null;
    }
}
