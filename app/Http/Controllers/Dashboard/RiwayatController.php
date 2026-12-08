<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\Concerns\MilikPelanggan;
use App\Models\Reservation;
use App\Support\ReportCard;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Riwayat Perawatan: semua reservasi milik pelanggan, dengan rincian dan PDF untuk yang sudah selesai. */
class RiwayatController extends Controller
{
    use MilikPelanggan;

    public function index(Request $request): View
    {
        Reservation::batalkanKedaluwarsa();

        $user = $request->user();

        // Filter memakai nama hewan pada reservasi (salinan saat memesan), jadi tetap jalan walau profil anabul sudah dihapus.
        $namaHewan = $user->reservations()->select('nama_hewan')->distinct()->orderBy('nama_hewan')->pluck('nama_hewan');
        $hewan = $request->query('hewan');
        $hewan = is_string($hewan) && $namaHewan->contains($hewan) ? $hewan : null;

        $riwayat = $user->reservations()
            ->with(['service', 'treatmentRecord'])
            ->when($hewan, fn ($q) => $q->where('nama_hewan', $hewan))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        return view('dashboard.riwayat.index', [
            'riwayat' => $riwayat,
            'namaHewan' => $namaHewan,
            'hewan' => $hewan,
        ]);
    }

    /** Healthy Report Card PDF. Hanya pemilik reservasi, dan hanya setelah layanan selesai. */
    public function pdf(Request $request, Reservation $reservation)
    {
        // validasi kepemilikan: reservation->user_id harus sama dengan auth()->id()
        $this->pastikanMilikku($reservation);

        if ($reservation->status !== Reservation::STATUS_COMPLETED) {
            return redirect()->route('dashboard.riwayat.index')
                ->with('galat', 'Healthy Report Card tersedia setelah perawatan selesai.');
        }

        $reservation->load(['service', 'treatmentRecord']);

        // Alasan dari ReportCard::alasan() ditulis untuk admin, jadi pelanggan diberi pesan yang lebih sederhana.
        if (ReportCard::alasan($reservation) !== null) {
            return redirect()->route('dashboard.riwayat.index')
                ->with('galat', 'Laporan perawatan ini belum lengkap. Silakan hubungi admin.');
        }

        $pdf = Pdf::loadView('pdf.healthy-report-card', ['d' => ReportCard::data($reservation)])
            ->setPaper('a4', 'portrait');

        $nama = 'healthy-report-card-' . $reservation->kode_booking . '.pdf';

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }
}
