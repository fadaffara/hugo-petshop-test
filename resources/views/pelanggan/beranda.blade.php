@extends('layouts.panel')
@use('App\Support\Format')
@section('judul', 'Beranda')

@section('konten')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Halo, {{ str($user->name)->before(' ') }}</h1>
            <p class="mt-1 text-sm text-stone-500">Ringkasan reservasi dan anabul kamu.</p>
        </div>
        <a href="{{ route('dashboard.reservasi.create') }}" class="btn-kuning px-6 py-3 text-base">Buat reservasi <x-ikon nama="tambah"/></a>
    </div>

    {{-- Banner menunggu pembayaran DP --}}
    @if ($menungguBayar->isNotEmpty())
        @php $mb = $menungguBayar->first(); @endphp
        <div class="mt-6 flex flex-wrap items-center gap-4 rounded-2xl bg-hugo-soft px-5 py-4 text-amber-900">
            <x-ikon nama="jam" class="h-6 w-6 text-hugo-tua"/>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold">{{ $menungguBayar->count() }} reservasi menunggu pembayaran DP</p>
                <p class="mt-0.5 text-xs">
                    {{ $mb->nomor() }} · {{ $mb->isPetHotel() ? 'Pet Hotel' : 'Grooming' }} · {{ $mb->nama_hewan }} — bayar sebelum
                    {{ $mb->batas_bayar_at?->locale('id')->translatedFormat('j M Y, H.i') }}
                    (<span x-data="hitungMundur({{ $mb->sisaDetikBayar() }})" x-text="teks"></span> lagi), lewat batas slot dilepas.
                    @if ($mb->buktiDitolak()) <b>Bukti sebelumnya ditolak.</b> @endif
                </p>
            </div>
            <a href="{{ route('dashboard.riwayat.show', $mb) }}" class="btn-hitam">Bayar DP</a>
        </div>
    @endif

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_400px]">
        {{-- Reservasi terdekat --}}
        <section class="relative overflow-hidden rounded-2xl bg-ink p-7 text-white">
            @if ($terdekat)
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-white/60">Reservasi terdekat</p>
                    <x-status :status="$terdekat->status"/>
                </div>
                <h2 class="mt-4 text-2xl font-semibold">{{ $terdekat->labelLayanan() }}</h2>
                <p class="mt-1 text-sm text-white/60">{{ $terdekat->labelHewan() }}</p>
                <dl class="mt-6 grid grid-cols-2 gap-5 sm:grid-cols-4">
                    <div><dt class="text-xs text-white/60">{{ $terdekat->isPetHotel() ? 'Check-in' : 'Tanggal' }}</dt><dd class="mt-1 text-sm font-semibold">{{ $terdekat->tanggal->locale('id')->translatedFormat('l, j M Y') }}</dd></div>
                    <div><dt class="text-xs text-white/60">{{ $terdekat->isPetHotel() ? 'Check-out' : 'Jam' }}</dt><dd class="mt-1 text-sm font-semibold">{{ $terdekat->isPetHotel() ? $terdekat->tanggal_checkout->locale('id')->translatedFormat('j M') . ', ' . $terdekat->jamCheckoutTeks() : $terdekat->jamTeks() }}</dd></div>
                    <div><dt class="text-xs text-white/60">Kode</dt><dd class="mt-1 text-sm font-semibold">{{ $terdekat->nomor() }}</dd></div>
                    <div><dt class="text-xs text-white/60">Sisa bayar di toko</dt><dd class="mt-1 text-sm font-semibold">{{ $terdekat->is_lunas ? 'Lunas' : Format::rupiah($terdekat->sisa_bayar) }}</dd></div>
                </dl>
                <div class="mt-7 flex flex-wrap items-center gap-4">
                    <a href="{{ route('dashboard.riwayat.show', $terdekat) }}" class="btn-kuning">Lihat detail</a>
                    <p class="text-xs text-white/70">{{ $terdekat->isPetHotel() ? 'Check-in mulai 09.00, bawa makanan favoritnya ya.' : 'Datang 10 menit sebelum jadwal ya.' }}</p>
                </div>
            @else
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-white/60">Reservasi terdekat</p>
                <h2 class="mt-4 text-2xl font-semibold">Belum ada jadwal</h2>
                <p class="mt-2 max-w-md text-sm text-white/70">Pilih Grooming atau Pet Hotel, cek jam yang masih kosong, lalu kunci jadwalnya dengan DP.</p>
                <a href="{{ route('dashboard.reservasi.create') }}" class="btn-kuning mt-7">Buat reservasi</a>
            @endif
        </section>

        {{-- Pintasan --}}
        <div class="space-y-3">
            @php
                $pintas = [
                    ['gunting', 'Grooming', 'Pilih paket, tanggal & jam', route('dashboard.reservasi.create', ['layanan' => 'grooming'])],
                    ['rumah', 'Pet Hotel', 'Pilih tanggal check-in & check-out', route('dashboard.reservasi.create', ['layanan' => 'pet_hotel'])],
                    ['klipboard', 'Health Report terbaru', $reportTerbaru ? $reportTerbaru->reservation->nama_hewan . ' · ' . ($reportTerbaru->reservation->isPetHotel() ? 'Pet Hotel' : 'Grooming') . ' · ' . $reportTerbaru->sent_at->locale('id')->translatedFormat('j M Y') : 'Belum ada report', $reportTerbaru ? route('dashboard.riwayat.show', $reportTerbaru->reservation_id) : route('dashboard.riwayat.index', ['tab' => 'selesai'])],
                ];
            @endphp
            @foreach ($pintas as [$ikon, $judul, $ket, $url])
                <a href="{{ $url }}" class="kartu flex items-center gap-4 p-4 transition hover:border-ink">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-hugo-soft"><x-ikon :nama="$ikon"/></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">{{ $judul }}</span>
                        <span class="block truncate text-xs text-stone-500">{{ $ket }}</span>
                    </span>
                    <x-ikon nama="chevron-kanan" class="h-5 w-5 text-stone-400"/>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Pengingat grooming rutin (+30 hari setelah layanan selesai) --}}
    @foreach ($pengingat as $p)
        @php $r = $p['reservasi']; $lewat = $p['jatuh_tempo']->isPast(); @endphp
        <div class="kartu mt-5 flex flex-wrap items-center gap-4 border-hugo/60 bg-hugo-soft/40 p-5">
            <x-avatar-anabul :jenis="$r->jenis_hewan" :foto="$r->pet?->fotoUrl()" class="h-12 w-12"/>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold">Waktunya grooming rutin {{ $r->nama_hewan }} 🛁</p>
                <p class="mt-0.5 text-xs text-stone-600">
                    Grooming terakhir {{ $r->tanggal->locale('id')->translatedFormat('j M Y') }}. Disarankan setiap {{ config('hugo.pengingat_grooming_hari') }} hari —
                    {{ $lewat ? 'sudah lewat ' . $p['jatuh_tempo']->diffInDays(today()) . ' hari.' : 'jatuh tempo ' . $p['jatuh_tempo']->locale('id')->translatedFormat('j M') . '.' }}
                </p>
            </div>
            <a href="{{ route('dashboard.reservasi.create', ['layanan' => 'grooming', 'pet' => $r->pet_id]) }}" class="btn-hitam">Pesan Lagi</a>
        </div>
    @endforeach

    {{-- Anabul kamu --}}
    <section class="kartu mt-5 p-5">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Anabul kamu</h2>
            <a href="{{ route('dashboard.pets.index') }}" class="btn-garis">Kelola <x-ikon nama="chevron-kanan" class="h-4 w-4"/></a>
        </div>
        <div class="mt-5 flex flex-wrap gap-3">
            @forelse ($pets as $pet)
                <a href="{{ route('dashboard.pets.index') }}#anabul-{{ $pet->id }}" class="flex items-center gap-3 rounded-full border border-garis py-2 pl-2 pr-5 hover:border-ink">
                    <x-avatar-anabul :jenis="$pet->jenis_hewan" :foto="$pet->fotoUrl()" class="h-9 w-9"/>
                    <span>
                        <span class="block text-sm font-semibold">{{ $pet->nama_hewan }}</span>
                        <span class="block text-xs text-stone-400">{{ $pet->labelJenis() }}{{ $pet->ras ? ' · ' . $pet->ras : '' }}</span>
                    </span>
                </a>
            @empty
                <p class="text-sm text-stone-500">Belum ada anabul. <a href="{{ route('dashboard.pets.index', ['tambah' => 1]) }}" class="font-semibold text-ink underline">Tambah anabul</a> supaya reservasi lebih cepat.</p>
            @endforelse
        </div>
    </section>
@endsection
