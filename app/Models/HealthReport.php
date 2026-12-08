<?php

namespace App\Models;

use App\Support\GambarUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Healthy Report Card (tanpa suhu tubuh). */
class HealthReport extends Model
{
    protected $fillable = [
        'reservation_id', 'nama_groomer', 'berat_saat_datang', 'kondisi_umum', 'checklist_hasil',
        'catatan_groomer', 'foto_paths', 'status', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'checklist_hasil' => 'array',
            'foto_paths' => 'array',
            'berat_saat_datang' => 'float',
            'sent_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    /** @return string[] URL foto (maks 4), foto pertama = sampul */
    public function fotoUrls(): array
    {
        return array_values(array_filter(array_map(fn ($p) => GambarUpload::url($p), (array) $this->foto_paths)));
    }

    public function sampulUrl(): ?string
    {
        return $this->fotoUrls()[0] ?? null;
    }

    /** @return string[] item checklist yang dicentang */
    public function itemSelesai(): array
    {
        return collect((array) $this->checklist_hasil)->where('ok', true)->pluck('item')->values()->all();
    }
}
