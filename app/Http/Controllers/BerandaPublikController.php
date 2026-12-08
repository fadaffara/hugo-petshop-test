<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\Ketersediaan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaPublikController extends Controller
{
    public function index(): View
    {
        $paket = Service::aktif()->orderBy('urutan')->orderBy('id')->get();

        return view('landing.index', [
            'grooming' => $paket->where('kategori', Service::GROOMING)->values(),
            'petHotel' => $paket->where('kategori', Service::PET_HOTEL)->values(),
            'galeri' => Gallery::tampil()->get(),
            'testimoni' => Testimonial::tampil()->take(3)->get(),
            'jadwal' => ScheduleSetting::aktif(),
        ]);
    }

    /** JSON ringkas sisa slot & kandang hari ini dan besok (modal di bagian Layanan). */
    public function ketersediaan(Ketersediaan $k): JsonResponse
    {
        Reservation::batalkanKedaluwarsa();

        return response()->json(['hari' => $k->ringkasanLanding()]);
    }

    public function mulaiReservasi(Request $request): RedirectResponse
    {
        $user = $request->user();
        $layanan = in_array($request->query('layanan'), ['grooming', 'pet_hotel'], true) ? $request->query('layanan') : null;

        if (! $user) {
            return redirect()->route('login')->with('status', 'Masuk atau daftar dulu untuk membuat reservasi.');
        }

        return $user->isAdmin()
            ? redirect()->route('admin.reservasi.index')
            : redirect()->route('dashboard.reservasi.create', array_filter(['layanan' => $layanan]));
    }
}
