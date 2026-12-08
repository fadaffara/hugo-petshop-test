<?php

namespace App\Models;

use App\Support\GambarUpload;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rapor perawatan satu reservasi. */
class TreatmentRecord extends Model
{
    use HasFactory;

    /** Maksimal foto tambahan selain foto sebelum dan sesudah. */
    public const MAKS_FOTO_TAMBAHAN = 4;

    protected $fillable = [
        'reservation_id',
        'catatan_fisik_awal',
        'pengamatan',
        'checklist_selesai',
        'tindakan_tambahan',
        'catatan_akhir_groomer',
        'saran_perawatan_rumah',
        'foto_sebelum',
        'foto_after',
        'foto_tambahan',
        'dikirim_at',
    ];

    protected function casts(): array
    {
        return [
            'pengamatan' => 'array',
            'checklist_selesai' => 'array',
            'foto_tambahan' => 'array',
            'dikirim_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function sudahDikirim(): bool
    {
        return $this->dikirim_at !== null;
    }

    /**
     * Pengamatan yang terisi, berlabel: [['label' => 'Telinga', 'nilai' => 'Bersih'], ...]
     *
     * @return array<int, array{kunci:string,label:string,nilai:string}>
     */
    public function pengamatanBerlabel(): array
    {
        $hasil = [];
        foreach ((array) config('hugo.pengamatan') as $kunci => $def) {
            $nilai = $this->pengamatan[$kunci] ?? null;
            if (filled($nilai)) {
                $hasil[] = ['kunci' => $kunci, 'label' => $def['label'], 'nilai' => (string) $nilai];
            }
        }

        return $hasil;
    }

    protected function fotoAfterUrl(): Attribute
    {
        return Attribute::get(fn () => GambarUpload::url($this->foto_after));
    }

    protected function fotoSebelumUrl(): Attribute
    {
        return Attribute::get(fn () => GambarUpload::url($this->foto_sebelum));
    }

    /** @return array<int, array{path:string,url:string}> */
    public function fotoTambahanDaftar(): array
    {
        return array_values(array_map(
            fn ($p) => ['path' => (string) $p, 'url' => (string) GambarUpload::url($p)],
            array_filter((array) ($this->foto_tambahan ?? []))
        ));
    }
}
