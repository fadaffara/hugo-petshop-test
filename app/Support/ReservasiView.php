<?php

namespace App\Support;

use App\Models\Reservation;
use Carbon\Carbon;

/** Helper tampilan untuk dashboard admin dan PDF (supaya Blade tetap ringkas). */
class ReservasiView
{
    /** Grooming: "Sabtu, 5 Desember 2026, 10:00 WIB" | Pet Hotel: "5 Des 2026 sampai 8 Des 2026 (3 malam)" */
    public static function jadwal(Reservation $r, bool $singkat = false): string
    {
        $r->loadMissing('service');

        if ($r->service->isGrooming()) {
            $tgl = Carbon::parse($r->tanggal_mulai)->locale('id')->translatedFormat($singkat ? 'D, j M Y' : 'l, j F Y');

            return $tgl . ', ' . substr((string) $r->jam_slot, 0, 5) . ' WIB';
        }

        $format = $singkat ? 'j M Y' : 'j F Y';
        $masuk = Carbon::parse($r->tanggal_mulai)->locale('id')->translatedFormat($format);
        $keluar = Carbon::parse($r->tanggal_selesai)->locale('id')->translatedFormat($format);

        return "{$masuk} sampai {$keluar} ({$r->jumlah_malam} hari)";
    }

    /** Link chat WhatsApp ke pelanggan, dengan sapaan awal yang sudah terisi. */
    public static function waPelanggan(Reservation $r, ?string $pesan = null): string
    {
        $pesan ??= "Halo Kak {$r->nama_pemilik}, kami dari " . config('hugo.nama')
            . " terkait reservasi {$r->kode_booking} untuk {$r->nama_hewan}.";

        return 'https://wa.me/' . preg_replace('/\D+/', '', $r->no_wa) . '?text=' . rawurlencode($pesan);
    }

    public static function vaksin(?string $kode): string
    {
        return config('hugo.status_vaksin')[$kode] ?? ($kode ?: '-');
    }
}
