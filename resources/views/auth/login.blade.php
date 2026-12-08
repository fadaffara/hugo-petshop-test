@extends('layouts.auth')
@section('judul', 'Masuk')
@section('kartu_judul', 'Reservasi tanpa antre')
@section('kartu_teks', 'Cek jam kosong, bayar DP, dan pantau Health Report anabul dari satu dashboard.')

@section('konten')
    <h1 class="font-display text-4xl font-bold leading-tight tracking-tight sm:text-5xl">Anabulmu sudah ditunggu.</h1>
    <p class="mt-3 text-stone-600">Masuk untuk reservasi, cek status pembayaran, dan baca rapor perawatan.</p>

    @if (session('status'))
        <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-6 flex items-center gap-2 rounded-xl bg-rose-100 px-4 py-3 text-sm font-semibold text-rose-800" role="alert">
            <x-ikon nama="peringatan" class="h-5 w-5"/> Gagal masuk. Periksa email dan password.
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        @include('auth._input', ['nama' => 'email', 'label' => 'Email', 'ikon' => 'surat', 'tipe' => 'email', 'placeholder' => 'nama@email.com', 'attr' => 'required autofocus autocomplete="username"'])
        @include('auth._input', ['nama' => 'password', 'label' => 'Password', 'ikon' => 'gembok', 'tipe' => 'password', 'placeholder' => 'Password kamu', 'attr' => 'required autocomplete="current-password"'])

        <div class="flex items-center justify-between gap-4">
            <label class="inline-flex items-center gap-2 text-sm text-stone-600">
                <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-5 w-5 rounded border-stone-300 text-ink focus:ring-ink">
                Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-semibold underline underline-offset-2">Lupa password?</a>
        </div>

        <button class="btn-kuning w-full py-3.5 text-base">Masuk</button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-ink underline underline-offset-2">Daftar</a></p>
@endsection
