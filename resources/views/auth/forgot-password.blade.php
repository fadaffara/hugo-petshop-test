@extends('layouts.auth')

@section('judul', 'Lupa kata sandi')

@section('content')
    <h1 class="font-display text-3xl font-extrabold tracking-tight text-lagoon">Lupa kata sandi?</h1>
    <p class="mt-2 text-sm leading-relaxed text-ink/70">
        Masukkan email akun Anda. Kami kirim tautan untuk membuat kata sandi baru.
    </p>

    {{-- Hanya APP_ENV=local + MAIL_MAILER=log/array: tautan bisa langsung diuji tanpa membuka email --}}
    @if (session('reset_url'))
        <div class="mt-6 rounded-2xl border-2 border-dashed border-lagoon/40 bg-white p-4 text-sm">
            <p class="font-bold text-lagoon">Mode pengembangan</p>
            <p class="mt-1 leading-relaxed text-ink/75">Email tidak benar-benar dikirim. Uji alur reset lewat tautan ini:</p>
            <a href="{{ session('reset_url') }}" class="mt-3 inline-flex items-center justify-center rounded-full bg-lagoon px-4 py-2 text-xs font-bold text-white hover:bg-lagoon-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon focus-visible:ring-offset-2">
                Buka halaman buat kata sandi baru
            </a>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <x-auth.input name="email" label="Email" type="email" required autofocus autocomplete="username" inputmode="email" />

        <x-auth.tombol varian="primer" class="w-full !py-3">Kirim tautan reset</x-auth.tombol>
    </form>

    <p class="mt-6 text-center text-sm text-ink/70">
        Ingat kata sandi Anda? <a href="{{ route('login') }}" class="font-bold text-lagoon underline underline-offset-4 hover:text-lagoon-700">Kembali masuk</a>
    </p>

    @if ($lokal && $mailer === 'log')
        <div class="mt-8 rounded-2xl bg-white p-4 text-xs leading-relaxed text-ink/70 ring-1 ring-lagoon/15">
            <p class="font-bold text-ink">Catatan pengembang (hanya tampil di APP_ENV=local)</p>
            <p class="mt-1">
                <code class="rounded bg-bubble px-1">MAIL_MAILER=log</code>: email reset dicatat di
                <code class="rounded bg-bubble px-1">storage/logs/laravel.log</code> (cari teks "reset-password").
                Untuk mengirim email sungguhan, isi <code class="rounded bg-bubble px-1">MAIL_MAILER=smtp</code> beserta host, port, username, dan password SMTP di file <code class="rounded bg-bubble px-1">.env</code>.
            </p>
        </div>
    @endif
@endsection
