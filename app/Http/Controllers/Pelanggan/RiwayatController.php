<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\AlurReservasi;
use App\Support\KartuLaporan;
use App\Support\PesanValidasi;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RiwayatController extends Controller
{
    public const TAB = [
        'semua' => 'Semua',
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        Reservation::batalkanKedaluwarsa();
        $tab = array_key_exists($request->query('tab'), self::TAB) ? $request->query('tab') : 'semua';
        $semua = $request->user()->reservations()->with(['service', 'healthReport'])->latest()->get();

        $kelompok = [
            'semua' => $semua,
            'aktif' => $semua->whereIn('status', [Reservation::MENUNGGU_PEMBAYARAN, Reservation::MENUNGGU_VERIFIKASI, Reservation::DISETUJUI]),
            'selesai' => $semua->where('status', Reservation::SELESAI),
            'dibatalkan' => $semua->where('status', Reservation::DIBATALKAN),
        ];

        return view('pelanggan.riwayat', ['tab' => $tab, 'kelompok' => $kelompok, 'daftar' => $kelompok[$tab]]);
    }

    public function show(Request $request, Reservation $reservation): View
    {
        $this->pastikanMilik($request, $reservation);
        Reservation::batalkanKedaluwarsa();
        $reservation->refresh()->load(['service', 'healthReport', 'pet']);

        return view('pelanggan.riwayat-detail', [
            'r' => $reservation,
            'laporan' => $reservation->healthReport?->isSent() ? $reservation->healthReport : null,
            'bayar' => ['rekening' => Toko::rekening(), 'qris' => Toko::qrisUrl(), 'nama' => Toko::nama() . ' ' . config('hugo.kota')],
        ]);
    }

    public function bukti(Request $request, Reservation $reservation, AlurReservasi $alur): RedirectResponse
    {
        $this->pastikanMilik($request, $reservation);
        Reservation::batalkanKedaluwarsa();
        $reservation->refresh();

        $data = $request->validate([
            'bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'metode_bayar' => ['required', Rule::in(['qris', 'transfer_bank'])],
            'opsi_bayar' => ['nullable', Rule::in(['dp', 'lunas'])],
        ], PesanValidasi::id(), ['bukti' => 'Bukti bayar', 'metode_bayar' => 'Metode bayar', 'opsi_bayar' => 'Opsi bayar']);

        if (! $reservation->bisaUploadBukti()) {
            return back()->with('galat', 'Reservasi ini sudah tidak menerima bukti bayar.');
        }

        $alur->unggahBukti($reservation, $request->file('bukti'), $data['metode_bayar'], $data['opsi_bayar'] ?? null);

        return back()->with('sukses', 'Bukti bayar terkirim. Status: Menunggu Verifikasi.');
    }

    /** PDF Healthy Report Card. Anti-IDOR: hanya pemilik reservasi & report sudah dikirim. */
    public function pdf(Request $request, Reservation $reservation): Response
    {
        $this->pastikanMilik($request, $reservation);
        $laporan = $reservation->healthReport;
        abort_unless($laporan && $laporan->isSent(), 404);

        return KartuLaporan::pdf($reservation, $laporan);
    }

    private function pastikanMilik(Request $request, Reservation $r): void
    {
        abort_unless($r->user_id === $request->user()->id, 404);
    }
}
