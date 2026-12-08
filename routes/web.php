<?php

use App\Http\Controllers\Admin\BerandaController as AdminBerandaController;
use App\Http\Controllers\Admin\ChecklistTemplateController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\RaporController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Dashboard\AvailabilityController;
use App\Http\Controllers\Dashboard\BerandaController;
use App\Http\Controllers\Dashboard\PetController;
use App\Http\Controllers\Dashboard\ReservationController as CustomerReservationController;
use App\Http\Controllers\Dashboard\RiwayatController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservasiMulaiController;
use App\Http\Middleware\EnsureRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
| Landing page tidak lagi punya form reservasi. Tombol "Reservasi" / "Pilih paket" mengarah ke
| reservasi.mulai: tamu dikirim ke /login (dengan pesan), pelanggan langsung ke form di dashboard.
*/
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('mulai-reservasi', ReservasiMulaiController::class)->name('reservasi.mulai');

/*
|--------------------------------------------------------------------------
| Dashboard pelanggan: /dashboard/*  (login + role customer)
|--------------------------------------------------------------------------
| Nama route "dashboard" dipertahankan karena dipakai Breeze sebagai tujuan bawaan setelah login.
*/
Route::middleware(['auth', EnsureRole::class . ':' . User::ROLE_CUSTOMER])->group(function () {
    Route::get('dashboard', [BerandaController::class, 'index'])->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        // Profil Anabul Saya (CRUD)
        Route::resource('pets', PetController::class)->except('show');

        // Buat reservasi + pembayaran QRIS
        Route::prefix('reservasi')->name('reservasi.')->group(function () {
            Route::get('create', [CustomerReservationController::class, 'create'])->name('create');
            Route::post('/', [CustomerReservationController::class, 'store'])->middleware('throttle:10,1')->name('store');

            // cek kuota real-time untuk form
            Route::get('slot-grooming', [AvailabilityController::class, 'slotGrooming'])->middleware('throttle:60,1')->name('slot');
            Route::get('kuota-kandang', [AvailabilityController::class, 'kandang'])->middleware('throttle:60,1')->name('kandang');

            // halaman pembayaran + unggah bukti DP (route dengan parameter ditaruh setelah route statis di atas)
            Route::get('{reservation}', [CustomerReservationController::class, 'show'])->whereNumber('reservation')->name('show');
            Route::post('{reservation}/bukti', [CustomerReservationController::class, 'bukti'])
                ->whereNumber('reservation')->middleware('throttle:10,1')->name('bukti');
        });

        // Riwayat perawatan + unduh PDF Healthy Report Card
        Route::get('riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
        Route::get('riwayat/{reservation}/report-card', [RiwayatController::class, 'pdf'])->whereNumber('reservation')->name('riwayat.pdf');
    });
});

/*
|--------------------------------------------------------------------------
| Admin: /admin/*  (login + role admin)
|--------------------------------------------------------------------------
| Pelanggan yang membuka URL admin dikembalikan ke dashboard-nya dengan pesan.
| Alamat lama (sebelum redesign) dialihkan ke alamat baru supaya bookmark tetap jalan.
*/
Route::middleware(['auth', EnsureRole::class . ':' . User::ROLE_ADMIN])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard');

    // ---- Beranda: KPI, jadwal hari ini, daftar "perlu dicek"
    Route::get('dashboard', [AdminBerandaController::class, 'index'])->name('dashboard');

    // ---- Reservasi: daftar + panel detail (?detail=ID), aksi status, reschedule, PDF
    Route::get('reservations', [AdminReservationController::class, 'index'])->name('reservasi.index');
    Route::get('reservations/{reservasi}', [AdminReservationController::class, 'show'])->name('reservasi.show');

    Route::post('reservations/{reservasi}/konfirmasi-dp', [AdminReservationController::class, 'konfirmasiDp'])->name('reservasi.konfirmasi-dp');
    Route::post('reservations/{reservasi}/mulai', [AdminReservationController::class, 'mulai'])->name('reservasi.mulai');
    Route::post('reservations/{reservasi}/batalkan', [AdminReservationController::class, 'batalkan'])->name('reservasi.batalkan');
    Route::patch('reservations/{reservasi}/lunas', [AdminReservationController::class, 'lunas'])->name('reservasi.lunas');

    Route::patch('reservations/{reservasi}/jadwal', [AdminReservationController::class, 'reschedule'])->name('reservasi.reschedule');
    Route::get('reservations/{reservasi}/slot-grooming', [AdminReservationController::class, 'slotGrooming'])->name('reservasi.slot');
    Route::get('reservations/{reservasi}/kuota-kandang', [AdminReservationController::class, 'kuotaKandang'])->name('reservasi.kandang');

    Route::get('reservations/{reservasi}/report-card', [AdminReservationController::class, 'cetak'])->name('reservasi.report-card');

    // ---- Rapor Perawatan: antrean "perlu diisi" + form rapor (?r=ID)
    Route::get('rapor', [RaporController::class, 'index'])->name('rapor.index');
    Route::post('rapor/{reservasi}', [RaporController::class, 'simpan'])->name('rapor.simpan');

    // ---- Pelanggan: daftar + panel detail (?u=ID)
    Route::get('customers', [PelangganController::class, 'index'])->name('pelanggan.index');

    // ---- Laporan rekapitulasi
    Route::get('reports', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('reports/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');

    // ---- Pengaturan: profil toko, pembayaran DP + QRIS, akun admin
    Route::get('settings', [PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('settings/toko', [PengaturanController::class, 'toko'])->name('pengaturan.toko');
    Route::post('settings/pembayaran', [PengaturanController::class, 'pembayaran'])->name('pengaturan.pembayaran');
    Route::delete('settings/qris', [PengaturanController::class, 'hapusQris'])->name('pengaturan.qris.hapus');
    Route::put('settings/akun', [PengaturanController::class, 'akun'])->name('pengaturan.akun');

    // ---- Master data
    Route::prefix('master')->name('master.')->group(function () {
        // Jadwal & Kuota: matriks mingguan, tutup tanggal, kuota default, ubah satu slot (popover)
        Route::get('schedules', [JadwalController::class, 'index'])->name('jadwal.index');
        Route::post('schedules/tutup-tanggal', [JadwalController::class, 'tutupTanggal'])->name('jadwal.tutup');
        Route::delete('schedules/tutup-tanggal/{tanggal}', [JadwalController::class, 'bukaTanggal'])
            ->where('tanggal', '\d{4}-\d{2}-\d{2}')->name('jadwal.buka');
        Route::put('schedules/kuota', [JadwalController::class, 'aturKuota'])->name('jadwal.kuota');
        Route::post('schedules/slot', [JadwalController::class, 'ubahSlot'])->name('jadwal.slot');
        Route::post('schedules/jam', [JadwalController::class, 'tambahJam'])->name('jadwal.jam.store');
        Route::delete('schedules/jam/{slot}', [JadwalController::class, 'hapusJam'])->name('jadwal.jam.destroy');

        // Paket & Harga
        Route::resource('services', ServiceController::class)->except('show')->names('layanan')->parameters(['services' => 'layanan']);
        Route::patch('services/{layanan}/aktif', [ServiceController::class, 'toggle'])->name('layanan.toggle');

        // Galeri Fasilitas
        Route::resource('galleries', GalleryController::class)->only(['index', 'store', 'update', 'destroy'])->names('galeri')->parameters(['galleries' => 'galeri']);
        Route::patch('galleries/{galeri}/tampil', [GalleryController::class, 'toggle'])->name('galeri.toggle');

        // Master checklist tindakan (dibuka dari halaman Paket & Harga)
        Route::get('checklist', [ChecklistTemplateController::class, 'index'])->name('checklist.index');
        Route::post('checklist', [ChecklistTemplateController::class, 'store'])->name('checklist.store');
        Route::put('checklist/{item}', [ChecklistTemplateController::class, 'update'])->name('checklist.update');
        Route::patch('checklist/{item}/aktif', [ChecklistTemplateController::class, 'toggle'])->name('checklist.toggle');
        Route::post('checklist/{item}/naik', [ChecklistTemplateController::class, 'naik'])->name('checklist.naik');
        Route::post('checklist/{item}/turun', [ChecklistTemplateController::class, 'turun'])->name('checklist.turun');
        Route::delete('checklist/{item}', [ChecklistTemplateController::class, 'destroy'])->name('checklist.destroy');

        // Testimoni (dibuka dari halaman Galeri Fasilitas)
        Route::resource('testimoni', TestimonialController::class)->except('show')->parameters(['testimoni' => 'testimoni']);

        // Alamat lama
        Route::redirect('layanan', '/admin/master/services');
        Route::redirect('galeri', '/admin/master/galleries');
        Route::redirect('slot-kandang', '/admin/master/schedules');
        Route::redirect('qris', '/admin/settings');
    });

    // Alamat lama lainnya
    Route::redirect('reservasi', '/admin/reservations');
    Route::redirect('laporan', '/admin/reports');
});

/*
|--------------------------------------------------------------------------
| Profil akun (Breeze), untuk admin maupun pelanggan
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
