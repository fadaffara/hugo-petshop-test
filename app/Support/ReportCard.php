<?php

namespace App\Support;

use App\Models\Reservation;
use Illuminate\Support\Facades\Storage;

/** Syarat cetak dan penyusun data untuk PDF Healthy Report Card. */
class ReportCard
{
    /** Pesan alasan jika BELUM boleh dicetak; null jika siap. */
    public static function alasan(Reservation $r): ?string
    {
        $r->loadMissing('treatmentRecord');
        $t = $r->treatmentRecord;

        if (! in_array($r->status, [Reservation::STATUS_IN_PROGRESS, Reservation::STATUS_COMPLETED], true)) {
            return 'Healthy Report Card hanya bisa dicetak untuk layanan yang sedang dirawat atau sudah selesai.';
        }

        if (! $t || (blank($t->catatan_fisik_awal) && empty($t->pengamatanBerlabel()))) {
            return 'Isi pengamatan fisik di Rapor Perawatan terlebih dahulu.';
        }

        if (empty($t->checklist_selesai) && blank($t->tindakan_tambahan)) {
            return 'Simpan minimal satu tindakan pada checklist atau isi tindakan tambahan.';
        }

        return null;
    }

    public static function siap(Reservation $r): bool
    {
        return self::alasan($r) === null;
    }

    /**
     * Semua data untuk template PDF sudah berupa teks jadi (tanpa objek Carbon/Eloquent),
     * jadi template cukup menampilkan.
     *
     * @return array<string,mixed>
     */
    public static function data(Reservation $r): array
    {
        $r->loadMissing(['service', 'treatmentRecord']);
        $t = $r->treatmentRecord;
        $service = $r->service;

        $rincian = $service->isPenitipan()
            ? [
                'paket' => "{$service->nama_paket} (Pet Hotel)",
                'detail' => $r->jumlah_malam . ' hari x ' . Format::rupiah($r->hargaSatuanBerlaku())
                    . ($r->ukuran ? ' (' . Tarif::label($r->ukuran) . ')' : ''),
            ]
            : [
                'paket' => "{$service->nama_paket} (Grooming)",
                'detail' => '1 layanan',
            ];

        return [
            'toko' => [
                'nama' => Toko::nama(),
                'alamat' => Toko::alamat(),
                'jam_buka' => Toko::jamBuka(),
                'wa' => '+' . WhatsAppLink::nomorAdmin(),
            ],
            'logo' => self::logoDataUri(),
            'ikon_cek' => self::ikonCekDataUri(),
            'kode' => $r->kode_booking,
            'dicetak' => now()->locale('id')->translatedFormat('j F Y, H:i') . ' WIB',

            'pemilik' => ['nama' => $r->nama_pemilik, 'wa' => '+' . $r->no_wa],
            'hewan' => [
                'nama' => $r->nama_hewan,
                'jenis' => ucfirst($r->jenis_hewan),
                'ras' => $r->ras ?: '-',
                'umur_berat' => $r->umur_berat ?: '-',
                'ukuran' => $r->ukuran ? Tarif::label($r->ukuran) : null,
                'vaksin' => ReservasiView::vaksin($r->status_vaksin),
            ],
            'layanan' => [
                'kategori' => $service->isPenitipan() ? 'Pet Hotel' : 'Grooming',
                'paket' => $service->nama_paket,
                'jadwal' => ReservasiView::jadwal($r),
            ],

            'keluhan_tags' => $r->keluhan_tags ?? [],
            'keluhan_catatan' => $r->catatan_keluhan,

            'pengamatan' => $t->pengamatanBerlabel(),
            'fisik_awal' => $t->catatan_fisik_awal,
            'checklist' => array_values($t->checklist_selesai ?? []),
            'tindakan_tambahan' => $t->tindakan_tambahan,
            'catatan_akhir' => $t->catatan_akhir_groomer,
            'saran' => $t->saran_perawatan_rumah,
            'foto' => self::fotoDataUri($t->foto_after),
            'foto_sebelum' => self::fotoDataUri($t->foto_sebelum),

            'biaya' => [
                'rincian' => $rincian,
                'total' => Format::rupiah($r->total_biaya),
                'dp' => Format::rupiah($r->nominal_dp),
                'sisa' => Format::rupiah($r->sisa_tagihan),
                'lunas' => (bool) $r->is_paid,
            ],
        ];
    }

    /** Foto disisipkan sebagai data URI: tidak perlu mengaktifkan akses remote/chroot di dompdf. */
    private static function fotoDataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $file = Storage::disk('public')->path($path);
        $mime = @mime_content_type($file) ?: 'image/jpeg';

        return "data:{$mime};base64," . base64_encode((string) file_get_contents($file));
    }

    public static function logoDataUri(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="32" height="32" fill="#FFE9A8">'
            . '<ellipse cx="7" cy="14" rx="3" ry="4"/><ellipse cx="13" cy="8" rx="3" ry="4.5"/>'
            . '<ellipse cx="20" cy="8" rx="3" ry="4.5"/><ellipse cx="26" cy="14" rx="3" ry="4"/>'
            . '<path d="M16 15c-4.5 0-9 4.2-9 8.2 0 2.6 2 3.8 4.3 3.8 1.6 0 2.9-.8 4.7-.8s3.1.8 4.7.8c2.3 0 4.3-1.2 4.3-3.8C25 19.2 20.5 15 16 15z"/></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private static function ikonCekDataUri(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="20" height="20">'
            . '<path d="M4 10.5l4 4 8-9" fill="none" stroke="#0F4C5C" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
