<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use Illuminate\Console\Command;

/** Batalkan reservasi "Menunggu Pembayaran" yang lewat batas bayar (default 1 jam) dan lepas slotnya. */
class CancelExpiredReservations extends Command
{
    protected $signature = 'reservations:cancel-expired';

    protected $description = 'Batalkan reservasi yang belum dibayar setelah batas waktu bayar';

    public function handle(): int
    {
        $n = Reservation::batalkanKedaluwarsa();
        $this->info("{$n} reservasi dibatalkan otomatis.");

        return self::SUCCESS;
    }
}
