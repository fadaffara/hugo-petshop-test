# Hugo Petshop — Tahap 6

Harga riil, landing baru (navbar, kontak, galeri ilustrasi, testimoni gaya WhatsApp),
halaman lupa/reset kata sandi, dashboard pelanggan bertema krem, dan redesain seluruh panel admin.

ZIP ini berisi **117 file** (42 baru, 75 diubah) dengan struktur folder Laravel.
Ekstrak ke akar proyek dan izinkan file lama ditimpa.

## 1. Hapus file lama (tidak dipakai lagi)

```
app/Http/Controllers/Admin/TreatmentController.php
app/Http/Controllers/Admin/QrisController.php
app/Http/Controllers/Admin/ScheduleSettingController.php
app/Http/Requests/Admin/PerawatanRequest.php
resources/views/admin/reservasi/_aksi.blade.php
resources/views/admin/reservasi/_modal-bukti.blade.php
resources/views/admin/reservasi/show.blade.php
resources/views/admin/master/galeri/edit.blade.php
resources/views/admin/master/qris/            (folder)
resources/views/admin/master/slot-kandang/    (folder)
resources/views/profile/partials/             (folder bawaan Breeze, opsional)
TAHAP5-README.md                              (opsional)
```

Controller yang ditimpa dari Breeze: `ProfileController`, `Auth/PasswordResetLinkController`,
`Auth/NewPasswordController`, `Auth/PasswordController` (tidak lagi memakai fitur verifikasi email,
sehingga galat `Route [verification.send] not defined` di Akun Saya hilang).

## 2. Langkah instalasi (Laragon)

```bash
php artisan migrate          # 6 migrasi baru: berat_kg, tarif ukuran, rapor (foto_sebelum, pengamatan), is_published, penutupan jadwal
php artisan db:seed          # harga riil, paket "Cukur Bulu Belum Mandi", pengaturan toko, galeri ilustrasi
php artisan storage:link     # bila belum pernah
npm install
npm run build
php artisan optimize:clear
```

Data lama aman: migrasi mengisi `berat_kg` dari kolom lama `umur_berat` (mis. "2 tahun, 4 kg"),
harga satuan reservasi lama, dan menandai rapor lama yang sudah selesai sebagai terkirim.
Seeder memakai `updateOrCreate`/`firstOrCreate`, jadi aman dijalankan ulang.

Akun uji (kata sandi `password123`):
- Admin: `admin@hugopetshop.com` → langsung ke `/admin/dashboard`
- Pelanggan: `pelanggan@hugopetshop.com`

Pembatalan DP kedaluwarsa tetap memakai scheduler: `php artisan schedule:work` (Laragon)
atau cron `* * * * * php artisan schedule:run`. Halaman admin dan pelanggan juga membatalkan
otomatis setiap kali dibuka, dan fitur ini bisa dimatikan di **Pengaturan → Pembayaran DP**.

## 3. Email reset kata sandi di Laragon

Paling mudah, di `.env`:

```
MAIL_MAILER=log
```

Setelah meminta tautan, email tercatat di `storage/logs/laravel.log`. Dalam mode lokal
(`APP_ENV=local`) halaman Lupa Kata Sandi juga menampilkan tombol **Buka halaman buat kata sandi baru**.

Untuk email sungguhan (mis. Gmail App Password atau Mailtrap):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=email@gmail.com
MAIL_PASSWORD=app-password-16-huruf
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=email@gmail.com
MAIL_FROM_NAME="Hugo Petshop"
```

Jika SMTP gagal, halaman menampilkan pesan yang jelas (tidak error 500).
Jalankan `php artisan config:clear` setiap kali `.env` diubah.

## 4. Perbaikan AJAX ("Jam tidak bisa dimuat", "Ketersediaan kandang tidak bisa diperiksa")

Penyebabnya: URL absolut dari `APP_URL` (host/port berbeda dari alamat yang dibuka di browser,
mis. `http://localhost` vs `http://hugo-petshop.test`) sehingga cookie sesi tidak terkirim, ditambah
ketergantungan pada `window.axios`. Sekarang semua permintaan memakai `fetch()` ke **path relatif**
dengan header `Accept: application/json`, cookie sesi, dan token CSRF. Pesan galat dibedakan:
koneksi, sesi berakhir (419/redirect login), validasi (422), server (500), dan tanggal toko tutup.

## 5. Catatan

- Alamat toko awal "Purwokerto, Jawa Tengah" dan email toko adalah isian awal; ubah di **Pengaturan → Profil toko**. Peta Google Maps memakai koordinat dari tautan yang diberikan.
- Tarif Pet Hotel anjing dihitung dari `berat_kg`: Small < 4 kg (Rp 40.000), Medium 4–10 kg (Rp 60.000), Large > 10 kg (Rp 80.000). Harga tersimpan di reservasi saat dipesan, jadi perubahan harga tidak memengaruhi pesanan lama.
- Status vaksin "Belum vaksin" menolak Pet Hotel; "Tidak tahu" tetap boleh dengan konfirmasi syarat penitipan.
- Tanggal yang ditutup admin di **Jadwal & Kuota** juga menolak check-in/check-out Pet Hotel.
- Kelola Testimoni dan Checklist Perawatan tetap tersedia (tautan di halaman Galeri dan Paket & Harga).
- Nilai enum `lainnya` pada `jenis_hewan` dan kolom `umur_berat` dibiarkan di database agar data lama tidak rusak; form hanya menawarkan Kucing/Anjing.
- `tailwind.config.js` kini juga memindai `resources/js`; wajib `npm run build` ulang.
- Pengujian: seluruh PHP lolos `php -l`, 64 view Blade terkompilasi, semua `route()` valid, 28 halaman dirender dan diuji di Chromium (107 skenario interaksi lulus, tanpa error konsol). Belum diuji pada instalasi Laravel + MySQL sungguhan, jadi jalankan langkah di atas lalu coba alur reservasi sekali dari awal.
