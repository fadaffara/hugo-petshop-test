<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Penutupan tanggal & override per sel (lihat migration create_schedule_closures_table). */
class ScheduleClosure extends Model
{
    protected $fillable = ['tanggal', 'layanan', 'jam', 'jenis_hewan', 'tutup', 'kuota', 'alasan'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tutup' => 'boolean',
            'kuota' => 'integer',
        ];
    }

    public function isTutupTanggal(): bool
    {
        return $this->jam === null && $this->jenis_hewan === null && $this->tutup;
    }
}
