@extends('layouts.auth')
@section('judul', 'Atur password baru')
@section('kartu_judul', 'Akun aman')
@section('kartu_teks', 'Gunakan password minimal 8 karakter yang belum pernah kamu pakai.')

@section('konten')
    <h1 class="font-display text-4xl font-bold leading-tight tracking-tight">Buat password baru</h1>
    <p class="mt-3 text-stone-600">Setelah disimpan, masuk dengan password baru ini.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        @include('auth._input', ['nama' => 'email', 'label' => 'Email', 'ikon' => 'surat', 'tipe' => 'email', 'nilai' => $request->email, 'attr' => 'required autocomplete="username"'])
        @include('auth._input', ['nama' => 'password', 'label' => 'Password baru', 'ikon' => 'gembok', 'tipe' => 'password', 'placeholder' => 'Minimal 8 karakter', 'attr' => 'required autofocus autocomplete="new-password"'])
        @include('auth._input', ['nama' => 'password_confirmation', 'label' => 'Ulangi password baru', 'ikon' => 'gembok', 'tipe' => 'password', 'placeholder' => 'Ketik ulang password', 'attr' => 'required autocomplete="new-password"'])
        <button class="btn-kuning w-full py-3.5 text-base">Simpan password baru</button>
    </form>
@endsection
