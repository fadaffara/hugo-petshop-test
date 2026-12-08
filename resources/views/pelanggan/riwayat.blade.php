@extends('layouts.panel')
@use('App\Support\Format')
@section('judul', 'Riwayat')

@section('konten')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Riwayat reservasi</h1>
            <p class="mt-1 text-sm text-stone-500">Status pembayaran, jadwal, dan Healthy Report Card anabulmu.</p>
        </div>
        <a href="{{ route('dashboard.reservasi.create') }}" class="btn-kuning px-6 py-3 text-base">Buat reservasi <x-ikon nama="tambah"/></a>
    </div>

    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Filter riwayat">
        @foreach (\App\Http\Controllers\Pelanggan\RiwayatController::TAB as $k => $l)
            <a href="{{ route('dashboard.riwayat.index', $k === 'semua' ? [] : ['tab' => $k]) }}" @class(['pil', 'pil-aktif' => $tab === $k])>
                {{ $l }} <span class="ml-1 text-xs opacity-60">{{ $kelompok[$k]->count() }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-5 space-y-3">
        @forelse ($daftar as $r)
            <a href="{{ route('dashboard.riwayat.show', $r) }}" class="kartu flex flex-wrap items-center gap-4 p-5 transition hover:border-ink">
                <span class="grid h-12 w-12 place-items-center rounded-xl bg-hugo-soft"><x-ikon :nama="$r->isPetHotel() ? 'rumah' : 'gunting'"/></span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $r->labelLayanan() }}</span>
                        <span class="text-xs text-stone-400">{{ $r->nomor() }}</span>
                    </span>
                    <span class="mt-0.5 block text-sm text-stone-500">{{ $r->nama_hewan }} · {{ $r->jadwalSingkat() }}</span>
                    @if ($r->buktiDitolak())
                        <span class="mt-1 block text-xs font-semibold text-rose-700">Bukti ditolak · upload ulang</span>
                    @elseif ($r->status === 'menunggu_pembayaran')
                        <span class="mt-1 block text-xs font-semibold text-amber-800">Bayar sebelum {{ $r->batas_bayar_at?->format('H.i') }} · <span x-data="hitungMundur({{ $r->sisaDetikBayar() }})" x-text="teks"></span></span>
                    @endif
                </span>
                <span class="text-right">
                    <x-status :status="$r->status"/>
                    <span class="mt-1 block text-sm font-semibold">{{ Format::rupiah($r->total_biaya) }}</span>
                    @if ($r->healthReport?->isSent())
                        <span class="mt-1 block text-xs font-semibold text-emerald-700">Health Report tersedia</span>
                    @endif
                </span>
                <x-ikon nama="chevron-kanan" class="h-5 w-5 text-stone-400"/>
            </a>
        @empty
            <div class="kartu p-10 text-center">
                <p class="font-semibold">Belum ada reservasi di sini.</p>
                <p class="mt-1 text-sm text-stone-500">Reservasi yang kamu buat akan muncul di halaman ini.</p>
                <a href="{{ route('dashboard.reservasi.create') }}" class="btn-kuning mt-5">Buat reservasi</a>
            </div>
        @endforelse
    </div>
@endsection
