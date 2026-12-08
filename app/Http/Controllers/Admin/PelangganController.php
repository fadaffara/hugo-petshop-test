<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q'));

        $daftar = User::where('role', User::ROLE_CUSTOMER)
            ->when($cari !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%")->orWhere('no_wa', 'like', "%{$cari}%")))
            ->withCount(['pets', 'reservations'])
            ->withMax('reservations', 'created_at')
            ->orderByDesc('reservations_max_created_at')->orderBy('name')
            ->paginate(12)->withQueryString();

        $pilih = $request->filled('u')
            ? User::where('role', User::ROLE_CUSTOMER)->with(['pets' => fn ($q) => $q->withCount(['reservations as report_count' => fn ($r) => $r->whereHas('healthReport', fn ($h) => $h->where('status', 'sent'))])])->find((int) $request->query('u'))
            : null;

        return view('admin.pelanggan', [
            'daftar' => $daftar,
            'pilih' => $pilih,
            'reservasiPilih' => $pilih?->reservations()->with('service')->latest()->take(5)->get() ?? collect(),
            'cari' => $cari,
            'stat' => [
                'pelanggan' => User::where('role', User::ROLE_CUSTOMER)->count(),
                'hewan' => Pet::count(),
                'baru' => User::where('role', User::ROLE_CUSTOMER)->where('created_at', '>=', now()->startOfMonth())->count(),
            ],
        ]);
    }
}
