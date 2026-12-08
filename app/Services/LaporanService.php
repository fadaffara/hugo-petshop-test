<?php

namespace App\Services;

use App\Models\Reservation;
use App\Support\Format;
use App\Support\ReportCard;
use App\Support\ReservasiView;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Laporan rekapitulasi transaksi dan layanan.
 *
 * Definisi (ditampilkan juga di halaman laporan):
 *  - Basis tanggal   : tanggal_mulai (jadwal layanan).
 *  - Cakupan         : reservasi yang DP-nya sudah dikonfirmasi (confirmed, in_progress, completed).
 *                      Pending DP dan Dibatalkan tidak dihitung karena belum/tidak ada uang masuk.
 *  - Reservasi selesai   : status completed.
 *  - Pendapatan lunas    : jumlah total_biaya reservasi is_paid = true.
 *  - DP belum lunas      : jumlah nominal_dp reservasi is_paid = false.
 */
class LaporanService
{
    public const STATUS_TRANSAKSI = ['confirmed', 'in_progress', 'completed'];

    private const STATUS_LABEL = ['confirmed' => 'Terkonfirmasi', 'in_progress' => 'Sedang dirawat', 'completed' => 'Selesai'];

    /** Normalisasi filter dari query string; nilai tidak valid diganti default (bulan berjalan). */
    public function filter(array $query): array
    {
        $v = Validator::make($query, [
            'dari_tanggal' => ['nullable', 'date_format:Y-m-d'],
            'sampai_tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kategori' => ['nullable', Rule::in(['grooming', 'penitipan'])],
        ])->valid();

        $dari = $v['dari_tanggal'] ?? null;
        $sampai = $v['sampai_tanggal'] ?? null;

        if (! $dari && ! $sampai) {
            $dari = today()->startOfMonth()->toDateString();
            $sampai = today()->endOfMonth()->toDateString();
        } elseif (! $dari) {
            $dari = Carbon::parse($sampai)->startOfMonth()->toDateString();
        } elseif (! $sampai) {
            $sampai = Carbon::parse($dari)->endOfMonth()->toDateString();
        }

        if ($sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return ['dari_tanggal' => $dari, 'sampai_tanggal' => $sampai, 'kategori' => $v['kategori'] ?? null];
    }

    /** Baris transaksi (urut jadwal). */
    public function baris(array $f): Builder
    {
        return Reservation::query()
            ->with('service')
            ->whereIn('status', self::STATUS_TRANSAKSI)
            ->whereBetween('tanggal_mulai', [$f['dari_tanggal'], $f['sampai_tanggal']])
            ->when($f['kategori'], fn ($q, $k) => $q->whereHas('service', fn ($s) => $s->where('kategori', $k)))
            ->orderBy('tanggal_mulai')->orderBy('jam_slot')->orderBy('id');
    }

    /**
     * Angka ringkasan (satu query agregat, tidak memuat semua baris).
     *
     * @return array{total:array<string,int>,per_kategori:array<string,array<string,int>>}
     */
    public function ringkasan(array $f): array
    {
        $baris = Reservation::query()
            ->join('services', 'services.id', '=', 'reservations.service_id')
            ->whereIn('reservations.status', self::STATUS_TRANSAKSI)
            ->whereBetween('reservations.tanggal_mulai', [$f['dari_tanggal'], $f['sampai_tanggal']])
            ->when($f['kategori'], fn ($q, $k) => $q->where('services.kategori', $k))
            ->groupBy('services.kategori')
            ->selectRaw("
                services.kategori AS kategori,
                COUNT(*) AS jumlah,
                SUM(CASE WHEN reservations.status = 'completed' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN reservations.is_paid = 1 THEN reservations.total_biaya ELSE 0 END) AS pendapatan,
                SUM(CASE WHEN reservations.is_paid = 0 THEN reservations.nominal_dp ELSE 0 END) AS dp_belum,
                SUM(CASE WHEN reservations.is_paid = 0 THEN reservations.sisa_tagihan ELSE 0 END) AS sisa_belum,
                SUM(reservations.total_biaya) AS total_biaya,
                SUM(reservations.nominal_dp) AS dp_total,
                SUM(reservations.sisa_tagihan) AS sisa_total
            ")
            ->get()
            ->keyBy('kategori');

        $kolom = ['jumlah', 'selesai', 'pendapatan', 'dp_belum', 'sisa_belum', 'total_biaya', 'dp_total', 'sisa_total'];
        $total = array_fill_keys($kolom, 0);
        $perKategori = [];

        foreach (['grooming', 'penitipan'] as $kategori) {
            $r = $baris->get($kategori);
            $perKategori[$kategori] = [];
            foreach ($kolom as $k) {
                $perKategori[$kategori][$k] = (int) ($r->{$k} ?? 0);
                $total[$k] += $perKategori[$kategori][$k];
            }
        }

        return ['total' => $total, 'per_kategori' => $perKategori];
    }

    /** Semua data PDF sudah berupa teks jadi supaya template cukup menampilkan. */
    public function untukPdf(array $f): array
    {
        $ringkasan = $this->ringkasan($f);
        $rupiahSemua = fn (array $a) => array_map(fn ($n) => Format::rupiah($n), $a);

        $baris = $this->baris($f)->get()->values()->map(fn (Reservation $r, int $i) => [
            'no' => $i + 1,
            'jadwal' => ReservasiView::jadwal($r, true),
            'kode' => $r->kode_booking,
            'pemilik' => $r->nama_pemilik,
            'hewan' => $r->nama_hewan . ' (' . ucfirst($r->jenis_hewan) . ')',
            'layanan' => $r->service->nama_paket,
            'kategori' => $r->service->isGrooming() ? 'Grooming' : 'Pet Hotel',
            'total' => Format::rupiah($r->total_biaya),
            'dp' => Format::rupiah($r->nominal_dp),
            'sisa' => Format::rupiah($r->sisa_tagihan),
            'lunas' => (bool) $r->is_paid,
            'status' => self::STATUS_LABEL[$r->status] ?? $r->status,
        ])->all();

        return [
            'toko' => ['nama' => \App\Support\Toko::nama(), 'alamat' => \App\Support\Toko::alamat()],
            'logo' => ReportCard::logoDataUri(),
            'dicetak' => now()->locale('id')->translatedFormat('j F Y, H:i') . ' WIB',
            'periode' => Format::tanggal($f['dari_tanggal']) . ' sampai ' . Format::tanggal($f['sampai_tanggal']),
            'kategori' => ['grooming' => 'Grooming', 'penitipan' => 'Pet Hotel'][$f['kategori']] ?? 'Semua layanan',
            'ringkasan' => $rupiahSemua(array_intersect_key($ringkasan['total'], array_flip(['pendapatan', 'dp_belum', 'sisa_belum', 'total_biaya', 'dp_total', 'sisa_total'])))
                + ['jumlah' => $ringkasan['total']['jumlah'], 'selesai' => $ringkasan['total']['selesai']],
            'per_kategori' => [
                ['nama' => 'Grooming'] + $this->formatKategori($ringkasan['per_kategori']['grooming']),
                ['nama' => 'Pet Hotel'] + $this->formatKategori($ringkasan['per_kategori']['penitipan']),
            ],
            'baris' => $baris,
        ];
    }

    private function formatKategori(array $a): array
    {
        return [
            'jumlah' => $a['jumlah'],
            'selesai' => $a['selesai'],
            'pendapatan' => Format::rupiah($a['pendapatan']),
            'dp_belum' => Format::rupiah($a['dp_belum']),
        ];
    }
}
