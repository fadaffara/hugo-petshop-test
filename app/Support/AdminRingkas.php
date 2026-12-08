<?php

namespace App\Support;

use App\Models\Reservation;

/** Angka kecil yang dipakai berulang di layout admin (lencana sidebar, lonceng). Dihitung sekali per request. */
class AdminRingkas
{
    private static ?int $buktiDp = null;

    /** Reservasi pending DP yang sudah mengunggah bukti dan menunggu verifikasi admin. */
    public static function buktiDpPerluDicek(): int
    {
        return self::$buktiDp ??= Reservation::query()
            ->where('status', Reservation::STATUS_PENDING_DP)
            ->whereNotNull('bukti_dp_path')
            ->count();
    }
}
