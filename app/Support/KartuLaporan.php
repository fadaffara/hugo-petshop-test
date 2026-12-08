<?php

namespace App\Support;

use App\Models\HealthReport;
use App\Models\Reservation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** PDF Healthy Report Card (dipakai Admin & Pelanggan). Foto disisipkan sebagai data URI agar dompdf tidak perlu akses jaringan. */
class KartuLaporan
{
    public static function pdf(Reservation $r, HealthReport $laporan): Response
    {
        $r->loadMissing('service', 'pet');

        $pdf = Pdf::loadView('pdf.report-card', [
            'r' => $r,
            'laporan' => $laporan,
            'foto' => array_values(array_filter(array_map([self::class, 'dataUri'], (array) $laporan->foto_paths))),
            'toko' => Toko::nama(),
        ])->setPaper('a5', 'portrait');

        $nama = 'healthy-report-card-' . Str::slug($r->nama_hewan) . '-' . ltrim($r->nomor(), '#') . '.pdf';

        return $pdf->download($nama);
    }

    public static function dataUri(?string $path): ?string
    {
        if (! $path || str_starts_with($path, 'http')) {
            return null;
        }
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }
        $mime = $disk->mimeType($path) ?: 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode($disk->get($path));
    }
}
