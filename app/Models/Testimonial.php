<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Testimonial extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_pemilik',
        'nama_hewan',
        'jenis_hewan',
        'pesan_pelanggan',
        'balasan_admin',
        'foto_path',
    ];

    protected function fotoUrl(): Attribute
    {
        return Attribute::get(function () {
            if (empty($this->foto_path)) {
                return null;
            }

            return Str::startsWith($this->foto_path, ['http://', 'https://'])
                ? $this->foto_path
                : Storage::disk('public')->url($this->foto_path);
        });
    }
}
