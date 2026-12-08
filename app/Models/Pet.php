<?php

namespace App\Models;

use App\Support\GambarUpload;
use App\Support\Tarif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pet extends Model
{
    public const VAKSIN = [
        'sudah_vaksin' => 'Sudah vaksin',
        'belum_vaksin' => 'Belum vaksin',
        'tidak_tahu' => 'Tidak tahu',
    ];

    protected $fillable = [
        'nama_hewan', 'jenis_hewan', 'jenis_kelamin', 'ras', 'umur', 'berat_kg', 'status_vaksin', 'catatan', 'foto_path',
    ];

    protected function casts(): array
    {
        return ['berat_kg' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function ukuran(): string
    {
        return Tarif::ukuran($this->jenis_hewan, $this->berat_kg);
    }

    public function labelUkuran(): string
    {
        return Tarif::LABEL_PENDEK[$this->ukuran()];
    }

    public function labelJenis(): string
    {
        return ucfirst($this->jenis_hewan);
    }

    public function labelKelamin(): string
    {
        return ucfirst($this->jenis_kelamin);
    }

    public function labelVaksin(): string
    {
        return self::VAKSIN[$this->status_vaksin] ?? '-';
    }

    public function beratTeks(): string
    {
        return rtrim(rtrim(number_format((float) $this->berat_kg, 2, ',', ''), '0'), ',') . ' kg';
    }

    public function fotoUrl(): ?string
    {
        return GambarUpload::url($this->foto_path);
    }

    public function untukJs(): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama_hewan,
            'jenis' => $this->jenis_hewan,
            'kelamin' => $this->jenis_kelamin,
            'ras' => $this->ras,
            'umur' => $this->umur,
            'berat_kg' => (float) $this->berat_kg,
            'vaksin' => $this->status_vaksin,
            'catatan' => $this->catatan,
            'foto' => $this->fotoUrl(),
        ];
    }
}
