@extends('layouts.auth')
@section('judul', 'Lupa password')
@section('kartu_judul', 'Akun aman')
@section('kartu_teks', 'Tautan reset berlaku ' . config('auth.passwords.users.expire', 60) . ' menit dan hanya bisa dipakai sekali.')

@section('konten')
    <h1 class="font-display text-4xl font-bold leading-tight tracking-tight">Lupa password?</h1>
    <p class="mt-3 text-stone-600">Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.</p>

    @if (session('status'))
        <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status">{{ session('status') }}</div>
    @endif
    @if (session('galat'))
        <div class="mt-6 rounded-xl bg-rose-100 px-4 py-3 text-sm font-medium text-rose-800" role="alert">{{ session('galat') }}</div>
    @endif
    @if (session('reset_url'))
        <div class="mt-4 rounded-xl border border-dashed border-hugo-tua bg-hugo-soft/50 px-4 py-3 text-sm">
            <p class="font-semibold">Mode lokal ({{ $mailer }}):</p>
            <a href="{{ session('reset_url') }}" class="mt-1 block break-all font-semibold underline">Buka tautan reset password</a>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        @include('auth._input', ['nama' => 'email', 'label' => 'Email', 'ikon' => 'surat', 'tipe' => 'email', 'placeholder' => 'nama@email.com', 'attr' => 'required autofocus autocomplete="username"'])
        <button class="btn-kuning w-full py-3.5 text-base">Kirim tautan reset</button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">Ingat password? <a href="{{ route('login') }}" class="font-semibold text-ink underline underline-offset-2">Masuk</a></p>
@endsection
