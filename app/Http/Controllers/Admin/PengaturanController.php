<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\GambarUpload;
use App\Support\Logo;
use App\Support\PesanValidasi;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.pengaturan', [
            'toko' => [
                'nama' => Toko::nama(), 'alamat' => Toko::alamat(), 'telepon' => Toko::telepon(),
                'email' => Toko::email(), 'jam_buka' => Toko::jamBuka(), 'logo' => Setting::ambil(Setting::LOGO_PATH) ? Logo::url() : null,
            ],
            'dp' => [
                'persen' => Toko::dpPersen(), 'batas_jam' => Toko::batasBayarJam(), 'otomatis' => Toko::batalOtomatis(),
                'rekening' => Toko::rekening(), 'qris' => Toko::qrisUrl(),
            ],
            'notif' => [
                Setting::NOTIF_RESERVASI_BARU => ['Reservasi baru', 'Kirim email ke admin saat ada reservasi masuk', Toko::notifAktif(Setting::NOTIF_RESERVASI_BARU)],
                Setting::NOTIF_BUKTI_DIUPLOAD => ['Bukti DP diupload', 'Perlu diverifikasi', Toko::notifAktif(Setting::NOTIF_BUKTI_DIUPLOAD)],
                Setting::NOTIF_DIBATALKAN => ['Reservasi dibatalkan', 'Saat reservasi batal otomatis', Toko::notifAktif(Setting::NOTIF_DIBATALKAN, false)],
                Setting::NOTIF_RINGKASAN_HARIAN => ['Ringkasan harian', 'Rekap jadwal setiap pagi', Toko::notifAktif(Setting::NOTIF_RINGKASAN_HARIAN, false)],
            ],
            'admin' => $request->user(),
        ]);
    }

    /** Satu tombol "Simpan perubahan": profil toko, pembayaran DP (termasuk QRIS), notifikasi, akun admin. */
    public function simpan(Request $request): RedirectResponse
    {
        $admin = $request->user();
        $data = $request->validate([
            'toko_nama' => ['required', 'string', 'max:100'],
            'toko_alamat' => ['required', 'string', 'max:255'],
            'toko_telepon' => ['required', 'string', 'max:30'],
            'toko_email' => ['nullable', 'email', 'max:255'],
            'toko_jam_buka' => ['required', 'string', 'max:150'],
            'dp_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'dp_batas_jam' => ['required', 'integer', 'min:1', 'max:48'],
            'rekening_bank' => ['required', 'string', 'max:50'],
            'rekening_nomor' => ['required', 'string', 'max:40'],
            'rekening_nama' => ['required', 'string', 'max:100'],
            'qris' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'password_lama' => ['nullable', 'required_with:password_baru', 'current_password'],
            'password_baru' => ['nullable', 'confirmed', Password::min(8)],
        ], PesanValidasi::id() + [
            'password_lama.current_password' => 'Password lama salah.',
            'password_lama.required_with' => 'Masukkan password lama untuk mengganti password.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak sama.',
            'dp_persen.max' => 'Persentase DP maksimal 100%.',
        ], [
            'toko_nama' => 'Nama toko', 'toko_alamat' => 'Alamat', 'toko_telepon' => 'No. telepon', 'toko_jam_buka' => 'Jam buka',
            'dp_persen' => 'Persentase DP', 'dp_batas_jam' => 'Batas waktu bayar', 'qris' => 'Gambar QRIS', 'logo' => 'Logo toko', 'admin_email' => 'Email login',
        ]);

        $nilai = [
            Setting::TOKO_NAMA => $data['toko_nama'],
            Setting::TOKO_ALAMAT => $data['toko_alamat'],
            Setting::TOKO_TELEPON => $data['toko_telepon'],
            Setting::TOKO_EMAIL => $data['toko_email'] ?? null,
            Setting::TOKO_JAM_BUKA => $data['toko_jam_buka'],
            Setting::DP_PERSEN => (string) $data['dp_persen'],
            Setting::DP_BATAS_JAM => (string) $data['dp_batas_jam'],
            Setting::DP_BATAL_OTOMATIS => $request->boolean('dp_batal_otomatis') ? '1' : '0',
            Setting::REKENING_BANK => $data['rekening_bank'],
            Setting::REKENING_NOMOR => $data['rekening_nomor'],
            Setting::REKENING_NAMA => $data['rekening_nama'],
        ];
        foreach ([Setting::NOTIF_RESERVASI_BARU, Setting::NOTIF_BUKTI_DIUPLOAD, Setting::NOTIF_DIBATALKAN, Setting::NOTIF_RINGKASAN_HARIAN] as $k) {
            $nilai[$k] = $request->boolean($k) ? '1' : '0';
        }

        if ($request->hasFile('qris')) {
            GambarUpload::hapus(Toko::qrisPath());
            $nilai[Setting::QRIS_PATH] = $request->file('qris')->storeAs('qris', 'qris-' . now()->format('YmdHis') . '.' . $request->file('qris')->extension(), 'public');
        }

        if ($request->hasFile('logo')) {
            GambarUpload::hapus(Setting::ambil(Setting::LOGO_PATH));
            $nilai[Setting::LOGO_PATH] = $request->file('logo')->storeAs('logo', 'logo-' . now()->format('YmdHis') . '.' . $request->file('logo')->extension(), 'public');
        }

        Setting::simpanBanyak($nilai);
        Logo::lupakan();

        $admin->email = strtolower($data['admin_email']);
        if (filled($data['password_baru'] ?? null)) {
            $admin->password = Hash::make($data['password_baru']);
        }
        $admin->save();

        return back()->with('sukses', 'Pengaturan disimpan.');
    }

    public function hapusQris(): RedirectResponse
    {
        GambarUpload::hapus(Toko::qrisPath());
        Setting::simpan(Setting::QRIS_PATH, null);

        return back()->with('sukses', 'Gambar QRIS dihapus.');
    }

    public function hapusLogo(): RedirectResponse
    {
        GambarUpload::hapus(Setting::ambil(Setting::LOGO_PATH));
        Setting::simpan(Setting::LOGO_PATH, null);
        Logo::lupakan();

        return back()->with('sukses', 'Logo toko dihapus.');
    }
}
