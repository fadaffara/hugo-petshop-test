<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/** Menentukan tujuan setelah login atau registrasi: admin ke antrean, pelanggan ke dashboard (atau halaman yang tadi dituju). */
class PascaLogin
{
    public static function tujuan(User $user, Request $request): string
    {
        // pull(): alamat tujuan hanya berlaku sekali. Admin selalu ke halamannya sendiri.
        $dituju = $request->session()->pull('url.intended');

        if ($user->isCustomer() && is_string($dituju) && self::amanUntukPelanggan($dituju, $request)) {
            return $dituju;
        }

        return $user->halamanAwal();
    }

    /** Hanya alamat di situs ini dan di bawah /dashboard. Mencegah open redirect dan pelanggan nyasar ke /admin. */
    private static function amanUntukPelanggan(string $url, Request $request): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if ($host !== null && $host !== false && $host !== $request->getHost()) {
            return false;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        return $path === '/dashboard' || str_starts_with($path, '/dashboard/');
    }
}
