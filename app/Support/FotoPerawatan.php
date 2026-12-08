<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** Foto hewan setelah perawatan. Logika resize ada di GambarUpload (dipakai bersama galeri/testimoni). */
class FotoPerawatan
{
    public const DIR = 'treatment-photos';

    /** @return string path relatif di disk "public" (disimpan ke kolom foto_after) */
    public static function simpan(UploadedFile $file, string $kodeBooking): string
    {
        return GambarUpload::simpan($file, self::DIR, $kodeBooking, 1200);
    }

    public static function hapus(?string $path): void
    {
        GambarUpload::hapus($path);
    }
}
