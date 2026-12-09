<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Pelanggan;
use App\Http\Controllers\BerandaPublikController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
*/
Route::get('/', [BerandaPublikController::class, 'index'])->name('landing');
Route::get('ketersediaan', [BerandaPublikController::class, 'ketersediaan'])->middleware('throttle:60,1')->name('landing.ketersediaan');
// Tombol "Reservasi": tamu -> /login, pelanggan -> form reservasi, admin -> panel admin
Route::get('mulai-reservasi', [BerandaPublikController::class, 'mulaiReservasi'])->name('reservasi.mulai');

/*
|--------------------------------------------------------------------------
| Bersama (admin & pelanggan): Akun Saya, notifikasi lonceng
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('notifikasi/baca', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca');
    Route::get('notifikasi/{id}', [NotifikasiController::class, 'buka'])->name('notifikasi.buka');
});

/*
|--------------------------------------------------------------------------
| Dashboard pelanggan
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureRole::class . ':' . User::ROLE_CUSTOMER])->group(function () {
    Route::get('dashboard', [Pelanggan\BerandaController::class, 'index'])->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('pets', [Pelanggan\PetController::class, 'index'])->name('pets.index');
        Route::post('pets', [Pelanggan\PetController::class, 'store'])->name('pets.store');
        Route::put('pets/{pet}', [Pelanggan\PetController::class, 'update'])->name('pets.update');
        Route::delete('pets/{pet}', [Pelanggan\PetController::class, 'destroy'])->name('pets.destroy');

        Route::get('reservasi/create', [Pelanggan\ReservasiController::class, 'create'])->name('reservasi.create');
        Route::post('reservasi', [Pelanggan\ReservasiController::class, 'store'])->middleware('throttle:10,1')->name('reservasi.store');
        Route::get('reservasi/slot-grooming', [Pelanggan\ReservasiController::class, 'slotGrooming'])->middleware('throttle:120,1')->name('reservasi.slot');
        Route::get('reservasi/kandang', [Pelanggan\ReservasiController::class, 'kandang'])->middleware('throttle:120,1')->name('reservasi.kandang');

        Route::get('riwayat', [Pelanggan\RiwayatController::class, 'index'])->name('riwayat.index');
        Route::get('riwayat/{reservation}', [Pelanggan\RiwayatController::class, 'show'])->whereNumber('reservation')->name('riwayat.show');
        Route::post('riwayat/{reservation}/bukti', [Pelanggan\RiwayatController::class, 'bukti'])->whereNumber('reservation')->middleware('throttle:10,1')->name('riwayat.bukti');
        Route::get('riwayat/{reservation}/report-card.pdf', [Pelanggan\RiwayatController::class, 'pdf'])->whereNumber('reservation')->name('riwayat.pdf');
    });
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureRole::class . ':' . User::ROLE_ADMIN])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::get('dashboard', [Admin\BerandaController::class, 'index'])->name('dashboard');

    // Reservasi
    Route::get('reservations', [Admin\ReservasiController::class, 'index'])->name('reservasi.index');
    Route::post('reservations', [Admin\ReservasiController::class, 'store'])->name('reservasi.store');
    Route::get('reservations/slot-grooming', [Admin\ReservasiController::class, 'slotGrooming'])->name('reservasi.slot');
    Route::get('reservations/kandang', [Admin\ReservasiController::class, 'kandang'])->name('reservasi.kandang');
    Route::get('reservations/rekap/hitung', [Admin\RekapController::class, 'hitung'])->name('rekap.hitung');
    Route::get('reservations/rekap/pdf', [Admin\RekapController::class, 'pdf'])->name('rekap.pdf');
    Route::get('reservations/rekap/xlsx', [Admin\RekapController::class, 'xlsx'])->name('rekap.xlsx');
    Route::post('reservations/{reservation}/setujui', [Admin\ReservasiController::class, 'setujui'])->name('reservasi.setujui');
    Route::post('reservations/{reservation}/tolak', [Admin\ReservasiController::class, 'tolak'])->name('reservasi.tolak');
    Route::post('reservations/{reservation}/batalkan', [Admin\ReservasiController::class, 'batalkan'])->name('reservasi.batalkan');
    Route::post('reservations/{reservation}/tandai-bayar', [Admin\ReservasiController::class, 'tandaiBayar'])->name('reservasi.tandai-bayar');
    Route::post('reservations/{reservation}/lunas', [Admin\ReservasiController::class, 'lunas'])->name('reservasi.lunas');
    Route::post('reservations/{reservation}/refund-selesai', [Admin\ReservasiController::class, 'refundSelesai'])->name('reservasi.refund');

    // Jadwal & Kuota
    Route::get('master/schedules', [Admin\JadwalController::class, 'index'])->name('jadwal.index');
    Route::put('master/schedules/kuota', [Admin\JadwalController::class, 'kuota'])->name('jadwal.kuota');
    Route::put('master/schedules/kapasitas', [Admin\JadwalController::class, 'kapasitas'])->name('jadwal.kapasitas');
    Route::post('master/schedules/tutup', [Admin\JadwalController::class, 'tutup'])->name('jadwal.tutup');
    Route::delete('master/schedules/tutup/{closure}', [Admin\JadwalController::class, 'buka'])->name('jadwal.buka');
    Route::post('master/schedules/sel', [Admin\JadwalController::class, 'sel'])->name('jadwal.sel');

    // Health Report
    Route::get('rapor', [Admin\RaporController::class, 'index'])->name('rapor.index');
    Route::post('rapor/{reservation}', [Admin\RaporController::class, 'simpan'])->name('rapor.simpan');
    Route::get('rapor/{reservation}/pdf', [Admin\RaporController::class, 'pdf'])->name('rapor.pdf');

    // Pelanggan
    Route::get('customers', [Admin\PelangganController::class, 'index'])->name('pelanggan.index');

    // Galeri
    Route::get('master/galleries', [Admin\GaleriController::class, 'index'])->name('galeri.index');
    Route::post('master/galleries', [Admin\GaleriController::class, 'store'])->name('galeri.store');
    Route::put('master/galleries/{gallery}', [Admin\GaleriController::class, 'update'])->name('galeri.update');
    Route::patch('master/galleries/{gallery}/tampil', [Admin\GaleriController::class, 'toggle'])->name('galeri.toggle');
    Route::delete('master/galleries/{gallery}', [Admin\GaleriController::class, 'destroy'])->name('galeri.destroy');

    // Paket & Harga
    Route::get('master/services', [Admin\PaketController::class, 'index'])->name('paket.index');
    Route::post('master/services', [Admin\PaketController::class, 'store'])->name('paket.store');
    Route::put('master/services/{service}', [Admin\PaketController::class, 'update'])->name('paket.update');
    Route::patch('master/services/{service}/aktif', [Admin\PaketController::class, 'toggle'])->name('paket.toggle');
    Route::delete('master/services/{service}', [Admin\PaketController::class, 'destroy'])->name('paket.destroy');

    // Pengaturan
    Route::get('settings', [Admin\PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('settings', [Admin\PengaturanController::class, 'simpan'])->name('pengaturan.simpan');
    Route::delete('settings/qris', [Admin\PengaturanController::class, 'hapusQris'])->name('pengaturan.qris.hapus');
    Route::delete('settings/logo', [Admin\PengaturanController::class, 'hapusLogo'])->name('pengaturan.logo.hapus');
});

require __DIR__ . '/auth.php';
