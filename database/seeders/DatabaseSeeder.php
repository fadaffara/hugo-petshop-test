<?php

namespace Database\Seeders;

use App\Models\Gallery;
use App\Models\HealthReport;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Tarif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data resmi Hugo Petshop + akun uji + sedikit data demo.
 * Akun: admin@hugopetshop.com / pelanggan@hugopetshop.com, sandi password123.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->pengaturan();
        $this->paket();
        [$admin, $pelanggan] = $this->akun();
        $this->galeri();
        $this->testimoni();
        $this->demo($pelanggan, $admin);
    }

    private function pengaturan(): void
    {
        Setting::simpanBanyak([
            Setting::TOKO_NAMA => 'Hugo Petshop',
            Setting::TOKO_ALAMAT => config('hugo.alamat'),
            Setting::TOKO_TELEPON => '0812 8666 1860',
            Setting::TOKO_EMAIL => 'halo@hugopetshop.com',
            Setting::TOKO_JAM_BUKA => 'Senin–Sabtu 09.00–20.00 WIB · Minggu 09.00–17.00 WIB',
            Setting::DP_PERSEN => '50',
            Setting::DP_BATAS_JAM => '1',
            Setting::DP_BATAL_OTOMATIS => '1',
            Setting::REKENING_BANK => 'BCA',
            Setting::REKENING_NOMOR => '1234567890',
            Setting::REKENING_NAMA => 'Hugo Petshop',
            Setting::NOTIF_RESERVASI_BARU => '1',
            Setting::NOTIF_BUKTI_DIUPLOAD => '1',
            Setting::NOTIF_DIBATALKAN => '0',
            Setting::NOTIF_RINGKASAN_HARIAN => '0',
        ]);

        ScheduleSetting::query()->delete();
        ScheduleSetting::create(ScheduleSetting::bawaan()); // 18 kucing, 8 anjing, last slot 18.00 / 15.00
        ScheduleSetting::lupakan();
    }

    private function paket(): void
    {
        $grooming = [
            ['Paket A', 'Mandi sehat untuk perawatan rutin.', 85000, 60, ['Mandi & keringkan (blow dry)', 'Potong kuku', 'Bersihkan telinga', 'Sisir bulu', 'Parfum']],
            ['Paket B', 'Mandi kutu & jamur dengan sampo khusus.', 100000, 75, ['Mandi sampo anti kutu & jamur', 'Blow dry & sisir', 'Potong kuku', 'Bersihkan telinga', 'Sanitasi telapak', 'Parfum']],
            ['Paket C', 'Grooming lengkap dengan styling bulu.', 130000, 90, ['Mandi aromaterapi', 'Blow dry & sisir gimbal', 'Cukur / rapikan bulu (styling)', 'Potong kuku & sanitasi telapak', 'Bersihkan telinga & mata', 'Parfum']],
            ['Cukur Bulu Belum Mandi', 'Cukur bulu tanpa mandi.', 75000, 45, ['Cukur bulu seluruh badan', 'Rapikan area muka & telapak', 'Potong kuku']],
        ];
        foreach ($grooming as $i => [$nama, $desk, $harga, $durasi, $isi]) {
            Service::updateOrCreate(['kategori' => Service::GROOMING, 'nama_paket' => $nama], [
                'deskripsi' => $desk, 'jenis_hewan' => 'semua', 'harga' => $harga, 'durasi_menit' => $durasi,
                'isi_paket' => $isi, 'syarat' => ['Harga sama untuk semua ukuran.', 'Kutu/jamur parah dapat dikenakan biaya tambahan.'],
                'is_active' => true, 'urutan' => $i + 1,
            ]);
        }

        Service::updateOrCreate(['kategori' => Service::PET_HOTEL, 'nama_paket' => 'Pet Hotel'], [
            'deskripsi' => 'Titip anabul saat kamu bepergian. Ada waktu main pagi & sore.',
            'jenis_hewan' => 'semua',
            'harga_small' => 40000, 'harga_medium' => 60000, 'harga_large' => 80000, 'harga_kucing' => 45000,
            'isi_paket' => ['Tempat makan & minum', 'Air minum', 'Update video 1× sehari', 'Waktu bermain di luar kandang pagi & sore', 'Pasir kucing'],
            'syarat' => ['Sudah divaksin dalam 1 tahun terakhir', 'Tidak ada kutu atau caplak. Kalau ada, wajib bersedia diberi obat kutu.', 'Dalam kondisi sehat'],
            'is_active' => true, 'urutan' => 10,
        ]);
    }

    private function akun(): array
    {
        $admin = User::updateOrCreate(['email' => 'admin@hugopetshop.com'], [
            'name' => 'Julio Adinugroho', 'no_wa' => '6281286661860', 'password' => Hash::make('password123'),
        ]);
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'email_verified_at' => now()])->save();

        $pelanggan = User::updateOrCreate(['email' => 'pelanggan@hugopetshop.com'], [
            'name' => 'Rina Pelanggan', 'no_wa' => '6281234567890', 'password' => Hash::make('password123'),
        ]);
        $pelanggan->forceFill(['role' => User::ROLE_CUSTOMER, 'email_verified_at' => now()])->save();

        return [$admin, $pelanggan];
    }

    private function galeri(): void
    {
        $data = [
            ['grooming', 'Meja grooming yang bersih & sejuk'], ['grooming', 'Ruang mandi dengan air hangat'], ['grooming', 'Area blow dry & styling'],
            ['pet_hotel', 'Kandang kucing yang nyaman'], ['pet_hotel', 'Area bermain lepas kandang'], ['pet_hotel', 'Kandang anjing berukuran lega'],
            ['toko', 'Etalase pakan & perlengkapan'], ['toko', 'Tampak depan Hugo Petshop'], ['toko', 'Rak aksesori & mainan'],
        ];
        foreach ($data as $i => [$kat, $judul]) {
            Gallery::updateOrCreate(['judul' => $judul], ['kategori' => $kat, 'image_path' => null, 'is_published' => true, 'urutan' => $i + 1]);
        }
    }

    private function testimoni(): void
    {
        $data = [
            ['Kak R.', 'Mochi', 'kucing', [
                ['dari' => 'pelanggan', 'teks' => 'Kak, Mochi udah sampai rumah. Wangi banget, bulunya lembut 🥹', 'jam' => '09.42'],
                ['dari' => 'hugo', 'teks' => 'Senang dengarnya, kak! Ditunggu jadwal berikutnya ya 🐾', 'jam' => '09.45'],
                ['dari' => 'pelanggan', 'teks' => 'Siap, bulan depan booking lagi!', 'jam' => '09.48'],
            ]],
            ['Kak D.', 'Bruno', 'anjing', [
                ['dari' => 'pelanggan', 'teks' => 'Tadi booking lewat web, ternyata gampang. Langsung kelihatan jam yang masih kosong.', 'jam' => '13.15'],
                ['dari' => 'hugo', 'teks' => 'Siap kak, DP sudah kami terima. Sampai ketemu Sabtu jam 10 ya!', 'jam' => '13.18'],
                ['dari' => 'pelanggan', 'teks' => 'Oke kak, makasih 🙏', 'jam' => '13.20'],
            ]],
            ['Kak S.', 'Kiko', 'anjing', [
                ['dari' => 'pelanggan', 'teks' => 'Pakannya udah sampai, kak. Cepet banget, makasih gratis ongkirnya!', 'jam' => '17.02'],
                ['dari' => 'hugo', 'teks' => 'Sama-sama kak, semoga Kiko suka 😊', 'jam' => '17.05'],
                ['dari' => 'pelanggan', 'teks' => 'Pasti langganan di sini terus.', 'jam' => '17.09'],
            ]],
        ];
        foreach ($data as $i => [$nama, $hewan, $jenis, $chat]) {
            Testimonial::updateOrCreate(['nama_pemilik' => $nama, 'nama_hewan' => $hewan], ['jenis_hewan' => $jenis, 'percakapan' => $chat, 'is_published' => true, 'urutan' => $i + 1]);
        }
    }

    /** Data demo supaya dashboard tidak kosong saat pertama dibuka. */
    private function demo(User $pelanggan, User $admin): void
    {
        if ($pelanggan->pets()->exists()) {
            return;
        }

        $momo = $pelanggan->pets()->create(['nama_hewan' => 'Momo', 'jenis_hewan' => 'kucing', 'jenis_kelamin' => 'betina', 'ras' => 'Persia', 'umur' => '2 tahun', 'berat_kg' => 3.8, 'status_vaksin' => 'sudah_vaksin', 'catatan' => 'Takut hair dryer, lebih tenang kalau dipegang pelan.']);
        $coco = $pelanggan->pets()->create(['nama_hewan' => 'Coco', 'jenis_hewan' => 'anjing', 'jenis_kelamin' => 'jantan', 'ras' => 'Pomeranian', 'umur' => '3 tahun', 'berat_kg' => 3.2, 'status_vaksin' => 'sudah_vaksin', 'catatan' => 'Alergi sampo wangi, pakai sampo bawaan sendiri.']);
        $bruno = $pelanggan->pets()->create(['nama_hewan' => 'Bruno', 'jenis_hewan' => 'anjing', 'jenis_kelamin' => 'jantan', 'ras' => 'Golden Retriever', 'umur' => '4 tahun', 'berat_kg' => 28, 'status_vaksin' => 'tidak_tahu', 'catatan' => null]);

        $paketA = Service::where('nama_paket', 'Paket A')->first();
        $hotel = Service::where('kategori', Service::PET_HOTEL)->first();

        $dasar = fn (Pet $p) => [
            'user_id' => $pelanggan->id, 'pet_id' => $p->id, 'sumber' => 'online',
            'nama_pemilik' => $pelanggan->name, 'no_hp_pemilik' => '0812 3456 7890', 'email_pemilik' => $pelanggan->email,
            'nama_hewan' => $p->nama_hewan, 'jenis_hewan' => $p->jenis_hewan, 'jenis_kelamin' => $p->jenis_kelamin,
            'ras' => $p->ras, 'umur' => $p->umur, 'berat_kg' => $p->berat_kg, 'status_vaksin' => $p->status_vaksin,
            'catatan_pemilik' => $p->catatan,
        ];
        $groom = fn (int $total) => ['harga_satuan' => $total, 'total_biaya' => $total, 'dp_persen' => 50, 'nominal_dp' => Tarif::dp($total, 50), 'sisa_bayar' => $total - Tarif::dp($total, 50)];

        // 1) Selesai + Health Report terkirim (32 hari lalu -> memicu pengingat grooming rutin)
        $selesai = Reservation::create($dasar($coco) + $groom(85000) + [
            'service_id' => $paketA->id, 'tanggal' => today()->subDays(32)->toDateString(), 'jam' => '10:00',
            'status' => Reservation::SELESAI, 'metode_bayar' => 'qris', 'dp_dibayar_at' => now()->subDays(33),
            'bukti_uploaded_at' => now()->subDays(33), 'disetujui_at' => now()->subDays(33), 'disetujui_oleh' => $admin->name,
            'selesai_at' => now()->subDays(32), 'is_lunas' => true, 'lunas_at' => now()->subDays(32),
        ]);
        $selesai->forceFill(['created_at' => now()->subDays(34)])->save();
        HealthReport::create([
            'reservation_id' => $selesai->id, 'nama_groomer' => 'Dimas', 'berat_saat_datang' => 3.2, 'kondisi_umum' => 'Sehat',
            'checklist_hasil' => collect($paketA->isi_paket)->map(fn ($i) => ['item' => $i, 'ok' => true])->all(),
            'catatan_groomer' => 'Coco kooperatif selama grooming. Ada sedikit kotoran telinga, sudah dibersihkan. Disarankan cek rutin 2 minggu sekali.',
            'foto_paths' => [], 'status' => 'sent', 'sent_at' => now()->subDays(32),
        ]);

        // 2) Disetujui, grooming 2 hari lagi
        Reservation::create($dasar($momo) + $groom(85000) + [
            'service_id' => $paketA->id, 'tanggal' => today()->addDays(2)->toDateString(), 'jam' => '11:00',
            'status' => Reservation::DISETUJUI, 'metode_bayar' => 'transfer_bank', 'dp_dibayar_at' => now()->subHour(),
            'bukti_uploaded_at' => now()->subHour(), 'disetujui_at' => now()->subMinutes(30), 'disetujui_oleh' => $admin->name,
        ]);

        // 3) Pet Hotel menunggu pembayaran (vaksin tidak tahu -> Perlu Pertimbangan Toko)
        $hari = 2;
        $total = 80000 * $hari;
        Reservation::create($dasar($bruno) + [
            'service_id' => $hotel->id, 'ukuran' => 'large', 'tanggal' => today()->addDays(5)->toDateString(),
            'tanggal_checkout' => today()->addDays(7)->toDateString(), 'jam_checkout' => '12:00', 'jumlah_hari' => $hari,
            'harga_satuan' => 80000, 'total_biaya' => $total, 'dp_persen' => 50, 'nominal_dp' => $total / 2, 'sisa_bayar' => $total / 2,
            'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->addMinutes(50), 'perlu_pertimbangan' => true,
        ]);

        // 4) Reservasi manual (telepon) hari ini, menunggu verifikasi tidak ada -> disetujui tunai
        $p = ['nama_hewan' => 'Kiko', 'jenis_hewan' => 'kucing', 'jenis_kelamin' => 'jantan', 'ras' => 'Domestik', 'umur' => '2 tahun', 'berat_kg' => 3, 'status_vaksin' => 'sudah_vaksin'];
        Reservation::create($p + $groom(85000) + [
            'service_id' => $paketA->id, 'sumber' => 'manual', 'kanal_manual' => 'telepon', 'nama_pemilik' => 'Sari Dolorita',
            'no_hp_pemilik' => '0813 1111 2222', 'tanggal' => today()->toDateString(), 'jam' => '13:00',
            'status' => Reservation::DISETUJUI, 'metode_bayar' => 'tunai', 'dp_dibayar_at' => now(), 'disetujui_at' => now(), 'disetujui_oleh' => $admin->name,
            'ada_kutu' => true,
        ]);
    }
}
