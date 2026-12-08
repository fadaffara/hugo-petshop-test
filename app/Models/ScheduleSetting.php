<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Pengaturan kapasitas.
 *  - tipe slot_grooming : 1 baris = 1 jam slot, `kapasitas` = maks. hewan per slot per hari.
 *  - tipe kuota_kandang : 1 baris = 1 jenis hewan, `kapasitas` = jumlah kandang untuk jenis tsb.
 *
 * Semua method ketersediaan di bawah dihitung langsung dari tabel reservations (real-time),
 * dan selalu memanggil Reservation::batalkanKedaluwarsa() lebih dulu.
 */
class ScheduleSetting extends Model
{
    use HasFactory;

    public const TIPE_SLOT_GROOMING = 'slot_grooming';
    public const TIPE_KUOTA_KANDANG = 'kuota_kandang';

    protected $fillable = [
        'tipe',
        'jam_slot',
        'jenis_hewan',
        'kapasitas',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
        ];
    }

    /* ---------------------------------------------------------------- Scope */

    public function scopeSlotGrooming(Builder $query): Builder
    {
        return $query->where('tipe', self::TIPE_SLOT_GROOMING);
    }

    public function scopeKuotaKandang(Builder $query): Builder
    {
        return $query->where('tipe', self::TIPE_KUOTA_KANDANG);
    }

    /* ============================================================ GROOMING */

    /**
     * Daftar semua slot jam pada satu tanggal beserta sisa kuotanya.
     * Slot yang jamnya sudah lewat (hari ini / tanggal lampau) ditandai tidak tersedia.
     *
     * Tanggal yang ditutup admin (libur) membuat semua slot tutup; pengecualian per slot (Jadwal & Kuota)
     * bisa menutup satu jam atau mengganti kuotanya khusus tanggal itu.
     *
     * @return Collection<int, array{jam_slot:string,kapasitas:int,terpakai:int,sisa:int,tutup:bool,lewat:bool,tersedia:bool}>
     */
    public static function slotGroomingTersedia(CarbonInterface|string $tanggal, ?int $kecualiReservasiId = null): Collection
    {
        Reservation::batalkanKedaluwarsa();

        $tanggal = Carbon::parse($tanggal)->startOfDay();
        $liburSeharian = ScheduleClosure::tanggalTutup($tanggal);
        $pengecualian = ScheduleClosure::slotPadaTanggal($tanggal);

        // [ '09:00' => 2, '10:00' => 1, ... ]
        $terpakai = Reservation::query()
            ->menahanKuota()
            ->grooming()
            ->when($kecualiReservasiId, fn (Builder $q) => $q->where('id', '<>', $kecualiReservasiId))
            ->where('tanggal_mulai', $tanggal->toDateString())
            ->whereNotNull('jam_slot')
            ->selectRaw('jam_slot, COUNT(*) AS total')
            ->groupBy('jam_slot')
            ->pluck('total', 'jam_slot')
            ->mapWithKeys(fn ($total, $jam) => [substr((string) $jam, 0, 5) => (int) $total]);

        return static::query()
            ->slotGrooming()
            ->orderBy('jam_slot')
            ->get()
            ->map(function (self $slot) use ($terpakai, $tanggal, $liburSeharian, $pengecualian) {
                $jam = substr((string) $slot->jam_slot, 0, 5);
                $khusus = $pengecualian->get($jam);
                $kapasitas = $khusus?->kapasitas ?? $slot->kapasitas;
                $tutup = $liburSeharian || (bool) ($khusus?->tutup);
                $dipakai = $terpakai->get($jam, 0);
                $sisa = $tutup ? 0 : max(0, $kapasitas - $dipakai);
                $sudahLewat = Carbon::parse($tanggal->toDateString() . ' ' . $jam)->isPast();

                return [
                    'jam_slot' => $jam,
                    'kapasitas' => $kapasitas,
                    'terpakai' => $dipakai,
                    'sisa' => $sisa,
                    'tutup' => $tutup,
                    'lewat' => $sudahLewat,
                    'tersedia' => ! $tutup && $sisa > 0 && ! $sudahLewat,
                ];
            })
            ->values();
    }

    /** Sisa kuota satu slot (0 jika slot tidak terdaftar). */
    public static function sisaSlotGrooming(CarbonInterface|string $tanggal, string $jamSlot, ?int $kecualiReservasiId = null): int
    {
        $slot = static::slotGroomingTersedia($tanggal, $kecualiReservasiId)->firstWhere('jam_slot', substr($jamSlot, 0, 5));

        return $slot['sisa'] ?? 0;
    }

    /** True jika slot terdaftar, masih punya kuota, dan jamnya belum lewat. */
    public static function isSlotGroomingTersedia(CarbonInterface|string $tanggal, string $jamSlot, ?int $kecualiReservasiId = null): bool
    {
        $slot = static::slotGroomingTersedia($tanggal, $kecualiReservasiId)->firstWhere('jam_slot', substr($jamSlot, 0, 5));

        return (bool) ($slot['tersedia'] ?? false);
    }

    /* ======================================================== PENITIPAN */

    /** Total kandang untuk satu jenis hewan (0 jika belum diatur). */
    public static function kapasitasKandang(string $jenisHewan): int
    {
        return (int) static::query()
            ->kuotaKandang()
            ->where('jenis_hewan', Str::lower($jenisHewan))
            ->value('kapasitas');
    }

    /**
     * Rincian ketersediaan kandang untuk setiap MALAM pada rentang check-in s/d check-out.
     * Malam check-out tidak dihitung (hewan pulang di hari tsb). Rentang = [check-in, check-out).
     *
     * Dihitung per malam, bukan sekadar jumlah booking yang tumpang tindih, supaya booking
     * yang tidak bersamaan tidak ikut memakan kuota.
     *
     * @return Collection<int, array{tanggal:string,kapasitas:int,terpakai:int,sisa:int}>
     */
    public static function kuotaKandangPerMalam(
        string $jenisHewan,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $kecualiReservasiId = null,
    ): Collection {
        Reservation::batalkanKedaluwarsa();

        $jenisHewan = Str::lower($jenisHewan);
        $checkIn = Carbon::parse($checkIn)->startOfDay();
        $checkOut = Carbon::parse($checkOut)->startOfDay();

        if ($checkOut->lte($checkIn)) {
            throw new InvalidArgumentException('Tanggal check-out harus setelah tanggal check-in.');
        }

        $kapasitas = static::kapasitasKandang($jenisHewan);

        $menginap = Reservation::query()
            ->menahanKuota()
            ->penitipan()
            ->where('jenis_hewan', $jenisHewan)
            ->when($kecualiReservasiId, fn (Builder $q) => $q->where('id', '<>', $kecualiReservasiId))
            ->tumpangTindihPenitipan($checkIn, $checkOut)
            ->get(['id', 'tanggal_mulai', 'tanggal_selesai']);

        // Daftar malam: check-in ... (check-out - 1 hari)
        return collect(CarbonPeriod::create($checkIn, $checkOut->copy()->subDay()))
            ->map(function (CarbonInterface $malam) use ($menginap, $kapasitas) {
                $terpakai = $menginap
                    ->filter(fn (Reservation $r) => $r->tanggal_mulai->lte($malam) && $r->tanggal_selesai->gt($malam))
                    ->count();

                return [
                    'tanggal' => $malam->toDateString(),
                    'kapasitas' => $kapasitas,
                    'terpakai' => $terpakai,
                    'sisa' => max(0, $kapasitas - $terpakai),
                ];
            })
            ->values();
    }

    /** Sisa kandang pada rentang tanggal = nilai terkecil dari seluruh malam (titik paling penuh). */
    public static function sisaKuotaKandang(
        string $jenisHewan,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $kecualiReservasiId = null,
    ): int {
        return (int) (static::kuotaKandangPerMalam($jenisHewan, $checkIn, $checkOut, $kecualiReservasiId)->min('sisa') ?? 0);
    }

    public static function isKandangTersedia(
        string $jenisHewan,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        int $jumlahHewan = 1,
        ?int $kecualiReservasiId = null,
    ): bool {
        return static::sisaKuotaKandang($jenisHewan, $checkIn, $checkOut, $kecualiReservasiId) >= $jumlahHewan;
    }
}
