<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Hitung sisa slot Grooming (per jam) dan sisa kandang Pet Hotel (per malam).
 * Kandang terpakai pada malam d bila: tanggal <= d < tanggal + jumlah_hari
 * (check-out lewat 12.00 sudah menambah jumlah_hari, jadi ikut menahan kandang).
 */
class Ketersediaan
{
    public function __construct(private ?ScheduleSetting $set = null)
    {
        $this->set ??= ScheduleSetting::aktif();
    }

    /** @return Collection<int,ScheduleClosure> */
    private function penutupan(CarbonInterface $dari, CarbonInterface $sampai): Collection
    {
        return ScheduleClosure::whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])->get();
    }

    public function tanggalDitutup(CarbonInterface $tgl, string $layanan, ?Collection $closures = null): ?ScheduleClosure
    {
        $closures ??= $this->penutupan($tgl, $tgl);

        return $closures->first(fn ($c) => $c->tanggal->isSameDay($tgl) && $c->isTutupTanggal() && in_array($c->layanan, [$layanan, 'both'], true));
    }

    /**
     * Slot grooming satu hari.
     * @return array{tutup:bool,alasan:?string,slot:array<int,array{jam:string,label:string,kuota:int,terisi:int,sisa:int,tutup:bool,lewat:bool,tersedia:bool}>}
     */
    public function grooming(CarbonInterface $tgl, ?int $abaikanId = null): array
    {
        $tgl = Carbon::parse($tgl->toDateString());
        $closures = $this->penutupan($tgl, $tgl);
        $tutupHari = $this->tanggalDitutup($tgl, 'grooming', $closures);
        $jamHari = $this->set->jamHari($tgl);

        $terisi = Reservation::query()->menahanKuota()->kategori(Service::GROOMING)
            ->whereDate('tanggal', $tgl)->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId))
            ->get(['jam'])->groupBy(fn ($r) => substr((string) $r->jam, 0, 5))->map->count();

        $slot = [];
        foreach ($this->set->slotGrooming($tgl) as $jam) {
            $sel = $closures->first(fn ($c) => $c->layanan === 'grooming' && $c->jam && substr($c->jam, 0, 5) === $jam);
            $kuota = $sel?->kuota ?? $this->set->kuota_grooming_per_jam;
            $isi = (int) ($terisi[$jam] ?? 0);
            $tutup = (bool) ($tutupHari || $sel?->tutup);
            $lewat = $tgl->isToday() && $jam <= now()->format('H:i') || $tgl->lt(today());
            $sisa = max(0, $kuota - $isi);
            $slot[] = [
                'jam' => $jam, 'label' => str_replace(':', '.', $jam), 'kuota' => $kuota, 'terisi' => $isi,
                'sisa' => $sisa, 'tutup' => $tutup, 'lewat' => $lewat, 'tersedia' => ! $tutup && ! $lewat && $sisa > 0,
            ];
        }

        return [
            'tutup' => (bool) $tutupHari || ! $jamHari['buka'],
            'alasan' => $tutupHari?->alasan ?? (! $jamHari['buka'] ? 'Toko tutup' : null),
            'slot' => $slot,
        ];
    }

    public function slotTersedia(CarbonInterface $tgl, string $jam, ?int $abaikanId = null): bool
    {
        $slot = collect($this->grooming($tgl, $abaikanId)['slot'])->firstWhere('jam', substr($jam, 0, 5));

        return (bool) ($slot['tersedia'] ?? false);
    }

    /**
     * Kandang per malam untuk rentang tanggal.
     * @return array<string,array{tanggal:string,kapasitas:int,terisi:int,sisa:int,tutup:bool}> kunci = Y-m-d
     */
    public function petHotel(CarbonInterface $dari, int $hari, string $jenis, ?int $abaikanId = null): array
    {
        $dari = Carbon::parse($dari->toDateString());
        $sampai = $dari->copy()->addDays(max(1, $hari) - 1);
        $closures = $this->penutupan($dari, $sampai);

        $menginap = Reservation::query()->menahanKuota()->kategori(Service::PET_HOTEL)
            ->where('jenis_hewan', $jenis)
            ->whereDate('tanggal', '<=', $sampai)->whereDate('tanggal_checkout', '>=', $dari)
            ->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId))
            ->get(['tanggal', 'jumlah_hari']);

        $hasil = [];
        for ($d = $dari->copy(); $d->lte($sampai); $d->addDay()) {
            $sel = $closures->first(fn ($c) => $c->tanggal->isSameDay($d) && $c->layanan === 'pet_hotel' && $c->jenis_hewan === $jenis);
            $kapasitas = $sel?->kuota ?? $this->set->kapasitas($jenis);
            $isi = $menginap->filter(fn ($r) => $r->tanggal->lte($d) && $r->tanggal->copy()->addDays($r->jumlah_hari)->gt($d))->count();
            $tutup = (bool) ($this->tanggalDitutup($d, 'pet_hotel', $closures) || $sel?->tutup);
            $hasil[$d->toDateString()] = [
                'tanggal' => $d->toDateString(), 'kapasitas' => $kapasitas, 'terisi' => $isi,
                'sisa' => max(0, $kapasitas - $isi), 'tutup' => $tutup,
            ];
        }

        return $hasil;
    }

    /** Cek apakah menginap [checkIn, +hari) bisa: check-in tidak ditutup & setiap malam masih ada kandang. Null = bisa, string = alasan. */
    public function cekMenginap(CarbonInterface $checkIn, int $hari, string $jenis, ?int $abaikanId = null): ?string
    {
        if ($checkIn->lt(today())) {
            return 'Tanggal check-in sudah lewat.';
        }
        $malam = $this->petHotel($checkIn, $hari, $jenis, $abaikanId);
        $pertama = reset($malam);
        if ($pertama && $pertama['tutup']) {
            return 'Pet Hotel tidak menerima check-in pada tanggal itu.';
        }
        foreach ($malam as $m) {
            if ($m['sisa'] <= 0) {
                return 'Kandang ' . ($jenis === 'kucing' ? 'kucing' : 'anjing') . ' penuh pada ' . Carbon::parse($m['tanggal'])->locale('id')->translatedFormat('j M Y') . '.';
            }
        }

        return null;
    }

    /** Ringkasan untuk modal landing (hari ini & besok). */
    public function ringkasanLanding(): array
    {
        $hasil = [];
        foreach ([today(), today()->addDay()] as $tgl) {
            $g = $this->grooming($tgl);
            $kucing = $this->petHotel($tgl, 1, 'kucing')[$tgl->toDateString()];
            $anjing = $this->petHotel($tgl, 1, 'anjing')[$tgl->toDateString()];
            $hasil[] = [
                'label' => $tgl->isToday() ? 'Hari ini' : 'Besok',
                'tanggal' => $tgl->locale('id')->translatedFormat('l, j M'),
                'grooming_tutup' => $g['tutup'],
                'slot' => collect($g['slot'])->map(fn ($s) => ['label' => $s['label'], 'sisa' => $s['tersedia'] ? $s['sisa'] : 0, 'status' => $s['tutup'] ? 'Tutup' : ($s['lewat'] ? 'Lewat' : ($s['sisa'] > 0 ? $s['sisa'] . ' sisa' : 'Penuh'))])->values(),
                'kucing' => $kucing['tutup'] ? null : $kucing['sisa'],
                'anjing' => $anjing['tutup'] ? null : $anjing['sisa'],
            ];
        }

        return $hasil;
    }
}
