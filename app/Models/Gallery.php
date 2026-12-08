<?php

namespace App\Models;

use App\Support\GambarUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    public const KATEGORI = [
        'grooming' => 'Area Grooming',
        'pet_hotel' => 'Area Pet Hotel',
        'toko' => 'Area Toko',
    ];

    protected $fillable = ['kategori', 'judul', 'image_path', 'is_published', 'urutan'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function scopeTampil(Builder $q): Builder
    {
        return $q->where('is_published', true)->orderBy('urutan')->orderBy('id');
    }

    public function labelKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    /** URL foto, atau null bila belum diupload (view menampilkan placeholder SVG). */
    public function url(): ?string
    {
        return GambarUpload::url($this->image_path);
    }
}
