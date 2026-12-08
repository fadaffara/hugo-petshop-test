<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Service;
use App\Services\Ketersediaan;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Ketersediaan $k): View
    {
        Reservation::batalkanKedaluwarsa();

        $hariIni = Reservation::with('service')
            ->where(function ($q) {
                $q->whereDate('tanggal', today())
                    ->orWhere(fn ($p) => $p->whereDate('tanggal', '<', today())->whereDate('tanggal_checkout', '>=', today()));
            })
            ->where('status', '!=', Reservation::DIBATALKAN)
            ->orderByRaw('jam is null, jam')->get();

        $buktiPerluCek = Reservation::with('service')->where('status', Reservation::MENUNGGU_VERIFIKASI)->orderBy('bukti_uploaded_at')->get();
        $belumBayar = Reservation::with('service')->where('status', Reservation::MENUNGGU_PEMBAYARAN)->orderBy('batas_bayar_at')->get();

        $slot = collect($k->grooming(today())['slot']);
        $kuotaTotal = $slot->where('tutup', false)->sum('kuota');
        $sisa = $slot->where('tutup', false)->where('lewat', false)->sum('sisa');

        $reportBelum = Reservation::where('status', Reservation::DISETUJUI)
            ->where(fn ($q) => $q->whereDate('tanggal', '<=', today()))
            ->where(fn ($q) => $q->doesntHave('healthReport')->orWhereHas('healthReport', fn ($h) => $h->where('status', 'draft')))
            ->count();

        return view('admin.beranda', [
            'hariIni' => $hariIni,
            'buktiPerluCek' => $buktiPerluCek,
            'belumBayar' => $belumBayar,
            'kpi' => [
                'bukti' => $buktiPerluCek->count(),
                'hari_ini' => $hariIni->count(),
                'belum_bayar' => $belumBayar->count(),
                'sisa' => $sisa . '/' . $kuotaTotal,
            ],
            'reportBelum' => $reportBelum,
            'petHotelHariIni' => [
                'kucing' => $k->petHotel(today(), 1, 'kucing')[today()->toDateString()],
                'anjing' => $k->petHotel(today(), 1, 'anjing')[today()->toDateString()],
            ],
            'adaGrooming' => Service::where('kategori', Service::GROOMING)->exists(),
        ]);
    }
}
