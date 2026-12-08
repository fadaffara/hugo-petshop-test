@extends('layouts.dashboard')

@section('judul', 'Tambah Anabul')

@section('content')
    <a href="{{ $kembali === 'reservasi' ? route('dashboard.reservasi.create') : route('dashboard.pets.index') }}"
       class="inline-flex items-center gap-1 text-sm font-semibold text-zinc-600 hover:text-zinc-900 hover:underline">
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        {{ $kembali === 'reservasi' ? 'Kembali ke reservasi' : 'Anabul saya' }}
    </a>

    <h1 class="mt-3 font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Tambah anabul</h1>
    <p class="mt-1 text-sm text-zinc-500">
        @if ($kembali === 'reservasi')
            Setelah disimpan, Anda kembali ke form reservasi dengan anabul ini sudah terpilih.
        @else
            Isi sekali, lalu pakai berulang kali setiap kali membuat reservasi.
        @endif
    </p>

    <div class="mt-6 max-w-2xl">
        @include('dashboard.pets._form', [
            'pet' => null,
            'aksi' => route('dashboard.pets.store'),
            'metode' => 'POST',
            'tombol' => $kembali === 'reservasi' ? 'Simpan dan lanjut reservasi' : 'Simpan anabul',
            'kembali' => $kembali,
            'serviceId' => $serviceId,
            'batal' => $kembali === 'reservasi' ? route('dashboard.reservasi.create') : route('dashboard.pets.index'),
        ])
    </div>
@endsection
