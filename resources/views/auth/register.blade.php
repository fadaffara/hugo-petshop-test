@extends('layouts.auth')

@section('judul', 'Daftar')

@section('content')
    <h1 class="font-display text-3xl font-extrabold tracking-tight text-lagoon">Buat akun pelanggan</h1>
    <p class="mt-2 text-sm leading-relaxed text-ink/70">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-lagoon underline underline-offset-4 hover:text-lagoon-700">Masuk</a>
    </p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <x-auth.input name="name" label="Nama lengkap" required autofocus autocomplete="name" maxlength="100" />
        <x-auth.input name="email" label="Email" type="email" required autocomplete="username" inputmode="email" maxlength="255" />
        <x-auth.input name="no_wa" label="Nomor WhatsApp" type="tel" required autocomplete="tel" inputmode="tel" maxlength="20"
                       placeholder="0812 3456 7890" hint="Dipakai admin untuk menghubungi Anda terkait reservasi." />

        <div x-data="{ lihat: false }">
            <label for="f-password" class="block text-sm font-semibold text-ink">Kata sandi</label>
            <div class="relative mt-2">
                <input id="f-password" name="password" :type="lihat ? 'text' : 'password'" required minlength="8" autocomplete="new-password" aria-describedby="petunjuk-sandi"
                       class="block w-full rounded-xl border border-lagoon/30 bg-white py-3 pl-4 pr-20 text-sm text-ink focus:border-lagoon focus:ring-2 focus:ring-lagoon/30">
                <button type="button" @click="lihat = !lihat" :aria-pressed="lihat" aria-controls="f-password"
                        class="absolute inset-y-0 right-0 px-4 text-xs font-bold text-lagoon hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon rounded-r-xl">
                    <span x-text="lihat ? 'Sembunyikan' : 'Lihat'">Lihat</span>
                </button>
            </div>
            <p id="petunjuk-sandi" class="mt-1.5 text-xs text-ink/60">Minimal 8 karakter. Tekan "Lihat" untuk memastikan tidak ada salah ketik.</p>
            @error('password')<p class="mt-1.5 text-sm font-medium text-pawpad-dark" role="alert">{{ $message }}</p>@enderror
        </div>

        <x-auth.tombol varian="primer" class="w-full !py-3">Daftar dan lanjut</x-auth.tombol>
    </form>

    <p class="mt-8 text-center text-xs leading-relaxed text-ink/60">
        Akun ini khusus pelanggan untuk membuat reservasi dan melihat riwayat perawatan.
    </p>
@endsection
