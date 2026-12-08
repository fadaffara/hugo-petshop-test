<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Support\PengingatPerawatan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request): View
    {
        Reservation::batalkanKedaluwarsa(); // pesanan yang hangus langsung hilang dari daftar aktif

        $user = $request->user();

        return view('dashboard.beranda', [
            'user' => $user,
            'aktif' => $user->reservations()
                ->berjalan()
                ->with(['service', 'pet'])
                ->orderBy('tanggal_mulai')
                ->orderBy('jam_slot')
                ->orderBy('id')
                ->get(),
            'pengingat' => PengingatPerawatan::untuk($user),
            'jumlahAnabul' => $user->pets()->count(),
        ]);
    }
}
