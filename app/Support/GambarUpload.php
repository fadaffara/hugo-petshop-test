<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan gambar unggahan ke disk "public": dikecilkan, diputar sesuai EXIF, dan dijadikan JPEG.
 * Dipakai oleh foto perawatan, galeri, dan testimoni.
 */
class GambarUpload
{
    /** @return string path relatif di disk "public" */
    public static function simpan(UploadedFile $file, string $dir, string $prefix, int $sisiMaks = 1200): string
    {
        $nama = Str::slug($prefix) . '-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(4));

        $jpeg = self::kecilkan($file, $sisiMaks);
        if ($jpeg !== null) {
            $path = "{$dir}/{$nama}.jpg";
            Storage::disk('public')->put($path, $jpeg);

            return $path;
        }

        // GD tidak tersedia / file tidak terbaca: simpan apa adanya
        return $file->storeAs($dir, $nama . '.' . $file->extension(), 'public');
    }

    /** Hapus file lama. URL eksternal (data contoh dari seeder) diabaikan. */
    public static function hapus(?string $path): void
    {
        // URL eksternal dan ilustrasi bawaan di folder public (images/...) tidak pernah dihapus
        if ($path && ! str_starts_with($path, 'http') && ! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /** URL untuk halaman admin; memakai host yang sedang dipakai (tidak bergantung APP_URL). */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return str_starts_with($path, 'images/') ? asset($path) : asset('storage/' . $path);
    }

    private static function kecilkan(UploadedFile $file, int $sisiMaks): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $isi = @file_get_contents($file->getRealPath());
        $gambar = $isi !== false ? @imagecreatefromstring($isi) : false;
        if (! $gambar) {
            return null;
        }

        // Putar sesuai EXIF Orientation (foto dari ponsel sering tersimpan miring)
        if (function_exists('exif_read_data') && in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            $exif = @exif_read_data($file->getRealPath());
            $sudut = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($sudut !== 0 && ($putar = imagerotate($gambar, $sudut, 0))) {
                imagedestroy($gambar);
                $gambar = $putar;
            }
        }

        $w = imagesx($gambar);
        $h = imagesy($gambar);
        $skala = min(1, $sisiMaks / max($w, $h));
        if ($skala < 1 && ($kecil = imagescale($gambar, (int) round($w * $skala), (int) round($h * $skala)))) {
            imagedestroy($gambar);
            $gambar = $kecil;
        }

        // Latar putih supaya PNG transparan tidak menjadi hitam saat jadi JPEG
        $kanvas = imagecreatetruecolor(imagesx($gambar), imagesy($gambar));
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
        imagecopy($kanvas, $gambar, 0, 0, 0, 0, imagesx($gambar), imagesy($gambar));

        ob_start();
        imagejpeg($kanvas, null, 82);
        $hasil = ob_get_clean();

        imagedestroy($gambar);
        imagedestroy($kanvas);

        return $hasil !== false && $hasil !== '' ? $hasil : null;
    }
}
