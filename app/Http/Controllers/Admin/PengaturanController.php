<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\GambarUpload;
use App\Support\PesanValidasi;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pengaturan (/admin/settings): Profil toko, Pembayaran DP (besaran, batas waktu, rekening, QRIS,
 * pembatalan otomatis), dan Akun admin (email login + kata sandi).
 */
class PengaturanController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.pengaturan.index', [
            'toko' => [
                'nama' => Toko::nama(),
                'alamat' => Toko::alamat(),
                'telepon' => Toko::telepon(),
                'email' => Toko::email(),
                'jam_buka' => Toko::jamBuka(),
            ],
            'dp' => [
                'persen' => Toko::dpPersen(),
                'batas_jam' => Toko::dpBatasJam(),
                'batal_otomatis' => Toko::dpBatalOtomatis(),
                'rekening' => Toko::rekening(),
                'qris' => Toko::qrisUrl(),
            ],
            'admin' => $request->user(),
        ]);
    }

    public function toko(Request $request): RedirectResponse
    {
        $d = $request->validateWithBag('toko', [
            'nama' => ['required', 'string', 'max:80'],
            'alamat' => ['required', 'string', 'max:255'],
            'telepon' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'jam_buka' => ['required', 'string', 'max:120'],
        ], PesanValidasi::id() + ['email.email' => 'Format email tidak valid.'], [
            'nama' => 'Nama toko', 'alamat' => 'Alamat', 'telepon' => 'No. telepon', 'email' => 'Email toko', 'jam_buka' => 'Jam buka',
        ]);

        Setting::simpanBanyak([
            Setting::TOKO_NAMA => $d['nama'],
            Setting::TOKO_ALAMAT => $d['alamat'],
            Setting::TOKO_TELEPON => $d['telepon'],
            Setting::TOKO_EMAIL => $d['email'] ?? null,
            Setting::TOKO_JAM_BUKA => $d['jam_buka'],
        ]);

        return back()->with('sukses', 'Profil toko disimpan. Halaman depan dan PDF memakai data terbaru.');
    }

    public function pembayaran(Request $request): RedirectResponse
    {
        $d = $request->validateWithBag('dp', [
            'dp_persen' => ['required', 'integer', 'min:10', 'max:100'],
            'dp_batas_jam' => ['required', 'integer', 'min:1', 'max:24'],
            'dp_batal_otomatis' => ['nullable', 'boolean'],
            'rekening_bank' => ['nullable', 'string', 'max:40'],
            'rekening_nomor' => ['nullable', 'string', 'max:40'],
            'rekening_nama' => ['nullable', 'string', 'max:80'],
            'qris' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], PesanValidasi::id() + ['file' => ':attribute harus berupa file gambar.'], [
            'dp_persen' => 'Besaran DP', 'dp_batas_jam' => 'Batas waktu bayar', 'qris' => 'Gambar QRIS',
            'rekening_bank' => 'Bank', 'rekening_nomor' => 'Nomor rekening', 'rekening_nama' => 'Atas nama',
        ]);

        Setting::simpanBanyak([
            Setting::DP_PERSEN => (string) $d['dp_persen'],
            Setting::DP_BATAS_JAM => (string) $d['dp_batas_jam'],
            Setting::DP_BATAL_OTOMATIS => $request->boolean('dp_batal_otomatis') ? '1' : '0',
            Setting::REKENING_BANK => $d['rekening_bank'] ?? null,
            Setting::REKENING_NOMOR => $d['rekening_nomor'] ?? null,
            Setting::REKENING_NAMA => $d['rekening_nama'] ?? null,
        ]);

        if ($request->hasFile('qris')) {
            $lama = Setting::ambil(Setting::QRIS_PATH);
            // 1200 px cukup tajam untuk dipindai aplikasi e-wallet / m-banking
            Setting::simpan(Setting::QRIS_PATH, GambarUpload::simpan($request->file('qris'), 'qris', 'qris-hugo-petshop', 1200));
            GambarUpload::hapus($lama);
        }

        return back()->with('sukses', 'Pengaturan pembayaran DP disimpan. Berlaku untuk reservasi yang dibuat setelah ini.');
    }

    public function hapusQris(): RedirectResponse
    {
        GambarUpload::hapus(Setting::ambil(Setting::QRIS_PATH));
        Setting::simpan(Setting::QRIS_PATH, null);

        return back()->with('sukses', 'QR Code QRIS dihapus. Halaman pembayaran menampilkan rekening tujuan sampai QRIS baru diunggah.');
    }

    /** Ubah email login dan/atau kata sandi admin (wajib kata sandi saat ini). */
    public function akun(Request $request): RedirectResponse
    {
        $admin = $request->user();

        $d = $request->validateWithBag('akun', [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'email.required' => 'Email login wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'current_password.required' => 'Masukkan kata sandi saat ini untuk menyimpan perubahan.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
            'password.min' => 'Kata sandi baru minimal :min karakter.',
        ]);

        $admin->email = $d['email'];
        if (filled($d['password'] ?? null)) {
            $admin->password = Hash::make($d['password']);
        }
        $admin->save();

        return back()->with('sukses', filled($d['password'] ?? null) ? 'Email dan kata sandi admin diperbarui.' : 'Email login admin diperbarui.');
    }
}
