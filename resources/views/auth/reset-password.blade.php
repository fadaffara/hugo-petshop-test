@extends('layouts.auth')

@section('judul', 'Buat kata sandi baru')

@section('content')
    <h1 class="font-display text-3xl font-extrabold tracking-tight text-lagoon">Buat kata sandi baru</h1>
    <p class="mt-2 text-sm leading-relaxed text-ink/70">Gunakan minimal 8 karakter. Setelah tersimpan, Anda bisa langsung masuk.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5" novalidate x-data="{ lihat: false }">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-auth.input name="email" label="Email" type="email" :value="$request->email" required autocomplete="username" inputmode="email" />

        <div>
            <label for="f-password" class="block text-sm font-semibold text-ink">Kata sandi baru</label>
            <div class="relative mt-2">
                <input id="f-password" name="password" :type="lihat ? 'text' : 'password'" required autocomplete="new-password" autofocus
                       class="block w-full rounded-xl border border-lagoon/30 bg-white py-3 pl-4 pr-28 text-sm text-ink focus:border-lagoon focus:ring-2 focus:ring-lagoon/30">
                <button type="button" @click="lihat = !lihat" :aria-pressed="lihat" aria-controls="f-password"
                        class="absolute inset-y-0 right-0 rounded-r-xl px-4 text-xs font-bold text-lagoon hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon">
                    <span x-text="lihat ? 'Sembunyikan' : 'Lihat'">Lihat</span>
                </button>
            </div>
            @error('password')<p class="mt-1.5 text-sm font-medium text-pawpad-dark" role="alert">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="f-password_confirmation" class="block text-sm font-semibold text-ink">Ulangi kata sandi baru</label>
            <input id="f-password_confirmation" name="password_confirmation" :type="lihat ? 'text' : 'password'" required autocomplete="new-password"
                   class="mt-2 block w-full rounded-xl border border-lagoon/30 bg-white px-4 py-3 text-sm text-ink focus:border-lagoon focus:ring-2 focus:ring-lagoon/30">
        </div>

        <x-auth.tombol varian="primer" class="w-full !py-3">Simpan kata sandi baru</x-auth.tombol>
    </form>

    <p class="mt-6 text-center text-sm text-ink/70">
        Tautan kedaluwarsa? <a href="{{ route('password.request') }}" class="font-bold text-lagoon underline underline-offset-4 hover:text-lagoon-700">Minta tautan baru</a>
    </p>
@endsection
