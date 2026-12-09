<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Support\GambarUpload;
use App\Support\Notifikasi;
use App\Support\Tarif;
use App\Support\Toko;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Semua perubahan status reservasi lewat kelas ini supaya aturan bisnis konsisten. */
class AlurReservasi
{
    public function __construct(private Ketersediaan $ketersediaan)
    {
    }

    /**
     * Hitung tarif. Pet Hotel: per hari x jumlah hari (check-out > 12.00 = +1 hari).
     * @return array{ukuran:?string,harga_satuan:int,jumlah_hari:int,total_biaya:int,dp_persen:int,nominal_dp:int,sisa_bayar:int}
     */
    public function hitung(Service $service, string $jenis, float $berat, ?string $tanggal = null, ?string $checkout = null, ?string $jamCheckout = null, string $opsiBayar = 'dp'): array
    {
        $hari = 1;
        $ukuran = null;
        if ($service->isPetHotel()) {
            $ukuran = Tarif::ukuran($jenis, $berat);
            $batas = ScheduleSetting::hm(ScheduleSetting::aktif()->checkout_batas) ?? '12:00';
            $hari = ($tanggal && $checkout) ? Tarif::jumlahHari($tanggal, $checkout, $jamCheckout, $batas) : 1;
        }

        $satuan = $service->hargaUntuk($jenis, $berat);
        $total = $service->isPetHotel() ? $satuan * $hari : $satuan;
        $persen = $opsiBayar === 'lunas' ? 100 : $service->dpPersenEfektif();
        $dp = Tarif::dp($total, $persen);

        return [
            'ukuran' => $ukuran, 'harga_satuan' => $satuan, 'jumlah_hari' => $hari, 'total_biaya' => $total,
            'dp_persen' => $persen, 'nominal_dp' => $dp, 'sisa_bayar' => $total - $dp,
        ];
    }

    /**
     * Simpan reservasi baru (online / manual). Dikunci supaya dua orang tidak mengambil slot terakhir bersamaan.
     * $data: service, pemilik, hewan, jadwal, skrining, opsi_bayar, metode_bayar, status_awal ('auto'|'disetujui'|'menunggu_pembayaran')
     */
    public function buat(array $data): Reservation
    {
        return Cache::lock('hugo-reservasi', 10)->block(8, function () use ($data) {
            return DB::transaction(function () use ($data) {
                /** @var Service $service */
                $service = $data['service'];
                $tanggal = Carbon::parse($data['tanggal']);

                if ($service->isGrooming()) {
                    if (! $this->ketersediaan->slotTersedia($tanggal, $data['jam'])) {
                        throw ValidationException::withMessages(['jam' => 'Jam ' . str_replace(':', '.', $data['jam']) . ' sudah penuh atau ditutup. Pilih jam lain.']);
                    }
                }

                $biaya = $this->hitung($service, $data['jenis_hewan'], (float) $data['berat_kg'], $data['tanggal'], $data['tanggal_checkout'] ?? null, $data['jam_checkout'] ?? null, $data['opsi_bayar'] ?? 'dp');

                if ($service->isPetHotel()) {
                    if ($alasan = $this->ketersediaan->cekMenginap($tanggal, $biaya['jumlah_hari'], $data['jenis_hewan'])) {
                        throw ValidationException::withMessages(['tanggal' => $alasan]);
                    }
                }

                $perluPertimbangan = $service->isPetHotel() && in_array($data['status_vaksin'] ?? 'tidak_tahu', ['belum_vaksin', 'tidak_tahu'], true);

                $status = $data['status_awal'] ?? 'auto';
                if ($status === 'auto') {
                    $status = $biaya['nominal_dp'] === 0 ? Reservation::DISETUJUI : Reservation::MENUNGGU_PEMBAYARAN;
                }

                $r = Reservation::create([
                    'user_id' => $data['user_id'] ?? null,
                    'pet_id' => $data['pet_id'] ?? null,
                    'service_id' => $service->id,
                    'sumber' => $data['sumber'] ?? 'online',
                    'nama_pemilik' => $data['nama_pemilik'],
                    'no_hp_pemilik' => $data['no_hp_pemilik'],
                    'email_pemilik' => $data['email_pemilik'] ?? null,
                    'nama_hewan' => $data['nama_hewan'],
                    'jenis_hewan' => $data['jenis_hewan'],
                    'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                    'ras' => $data['ras'] ?? null,
                    'umur' => $data['umur'] ?? null,
                    'berat_kg' => $data['berat_kg'],
                    'status_vaksin' => $data['status_vaksin'] ?? 'tidak_tahu',
                    'ukuran' => $biaya['ukuran'],
                    'tanggal' => $tanggal->toDateString(),
                    'jam' => $service->isGrooming() ? $data['jam'] : null,
                    'tanggal_checkout' => $service->isPetHotel() ? $data['tanggal_checkout'] : null,
                    'jam_checkout' => $service->isPetHotel() ? ($data['jam_checkout'] ?? '12:00') : null,
                    'jumlah_hari' => $biaya['jumlah_hari'],
                    'harga_satuan' => $biaya['harga_satuan'],
                    'total_biaya' => $biaya['total_biaya'],
                    'dp_persen' => $biaya['dp_persen'],
                    'nominal_dp' => $biaya['nominal_dp'],
                    'sisa_bayar' => $biaya['sisa_bayar'],
                    'opsi_bayar' => $data['opsi_bayar'] ?? 'dp',
                    'metode_bayar' => $data['metode_bayar'] ?? null,
                    'nama_pengirim' => $data['nama_pengirim'] ?? null,
                    'bank_pengirim' => $data['bank_pengirim'] ?? null,
                    'status' => $status,
                    'batas_bayar_at' => $status === Reservation::MENUNGGU_PEMBAYARAN ? now()->addHours(Toko::batasBayarJam()) : null,
                    'dp_dibayar_at' => $status === Reservation::DISETUJUI && $biaya['nominal_dp'] > 0 ? now() : null,
                    'disetujui_at' => $status === Reservation::DISETUJUI ? now() : null,
                    'disetujui_oleh' => $status === Reservation::DISETUJUI ? ($data['disetujui_oleh'] ?? 'Sistem (DP 0%)') : null,
                    'is_lunas' => $status === Reservation::DISETUJUI && $biaya['sisa_bayar'] === 0 && $biaya['nominal_dp'] > 0,
                    'lunas_at' => $status === Reservation::DISETUJUI && $biaya['sisa_bayar'] === 0 && $biaya['nominal_dp'] > 0 ? now() : null,
                    'kondisi_sehat' => (bool) ($data['kondisi_sehat'] ?? true),
                    'vaksin_valid' => (bool) ($data['vaksin_valid'] ?? true),
                    'ada_kutu' => (bool) ($data['ada_kutu'] ?? false),
                    'galak_agresif' => (bool) ($data['galak_agresif'] ?? false),
                    'catatan_pemilik' => $data['catatan_pemilik'] ?? null,
                    'perlu_pertimbangan' => $perluPertimbangan,
                ]);

                if (! empty($data['bukti']) && $data['bukti'] instanceof UploadedFile) {
                    $r->update([
                        'bukti_path' => GambarUpload::simpan($data['bukti'], 'bukti', 'bukti-' . $r->id),
                        'bukti_uploaded_at' => now(),
                    ]);
                }

                return $r;
            });
        });
    }

    /** $opsiBayar ('dp'|'lunas'): pilihan pelanggan di detail reservasi; nominal_dp & sisa dihitung ulang dari total. */
    public function unggahBukti(Reservation $r, UploadedFile $file, string $metode, ?string $opsiBayar = null): void
    {
        if (! $r->bisaUploadBukti()) {
            throw ValidationException::withMessages(['bukti' => 'Bukti tidak bisa diunggah untuk reservasi ini.']);
        }

        if ($opsiBayar && $opsiBayar !== $r->opsi_bayar && $r->bisaUbahOpsiBayar()) {
            $persen = $opsiBayar === 'lunas' ? 100 : $r->persenDpOpsi();
            $dp = Tarif::dp((int) $r->total_biaya, $persen);
            $r->fill(['opsi_bayar' => $opsiBayar, 'dp_persen' => $persen, 'nominal_dp' => $dp, 'sisa_bayar' => (int) $r->total_biaya - $dp]);
        }

        $lama = $r->bukti_path;
        $r->update([
            'bukti_path' => GambarUpload::simpan($file, 'bukti', 'bukti-' . $r->id),
            'bukti_uploaded_at' => now(),
            'metode_bayar' => $metode,
            'status' => Reservation::MENUNGGU_VERIFIKASI,
        ]);
        GambarUpload::hapus($lama);

        Notifikasi::buktiDiupload($r);
    }

    public function setujui(Reservation $r, string $admin): void
    {
        if (! in_array($r->status, [Reservation::MENUNGGU_VERIFIKASI, Reservation::MENUNGGU_PEMBAYARAN], true)) {
            throw ValidationException::withMessages(['status' => 'Reservasi ini tidak bisa disetujui.']);
        }

        $lunas = $r->sisa_bayar === 0;
        $r->update([
            'status' => Reservation::DISETUJUI,
            'disetujui_at' => now(),
            'disetujui_oleh' => $admin,
            'dp_dibayar_at' => $r->dp_dibayar_at ?? now(),
            'is_lunas' => $lunas ?: $r->is_lunas,
            'lunas_at' => $lunas ? now() : $r->lunas_at,
            'batas_bayar_at' => null,
        ]);

        Notifikasi::disetujui($r);
    }

    /** Admin menandai DP sudah dibayar (reservasi manual / telepon). */
    public function tandaiBayar(Reservation $r, string $admin, string $metode, ?string $nama, ?string $bank, ?UploadedFile $bukti): void
    {
        // cek status dulu supaya data pembayaran tidak tertimpa pada reservasi yang sudah disetujui/dibatalkan
        if (! in_array($r->status, [Reservation::MENUNGGU_VERIFIKASI, Reservation::MENUNGGU_PEMBAYARAN], true)) {
            throw ValidationException::withMessages(['status' => 'Reservasi ini tidak sedang menunggu pembayaran.']);
        }

        $data = ['metode_bayar' => $metode === 'tunai' ? 'tunai' : 'transfer_bank', 'nama_pengirim' => $nama, 'bank_pengirim' => $bank, 'dp_dibayar_at' => now()];
        if ($bukti) {
            $data['bukti_path'] = GambarUpload::simpan($bukti, 'bukti', 'bukti-' . $r->id);
            $data['bukti_uploaded_at'] = now();
        }
        $r->update($data);
        $this->setujui($r->refresh(), $admin);
    }

    /** Tolak bukti: kembali ke Menunggu Pembayaran, pelanggan upload ulang. Slot tetap ditahan sampai batas baru. */
    public function tolakBukti(Reservation $r, string $alasan, ?string $catatan): void
    {
        if ($r->status !== Reservation::MENUNGGU_VERIFIKASI) {
            throw ValidationException::withMessages(['status' => 'Hanya bukti yang menunggu verifikasi yang bisa ditolak.']);
        }

        $r->update([
            'status' => Reservation::MENUNGGU_PEMBAYARAN,
            'alasan_tolak_bukti' => $alasan,
            'catatan_tolak_bukti' => $catatan,
            'ditolak_at' => now(),
            'batas_bayar_at' => now()->addHours(Toko::batasBayarJam()),
        ]);

        Notifikasi::buktiDitolak($r);
    }

    /** Batalkan & lepas slot. DP yang sudah terverifikasi ditandai "Perlu Refund Manual" bila $refund. */
    public function batalkan(Reservation $r, string $oleh, string $alasan, bool $refund = true): void
    {
        if (in_array($r->status, [Reservation::SELESAI, Reservation::DIBATALKAN], true)) {
            throw ValidationException::withMessages(['status' => 'Reservasi ini sudah ' . strtolower($r->labelStatus()) . '.']);
        }

        $dpTerverifikasi = $r->status === Reservation::DISETUJUI && $r->nominal_dp > 0;

        $r->update([
            'status' => Reservation::DIBATALKAN,
            'dibatalkan_at' => now(),
            'dibatalkan_oleh' => $oleh,
            'alasan_batal' => $alasan,
            'status_refund' => $dpTerverifikasi && $refund ? 'perlu_refund_manual' : 'none',
            'batas_bayar_at' => null,
        ]);

        Notifikasi::reservasiDibatalkan($r);
    }

    public function konfirmasiLunas(Reservation $r): void
    {
        if (! in_array($r->status, [Reservation::DISETUJUI, Reservation::SELESAI], true)) {
            throw ValidationException::withMessages(['status' => 'Pelunasan hanya untuk reservasi yang sudah disetujui.']);
        }

        $r->update(['is_lunas' => true, 'lunas_at' => $r->lunas_at ?? now()]);
    }
}
