<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\HealthReport;
use App\Models\Reservation;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request): View
    {
        Reservation::batalkanKedaluwarsa();
        $user = $request->user();

        $menungguBayar = $user->reservations()->with('service')->where('status', Reservation::MENUNGGU_PEMBAYARAN)
            ->where('nominal_dp', '>', 0)->orderBy('batas_bayar_at')->get();

        $terdekat = $user->reservations()->with('service')
            ->whereIn('status', [Reservation::DISETUJUI, Reservation::MENUNGGU_VERIFIKASI, Reservation::MENUNGGU_PEMBAYARAN])
            ->whereDate('tanggal', '>=', today())->orderBy('tanggal')->orderBy('jam')->first();

        $reportTerbaru = HealthReport::with('reservation.service')->where('status', 'sent')
            ->whereHas('reservation', fn ($q) => $q->where('user_id', $user->id))->latest('sent_at')->first();

        // Pengingat grooming rutin: grooming selesai terakhir per anabul + 30 hari
        $interval = (int) config('hugo.pengingat_grooming_hari', 30);
        $pengingat = $user->reservations()->with('service')->where('status', Reservation::SELESAI)
            ->kategori(Service::GROOMING)->whereNotNull('pet_id')->orderByDesc('tanggal')->get()
            ->unique('pet_id')
            ->map(fn (Reservation $r) => ['reservasi' => $r, 'jatuh_tempo' => $r->tanggal->copy()->addDays($interval)])
            ->filter(fn ($p) => $p['jatuh_tempo']->lte(today()->addDays(7)))
            ->reject(fn ($p) => $user->reservations()->aktif()->where('pet_id', $p['reservasi']->pet_id)->kategori(Service::GROOMING)->exists())
            ->values();

        return view('pelanggan.beranda', [
            'user' => $user,
            'menungguBayar' => $menungguBayar,
            'terdekat' => $terdekat,
            'reportTerbaru' => $reportTerbaru,
            'pengingat' => $pengingat,
            'pets' => $user->pets()->orderBy('nama_hewan')->get(),
            'mulaiGrooming' => Service::aktif()->where('kategori', Service::GROOMING)->min('harga'),
        ]);
    }
}
