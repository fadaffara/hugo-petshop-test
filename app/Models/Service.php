<?php

namespace App\Models;

use App\Support\Format;
use App\Support\Tarif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasFactory;

    public const KATEGORI_GROOMING = 'grooming';
    public const KATEGORI_PENITIPAN = 'penitipan';

    protected $fillable = [
        'kategori',
        'nama_paket',
        'deskripsi',
        'fasilitas',
        'jenis_hewan',
        'harga',
        'harga_kecil',
        'harga_sedang',
        'harga_besar',
        'durasi_menit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fasilitas' => 'array',
            'harga' => 'integer',
            'harga_kecil' => 'integer',
            'harga_sedang' => 'integer',
            'harga_besar' => 'integer',
            'durasi_menit' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /* ---------------------------------------------------------------- Relasi */

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /* ---------------------------------------------------------------- Scope */

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeGrooming(Builder $query): Builder
    {
        return $query->where('kategori', self::KATEGORI_GROOMING);
    }

    public function scopePenitipan(Builder $query): Builder
    {
        return $query->where('kategori', self::KATEGORI_PENITIPAN);
    }

    /** Layanan yang cocok untuk jenis hewan tertentu (termasuk layanan "semua"). */
    public function scopeUntukHewan(Builder $query, string $jenisHewan): Builder
    {
        return $query->whereIn('jenis_hewan', [Str::lower($jenisHewan), 'semua']);
    }

    /* ---------------------------------------------------------------- Helper */

    public function isGrooming(): bool
    {
        return $this->kategori === self::KATEGORI_GROOMING;
    }

    public function isPenitipan(): bool
    {
        return $this->kategori === self::KATEGORI_PENITIPAN;
    }

    /** Paket ini punya tarif per ukuran (Kecil/Sedang/Besar)? */
    public function punyaHargaUkuran(): bool
    {
        return $this->harga_kecil !== null || $this->harga_sedang !== null || $this->harga_besar !== null;
    }

    /**
     * Harga satuan untuk satu hewan. Grooming: per layanan. Pet Hotel: per hari/malam.
     * Anjing di paket bertarif ukuran memakai harga sesuai berat; selain itu harga paket.
     */
    public function hargaUntuk(?string $jenisHewan, ?float $beratKg): int
    {
        if ($this->punyaHargaUkuran() && $jenisHewan === 'anjing') {
            $ukuran = Tarif::ukuranAnjing($beratKg);
            if ($ukuran) {
                $harga = $this->{Tarif::KOLOM[$ukuran]};
                if ($harga !== null) {
                    return (int) $harga;
                }
            }
        }

        return (int) $this->harga;
    }

    /** Grooming: harga flat. Penitipan: harga per malam x jumlah malam. */
    public function hitungTotal(int $hargaSatuan, int $jumlahMalam = 1): int
    {
        return $this->isPenitipan() ? $hargaSatuan * max(1, $jumlahMalam) : $hargaSatuan;
    }

    /** Harga terendah yang mungkin (untuk label "mulai dari"). */
    public function hargaMulai(): int
    {
        return (int) collect([$this->harga, $this->harga_kecil, $this->harga_sedang, $this->harga_besar])->filter(fn ($h) => $h !== null)->min();
    }

    /**
     * Rincian tarif per ukuran yang terisi.
     *
     * @return array<int, array{ukuran:string,label:string,harga:int}>
     */
    public function rincianUkuran(): array
    {
        $label = ['harga_kecil' => 'Kecil · Small (< 4 kg)', 'harga_sedang' => 'Sedang · Medium (4–10 kg)', 'harga_besar' => 'Besar · Large (> 10 kg)'];
        $hasil = [];

        foreach (Tarif::KOLOM as $ukuran => $kolom) {
            if ($this->{$kolom} !== null) {
                $hasil[] = ['ukuran' => $ukuran, 'label' => $label[$kolom], 'harga' => (int) $this->{$kolom}];
            }
        }

        return $hasil;
    }

    /** @return string[] */
    public function daftarFasilitas(): array
    {
        return array_values(array_filter((array) ($this->fasilitas ?? []), fn ($x) => filled($x)));
    }

    protected function hargaRupiah(): Attribute
    {
        return Attribute::get(fn () => Format::rupiah($this->harga));
    }
}
