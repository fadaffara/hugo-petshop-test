<?php

namespace App\Support;

/**
 * Link WhatsApp ke admin. Sejak Tahap 5 tombol ini HANYA untuk konsultasi (landing page dan bantuan).
 * Reservasi tidak lagi berpindah ke WhatsApp: pelanggan membayar lewat QRIS di dashboard dan mengunggah bukti di sana.
 */
class WhatsAppLink
{
    /** Nomor admin dalam format 62xxxxxxxxxx (angka saja). */
    public static function nomorAdmin(): string
    {
        $nomor = preg_replace('/\D+/', '', (string) config('hugo.wa_admin'));

        return str_starts_with($nomor, '0') ? '62' . substr($nomor, 1) : $nomor;
    }

    /** Link wa.me polos tanpa draf pesan. */
    public static function kontak(): string
    {
        return 'https://wa.me/' . self::nomorAdmin();
    }

    /** Link wa.me dengan sapaan konsultasi yang sudah terisi. */
    public static function konsultasi(?string $topik = null): string
    {
        $pesan = 'Halo Admin ' . Toko::nama() . ', saya ingin berkonsultasi'
            . ($topik ? " tentang {$topik}." : ' tentang layanan grooming dan Pet Hotel.');

        return self::kontak() . '?text=' . rawurlencode($pesan);
    }
}
