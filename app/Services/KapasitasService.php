<?php

namespace App\Services;

use App\Models\Reservation;
use DateTimeImmutable;

/**
 * Menghitung beban terisi tertinggi ("puncak") ke depan untuk slot jam dan kandang.
 * Dipakai agar admin tidak menurunkan kapasitas atau menghapus slot di bawah reservasi yang sudah ada.
 */
class KapasitasService
{
    /** Jumlah reservasi terbanyak pada slot jam ini di satu hari mana pun (hari ini dan seterusnya). */
    public function puncakSlot(string $jamSlot): int
    {
        return (int) Reservation::query()
            ->menahanKuota()
            ->grooming()
            ->where('jam_slot', $jamSlot)
            ->where('tanggal_mulai', '>=', today()->toDateString())
            ->selectRaw('tanggal_mulai, COUNT(*) AS total')
            ->groupBy('tanggal_mulai')
            ->get()
            ->max('total');
    }

    /** @return array{puncak:int,tanggal:?string} malam terpenuh untuk satu jenis hewan (mulai hari ini) */
    public function puncakKandang(string $jenisHewan): array
    {
        $rentang = Reservation::query()
            ->menahanKuota()
            ->penitipan()
            ->where('jenis_hewan', $jenisHewan)
            ->where('tanggal_selesai', '>', today()->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai'])
            ->map(fn ($r) => [$r->tanggal_mulai->toDateString(), $r->tanggal_selesai->toDateString()])
            ->all();

        return self::hitungPuncak($rentang, today()->toDateString());
    }

    /**
     * Fungsi murni: hitung jumlah hewan per MALAM (check-out tidak dihitung) lalu ambil yang tertinggi.
     *
     * @param  array<int,array{0:string,1:string}>  $rentang  pasangan [check-in, check-out] format Y-m-d
     * @param  string  $mulaiMin  malam sebelum tanggal ini diabaikan (biasanya hari ini)
     * @return array{puncak:int,tanggal:?string}
     */
    public static function hitungPuncak(array $rentang, string $mulaiMin): array
    {
        $hitung = [];

        foreach ($rentang as [$mulai, $selesai]) {
            $malam = new DateTimeImmutable(max($mulai, $mulaiMin));
            $akhir = new DateTimeImmutable($selesai);

            for (; $malam < $akhir; $malam = $malam->modify('+1 day')) {
                $kunci = $malam->format('Y-m-d');
                $hitung[$kunci] = ($hitung[$kunci] ?? 0) + 1;
            }
        }

        if ($hitung === []) {
            return ['puncak' => 0, 'tanggal' => null];
        }

        $puncak = max($hitung);

        return ['puncak' => $puncak, 'tanggal' => array_search($puncak, $hitung, true)];
    }
}
