<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidasiGalat;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Services\KapasitasService;
use App\Support\Format;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Jadwal & Kuota (/admin/master/schedules):
 *  - matriks mingguan Jam (slot grooming) x Hari (Senin-Sabtu), tiap sel: sisa, terisi/kapasitas, penuh, tutup
 *  - popover per sel: kuota jam ini (khusus tanggal itu), tutup slot, daftar reservasi aktif
 *  - Tutup tanggal (libur) dan Atur kuota default (per jam + kandang Pet Hotel kucing/anjing)
 */
class JadwalController extends Controller
{
    use ValidasiGalat;

    public function __construct(private readonly KapasitasService $kapasitas)
    {
    }

    public function index(Request $request): View
    {
        $acuan = $this->tanggalValid($request->query('minggu')) ?? today();
        $senin = $acuan->copy()->startOfWeek(CarbonInterface::MONDAY);
        $hari = collect(range(0, 5))->map(fn (int $i) => $senin->copy()->addDays($i)); // Senin - Sabtu

        $slot = ScheduleSetting::slotGrooming()->orderBy('jam_slot')->get();

        // Reservasi grooming aktif per tanggal + jam (untuk daftar di popover)
        $reservasi = Reservation::query()
            ->menahanKuota()
            ->grooming()
            ->whereBetween('tanggal_mulai', [$hari->first()->toDateString(), $hari->last()->toDateString()])
            ->orderBy('jam_slot')
            ->get()
            ->groupBy(fn (Reservation $r) => $r->tanggal_mulai->toDateString() . ' ' . substr((string) $r->jam_slot, 0, 5));

        $matriks = [];
        $libur = [];
        foreach ($hari as $h) {
            $tgl = $h->toDateString();
            $libur[$tgl] = ScheduleClosure::catatanTutup($tgl);
            $sel = ScheduleSetting::slotGroomingTersedia($tgl)->keyBy('jam_slot');

            foreach ($slot as $s) {
                $jam = substr((string) $s->jam_slot, 0, 5);
                $info = $sel->get($jam);
                $matriks[$jam][$tgl] = [
                    'tanggal' => $tgl,
                    'jam' => $jam,
                    'label' => $h->locale('id')->translatedFormat('l, j F Y') . ' · ' . str_replace(':', '.', $jam),
                    'kapasitas' => (int) ($info['kapasitas'] ?? $s->kapasitas),
                    'kapasitas_default' => (int) $s->kapasitas,
                    'terpakai' => (int) ($info['terpakai'] ?? 0),
                    'tutup' => (bool) ($info['tutup'] ?? false),
                    'libur' => $libur[$tgl] !== null,
                    'lewat' => $h->lt(today()),
                    'reservasi' => collect($reservasi->get("{$tgl} {$jam}", []))->map(fn (Reservation $r) => [
                        'kode' => $r->kode_booking,
                        'hewan' => $r->nama_hewan,
                        'pemilik' => $r->nama_pemilik,
                        'status' => $r->statusAdmin(),
                        'url' => route('admin.reservasi.index', ['detail' => $r->id]),
                    ])->values()->all(),
                ];
            }
        }

        // Okupansi kandang Pet Hotel per malam
        $kandang = [];
        foreach (['kucing', 'anjing'] as $jenis) {
            $perMalam = ScheduleSetting::kuotaKandangPerMalam($jenis, $hari->first(), $hari->last()->copy()->addDay())->keyBy('tanggal');
            foreach ($hari as $h) {
                $kandang[$jenis][$h->toDateString()] = $perMalam->get($h->toDateString());
            }
        }

        return view('admin.jadwal.index', [
            'hari' => $hari,
            'slot' => $slot,
            'matriks' => $matriks,
            'libur' => $libur,
            'kandang' => $kandang,
            'mingguLalu' => $senin->copy()->subWeek()->toDateString(),
            'mingguDepan' => $senin->copy()->addWeek()->toDateString(),
            'mingguIni' => today()->startOfWeek(CarbonInterface::MONDAY)->toDateString(),
            'senin' => $senin,
            'tanggalTutup' => ScheduleClosure::query()->tanggalPenuh()->where('tanggal', '>=', today()->toDateString())->orderBy('tanggal')->get(),
            'kuotaDefault' => [
                'slot' => $slot->map(fn (ScheduleSetting $s) => [
                    'id' => $s->id,
                    'jam' => substr((string) $s->jam_slot, 0, 5),
                    'kapasitas' => $s->kapasitas,
                    'puncak' => $this->kapasitas->puncakSlot($s->jam_slot),
                ]),
                'kandang' => collect(['kucing', 'anjing'])->mapWithKeys(fn ($j) => [$j => [
                    'kapasitas' => ScheduleSetting::kapasitasKandang($j),
                    'puncak' => $this->kapasitas->puncakKandang($j)['puncak'],
                ]]),
            ],
        ]);
    }

    /** Tutup (liburkan) satu tanggal. */
    public function tutupTanggal(Request $request): RedirectResponse
    {
        $d = $this->validasiGalat($request, [
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:150'],
        ], ['tanggal' => 'Tanggal', 'catatan' => 'Keterangan']);

        $baris = ScheduleClosure::query()->tanggalPenuh()->padaTanggal($d['tanggal'])->first()
            ?? new ScheduleClosure(['tanggal' => $d['tanggal'], 'jam_slot' => null, 'tutup' => true]);
        $baris->catatan = $d['catatan'] ?? 'Ditutup admin';
        $baris->save();

        $aktif = Reservation::query()->berjalan()->whereDate('tanggal_mulai', $d['tanggal'])->count();
        $pesan = 'Tanggal ' . Format::tanggal($d['tanggal']) . ' ditutup. Pelanggan tidak bisa memesan grooming atau check-in/check-out Pet Hotel di tanggal itu.';
        if ($aktif > 0) {
            $pesan .= " Perhatian: sudah ada {$aktif} reservasi aktif pada tanggal itu, jadwal ulang atau hubungi pelanggannya.";
        }

        return redirect()->route('admin.master.jadwal.index', ['minggu' => $d['tanggal']])->with('sukses', $pesan);
    }

    public function bukaTanggal(string $tanggal): RedirectResponse
    {
        ScheduleClosure::query()->tanggalPenuh()->padaTanggal($tanggal)->delete();

        return back()->with('sukses', 'Tanggal ' . Format::tanggal($tanggal) . ' dibuka kembali.');
    }

    /** Kuota default: kapasitas tiap jam grooming + jumlah kandang Pet Hotel kucing dan anjing. */
    public function aturKuota(Request $request): RedirectResponse
    {
        $d = $this->validasiGalat($request, [
            'slot' => ['nullable', 'array'],
            'slot.*' => ['required', 'integer', 'min:1', 'max:50'],
            'kandang' => ['required', 'array'],
            'kandang.kucing' => ['required', 'integer', 'min:0', 'max:200'],
            'kandang.anjing' => ['required', 'integer', 'min:0', 'max:200'],
        ], ['slot.*' => 'Kuota per jam', 'kandang.kucing' => 'Kandang kucing', 'kandang.anjing' => 'Kandang anjing']);

        $slotDb = ScheduleSetting::slotGrooming()->get()->keyBy('id');

        foreach ($d['slot'] ?? [] as $id => $kap) {
            $s = $slotDb->get((int) $id);
            if (! $s) {
                continue;
            }
            $puncak = $this->kapasitas->puncakSlot($s->jam_slot);
            if ($kap < $puncak) {
                return back()->with('galat', 'Kuota jam ' . substr($s->jam_slot, 0, 5) . " tidak bisa di bawah {$puncak}, karena sudah ada {$puncak} reservasi aktif pada jam itu di satu hari.");
            }
        }
        foreach (['kucing', 'anjing'] as $jenis) {
            $puncak = $this->kapasitas->puncakKandang($jenis);
            if ($d['kandang'][$jenis] < $puncak['puncak']) {
                return back()->with('galat', "Kandang {$jenis} tidak bisa di bawah {$puncak['puncak']}, karena pada " . Format::tanggal($puncak['tanggal']) . " sudah ada {$puncak['puncak']} hewan menginap.");
            }
        }

        foreach ($d['slot'] ?? [] as $id => $kap) {
            $slotDb->get((int) $id)?->update(['kapasitas' => $kap]);
        }
        foreach (['kucing', 'anjing'] as $jenis) {
            ScheduleSetting::updateOrCreate(
                ['tipe' => ScheduleSetting::TIPE_KUOTA_KANDANG, 'jam_slot' => null, 'jenis_hewan' => $jenis],
                ['kapasitas' => $d['kandang'][$jenis]],
            );
        }

        return back()->with('sukses', 'Kuota default diperbarui.');
    }

    /** Popover: kuota satu jam pada satu tanggal, dan/atau tutup slot itu. */
    public function ubahSlot(Request $request): RedirectResponse
    {
        $d = $this->validasiGalat($request, [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'kapasitas' => ['required', 'integer', 'min:0', 'max:50'],
            'tutup' => ['nullable', 'boolean'],
        ], ['tanggal' => 'Tanggal', 'jam' => 'Jam', 'kapasitas' => 'Kuota']);

        $slot = ScheduleSetting::slotGrooming()->where('jam_slot', $d['jam'] . ':00')->first();
        if (! $slot) {
            return back()->with('galat', "Slot jam {$d['jam']} tidak terdaftar.");
        }

        $tutup = (bool) ($d['tutup'] ?? false);
        $info = ScheduleSetting::slotGroomingTersedia($d['tanggal'])->firstWhere('jam_slot', $d['jam']);
        $terpakai = (int) ($info['terpakai'] ?? 0);

        if (! $tutup && $d['kapasitas'] < $terpakai) {
            return back()->with('galat', "Kuota jam {$d['jam']} tidak bisa di bawah {$terpakai}, karena sudah ada {$terpakai} reservasi aktif. Jadwal ulang reservasinya dulu.");
        }

        $baris = ScheduleClosure::query()->padaTanggal($d['tanggal'])->where('jam_slot', $d['jam'] . ':00')->first();

        // Sama dengan default dan tidak ditutup: hapus pengecualian
        if (! $tutup && (int) $d['kapasitas'] === (int) $slot->kapasitas) {
            $baris?->delete();
        } else {
            $baris ??= new ScheduleClosure(['tanggal' => $d['tanggal'], 'jam_slot' => $d['jam'] . ':00']);
            $baris->fill([
                'tutup' => $tutup,
                'kapasitas' => (int) $d['kapasitas'] === (int) $slot->kapasitas ? null : (int) $d['kapasitas'],
                'catatan' => $tutup ? 'Slot ditutup admin' : null,
            ])->save();
        }

        $pesan = $tutup
            ? "Slot {$d['jam']} pada " . Format::tanggal($d['tanggal']) . ' ditutup.' . ($terpakai > 0 ? " Ada {$terpakai} reservasi aktif yang perlu dijadwal ulang." : '')
            : "Kuota slot {$d['jam']} pada " . Format::tanggal($d['tanggal']) . " menjadi {$d['kapasitas']}.";

        return redirect()->route('admin.master.jadwal.index', ['minggu' => $d['tanggal']])->with('sukses', $pesan);
    }

    public function tambahJam(Request $request): RedirectResponse
    {
        $d = $this->validasiGalat($request, [
            'jam_slot' => ['required', 'date_format:H:i'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:50'],
        ], ['jam_slot' => 'Jam', 'kapasitas' => 'Kuota']);

        $jam = $d['jam_slot'] . ':00';

        if (ScheduleSetting::slotGrooming()->where('jam_slot', $jam)->exists()) {
            return back()->with('galat', "Slot jam {$d['jam_slot']} sudah ada.");
        }

        ScheduleSetting::create(['tipe' => ScheduleSetting::TIPE_SLOT_GROOMING, 'jam_slot' => $jam, 'jenis_hewan' => null, 'kapasitas' => $d['kapasitas']]);

        return back()->with('sukses', "Slot jam {$d['jam_slot']} ditambahkan.");
    }

    public function hapusJam(ScheduleSetting $slot): RedirectResponse
    {
        abort_unless($slot->tipe === ScheduleSetting::TIPE_SLOT_GROOMING, 404);

        $jam = substr($slot->jam_slot, 0, 5);

        if ($this->kapasitas->puncakSlot($slot->jam_slot) > 0) {
            return back()->with('galat', "Slot jam {$jam} masih dipakai reservasi aktif, jadi tidak bisa dihapus.");
        }

        ScheduleClosure::query()->where('jam_slot', $slot->jam_slot)->delete();
        $slot->delete();

        return back()->with('sukses', "Slot jam {$jam} dihapus.");
    }

    private function tanggalValid(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        try {
            return Carbon::parse($nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
