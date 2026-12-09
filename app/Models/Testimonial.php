<?php

namespace App\Models;

use App\Support\GambarUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['nama_pemilik', 'nama_hewan', 'jenis_hewan', 'layanan', 'rating', 'ulasan', 'foto_path', 'is_published', 'urutan'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'is_published' => 'boolean'];
    }

    public function scopeTampil(Builder $q): Builder
    {
        return $q->where('is_published', true)->orderBy('urutan')->orderBy('id');
    }

    public function labelLayanan(): string
    {
        return $this->layanan === 'pet_hotel' ? 'Pet Hotel' : 'Grooming';
    }

    public function fotoUrl(): ?string
    {
        return GambarUpload::url($this->foto_path);
    }
}
