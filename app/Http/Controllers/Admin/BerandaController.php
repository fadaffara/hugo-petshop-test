<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Support\Toko;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Beranda admin (/admin/dashboard): ringkasan hari ini dan daftar tugas yang perlu dicek. */
class BerandaController extends Controller
{
    public function index(): View
    {
        Reservation::batalkanKedaluwarsa();

        $hariIni = today()->toDateString();

        // ---- Perlu dicek
        $buktiDp = Reservation::query()->with('service')
            ->where('status', Reservation::STATUS_PENDING_DP)
            ->whereNotNull('bukti_dp_path')
            ->orderBy('bukti_dp_uploaded_at')
            ->get();

        $belumBayar = Reservation::query()->with('service')
            ->where('status', Reservation::STATUS_PENDING_DP)
            ->whereNull('bukti_dp_path')
            ->when(Toko::dpBatalOtomatis(), fn (Builder $q) => $q->where('dp_expires_at', '>', now()))
            ->orderBy('dp_expires_at')
            ->get();

        // Sedang dirawat, atau selesai tetapi rapornya belum dikirim ke pelanggan
        $raporBelum = Reservation::query()->with(['service', 'treatmentRecord'])
            ->whereIn('status', [Reservation::STATUS_IN_PROGRESS, Reservation::STATUS_COMPLETED])
            ->where(fn (Builder $q) => $q->whereDoesntHave('treatmentRecord')
                ->orWhereHas('treatmentRecord', fn (Builder $t) => $t->whereNull('dikirim_at')))
            ->orderBy('tanggal_mulai')
            ->limit(12)
            ->get();

        // ---- Jadwal hari ini: grooming hari ini, check-in dan check-out Pet Hotel hari ini
        $jadwal = Reservation::query()->with('service')
            ->where('status', '<>', Reservation::STATUS_CANCELLED)
            ->where(fn (Builder $q) => $q->whereDate('tanggal_mulai', $hariIni)
                ->orWhere(fn (Builder $p) => $p->whereDate('tanggal_selesai', $hariIni)
                    ->whereRelation('service', 'kategori', Service::KATEGORI_PENITIPAN)))
            ->get()
            ->map(fn (Reservation $r) => [
                'r' => $r,
                'jam' => $r->isGrooming()
                    ? substr((string) $r->jam_slot, 0, 5)
                    : ($r->tanggal_mulai->toDateString() === $hariIni ? 'Check-in' : 'Check-out'),
                'urut' => $r->isGrooming() ? substr((string) $r->jam_slot, 0, 5) : ($r->tanggal_mulai->toDateString() === $hariIni ? '00:00' : '23:59'),
            ])
            ->sortBy('urut')
            ->values();

        return view('admin.beranda', [
            'kpi' => [
                'bukti' => $buktiDp->count(),
                'hari_ini' => $jadwal->filter(fn ($j) => $j['r']->tanggal_mulai->toDateString() === $hariIni)->count(),
                'belum_bayar' => $belumBayar->count(),
                'kuota' => $this->kuotaHariIni(),
            ],
            'jadwal' => $jadwal,
            'buktiDp' => $buktiDp,
            'belumBayar' => $belumBayar,
            'raporBelum' => $raporBelum,
            'libur' => ScheduleClosure::catatanTutup($hariIni),
        ]);
    }

    /** Sisa/total kuota grooming hari ini (slot yang ditutup tidak dihitung). */
    private function kuotaHariIni(): array
    {
        /** @var Collection<int, array> $slot */
        $slot = ScheduleSetting::slotGroomingTersedia(today())->reject(fn ($s) => $s['tutup']);

        return [
            'sisa' => (int) $slot->sum(fn ($s) => max(0, $s['kapasitas'] - $s['terpakai'])),
            'total' => (int) $slot->sum('kapasitas'),
        ];
    }
}
