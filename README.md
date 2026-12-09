# Hugo Petshop — Sistem Informasi Reservasi & Riwayat Perawatan Hewan

Aplikasi web manajemen reservasi layanan (**Grooming** & **Pet Hotel**) serta penerbitan **Healthy Report Card** digital berbasis **Laravel 13** untuk Hugo Petshop Purwokerto.

## Teknologi yang Digunakan
- **Backend:** Laravel 13 (PHP 8.3+), MySQL
- **Frontend:** Blade Template, Tailwind CSS v3, Alpine.js, Vite
- **Dokumen & Laporan:** `barryvdh/laravel-dompdf` (ekspor PDF kartu rapor & rekap) & Native PHP `.xlsx` Exporter

---

## Cara Menjalankan Proyek (Setelah Clone dari GitHub)

Pastikan **Laragon** (atau PHP 8.3+, Composer, Node.js, dan MySQL) sudah terpasang di laptop.

1. **Clone repository & masuk ke folder proyek:**
   ```bash
   git clone <URL_REPO_GITHUB_KAMU>
   cd hugo-petshop
   ```

2. **Install dependency PHP & JavaScript:**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Konfigurasi file environment (`.env`):**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Buka file `.env`, lalu sesuaikan pengaturan database MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=hugo_petshop
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migrasi database, seeder, & symbolic link storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
   *(Perintah `storage:link` wajib dijalankan agar foto anabul, bukti transfer DP, QRIS, dan foto Healthy Report dapat tampil di browser).*

5. **Buka aplikasi di browser:**
   - **Via Laragon (Recommended):** Nyalakan Laragon (`Start All`), lalu buka `http://hugo-petshop.test`
   - **Via Artisan Server:** Jalankan `php artisan serve`, lalu buka `http://127.0.0.1:8000`

---

## Akun Demo Bawaan (Hasil Seeder)

| Peran | Email | Password |
| :--- | :--- | :--- |
| **Admin Toko** | `admin@hugopetshop.com` | `password123` |
| **Pelanggan** | `pelanggan@hugopetshop.com` | `password123` |

*(Catatan: Untuk menguji fitur **Lupa Kata Sandi** di lingkungan lokal tanpa SMTP, tautan reset password akan tercatat otomatis di file `storage/logs/laravel.log`).*

---

## Peta Struktur Folder Utama (Untuk Belajar & Pengembangan)

- `routes/web.php & routes/api.php` — Daftar seluruh rute publik, pelanggan, admin, serta REST API.
- `app/Http/Controllers/`
  - `BerandaPublikController.php` — Logika Landing Page & modal cek ketersediaan jadwal.
  - `Pelanggan/` — Alur dashboard user, CRUD data anabul, wizard reservasi 4 langkah, dan riwayat.
  - `Admin/` — Verifikasi bukti DP, reservasi manual, pengaturan kuota/jadwal, pengisian Health Report, CMS galeri/paket, dan rekap data.
- `app/Models/` — 11 model entitas database (`User`, `Pet`, `Service`, `Reservation`, `Rapor`, `ScheduleSetting`, `ScheduleClosure`, `Notification`, `Setting`, `Gallery`, `Testimonial`).
- `resources/views/`
  - `landing.blade.php` — Halaman depan publik.
  - `pelanggan/ & admin/` — Tampilan antarmuka masing-masing dashboard.
  - `pdf/` — Template cetak PDF *Healthy Report Card* dan rekap transaksi.
- `database/seeders/` — Data awal layanan, pengaturan toko, kuota kandang, dan akun demo.
- `public/images/` — Tempat menyimpan aset gambar statis (termasuk logo resmi perusahaan `logo-hugo.png`).

---

## Ringkasan Aturan Bisnis Sistem
- **Jam Operasional:** Senin–Sabtu `09.00 – 20.00 WIB` (slot grooming terakhir `18.00`); Minggu `09.00 – 17.00 WIB` (slot grooming terakhir `15.00`).
- **Durasi Pet Hotel:** Check-in hingga check-out maksimal pukul `12.00` siang keesokan harinya dihitung `1 hari`; lewat pukul `12.00` siang otomatis bertambah `+1 hari`.
- **Kapasitas Default Pet Hotel:** `18` kandang Kucing & `8` kandang Anjing (dapat diubah Admin pada menu *Jadwal & Kuota*).
- **Pembayaran DP & Hold Timer:** DP default `50%` (dapat diatur di *Pengaturan* Admin) dengan batas waktu unggah bukti `1 jam` sebelum reservasi otomatis dibatalkan.