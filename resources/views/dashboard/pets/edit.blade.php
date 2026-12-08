@extends('layouts.dashboard')

@section('judul', 'Ubah ' . $pet->nama_hewan)

@section('content')
    <a href="{{ route('dashboard.pets.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-zinc-600 hover:text-zinc-900 hover:underline">
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        Anabul saya
    </a>

    <h1 class="mt-3 font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Ubah profil {{ $pet->nama_hewan }}</h1>
    <p class="mt-1 text-sm text-zinc-500">Perubahan berlaku untuk reservasi berikutnya. Reservasi yang sudah dibuat tidak ikut berubah.</p>

    <div class="mt-6 max-w-2xl">
        @include('dashboard.pets._form', [
            'pet' => $pet,
            'aksi' => route('dashboard.pets.update', $pet),
            'metode' => 'PUT',
            'tombol' => 'Simpan perubahan',
            'kembali' => null,
            'serviceId' => null,
            'batal' => route('dashboard.pets.index'),
        ])
    </div>
@endsection
