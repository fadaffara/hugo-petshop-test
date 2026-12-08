@extends('layouts.auth')
@section('judul', 'Daftar')

@section('konten')
    <ol class="flex items-center gap-3 text-sm">
        <li class="flex items-center gap-2 font-semibold"><span class="grid h-6 w-6 place-items-center rounded-full bg-ink text-xs text-white">1</span>Akun</li>
        <li class="h-px w-12 bg-garis"></li>
        <li class="flex items-center gap-2 text-stone-400"><span class="grid h-6 w-6 place-items-center rounded-full border border-stone-300 text-xs">2</span>Data anabul</li>
    </ol>

    <h1 class="mt-6 font-display text-4xl font-bold leading-tight tracking-tight sm:text-5xl">Buat akun, lalu kenalkan anabulmu.</h1>
    <p class="mt-3 text-stone-600">Satu akun untuk semua anjing dan kucingmu. Data anabul diisi setelah akun jadi.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            @include('auth._input', ['nama' => 'name', 'label' => 'Nama lengkap', 'ikon' => 'pengguna', 'placeholder' => 'Nama kamu', 'attr' => 'required autofocus autocomplete="name"'])
            @include('auth._input', ['nama' => 'no_wa', 'label' => 'No. HP', 'ikon' => 'telepon', 'tipe' => 'tel', 'placeholder' => '08xx-xxxx-xxxx', 'attr' => 'required inputmode="tel" autocomplete="tel"'])
        </div>
        @include('auth._input', ['nama' => 'email', 'label' => 'Email', 'ikon' => 'surat', 'tipe' => 'email', 'placeholder' => 'nama@email.com', 'attr' => 'required autocomplete="username"'])
        <div>
            @include('auth._input', ['nama' => 'password', 'label' => 'Password', 'ikon' => 'gembok', 'tipe' => 'password', 'placeholder' => 'Minimal 8 karakter', 'attr' => 'required minlength="8" autocomplete="new-password"'])
            <p class="mt-2 text-xs text-stone-400">No. HP hanya untuk kontak. Kamu masuk pakai email dan password.</p>
        </div>

        <div>
            <label class="inline-flex items-start gap-2.5 text-sm text-stone-600">
                <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) class="mt-0.5 h-5 w-5 rounded border-stone-300 text-ink focus:ring-ink">
                Saya setuju dengan Syarat &amp; Ketentuan {{ config('hugo.nama') }}.
            </label>
            @error('setuju')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <button class="btn-kuning w-full py-3.5 text-base">Buat akun</button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-ink underline underline-offset-2">Masuk</a></p>
@endsection
