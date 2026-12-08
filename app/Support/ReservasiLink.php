<?php

namespace App\Support;

/**
 * Tujuan tombol "Reservasi" / "Pilih paket" di landing page.
 *  - pelanggan yang sudah login : langsung ke form reservasi di dashboard
 *  - tamu (dan admin)           : lewat route reservasi.mulai, yang mengirim tamu ke /login dengan pesan
 *                                 "Silakan masuk atau daftar akun untuk membuat reservasi"
 */
class ReservasiLink
{
    public static function mulai(?int $serviceId = null): string
    {
        $query = array_filter(['service_id' => $serviceId]);

        return auth()->user()?->isCustomer()
            ? route('dashboard.reservasi.create', $query)
            : route('reservasi.mulai', $query);
    }
}
