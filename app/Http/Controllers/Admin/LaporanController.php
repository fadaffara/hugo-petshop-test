<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    /** Batas baris PDF agar dompdf tidak kehabisan memori. */
    private const MAKS_BARIS_PDF = 1500;

    public function __construct(private readonly LaporanService $laporan)
    {
    }

    public function index(Request $request): View
    {
        $f = $this->laporan->filter($request->query());

        return view('admin.laporan.index', [
            'f' => $f,
            'ringkasan' => $this->laporan->ringkasan($f),
            'baris' => $this->laporan->baris($f)->paginate(25)->withQueryString(),
            'bulanIni' => [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()],
            'bulanLalu' => [today()->subMonthNoOverflow()->startOfMonth()->toDateString(), today()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'tigaPuluhHari' => [today()->subDays(29)->toDateString(), today()->toDateString()],
        ]);
    }

    public function pdf(Request $request)
    {
        $f = $this->laporan->filter($request->query());

        if ($this->laporan->baris($f)->count() > self::MAKS_BARIS_PDF) {
            return redirect()->route('admin.laporan.index', $f)
                ->with('galat', 'Baris transaksi terlalu banyak untuk satu PDF (maksimal ' . self::MAKS_BARIS_PDF . '). Persempit rentang tanggalnya.');
        }

        $pdf = Pdf::loadView('pdf.laporan-rekapitulasi', ['d' => $this->laporan->untukPdf($f)])
            ->setPaper('a4', 'landscape');

        return $pdf->stream("laporan-rekapitulasi-{$f['dari_tanggal']}-sd-{$f['sampai_tanggal']}.pdf");
    }
}
