<?php

namespace Database\Seeders;

use App\Models\ChecklistTemplate;
use App\Models\Gallery;
use App\Models\ScheduleSetting;
use App\Models\Setting;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPengaturan();
        $this->seedAdmin();
        $this->seedPelangganContoh();
        $this->seedServices();
        $this->seedScheduleSettings();
        $this->seedChecklistTemplates();
        $this->seedGalleries();
        $this->seedTestimonials();
    }

    /** Nilai awal halaman Pengaturan. Tidak menimpa nilai yang sudah diubah admin. */
    private function seedPengaturan(): void
    {
        $awal = [
            Setting::TOKO_NAMA => 'Hugo Petshop',
            Setting::TOKO_ALAMAT => config('hugo.alamat'),
            Setting::TOKO_TELEPON => '0812 8666 1860',
            Setting::TOKO_EMAIL => 'admin@hugopetshop.com',
            Setting::TOKO_JAM_BUKA => config('hugo.jam_buka'),
            Setting::DP_PERSEN => '50',
            Setting::DP_BATAS_JAM => '1',
            Setting::DP_BATAL_OTOMATIS => '1',
            Setting::REKENING_BANK => config('hugo.rekening.bank'),
            Setting::REKENING_NOMOR => config('hugo.rekening.nomor'),
            Setting::REKENING_NAMA => config('hugo.rekening.atas_nama'),
        ];

        foreach ($awal as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
        Setting::lupakanCache();
    }

    private function seedAdmin(): void
    {
        // role TIDAK mass-assignable (supaya form registrasi publik tidak bisa memilih role), jadi pakai forceFill.
        // email_verified_at diisi agar akun langsung dianggap terverifikasi.
        $admin = User::firstOrNew(['email' => 'admin@hugopetshop.com']);
        $admin->forceFill([
            'name' => 'Admin Hugo Petshop',
            'password' => Hash::make('password123'), // ganti sebelum deploy!
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
        ])->save();
    }

    private function seedPelangganContoh(): void
    {
        $pelanggan = User::firstOrNew(['email' => 'pelanggan@hugopetshop.com']);
        $pelanggan->forceFill([
            'name' => 'Pelanggan Contoh',
            'no_wa' => '081234567890',
            'password' => Hash::make('password123'), // akun contoh untuk uji coba, hapus sebelum deploy
            'role' => User::ROLE_CUSTOMER,
            'email_verified_at' => now(),
        ])->save();

        $anabul = [
            [
                'nama_hewan' => 'Mochi',
                'jenis_hewan' => 'kucing',
                'ras' => 'Persia',
                'umur' => '2 tahun',
                'berat_kg' => 4,
                'status_vaksin' => 'sudah',
                'catatan_kebiasaan' => 'Takut suara hair dryer, lebih tenang jika diajak bicara pelan.',
            ],
            [
                // 8 kg = Medium (4-10 kg) => Pet Hotel Rp 60.000 / hari
                'nama_hewan' => 'Brownie',
                'jenis_hewan' => 'anjing',
                'ras' => 'Poodle',
                'umur' => '3 tahun',
                'berat_kg' => 8,
                'status_vaksin' => 'sudah',
                'catatan_kebiasaan' => 'Aktif dan suka bermain, agak sensitif saat kuku dipotong.',
            ],
        ];

        foreach ($anabul as $data) {
            $pelanggan->pets()->updateOrCreate(['nama_hewan' => $data['nama_hewan']], $data);
        }
    }

    /** Daftar harga resmi Hugo Petshop. Dijalankan ulang = harga diperbarui, paket lain tidak tersentuh. */
    private function seedServices(): void
    {
        $fasilitasHotel = [
            'Tempat makan & minum',
            'Air minum',
            'Update video 1x sehari',
            'Waktu bermain / dilepas kandang pagi & sore',
        ];

        $services = [
            // ---- Grooming
            [
                'kategori' => 'grooming',
                'nama_paket' => 'Paket A',
                'deskripsi' => 'Mandi, pengeringan, sisir bulu, potong kuku, dan bersihkan telinga.',
                'fasilitas' => null,
                'jenis_hewan' => 'semua',
                'harga' => 85000,
                'durasi_menit' => 60,
            ],
            [
                'kategori' => 'grooming',
                'nama_paket' => 'Paket B',
                'deskripsi' => 'Semua layanan Paket A ditambah perawatan anti kutu & jamur, pembersihan area mata, dan parfum hewan.',
                'fasilitas' => null,
                'jenis_hewan' => 'semua',
                'harga' => 140000,
                'durasi_menit' => 90,
            ],
            [
                'kategori' => 'grooming',
                'nama_paket' => 'Cukur Bulu Belum Mandi',
                'deskripsi' => 'Cukur atau rapikan bulu untuk hewan yang belum dimandikan (tanpa mandi).',
                'fasilitas' => null,
                'jenis_hewan' => 'semua',
                'harga' => 75000,
                'durasi_menit' => 45,
            ],
            // ---- Pet Hotel (harga per hari/malam)
            [
                'kategori' => 'penitipan',
                'nama_paket' => 'Pet Hotel Kucing',
                'deskripsi' => 'Penitipan kucing per hari dengan kandang bersih dan pemantauan kondisi harian.',
                'fasilitas' => [...$fasilitasHotel, 'Pasir kucing'],
                'jenis_hewan' => 'kucing',
                'harga' => 45000,
                'harga_kecil' => null,
                'harga_sedang' => null,
                'harga_besar' => null,
                'durasi_menit' => null,
            ],
            [
                'kategori' => 'penitipan',
                'nama_paket' => 'Pet Hotel Anjing',
                'deskripsi' => 'Penitipan anjing per hari. Tarif mengikuti berat badan: Small < 4 kg, Medium 4–10 kg, Large > 10 kg.',
                'fasilitas' => $fasilitasHotel,
                'jenis_hewan' => 'anjing',
                'harga' => 40000, // harga dasar = Small
                'harga_kecil' => 40000,
                'harga_sedang' => 60000,
                'harga_besar' => 80000,
                'durasi_menit' => null,
            ],
        ];

        foreach ($services as $data) {
            Service::updateOrCreate(
                ['kategori' => $data['kategori'], 'nama_paket' => $data['nama_paket']],
                $data + ['is_active' => true]
            );
        }
    }

    private function seedScheduleSettings(): void
    {
        // Slot jam operasional grooming (istirahat 12:00), maks. 2 hewan per slot.
        foreach (['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'] as $jam) {
            ScheduleSetting::updateOrCreate(
                ['tipe' => ScheduleSetting::TIPE_SLOT_GROOMING, 'jam_slot' => $jam . ':00', 'jenis_hewan' => null],
                ['kapasitas' => 2]
            );
        }

        // Total kandang penitipan per jenis hewan.
        foreach (['kucing' => 10, 'anjing' => 6] as $jenis => $kapasitas) {
            ScheduleSetting::updateOrCreate(
                ['tipe' => ScheduleSetting::TIPE_KUOTA_KANDANG, 'jam_slot' => null, 'jenis_hewan' => $jenis],
                ['kapasitas' => $kapasitas]
            );
        }
    }

    private function seedChecklistTemplates(): void
    {
        $checklist = [
            'grooming' => [
                'Mandi dengan shampo sesuai jenis bulu',
                'Pengeringan (blow dry)',
                'Sisir & rapikan bulu',
                'Potong kuku',
                'Bersihkan telinga',
                'Bersihkan area mata',
                'Pengosongan kelenjar anal',
                'Bersihkan gigi',
                'Pemeriksaan kutu & jamur',
                'Trimming higienis',
                'Semprot parfum hewan',
            ],
            'penitipan' => [
                'Pemberian makan sesuai jadwal',
                'Penyediaan air minum bersih',
                'Pembersihan kandang / litter box harian',
                'Waktu bermain & olahraga',
                'Pengecekan kondisi kesehatan harian',
                'Pemberian obat / vitamin (sesuai instruksi pemilik)',
                'Sisir & rapikan bulu',
            ],
        ];

        foreach ($checklist as $kategori => $items) {
            foreach ($items as $i => $nama) {
                ChecklistTemplate::updateOrCreate(
                    ['kategori' => $kategori, 'nama_tindakan' => $nama],
                    ['urutan' => $i + 1, 'is_active' => true]
                );
            }
        }
    }

    /**
     * Ilustrasi SVG bawaan (public/images/gallery). Admin menggantinya dengan foto asli lewat Galeri Fasilitas.
     * Baris lama yang masih memakai gambar placeholder abu-abu (placehold.co) ikut diganti ilustrasi.
     */
    private function seedGalleries(): void
    {
        $items = [
            ['Grooming', 'Kucing selesai grooming Paket B', 'images/gallery/grooming-1.svg'],
            ['Grooming', 'Anjing bersih dan wangi setelah mandi', 'images/gallery/grooming-2.svg'],
            ['Pet Hotel', 'Kandang kucing yang nyaman', 'images/gallery/pet-hotel-1.svg'],
            ['Pet Hotel', 'Area bermain anjing', 'images/gallery/pet-hotel-2.svg'],
            ['Toko', 'Tampak depan Hugo Petshop', 'images/gallery/toko-1.svg'],
            ['Toko', 'Area produk dan perlengkapan hewan', 'images/gallery/toko-2.svg'],
        ];

        foreach ($items as [$kategori, $judul, $gambar]) {
            $galeri = Gallery::firstOrNew(['judul' => $judul]);
            $galeri->kategori = $kategori;

            if (! $galeri->exists || str_contains((string) $galeri->image_path, 'placehold.co')) {
                $galeri->image_path = $gambar;
            }
            if (! $galeri->exists) {
                $galeri->is_published = true;
            }
            $galeri->save();
        }

        // Placeholder lama lain (judul berbeda) juga diganti ilustrasi sesuai kategorinya
        Gallery::query()->where('image_path', 'like', '%placehold.co%')->get()->each(function (Gallery $g, int $i) {
            $pilihan = Gallery::ILUSTRASI[$g->kategori] ?? Gallery::ILUSTRASI['Toko'];
            $g->update(['image_path' => $pilihan[$i % count($pilihan)]]);
        });
    }

    private function seedTestimonials(): void
    {
        // Data contoh (fiktif).
        $items = [
            [
                'nama_pemilik' => 'Rina',
                'nama_hewan' => 'Mochi',
                'jenis_hewan' => 'kucing',
                'pesan_pelanggan' => 'Mochi pulang dalam keadaan bersih dan tenang. Laporan perawatannya jelas, jadi saya tahu apa saja yang dilakukan.',
                'balasan_admin' => 'Terima kasih Kak Rina! Mochi anak yang manis, kami tunggu kedatangan berikutnya.',
            ],
            [
                'nama_pemilik' => 'Budi',
                'nama_hewan' => 'Brownie',
                'jenis_hewan' => 'anjing',
                'pesan_pelanggan' => 'Titip Brownie 3 malam waktu mudik, dikabari terus kondisinya. Pulang masih ceria dan nafsu makannya bagus.',
                'balasan_admin' => 'Terima kasih Kak Budi, Brownie sangat aktif dan menyenangkan selama menginap.',
            ],
            [
                'nama_pemilik' => 'Sari',
                'nama_hewan' => 'Luna',
                'jenis_hewan' => 'kucing',
                'pesan_pelanggan' => 'Booking online praktis, tinggal bayar DP lewat QRIS lalu unggah bukti transfernya. Hasil groomingnya rapi.',
                'balasan_admin' => null,
            ],
        ];

        foreach ($items as $data) {
            Testimonial::firstOrCreate(
                ['nama_pemilik' => $data['nama_pemilik'], 'nama_hewan' => $data['nama_hewan']],
                $data
            );
        }
    }
}
