<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Registrasi publik: SELALU membuat akun pelanggan. Akun admin tidak bisa dibuat dari sini. */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        // Hanya empat field yang divalidasi yang dipakai. "role" tidak mass-assignable di model User,
        // lalu diisi tegas di bawah ini sehingga input "role" dari klien tidak punya pengaruh apa pun.
        $user = new User($request->safe()->only(['name', 'email', 'no_wa', 'password']));
        $user->forceFill([
            'role' => User::ROLE_CUSTOMER,
            // Belum ada pengiriman email verifikasi, jadi akun langsung dianggap terverifikasi.
            'email_verified_at' => now(),
        ])->save();

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        // Langkah 2 onboarding: data anabul (bisa dilewati)
        return redirect()->route('dashboard.pets.index', ['onboarding' => 1])
            ->with('sukses', 'Akun berhasil dibuat. Yuk kenalkan anabulmu!');
    }
}
