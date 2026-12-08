<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pelanggan (/admin/customers): ringkasan, daftar pelanggan, dan panel detail (?u=ID). */
class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $q = mb_substr($q, 0, 60);

        $pelanggan = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->when($q !== '', function (Builder $w) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $w->where(fn (Builder $x) => $x->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('no_wa', 'like', $like));
            })
            ->withCount(['pets', 'reservations'])
            // kunjungan terakhir = jadwal reservasi selesai terakhir
            ->withMax(['reservations as kunjungan_terakhir' => fn (Builder $r) => $r->where('status', Reservation::STATUS_COMPLETED)], 'tanggal_mulai')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $dipilih = null;
        if ($request->filled('u')) {
            $dipilih = User::query()->where('role', User::ROLE_CUSTOMER)->find($request->integer('u'));
        }
        $dipilih ??= $pelanggan->first();

        if ($dipilih) {
            $dipilih->load([
                'pets' => fn ($p) => $p->orderBy('nama_hewan'),
                'reservations' => fn ($r) => $r->with(['service', 'treatmentRecord'])->latest('tanggal_mulai')->latest('id'),
            ]);
        }

        return view('admin.pelanggan.index', [
            'ringkas' => [
                'total' => User::query()->where('role', User::ROLE_CUSTOMER)->count(),
                'hewan' => Pet::query()->count(),
                'baru' => User::query()->where('role', User::ROLE_CUSTOMER)
                    ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            ],
            'pelanggan' => $pelanggan,
            'dipilih' => $dipilih,
            'q' => $q,
        ]);
    }
}
