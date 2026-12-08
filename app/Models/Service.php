<?php

namespace App\Models;

use App\Support\GambarUpload;
use App\Support\Tarif;
use App\Support\Toko;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    public const GROOMING = 'grooming';
    public const PET_HOTEL = 'pet_hotel';

    protected $fillable = [
        'kategori', 'nama_paket', 'deskripsi', 'jenis_hewan', 'harga',
        'harga_small', 'harga_medium', 'harga_large', 'harga_kucing',
        'isi_paket', 'syarat', 'durasi_menit', 'custom_dp_persen', 'foto_path', 'is_active', 'urutan',
    ];

    protected function casts(): array
    {
        return [
            'isi_paket' => 'array',
            'syarat' => 'array',
            'harga' => 'integer',
            'harga_small' => 'integer',
            'harga_medium' => 'integer',
            'harga_large' => 'integer',
            'harga_kucing' => 'integer',
            'durasi_menit' => 'integer',
            'custom_dp_persen' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeKategori(Builder $q, string $kategori): Builder
    {
        return $q->where('kategori', $kategori)->orderBy('urutan')->orderBy('id');
    }

    public function isGrooming(): bool
    {
        return $this->kategori === self::GROOMING;
    }

    public function isPetHotel(): bool
    {
        return $this->kategori === self::PET_HOTEL;
    }

    public function cocokUntuk(string $jenisHewan): bool
    {
        return $this->isPetHotel() || $this->jenis_hewan === 'semua' || $this->jenis_hewan === $jenisHewan;
    }

    /** Persentase DP efektif: custom per paket bila diisi, selain itu global. */
    public function dpPersenEfektif(): int
    {
        return $this->custom_dp_persen !== null ? (int) $this->custom_dp_persen : Toko::dpPersen();
    }

    /** Harga satuan (grooming per layanan, pet hotel per hari) untuk satu hewan. */
    public function hargaUntuk(string $jenisHewan, float|string|null $beratKg): int
    {
        if ($this->isGrooming()) {
            return (int) $this->harga;
        }

        $ukuran = Tarif::ukuran($jenisHewan, $beratKg);

        return (int) ($this->{'harga_' . $ukuran} ?? 0);
    }

    public function hargaMulai(): int
    {
        if ($this->isGrooming()) {
            return (int) $this->harga;
        }

        return (int) collect([$this->harga_small, $this->harga_medium, $this->harga_large, $this->harga_kucing])
            ->filter()->min();
    }

    /** @return array<int,array{ukuran:string,label:string,harga:int}> */
    public function tarifPetHotel(): array
    {
        $hasil = [];
        foreach (['small', 'medium', 'large', 'kucing'] as $u) {
            if ($this->{'harga_' . $u}) {
                $hasil[] = ['ukuran' => $u, 'label' => Tarif::LABEL_UKURAN[$u], 'harga' => (int) $this->{'harga_' . $u}];
            }
        }

        return $hasil;
    }

    /** @return string[] */
    public function daftarIsi(): array
    {
        return array_values(array_filter((array) $this->isi_paket, 'filled'));
    }

    public function fotoUrl(): ?string
    {
        return GambarUpload::url($this->foto_path);
    }

    public function labelHewan(): string
    {
        return match ($this->jenis_hewan) {
            'anjing' => 'Anjing',
            'kucing' => 'Kucing',
            default => 'Anjing & Kucing',
        };
    }

    /** Data ringkas untuk form reservasi (JS). */
    public function untukJs(): array
    {
        return [
            'id' => $this->id,
            'kategori' => $this->kategori,
            'nama' => $this->nama_paket,
            'deskripsi' => $this->deskripsi,
            'jenis_hewan' => $this->jenis_hewan,
            'harga' => $this->harga,
            'harga_small' => $this->harga_small,
            'harga_medium' => $this->harga_medium,
            'harga_large' => $this->harga_large,
            'harga_kucing' => $this->harga_kucing,
            'durasi' => $this->durasi_menit,
            'isi' => $this->daftarIsi(),
            'dp_persen' => $this->dpPersenEfektif(),
        ];
    }
}
