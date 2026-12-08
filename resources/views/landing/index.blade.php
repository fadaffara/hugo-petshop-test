@extends('layouts.public')

@use('App\Support\ReservasiLink')
@use('App\Support\Toko')

@section('title', Toko::nama() . ': Grooming dan Pet Hotel dengan Laporan Perawatan')

@section('content')
    @include('landing.partials.navbar')

    <main>
        @include('landing.partials.hero')
        @include('landing.partials.layanan')
        @include('landing.partials.alur')
        @include('landing.partials.galeri')
        @include('landing.partials.testimoni')
        @include('landing.partials.faq')
        @include('landing.partials.kontak')
    </main>

    @include('landing.partials.footer')

    {{-- Tombol reservasi tetap di bagian bawah layar ponsel --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-lagoon/10 bg-white/95 p-3 backdrop-blur sm:hidden">
        <a href="{{ ReservasiLink::mulai() }}"
           class="block w-full rounded-full bg-pawpad px-6 py-3.5 text-center text-base font-bold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pawpad focus-visible:ring-offset-2">
            Reservasi
        </a>
    </div>
@endsection
