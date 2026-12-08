# Tahap 5: Revisi Arsitektur (Auth, Dashboard Pelanggan, Pembayaran QRIS)

Isi ZIP ini hanya file yang BARU atau BERUBAH dibanding Tahap 4, dengan struktur folder Laravel.
Salin ke root proyek dan timpa file yang sama.

## 1. Langkah instalasi

```bash
# 1) hapus file lama yang digantikan (lihat bagian 2)
# 2) salin isi ZIP ke root proyek (timpa)
php artisan migrate            # 4 migrasi baru: users (role, no_wa), pets, reservations (user_id, pet_id, bukti DP), settings
php artisan db:seed            # admin + pelanggan contoh + 2 anabul (aman dijalankan ulang)
php artisan storage:link       # WAJIB: bukti DP, QRIS, dan foto tampil lewat /storage
npm install && npm run build   # ada entry baru resources/js/dashboard.js (sudah ada di vite.config.js)
php artisan optimize:clear
```

Scheduler tetap perlu jalan agar DP kedaluwarsa dibatalkan otomatis: `php artisan schedule:work`
(lokal) atau cron `* * * * * php artisan schedule:run` (server). Pembatalan juga dipicu setiap halaman antrean,
dashboard, dan cek kuota dibuka, jadi tetap aman bila scheduler mati sebentar.

## 2. File LAMA yang harus DIHAPUS (sudah digantikan)

- `resources/views/landing/partials/drawer-reservasi.blade.php`
- `resources/js/reservasi.js`
- `app/Http/Controllers/ReservationController.php`  (versi publik lama; versi baru di `Controllers/Dashboard/`)
- `app/Http/Controllers/AvailabilityController.php` (versi publik lama; versi baru di `Controllers/Dashboard/`)
- `app/Http/Requests/StoreReservationRequest.php`   (versi baru di `Requests/Dashboard/`)

## 3. Akun contoh (dari seeder)

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | admin@hugopetshop.com | password123 (ganti sebelum deploy) |
| Pelanggan | pelanggan@hugopetshop.com | password123 |

Migrasi `role` menandai SEMUA pengguna yang sudah ada sebagai admin (sebelum Tahap 5 semua pengguna adalah admin),
jadi akun admin lama tidak terkunci. Pendaftaran publik selalu membuat `role = customer`; `role` tidak bisa diisi dari form.

## 4. Ringkasan perubahan

- Auth: `/register` (name, email, no_wa, password) dan `/login` publik; admin tidak bisa mendaftar dari publik.
  Setelah login: admin ke `/admin/reservations`, pelanggan ke `/dashboard`. Middleware `EnsureRole` memisahkan `/admin/*` dan `/dashboard/*`.
- Landing: drawer reservasi dihapus. Navbar kanan atas "Masuk / Daftar" atau "Dashboard Saya". Tombol Reservasi/Pilih Paket:
  tamu ke `/login` dengan pesan, pelanggan ke `/dashboard/reservasi/create?service_id=...`. WhatsApp hanya untuk konsultasi. Bagian FAQ ditambahkan.
- Dashboard pelanggan (4 menu): Beranda (pesanan aktif + hitung mundur 1 jam + Smart Care Reminder 30 hari + Pesan Lagi 1-Klik),
  Anabul Saya (CRUD), Buat Reservasi (4 langkah, cek kuota real-time) dan halaman pembayaran QRIS (unggah bukti DP), Riwayat (filter anabul, hasil perawatan, PDF Healthy Report Card).
- Pembayaran: DP = 50% total biaya (dibulatkan ke atas), batas bayar 1 jam. Reservasi pending yang BELUM ada bukti dibatalkan otomatis
  setelah lewat batas. Reservasi yang sudah ada bukti tidak hangus dan menunggu verifikasi admin.
- Admin: tombol "Lihat Bukti DP" (modal pratinjau) sebelum Konfirmasi DP, banner jumlah reservasi yang perlu diverifikasi,
  menu baru "Pengaturan QRIS" (Master data) untuk mengunggah gambar QRIS.

## 5. Catatan penting

- Bergantung pada Breeze (Blade) yang sudah terpasang: `PasswordResetLinkController`, `NewPasswordController`, `PasswordController`,
  `ProfileController` dan view `profile/*`, `auth/forgot-password`, `auth/reset-password` dipakai dari instalasi Breeze Anda.
  Fitur lupa kata sandi butuh konfigurasi email (`MAIL_*`).
- Bukti DP disimpan di disk `public` sesuai spesifikasi, sehingga siapa pun yang tahu URL file bisa membukanya. Nama file memuat kode booking
  dan nama acak. Untuk produksi, pertimbangkan disk privat + route unduh terproteksi.
- Reservasi yang sudah mengunggah bukti tidak pernah dibatalkan otomatis; admin perlu membatalkan manual jika bukti tidak valid.
- Reschedule oleh admin mempertahankan DP yang sudah dibayar (nominal DP dihitung ulang hanya untuk Pending DP tanpa bukti).
- Alamat lama `/admin/reservasi` dialihkan ke `/admin/reservations`. Nama route `admin.reservasi.*` tidak berubah.
- Email pelanggan tidak diverifikasi saat mendaftar (langsung aktif). Aktifkan `MustVerifyEmail` bila diperlukan.
- Teks kebijakan di FAQ (mis. sisa tagihan dibayar di toko setelah perawatan) perlu Anda cocokkan dengan aturan toko sebenarnya.
