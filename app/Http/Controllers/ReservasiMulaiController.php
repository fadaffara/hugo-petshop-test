<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tujuan tombol "Reservasi" / "Pilih paket" di landing page untuk tamu dan admin.
 *  - tamu     : ke /login dengan pesan flash; setelah login atau daftar, pelanggan langsung dibawa
 *               ke form reservasi dengan paket yang tadi dipilih
 *  - pelanggan: langsung ke form reservasi
 *  - admin    : kembali ke antrean (admin tidak membuat reservasi lewat jalur pelanggan)
 */
class ReservasiMulaiController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        $query = array_filter(['service_id' => $request->integer('service_id') ?: null]);

        if ($user?->isCustomer()) {
            return redirect()->route('dashboard.reservasi.create', $query);
        }

        if ($user) {
            return redirect()->to($user->halamanAwal())
                ->with('galat', 'Akun admin tidak dipakai untuk membuat reservasi. Masuk dengan akun pelanggan.');
        }

        redirect()->setIntendedUrl(route('dashboard.reservasi.create', $query));

        return redirect()->route('login')
            ->with('info', 'Silakan masuk atau daftar akun untuk membuat reservasi');
    }
}
