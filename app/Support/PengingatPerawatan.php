<?php

namespace App\Support;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Smart Care Reminder (after-sales): dari grooming terakhir yang berstatus completed per anabul,
 * hitung rekomendasi grooming berikutnya (tanggal layanan + 30 hari) dan bawa saran perawatan dari groomer.
 */
class PengingatPerawatan
{
    /** Sisa hari <= ini dianggap "segera". */
    private const AMBANG_SEGERA = 7;

    /**
     * @return Collection<int, array<string,mixed>> paling mendesak lebih dulu
     */
    public static function untuk(User $user, int $maks = 3): Collection
    {
        $interval = (int) config('hugo.pengingat.interval_hari_grooming', 30);

        $selesai = $user->reservations()
            ->where('status', Reservation::STATUS_COMPLETED)
            ->grooming()
            ->with(['service', 'treatmentRecord'])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        // Anabul yang sudah punya grooming berjalan (sudah dipesan ulang) tidak perlu diingatkan lagi.
        $sudahDipesan = $user->reservations()
            ->berjalan()
            ->grooming()
            ->get(['pet_id', 'nama_hewan'])
            ->map(fn (Reservation $r) => self::kunciAnabul($r))
            ->all();

        return $selesai
            ->unique(fn (Reservation $r) => self::kunciAnabul($r)) // grooming TERAKHIR tiap anabul (daftar sudah urut terbaru)
            ->reject(fn (Reservation $r) => in_array(self::kunciAnabul($r), $sudahDipesan, true))
            ->map(function (Reservation $r) use ($interval) {
                $jatuhTempo = $r->tanggal_mulai->copy()->startOfDay()->addDays($interval);
                $sisaHari = (int) round(($jatuhTempo->getTimestamp() - today()->getTimestamp()) / 86400);

                return [
                    'reservasi' => $r,
                    'nama_hewan' => $r->nama_hewan,
                    'paket' => $r->service->nama_paket,
                    'terakhir' => $r->tanggal_mulai,
                    'jatuh_tempo' => $jatuhTempo,
                    'sisa_hari' => $sisaHari,
                    'status' => $sisaHari < 0 ? 'terlambat' : ($sisaHari <= self::AMBANG_SEGERA ? 'segera' : 'nanti'),
                    'saran' => $r->treatmentRecord?->saran_perawatan_rumah,
                    // pet_id kosong bila profil anabul sudah dihapus: pesan ulang tetap bisa dengan memilih anabul lain
                    'url_pesan' => route('dashboard.reservasi.create', array_filter([
                        'pet_id' => $r->pet_id,
                        'service_id' => $r->service_id,
                    ])),
                ];
            })
            ->sortBy('sisa_hari')
            ->take($maks)
            ->values();
    }

    private static function kunciAnabul(Reservation $r): string
    {
        return $r->pet_id ? 'p' . $r->pet_id : 'n' . mb_strtolower((string) $r->nama_hewan);
    }
}
