<?php

namespace App\Services;

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\User;
use App\Support\Format;
use App\Support\Tarif;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan reservasi dengan validasi kuota yang aman dari double booking.
 *
 * Caranya: di dalam transaksi, kunci (lockForUpdate) baris schedule_settings yang relevan
 * (slot jam atau kuota kandang jenis hewan itu). Request lain untuk slot/kandang yang sama
 * menunggu sampai transaksi ini selesai, lalu membaca kuota yang sudah terbaru.
 */
class ReservationService
{
    /**
     * Reservasi dari dashboard pelanggan: data pemilik dan hewan diambil dari akun + profil anabul
     * (disalin sebagai snapshot ke tabel reservations), sisanya dari form.
     *
     * @param  array<string,mixed>  $data  tanggal_mulai, jam_slot | tanggal_selesai, keluhan_tags, catatan_keluhan
     *
     * @throws ValidationException jika slot/kandang sudah penuh
     */
    public function buatUntukPelanggan(User $user, Pet $pet, Service $service, array $data): Reservation
    {
        if ($pet->user_id !== $user->id) {
            throw ValidationException::withMessages(['pet_id' => 'Anabul tidak ditemukan.']);
        }

        // Syarat penitipan: hewan wajib sudah divaksin dalam 1 tahun terakhir
        if ($service->isPenitipan() && ! $pet->vaksinMemenuhiPetHotel()) {
            throw ValidationException::withMessages([
                'pet_id' => "Pet Hotel mensyaratkan vaksin dalam 1 tahun terakhir, sedangkan profil {$pet->nama_hewan} tercatat belum vaksin. Perbarui profil bila sudah divaksin.",
            ]);
        }

        return $this->buat($service, $data + [
            'nama_pemilik' => $user->name,
            'no_wa' => Format::nomorWa((string) $user->no_wa),
            'nama_hewan' => $pet->nama_hewan,
            'jenis_hewan' => $pet->jenis_hewan,
            'ras' => $pet->ras,
            'umur_berat' => $pet->umurBeratTeks(),
            'berat_kg' => $pet->berat_kg,
            'status_vaksin' => $pet->statusVaksinReservasi(),
            // kebiasaan anabul dari profil diteruskan ke groomer/petugas lewat kolom pesan khusus
            'catatan_groomer' => $pet->catatan_kebiasaan,
        ], $user, $pet);
    }

    /**
     * @param  array<string,mixed>  $data  data pemilik + hewan + jadwal (lihat buatUntukPelanggan)
     *
     * @throws ValidationException jika slot/kandang sudah penuh
     */
    public function buat(Service $service, array $data, ?User $user = null, ?Pet $pet = null): Reservation
    {
        return DB::transaction(function () use ($service, $data, $user, $pet) {
            if ($service->isGrooming()) {
                $this->kunciDanCekSlotGrooming($data['tanggal_mulai'], $data['jam_slot']);
                $malam = 1;
                $jamSlot = $data['jam_slot'] . ':00';
                $selesai = null;
            } else {
                $malam = $this->kunciDanCekKandang($data['jenis_hewan'], $data['tanggal_mulai'], $data['tanggal_selesai']);
                $jamSlot = null;
                $selesai = $data['tanggal_selesai'];
            }

            // Tarif resmi: Pet Hotel anjing per ukuran (berat), kucing & grooming harga paket
            $berat = isset($data['berat_kg']) ? (float) $data['berat_kg'] : null;
            $hargaSatuan = $service->hargaUntuk($data['jenis_hewan'], $berat);
            $total = $service->hitungTotal($hargaSatuan, $malam);

            return Reservation::create([
                'user_id' => $user?->id,
                'pet_id' => $pet?->id,
                'service_id' => $service->id,
                'nama_pemilik' => $data['nama_pemilik'],
                'no_wa' => $data['no_wa'],
                'nama_hewan' => $data['nama_hewan'],
                'jenis_hewan' => $data['jenis_hewan'],
                'ras' => $data['ras'] ?? null,
                'umur_berat' => $data['umur_berat'] ?? null,
                'berat_kg' => $berat,
                'ukuran' => Tarif::ukuran($data['jenis_hewan'], $berat),
                'keluhan_tags' => array_values($data['keluhan_tags'] ?? []),
                'catatan_keluhan' => $data['catatan_keluhan'] ?? null,
                'status_vaksin' => $data['status_vaksin'],
                'catatan_groomer' => $data['catatan_groomer'] ?? null,
                'tanggal_mulai' => $data['tanggal_mulai'],
                'jam_slot' => $jamSlot,
                'tanggal_selesai' => $selesai,
                'jumlah_malam' => $malam,
                'harga_satuan' => $hargaSatuan,
                'total_biaya' => $total,
                'nominal_dp' => Reservation::hitungDp($total), // 50% dari total_biaya (default, lihat Pengaturan)
                // status = pending_dp, kode_booking, dp_expires_at (+1 jam), sisa_tagihan: diisi otomatis oleh model
            ]);
        }, 3);
    }

    /**
     * Admin menjadwal ulang reservasi (Pending DP atau Terkonfirmasi).
     * Kuota dicek ulang dengan MENGECUALIKAN reservasi ini sendiri, sehingga memperpanjang atau
     * menggeser jadwal sendiri tidak dianggap bentrok dengan dirinya. Status tidak berubah.
     *
     * Pet Hotel: lama menginap bisa berubah sehingga total biaya ikut berubah. DP dihitung ulang
     * 50% dari total baru HANYA bila DP belum dibayar (pending_dp tanpa bukti transfer). Bila pelanggan
     * sudah membayar atau mengunggah bukti, nominal DP yang sudah ditransfer tidak diubah dan
     * hanya sisa tagihan yang menyesuaikan.
     *
     * @param  array<string,mixed>  $data  grooming: tanggal_mulai, jam_slot | penitipan: tanggal_mulai, tanggal_selesai
     *
     * @throws ValidationException
     */
    public function jadwalUlang(Reservation $reservasi, array $data): Reservation
    {
        return DB::transaction(function () use ($reservasi, $data) {
            // Kunci baris reservasi supaya dua admin tidak mengubah jadwal yang sama bersamaan.
            $r = Reservation::query()->with('service')->whereKey($reservasi->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($r->status, [Reservation::STATUS_PENDING_DP, Reservation::STATUS_CONFIRMED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya reservasi Pending DP atau Terkonfirmasi yang bisa dijadwal ulang.',
                ]);
            }

            if ($r->isDpKedaluwarsa()) {
                throw ValidationException::withMessages([
                    'status' => 'Batas bayar DP reservasi ini sudah lewat, jadwalnya tidak bisa diubah.',
                ]);
            }

            if ($r->service->isGrooming()) {
                $this->kunciDanCekSlotGrooming($data['tanggal_mulai'], $data['jam_slot'], $r->id);

                $r->update([
                    'tanggal_mulai' => $data['tanggal_mulai'],
                    'jam_slot' => $data['jam_slot'] . ':00',
                ]);
            } else {
                $malam = $this->kunciDanCekKandang($r->jenis_hewan, $data['tanggal_mulai'], $data['tanggal_selesai'], $r->id);
                // tarif per hari yang dibekukan saat reservasi dibuat
                $total = $r->service->hitungTotal($r->hargaSatuanBerlaku(), $malam);

                $ubah = [
                    'tanggal_mulai' => $data['tanggal_mulai'],
                    'tanggal_selesai' => $data['tanggal_selesai'],
                    'jumlah_malam' => $malam,
                    'total_biaya' => $total, // sisa_tagihan dihitung ulang oleh model
                ];

                $dpBelumDibayar = $r->status === Reservation::STATUS_PENDING_DP && ! $r->sudahUnggahBukti();
                if ($dpBelumDibayar) {
                    $ubah['nominal_dp'] = Reservation::hitungDp($total);
                }

                $r->update($ubah);
            }

            return $r->refresh();
        }, 3);
    }

    private function kunciDanCekSlotGrooming(string $tanggal, string $jam, ?int $kecualiReservasiId = null): void
    {
        $slot = ScheduleSetting::slotGrooming()
            ->where('jam_slot', $jam . ':00')
            ->lockForUpdate()
            ->first();

        if (! $slot) {
            throw ValidationException::withMessages(['jam_slot' => 'Jam yang dipilih tidak tersedia.']);
        }

        $info = ScheduleSetting::slotGroomingTersedia($tanggal, $kecualiReservasiId)->firstWhere('jam_slot', $jam);

        if (! $info || ! $info['tersedia']) {
            $pesan = match (true) {
                ! $info => 'Jam yang dipilih tidak tersedia.',
                $info['tutup'] => "Jam {$jam} pada tanggal ini ditutup. Pilih jam atau tanggal lain.",
                $info['lewat'] => "Jam {$jam} sudah lewat. Pilih jam lain.",
                default => "Jam {$jam} pada tanggal ini baru saja penuh. Pilih jam lain.",
            };

            throw ValidationException::withMessages(['jam_slot' => $pesan]);
        }
    }

    /** @return int jumlah malam */
    private function kunciDanCekKandang(string $jenis, string $checkIn, string $checkOut, ?int $kecualiReservasiId = null): int
    {
        $baris = ScheduleSetting::kuotaKandang()
            ->where('jenis_hewan', $jenis)
            ->lockForUpdate()
            ->first();

        if (! $baris || $baris->kapasitas < 1) {
            throw ValidationException::withMessages(['kuota' => "Pet Hotel untuk {$jenis} belum tersedia."]);
        }

        // Toko libur: tidak bisa check-in atau check-out di tanggal itu
        foreach (['tanggal_mulai' => $checkIn, 'tanggal_selesai' => $checkOut] as $field => $tgl) {
            if ($catatan = ScheduleClosure::catatanTutup($tgl)) {
                $jenisTgl = $field === 'tanggal_mulai' ? 'Check-in' : 'Check-out';
                throw ValidationException::withMessages([
                    $field => "{$jenisTgl} tidak bisa pada " . Format::tanggal($tgl) . " karena toko tutup ({$catatan}).",
                ]);
            }
        }

        $perMalam = ScheduleSetting::kuotaKandangPerMalam($jenis, $checkIn, $checkOut, $kecualiReservasiId);
        $penuh = $perMalam->firstWhere('sisa', 0);

        if ($penuh) {
            throw ValidationException::withMessages([
                'kuota' => "Kandang {$jenis} baru saja penuh pada " . Format::tanggal($penuh['tanggal']) . '. Ubah tanggal menginap.',
            ]);
        }

        return $perMalam->count();
    }
}
