<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Logo toko untuk seluruh halaman & PDF. Urutan sumber:
 * 1. Upload admin di Pengaturan (setting logo_path, disk "public")
 * 2. File manual public/images/logo-hugo.{png,svg,webp,jpg}
 * 3. SVG bawaan di bawah ini
 */
class Logo
{
    public const SVG_BAWAAN = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">'
        . '<circle cx="24" cy="24" r="23" fill="#18181B"/><circle cx="24" cy="24" r="20" fill="#F59E0B"/>'
        . '<path d="M10 36c1-6 4-10 8-11l-1-7 4 4 3-1 3 1 4-4-1 7c4 1 7 5 8 11" fill="#FAF7F2" stroke="#18181B" stroke-width="1.6" stroke-linejoin="round"/>'
        . '<path d="M17 18l-2-6 5 4M31 18l2-6-5 4" fill="#FAF7F2" stroke="#18181B" stroke-width="1.6" stroke-linejoin="round"/>'
        . '<circle cx="20.5" cy="26" r="1.3" fill="#18181B"/><circle cx="27.5" cy="26" r="1.3" fill="#18181B"/>'
        . '<path d="M22.8 29.5h2.4l-1.2 1.3z" fill="#18181B"/>'
        . '<path d="M24 30.8c-.6 1.3-2 1.6-3 .8M24 30.8c.6 1.3 2 1.6 3 .8" fill="none" stroke="#18181B" stroke-width="1.1" stroke-linecap="round"/>'
        . '</svg>';

    private const FILE_LOKAL = ['png', 'svg', 'webp', 'jpg', 'jpeg'];

    /** @var array{file:string,url:string}|false|null */
    private static array|false|null $cache = null;

    /** @return array{file:string,url:string}|null file absolut + URL, atau null bila memakai SVG bawaan */
    public static function sumber(): ?array
    {
        if (static::$cache === null) {
            static::$cache = static::cari() ?? false;
        }

        return static::$cache ?: null;
    }

    public static function url(): ?string
    {
        return static::sumber()['url'] ?? null;
    }

    /** Untuk <link rel="icon">. */
    public static function faviconUrl(): string
    {
        return static::url() ?? 'data:image/svg+xml;base64,' . base64_encode(self::SVG_BAWAAN);
    }

    /** Data URI untuk PDF (dompdf tidak perlu mengakses URL). */
    public static function dataUri(): string
    {
        $s = static::sumber();
        if (! $s || ($isi = @file_get_contents($s['file'])) === false) {
            return 'data:image/svg+xml;base64,' . base64_encode(self::SVG_BAWAAN);
        }
        $mime = str_ends_with(strtolower($s['file']), '.svg') ? 'image/svg+xml' : (mime_content_type($s['file']) ?: 'image/png');

        return "data:{$mime};base64," . base64_encode($isi);
    }

    public static function lupakan(): void
    {
        static::$cache = null;
    }

    /** @return array{file:string,url:string}|null */
    private static function cari(): ?array
    {
        $path = Setting::ambil(Setting::LOGO_PATH);
        if ($path && Storage::disk('public')->exists($path)) {
            return ['file' => Storage::disk('public')->path($path), 'url' => GambarUpload::url($path)];
        }

        foreach (self::FILE_LOKAL as $ext) {
            if (is_file($file = public_path("images/logo-hugo.{$ext}"))) {
                return ['file' => $file, 'url' => asset("images/logo-hugo.{$ext}")];
            }
        }

        return null;
    }
}
