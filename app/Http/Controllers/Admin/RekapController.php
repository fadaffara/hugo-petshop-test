<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Support\XlsxSederhana;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Rekap data reservasi layanan jasa (Grooming & Pet Hotel) ke PDF / Excel .xlsx. */
class RekapController extends Controller
{
    private function filter(Request $request): array
    {
        $data = Validator::make($request->query(), [
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'kategori' => ['required', 'array', 'min:1'],
            'kategori.*' => [Rule::in(['grooming', 'pet_hotel'])],
        ], [
            'kategori.required' => 'Pilih minimal satu kategori layanan.',
            'sampai.after_or_equal' => 'Tanggal akhir harus setelah tanggal awal.',
        ])->validate();

        return $data;
    }

    private function query(array $f): Builder
    {
        return Reservation::with('service')
            ->whereDate('tanggal', '>=', $f['dari'])->whereDate('tanggal', '<=', $f['sampai'])
            ->whereHas('service', fn ($q) => $q->whereIn('kategori', $f['kategori']))
            ->orderBy('tanggal')->orderBy('jam');
    }

    public function hitung(Request $request): JsonResponse
    {
        return response()->json(['jumlah' => $this->query($this->filter($request))->count()]);
    }

    private function baris(array $f): array
    {
        return $this->query($f)->get()->map(fn (Reservation $r) => [
            $r->nomor(),
            $r->tanggal->format('d/m/Y') . ($r->isPetHotel() ? ' – ' . $r->tanggal_checkout?->format('d/m/Y') : ''),
            $r->isPetHotel() ? 'Check-in' : $r->jamTeks(),
            $r->nama_pemilik,
            $r->no_hp_pemilik,
            $r->nama_hewan . ' (' . ucfirst($r->jenis_hewan) . ')',
            $r->isPetHotel() ? 'Pet Hotel' : 'Grooming',
            $r->labelPaket() . ($r->isPetHotel() ? ' · ' . $r->jumlah_hari . ' hari' : ''),
            $r->total_biaya,
            $r->nominal_dp,
            $r->labelStatus(),
            $r->sumber === 'manual' ? 'Manual' : 'Online',
        ])->all();
    }

    private const JUDUL = ['No. Reservasi', 'Tanggal', 'Jam', 'Pelanggan', 'No. HP', 'Hewan', 'Layanan', 'Paket', 'Total (Rp)', 'DP (Rp)', 'Status', 'Sumber'];

    private function namaFile(array $f, string $ext): string
    {
        return "rekap-reservasi-{$f['dari']}_{$f['sampai']}.{$ext}";
    }

    public function xlsx(Request $request): Response
    {
        $f = $this->filter($request);
        $isi = XlsxSederhana::buat('Rekap Reservasi', self::JUDUL, $this->baris($f));

        return response($isi, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $this->namaFile($f, 'xlsx') . '"',
        ]);
    }

    public function pdf(Request $request): Response
    {
        $f = $this->filter($request);
        $baris = $this->baris($f);

        return Pdf::loadView('pdf.rekap', [
            'judul' => self::JUDUL,
            'baris' => $baris,
            'periode' => Carbon::parse($f['dari'])->locale('id')->translatedFormat('j F Y') . ' – ' . Carbon::parse($f['sampai'])->locale('id')->translatedFormat('j F Y'),
            'kategori' => collect($f['kategori'])->map(fn ($k) => $k === 'grooming' ? 'Grooming' : 'Pet Hotel')->implode(', '),
            'total' => array_sum(array_column($baris, 8)),
            'dp' => array_sum(array_column($baris, 9)),
        ])->setPaper('a4', 'landscape')->download($this->namaFile($f, 'pdf'));
    }
}
