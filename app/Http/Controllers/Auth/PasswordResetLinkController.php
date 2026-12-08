<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Throwable;

/**
 * Lupa kata sandi: kirim tautan reset ke email.
 *
 * Lingkungan lokal (Laragon) biasanya memakai MAIL_MAILER=log: email tidak benar-benar terkirim,
 * isinya ditulis ke storage/logs/laravel.log. Supaya mudah diuji, di APP_ENV=local tautan reset
 * juga ditampilkan langsung di halaman (tidak pernah di produksi).
 */
class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password', [
            'mailer' => config('mail.default'),
            'lokal' => app()->isLocal(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['email' => ['required', 'email']],
            ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.'],
        );

        $broker = Password::broker();
        /** @var User|null $user */
        $user = $broker->getUser(['email' => $request->input('email')]);

        if (! $user) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email ini belum terdaftar. Periksa kembali atau daftar akun baru.']);
        }

        if ($broker->getRepository()->recentlyCreatedToken($user)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan reset baru saja dikirim. Tunggu sekitar satu menit sebelum meminta lagi.']);
        }

        $token = $broker->createToken($user);
        $urlReset = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $mailer = config('mail.default');

        try {
            $user->sendPasswordResetNotification($token);
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email reset kata sandi', ['email' => $user->email, 'error' => $e->getMessage()]);

            $balik = back()->withInput($request->only('email'))
                ->with('galat', 'Email reset gagal dikirim. Periksa pengaturan MAIL_* di file .env (host, port, username, password), lalu coba lagi.');

            // Di lokal tetap tampilkan tautannya supaya alur reset bisa diuji
            return app()->isLocal() ? $balik->with('reset_url', $urlReset) : $balik;
        }

        $pesan = $mailer === 'log'
            ? 'Tautan reset kata sandi berhasil dibuat. Karena MAIL_MAILER=log, email tidak dikirim ke kotak masuk: isinya tercatat di storage/logs/laravel.log.'
            : "Tautan reset kata sandi sudah dikirim ke {$user->email}. Periksa kotak masuk atau folder spam. Tautan berlaku " . config('auth.passwords.users.expire', 60) . ' menit.';

        $balik = back()->with('status', $pesan);

        // Hanya APP_ENV=local + mailer yang tidak benar-benar mengirim: tampilkan tautannya langsung
        if (app()->isLocal() && in_array($mailer, ['log', 'array'], true)) {
            $balik->with('reset_url', $urlReset);
        }

        return $balik;
    }
}
