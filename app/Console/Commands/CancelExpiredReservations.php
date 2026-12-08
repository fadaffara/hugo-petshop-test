<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use Illuminate\Console\Command;

class CancelExpiredReservations extends Command
{
    protected $signature = 'reservations:cancel-expired';

    protected $description = 'Batalkan reservasi pending_dp yang melewati batas transfer DP dan lepas kuotanya';

    public function handle(): int
    {
        $jumlah = Reservation::batalkanKedaluwarsa();

        $this->info("{$jumlah} reservasi kedaluwarsa dibatalkan.");

        return self::SUCCESS;
    }
}
