@extends('layouts.auth')

@section('judul', 'Masuk')

@section('content')
    <h1 class="font-display text-3xl font-extrabold tracking-tight text-lagoon">Masuk ke akun Anda</h1>
    <p class="mt-2 text-sm leading-relaxed text-ink/70">
        Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-lagoon underline underline-offset-4 hover:text-lagoon-700">Daftar sebagai pelanggan</a>
    </p>

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <x-auth.input name="email" label="Email" type="email" required autofocus autocomplete="username" inputmode="email" />

        <div x-data="{ lihat: false }">
            <label for="f-password" class="block text-sm font-semibold text-ink">Kata sandi</label>
            <div class="relative mt-2">
                <input id="f-password" name="password" :type="lihat ? 'text' : 'password'" required autocomplete="current-password"
                       class="block w-full rounded-xl border border-lagoon/30 bg-white py-3 pl-4 pr-20 text-sm text-ink focus:border-lagoon focus:ring-2 focus:ring-lagoon/30">
                <button type="button" @click="lihat = !lihat" :aria-pressed="lihat" aria-controls="f-password"
                        class="absolute inset-y-0 right-0 px-4 text-xs font-bold text-lagoon hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon rounded-r-xl">
                    <span x-text="lihat ? 'Sembunyikan' : 'Lihat'">Lihat</span>
                </button>
            </div>
            @error('password')<p class="mt-1.5 text-sm font-medium text-pawpad-dark" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center justify-between gap-4">
            <label class="inline-flex items-center gap-2 text-sm font-medium text-ink/80">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded border-lagoon/40 text-lagoon focus:ring-lagoon/40">
                Ingat saya
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-lagoon hover:underline">Lupa kata sandi?</a>
            @endif
        </div>

        <x-auth.tombol varian="primer" class="w-full !py-3">Masuk</x-auth.tombol>
    </form>

    <p class="mt-8 text-center text-xs text-ink/60">
        Admin dan pelanggan masuk lewat halaman yang sama. Anda akan diarahkan sesuai jenis akun.
    </p>
@endsection
