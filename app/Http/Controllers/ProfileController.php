<?php

namespace App\Http\Controllers;

use App\Support\Format;
use App\Support\PesanValidasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Akun Saya (/profile) untuk pelanggan dan admin.
 *
 * Menggantikan ProfileController + view profile/* bawaan Breeze. Versi Breeze memuat form
 * "kirim ulang verifikasi email" yang memanggil route verifikasi email (verification.send); route itu tidak ada
 * di proyek ini (email tidak diverifikasi), sehingga halaman Akun Saya error RouteNotFoundException.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (is_string($request->input('no_wa')) && filled($request->input('no_wa'))) {
            $request->merge(['no_wa' => Format::nomorWa($request->input('no_wa'))]);
        }

        $data = $request->validateWithBag('updateProfile', [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_wa' => [$user->isCustomer() ? 'required' : 'nullable', 'string', 'regex:/^628\d{8,12}$/'],
        ], PesanValidasi::id() + [
            'email.email' => 'Format email tidak valid.',
            'email.lowercase' => 'Email harus huruf kecil.',
            'no_wa.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
        ], ['name' => 'Nama', 'email' => 'Email', 'no_wa' => 'Nomor WhatsApp']);

        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = now(); // proyek ini tidak memakai verifikasi email
        }
        $user->save();

        return back()->with('sukses', 'Data akun diperbarui.');
    }

    /** Hapus akun: hanya pelanggan, dan wajib konfirmasi kata sandi. Riwayat reservasi tetap tersimpan. */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return back()->with('galat', 'Akun admin tidak bisa dihapus dari halaman ini.');
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Masukkan kata sandi untuk menghapus akun.',
            'password.current_password' => 'Kata sandi salah.',
        ]);

        if ($user->reservations()->berjalan()->exists()) {
            return back()->with('galat', 'Akun belum bisa dihapus karena masih ada reservasi yang berjalan.');
        }

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('sukses', 'Akun Anda sudah dihapus.');
    }
}
