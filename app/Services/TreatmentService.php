<?php

namespace App\Services;

use App\Models\ChecklistTemplate;
use App\Models\Reservation;
use App\Models\TreatmentRecord;
use App\Support\FotoPerawatan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Menyimpan Rapor Perawatan (pengamatan, checklist, catatan, foto) dan, saat "Kirim rapor",
 * menyelesaikan layanan sehingga rapor + PDF Healthy Report Card muncul di dashboard pelanggan.
 */
class TreatmentService
{
    /**
     * @param  array<string,mixed>  $data  hasil validasi RaporRequest
     * @param  array{sebelum?:?UploadedFile,sesudah?:?UploadedFile,tambahan?:UploadedFile[]}  $foto
     * @param  bool  $kirim  true = tandai layanan selesai dan rapor terkirim ke pelanggan
     */
    public function simpan(Reservation $reservasi, array $data, array $foto = [], bool $kirim = false): TreatmentRecord
    {
        $fileBaru = [];
        $fileDibuang = [];

        try {
            $record = DB::transaction(function () use ($reservasi, $data, $foto, $kirim, &$fileBaru, &$fileDibuang) {
                $r = Reservation::query()->with('service')->whereKey($reservasi->getKey())->lockForUpdate()->firstOrFail();
                $record = TreatmentRecord::firstOrNew(['reservation_id' => $r->id]);

                $record->fill([
                    'pengamatan' => $this->bersihkanPengamatan($data['pengamatan'] ?? []),
                    'catatan_fisik_awal' => $data['catatan_fisik_awal'] ?? null,
                    'tindakan_tambahan' => $data['tindakan_tambahan'] ?? null,
                    'catatan_akhir_groomer' => $data['catatan_akhir_groomer'] ?? null,
                    'saran_perawatan_rumah' => $data['saran_perawatan_rumah'] ?? null,
                ]);
                $record->checklist_selesai = $this->urutkan($r->service->kategori, $data['checklist_selesai'] ?? []);

                // Foto sebelum & sesudah: ganti, hapus, atau biarkan
                foreach (['sebelum' => 'foto_sebelum', 'sesudah' => 'foto_after'] as $kunci => $kolom) {
                    $lama = $record->{$kolom};
                    if (($foto[$kunci] ?? null) instanceof UploadedFile) {
                        $record->{$kolom} = $fileBaru[] = FotoPerawatan::simpan($foto[$kunci], $r->kode_booking . '-' . $kunci);
                    } elseif (! empty($data['hapus_' . $kolom])) {
                        $record->{$kolom} = null;
                    }
                    if ($lama && $lama !== $record->{$kolom}) {
                        $fileDibuang[] = $lama;
                    }
                }

                // Foto tambahan: buang yang dicentang, lalu tambahkan yang baru (maks. 4)
                $tambahan = array_values(array_diff((array) ($record->foto_tambahan ?? []), (array) ($data['hapus_tambahan'] ?? [])));
                $fileDibuang = array_merge($fileDibuang, array_values(array_intersect((array) ($record->foto_tambahan ?? []), (array) ($data['hapus_tambahan'] ?? []))));
                foreach ($foto['tambahan'] ?? [] as $i => $file) {
                    if (count($tambahan) >= TreatmentRecord::MAKS_FOTO_TAMBAHAN) {
                        break;
                    }
                    if ($file instanceof UploadedFile) {
                        $tambahan[] = $fileBaru[] = FotoPerawatan::simpan($file, $r->kode_booking . '-foto-' . ($i + 1));
                    }
                }
                $record->foto_tambahan = $tambahan ?: null;

                // Mengisi rapor berarti hewan sudah tiba: confirmed otomatis menjadi in_progress
                if ($r->status === Reservation::STATUS_CONFIRMED) {
                    $r->mulaiPerawatan();
                }

                if ($kirim) {
                    $record->dikirim_at = now();
                    if ($r->status === Reservation::STATUS_IN_PROGRESS) {
                        $r->selesaikan();
                    }
                }

                $record->save();

                return $record;
            }, 3);
        } catch (Throwable $e) {
            foreach ($fileBaru as $f) {
                FotoPerawatan::hapus($f); // transaksi gagal: jangan tinggalkan file yatim
            }
            throw $e;
        }

        foreach ($fileDibuang as $f) {
            FotoPerawatan::hapus($f);
        }

        return $record;
    }

    /** Simpan hanya kunci pengamatan yang dikenal (config hugo.pengamatan) dan berisi. */
    private function bersihkanPengamatan(array $input): ?array
    {
        $hasil = [];
        foreach (array_keys((array) config('hugo.pengamatan')) as $kunci) {
            $nilai = trim((string) ($input[$kunci] ?? ''));
            if ($nilai !== '') {
                $hasil[$kunci] = mb_substr($nilai, 0, 60);
            }
        }

        return $hasil ?: null;
    }

    /** Urutkan item checklist sesuai urutan master; item lama yang sudah tidak ada di master ditaruh di akhir. */
    private function urutkan(string $kategori, array $terpilih): array
    {
        $master = ChecklistTemplate::query()->untukKategori($kategori)->berurutan()->pluck('nama_tindakan')->all();
        $terpilih = array_values(array_unique($terpilih));

        usort($terpilih, function ($a, $b) use ($master) {
            $ia = array_search($a, $master, true);
            $ib = array_search($b, $master, true);

            return ($ia === false ? PHP_INT_MAX : $ia) <=> ($ib === false ? PHP_INT_MAX : $ib);
        });

        return $terpilih;
    }
}
