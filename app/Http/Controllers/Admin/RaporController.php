<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RaporRequest;
use App\Models\ChecklistTemplate;
use App\Models\Reservation;
use App\Services\TreatmentService;
use App\Support\ReportCard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Rapor Perawatan (/admin/rapor): kiri antrean "perlu diisi", kanan form rapor reservasi terpilih (?r=ID).
 * "Kirim rapor" menyelesaikan layanan; rapor dan PDF Healthy Report Card langsung muncul di Riwayat pelanggan.
 */
class RaporController extends Controller
{
    public function __construct(private readonly TreatmentService $perawatan)
    {
    }

    public function index(Request $request): View
    {
        $antrean = Reservation::query()
            ->with(['service', 'treatmentRecord'])
            ->where(fn (Builder $q) => $q
                // sedang dirawat
                ->where('status', Reservation::STATUS_IN_PROGRESS)
                // selesai tetapi rapor belum dikirim
                ->orWhere(fn (Builder $s) => $s->where('status', Reservation::STATUS_COMPLETED)
                    ->where(fn (Builder $t) => $t->whereDoesntHave('treatmentRecord')
                        ->orWhereHas('treatmentRecord', fn (Builder $x) => $x->whereNull('dikirim_at'))))
                // terkirim 14 hari terakhir (untuk diperbaiki bila perlu)
                ->orWhereHas('treatmentRecord', fn (Builder $x) => $x->where('dikirim_at', '>=', now()->subDays(14))))
            ->get()
            ->sortBy(fn (Reservation $r) => [$r->treatmentRecord?->dikirim_at ? 1 : 0, $r->tanggal_mulai->toDateString(), (string) $r->jam_slot])
            ->values();

        $pilih = $request->integer('r');
        $r = $pilih
            ? Reservation::with(['service', 'treatmentRecord'])->find($pilih)
            : $antrean->first(fn (Reservation $x) => ! $x->treatmentRecord?->dikirim_at) ?? $antrean->first();

        $opsiChecklist = [];
        if ($r) {
            $master = ChecklistTemplate::query()->aktif()->untukKategori($r->service->kategori)->berurutan()->pluck('nama_tindakan')->all();
            $tersimpan = $r->treatmentRecord?->checklist_selesai ?? [];
            $opsiChecklist = array_values(array_unique(array_merge($master, $tersimpan)));
        }

        return view('admin.rapor.index', [
            'antrean' => $antrean,
            'r' => $r,
            't' => $r?->treatmentRecord,
            'bisaDiisi' => $r && in_array($r->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_IN_PROGRESS, Reservation::STATUS_COMPLETED], true),
            'opsiChecklist' => $opsiChecklist,
            'pengamatan' => config('hugo.pengamatan'),
            'alasanCetak' => $r ? ReportCard::alasan($r) : null,
        ]);
    }

    public function simpan(RaporRequest $request, Reservation $reservasi): RedirectResponse
    {
        $kirim = $request->mengirim();

        $this->perawatan->simpan(
            $reservasi,
            $request->validated(),
            [
                'sebelum' => $request->file('foto_sebelum'),
                'sesudah' => $request->file('foto_after'),
                'tambahan' => $request->file('foto_tambahan', []),
            ],
            $kirim,
        );

        return redirect()->route('admin.rapor.index', ['r' => $reservasi->id])->with('sukses', $kirim
            ? "Rapor {$reservasi->nama_hewan} terkirim. Layanan {$reservasi->kode_booking} selesai, rapor dan PDF Healthy Report Card sudah tampil di dashboard pelanggan."
            : "Draf rapor {$reservasi->nama_hewan} tersimpan.");
    }
}
