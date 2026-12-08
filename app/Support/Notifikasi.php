<?php

namespace App\Support;

use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PemberitahuanHugo;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Mengirim notifikasi in-app (dan email bila diaktifkan) untuk peristiwa reservasi. */
class Notifikasi
{
    private static function kirim(iterable $penerima, PemberitahuanHugo $n): void
    {
        foreach ($penerima as $user) {
            try {
                $user->notify($n);
            } catch (Throwable $e) {
                // email gagal (mis. SMTP salah) tidak boleh menggagalkan aksi; simpan notifikasi in-app saja
                Log::warning('Notifikasi gagal dikirim', ['error' => $e->getMessage()]);
                if ($n->email) {
                    $n->email = false;
                    rescue(fn () => $user->notify($n));
                }
            }
        }
    }

    private static function admin()
    {
        return User::where('role', User::ROLE_ADMIN)->get();
    }

    private static function urlAdmin(Reservation $r): string
    {
        return route('admin.reservasi.index', ['detail' => $r->id]);
    }

    private static function urlPelanggan(Reservation $r): string
    {
        return route('dashboard.riwayat.show', $r);
    }

    private static function pelanggan(Reservation $r): array
    {
        return $r->user ? [$r->user] : [];
    }

    public static function reservasiBaru(Reservation $r): void
    {
        self::kirim(self::admin(), new PemberitahuanHugo(
            'Reservasi baru ' . $r->nomor(),
            "{$r->nama_pemilik} · {$r->nama_hewan} · {$r->labelLayanan()} · {$r->jadwalSingkat()}",
            self::urlAdmin($r), 'info', Toko::notifAktif(Setting::NOTIF_RESERVASI_BARU),
        ));
    }

    public static function buktiDiupload(Reservation $r): void
    {
        self::kirim(self::admin(), new PemberitahuanHugo(
            'Bukti DP ' . $r->nomor() . ' perlu dicek',
            "{$r->nama_pemilik} mengunggah bukti " . Format::rupiah($r->nominal_dp) . '.',
            self::urlAdmin($r), 'peringatan', Toko::notifAktif(Setting::NOTIF_BUKTI_DIUPLOAD),
        ));
    }

    public static function disetujui(Reservation $r): void
    {
        self::kirim(self::pelanggan($r), new PemberitahuanHugo(
            'Reservasi ' . $r->nomor() . ' disetujui',
            "{$r->labelLayanan()} untuk {$r->nama_hewan} · {$r->jadwalSingkat()}. Sampai jumpa!",
            self::urlPelanggan($r), 'sukses',
        ));
    }

    public static function buktiDitolak(Reservation $r): void
    {
        self::kirim(self::pelanggan($r), new PemberitahuanHugo(
            'Bukti bayar ' . $r->nomor() . ' ditolak',
            'Alasan: ' . rtrim($r->catatan_tolak_bukti ?: $r->alasan_tolak_bukti, '. ') . '. Silakan upload ulang sebelum ' . $r->batas_bayar_at?->format('d/m H.i') . '.',
            self::urlPelanggan($r), 'bahaya',
        ));
    }

    public static function reservasiDibatalkan(Reservation $r): void
    {
        self::kirim(self::pelanggan($r), new PemberitahuanHugo(
            'Reservasi ' . $r->nomor() . ' dibatalkan',
            $r->alasan_batal ?: 'Reservasi dibatalkan.',
            self::urlPelanggan($r), 'bahaya',
        ));

        if ($r->dibatalkan_oleh !== 'admin') {
            self::kirim(self::admin(), new PemberitahuanHugo(
                'Reservasi ' . $r->nomor() . ' dibatalkan otomatis',
                "{$r->nama_pemilik} · {$r->nama_hewan}: batas bayar habis.",
                self::urlAdmin($r), 'bahaya', Toko::notifAktif(Setting::NOTIF_DIBATALKAN, false),
            ));
        }
    }

    public static function reportTerkirim(Reservation $r): void
    {
        self::kirim(self::pelanggan($r), new PemberitahuanHugo(
            'Health Report ' . $r->nama_hewan . ' tersedia',
            'Layanan selesai. Lihat hasil pemeriksaan dan unduh Healthy Report Card (PDF).',
            self::urlPelanggan($r), 'sukses',
        ));
    }
}
