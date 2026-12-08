<?php

namespace App\Models;

use App\Support\GambarUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    use HasFactory;

    /** Nilai di database. */
    public const KATEGORI = ['Grooming', 'Pet Hotel', 'Toko'];

    /** Label di halaman (tab Galeri Fasilitas). */
    public const LABEL = ['Grooming' => 'Grooming', 'Pet Hotel' => 'Penitipan', 'Toko' => 'Area toko'];

    /** Ilustrasi bawaan (public/images/gallery) dipakai selama admin belum mengunggah foto asli. */
    public const ILUSTRASI = [
        'Grooming' => ['images/gallery/grooming-1.svg', 'images/gallery/grooming-2.svg'],
        'Pet Hotel' => ['images/gallery/pet-hotel-1.svg', 'images/gallery/pet-hotel-2.svg'],
        'Toko' => ['images/gallery/toko-1.svg', 'images/gallery/toko-2.svg'],
    ];

    protected $fillable = [
        'kategori',
        'judul',
        'image_path',
        'is_published',
    ];

    protected $attributes = [
        'is_published' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function scopeUntukKategori(Builder $query, string $kategori): Builder
    {
        return $query->where('kategori', $kategori);
    }

    public function scopeTampil(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Masih memakai ilustrasi bawaan (belum foto asli)? */
    public function isIlustrasi(): bool
    {
        return str_starts_with((string) $this->image_path, 'images/');
    }

    /**
     * image_path bisa berupa:
     *  - "images/gallery/..." : ilustrasi bawaan di folder public
     *  - URL penuh            : data contoh lama
     *  - path disk "public"   : foto hasil unggahan admin
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->isIlustrasi()
            ? asset($this->image_path)
            : GambarUpload::url($this->image_path));
    }

    protected function kategoriLabel(): Attribute
    {
        return Attribute::get(fn () => self::LABEL[$this->kategori] ?? $this->kategori);
    }
}
