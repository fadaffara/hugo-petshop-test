<?php

namespace App\Models;

use App\Support\Tarif;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Profil anabul (hewan peliharaan) milik satu pelanggan. Hugo Petshop melayani kucing dan anjing. */
class Pet extends Model
{
    use HasFactory;

    /** Pilihan di form. */
    public const JENIS = [
        'kucing' => 'Kucing',
        'anjing' => 'Anjing',
    ];

    /** Label untuk tampilan, termasuk data lama (sebelum opsi "Lainnya" dihapus). */
    private const JENIS_LABEL = self::JENIS + ['lainnya' => 'Lainnya'];

    public const VAKSIN = [
        'sudah' => 'Sudah vaksin dalam 1 tahun terakhir',
        'belum' => 'Belum vaksin',
        'tidak_tahu' => 'Tidak tahu',
    ];

    /** Label pendek untuk lencana. */
    public const VAKSIN_PENDEK = [
        'sudah' => 'Vaksin < 1 tahun',
        'belum' => 'Belum vaksin',
        'tidak_tahu' => 'Vaksin tidak tahu',
    ];

    /** Nilai status_vaksin anabul => nilai status_vaksin pada reservasi (config hugo.status_vaksin). */
    private const PETA_VAKSIN_RESERVASI = [
        'sudah' => Reservation::VAKSIN_LENGKAP,
        'belum' => Reservation::VAKSIN_BELUM,
        'tidak_tahu' => Reservation::VAKSIN_TIDAK_TAHU,
    ];

    /** user_id tidak mass-assignable: selalu diisi lewat relasi $user->pets()->create(). */
    protected $fillable = [
        'nama_hewan',
        'jenis_hewan',
        'ras',
        'umur',
        'berat_kg',
        'status_vaksin',
        'catatan_kebiasaan',
    ];

    protected function casts(): array
    {
        return [
            'berat_kg' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** Punya reservasi yang masih berjalan (menunggu DP, terkonfirmasi, atau sedang dirawat). */
    public function punyaReservasiAktif(): bool
    {
        return $this->reservations()->berjalan()->exists();
    }

    /** Pet Hotel hanya melayani kucing dan anjing (kuota kandang diatur per dua jenis itu). */
    public function bisaPetHotel(): bool
    {
        return in_array($this->jenis_hewan, ['kucing', 'anjing'], true);
    }

    /** Syarat penitipan: vaksin dalam 1 tahun terakhir. "Belum vaksin" tidak bisa dititipkan. */
    public function vaksinMemenuhiPetHotel(): bool
    {
        return $this->status_vaksin !== 'belum';
    }

    public function statusVaksinReservasi(): string
    {
        return self::PETA_VAKSIN_RESERVASI[$this->status_vaksin] ?? Reservation::VAKSIN_TIDAK_TAHU;
    }

    /** small | medium | large (hanya anjing), dipakai untuk tarif Pet Hotel. */
    public function ukuran(): ?string
    {
        return Tarif::ukuran($this->jenis_hewan, $this->berat_kg);
    }

    /** Teks umur + berat untuk snapshot reservasi, mis. "2 tahun, 4,5 kg". */
    public function umurBeratTeks(): ?string
    {
        $teks = implode(', ', array_filter([$this->umur, Tarif::berat($this->berat_kg)]));

        return $teks !== '' ? $teks : null;
    }

    protected function jenisLabel(): Attribute
    {
        return Attribute::get(fn () => self::JENIS_LABEL[$this->jenis_hewan] ?? ucfirst((string) $this->jenis_hewan));
    }

    protected function vaksinLabel(): Attribute
    {
        return Attribute::get(fn () => self::VAKSIN[$this->status_vaksin] ?? '-');
    }

    protected function beratLabel(): Attribute
    {
        return Attribute::get(fn () => Tarif::berat($this->berat_kg));
    }

    protected function ukuranLabel(): Attribute
    {
        return Attribute::get(fn () => Tarif::label($this->ukuran()));
    }
}
