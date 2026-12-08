<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Pengecualian jadwal per tanggal (lihat migrasi create_schedule_closures_table):
 *  - jam_slot NULL + tutup : seluruh tanggal libur
 *  - jam_slot terisi       : slot itu ditutup (tutup) atau kuotanya diganti (kapasitas) khusus tanggal itu
 */
class ScheduleClosure extends Model
{
    protected $fillable = ['tanggal', 'jam_slot', 'tutup', 'kapasitas', 'catatan'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tutup' => 'boolean',
            'kapasitas' => 'integer',
        ];
    }

    public function scopeTanggalPenuh(Builder $query): Builder
    {
        return $query->whereNull('jam_slot')->where('tutup', true);
    }

    public function scopePadaTanggal(Builder $query, CarbonInterface|string $tanggal): Builder
    {
        return $query->whereDate('tanggal', Carbon::parse($tanggal)->toDateString());
    }

    /** True jika seluruh tanggal ditutup admin. */
    public static function tanggalTutup(CarbonInterface|string $tanggal): bool
    {
        return static::query()->tanggalPenuh()->padaTanggal($tanggal)->exists();
    }

    /** Catatan libur untuk satu tanggal (null bila tidak tutup). */
    public static function catatanTutup(CarbonInterface|string $tanggal): ?string
    {
        $baris = static::query()->tanggalPenuh()->padaTanggal($tanggal)->first();

        return $baris ? ($baris->catatan ?: 'Ditutup admin') : null;
    }

    /**
     * Pengecualian slot pada satu tanggal, dikunci per jam 'HH:MM'.
     *
     * @return Collection<string, self>
     */
    public static function slotPadaTanggal(CarbonInterface|string $tanggal): Collection
    {
        return static::query()
            ->padaTanggal($tanggal)
            ->whereNotNull('jam_slot')
            ->get()
            ->keyBy(fn (self $c) => substr((string) $c->jam_slot, 0, 5));
    }

    /** Tanggal-tanggal libur di antara dua tanggal (inklusif), format Y-m-d. */
    public static function tanggalTutupAntara(CarbonInterface|string $dari, CarbonInterface|string $sampai): array
    {
        return static::query()
            ->tanggalPenuh()
            ->whereBetween('tanggal', [Carbon::parse($dari)->toDateString(), Carbon::parse($sampai)->toDateString()])
            ->get()
            ->map(fn (self $c) => $c->tanggal->toDateString())
            ->unique()
            ->values()
            ->all();
    }
}
