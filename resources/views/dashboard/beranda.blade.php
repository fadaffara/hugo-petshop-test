@extends('layouts.dashboard')

@use('App\Support\Format')
@use('App\Support\ReservasiView')

@section('judul', 'Beranda')

@section('content')
    @php
        $namaDepan = \Illuminate\Support\Str::of($user->name)->before(' ')->toString();
        $primer = 'inline-flex items-center justify-center rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-semibold text-zinc-900 hover:bg-amber-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2';
        $sekunder = 'inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-5 py-2 text-sm font-semibold text-zinc-800 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2';
    @endphp

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Halo, {{ $namaDepan }}</h1>
            <p class="mt-1 text-sm text-zinc-500">Pantau pesanan aktif dan jadwal perawatan berikutnya untuk anabul Anda.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($jumlahAnabul > 0)
                <a href="{{ route('dashboard.reservasi.create') }}" class="{{ $primer }}">Buat reservasi</a>
            @else
                <a href="{{ route('dashboard.pets.create') }}" class="{{ $primer }}">Tambah anabul pertama</a>
            @endif
        </div>
    </div>

    {{-- ================= Status pesanan aktif ================= --}}
    <section class="mt-8" aria-labelledby="h-aktif">
        <h2 id="h-aktif" class="font-display text-xl font-extrabold text-zinc-900">Pesanan aktif</h2>

        @if ($aktif->isEmpty())
            <div class="mt-3 rounded-2xl border border-dashed border-stone-200 bg-white p-8 text-center">
                <p class="font-display text-lg font-bold text-zinc-900">Belum ada pesanan aktif</p>
                <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-zinc-500">
                    @if ($jumlahAnabul > 0)
                        Pilih layanan dan jadwal, lalu bayar DP lewat QRIS. Pesanan yang sedang berjalan tampil di sini.
                    @else
                        Tambahkan profil anabul Anda lebih dulu. Setelah itu reservasi bisa dibuat dalam beberapa langkah.
                    @endif
                </p>
                <a href="{{ $jumlahAnabul > 0 ? route('dashboard.reservasi.create') : route('dashboard.pets.create') }}" class="{{ $sekunder }} mt-4">
                    {{ $jumlahAnabul > 0 ? 'Buat reservasi' : 'Tambah anabul' }}
                </a>
            </div>
        @else
            <ul class="mt-3 grid gap-4 md:grid-cols-2">
                @foreach ($aktif as $r)
                    @php $tahap = $r->tahapPelanggan(); @endphp
                    <li class="flex flex-col rounded-2xl border bg-white p-5 {{ $tahap === 'menunggu_dp' ? 'border-amber-300' : 'border-stone-200' }}">
                        <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                            <div>
                                <p class="whitespace-nowrap font-display text-lg font-bold text-zinc-900">{{ $r->kode_booking }}</p>
                                <p class="text-sm text-zinc-500">{{ $r->service->nama_paket }} ({{ $r->service->isGrooming() ? 'Grooming' : 'Pet Hotel' }})</p>
                            </div>
                            <x-dash.status :r="$r" class="shrink-0" />
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                            <div>
                                <dt class="text-xs text-zinc-500">Anabul</dt>
                                <dd class="font-semibold">{{ $r->nama_hewan }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500">DP {{ $r->persenDp() }}%</dt>
                                <dd class="font-semibold">{{ Format::rupiah($r->nominal_dp) }}</dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-xs text-zinc-500">Jadwal</dt>
                                <dd class="font-semibold">{{ ReservasiView::jadwal($r, true) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex-1">
                            @if ($tahap === 'menunggu_dp' && $r->sisaDetikDp() <= 0)
                                <p class="rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">Batas waktu bayar DP sudah lewat. Segera bayar dan unggah bukti transfer.</p>
                            @elseif ($tahap === 'menunggu_dp')
                                {{-- Hitung mundur + tombol unggah bukti --}}
                                <div x-data="hitungMundur({{ $r->sisaDetikDp() }}, { muatUlang: true })"
                                     class="rounded-xl bg-amber-50 px-4 py-3" role="timer" aria-live="off">
                                    <p class="text-xs font-semibold text-zinc-700">Sisa waktu bayar DP</p>
                                    <p class="font-display text-3xl font-extrabold tabular-nums" :class="mendesak ? 'text-rose-700' : 'text-zinc-900'" x-text="teks">--:--</p>
                                    <p class="mt-0.5 text-xs text-zinc-700">Bukti belum diunggah. Lewat batas waktu, pesanan dibatalkan otomatis.</p>
                                </div>
                            @elseif ($tahap === 'menunggu_verifikasi')
                                <p class="rounded-xl bg-sky-50 px-4 py-3 text-sm font-medium text-zinc-700">
                                    Bukti transfer diterima {{ $r->bukti_dp_uploaded_at?->locale('id')->diffForHumans() }}. Admin sedang memeriksanya, jadi pesanan Anda aman.
                                </p>
                            @elseif ($tahap === 'terkonfirmasi')
                                <p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                                    DP sudah dikonfirmasi. Datang sesuai jadwal, dan sisa tagihan dibayar setelah perawatan selesai.
                                </p>
                            @elseif ($tahap === 'dirawat')
                                <p class="rounded-xl bg-stone-100 px-4 py-3 text-sm font-medium text-zinc-700">
                                    {{ $r->nama_hewan }} sedang ditangani. Healthy Report Card tersedia di menu Riwayat setelah selesai.
                                </p>
                            @endif
                        </div>

                        <div class="mt-4">
                            @if ($tahap === 'menunggu_dp')
                                <a href="{{ route('dashboard.reservasi.show', $r) }}" class="{{ $primer }} w-full sm:w-auto">Bayar dan unggah bukti</a>
                            @else
                                <a href="{{ route('dashboard.reservasi.show', $r) }}" class="{{ $sekunder }} w-full sm:w-auto">Lihat detail</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- ================= Smart Care Reminder ================= --}}
    <section class="mt-10" aria-labelledby="h-pengingat">
        <h2 id="h-pengingat" class="font-display text-xl font-extrabold text-zinc-900">Pengingat perawatan</h2>
        <p class="mt-1 text-sm text-zinc-500">Rekomendasi jadwal grooming berikutnya, 30 hari setelah grooming terakhir yang selesai.</p>

        @if ($pengingat->isEmpty())
            <div class="mt-3 rounded-2xl border border-dashed border-stone-200 bg-white p-6 text-sm leading-relaxed text-zinc-500">
                Pengingat muncul setelah grooming pertama anabul Anda selesai, lengkap dengan saran perawatan di rumah dari groomer.
            </div>
        @else
            <ul class="mt-3 grid gap-4 md:grid-cols-2">
                @foreach ($pengingat as $p)
                    @php
                        $sisa = $p['sisa_hari'];
                        $label = $sisa < 0
                            ? 'Terlambat ' . abs($sisa) . ' hari'
                            : ($sisa === 0 ? 'Jadwalnya hari ini' : "Dalam {$sisa} hari");
                        $kelasLabel = match ($p['status']) {
                            'terlambat' => 'bg-rose-50 text-rose-700',
                            'segera' => 'bg-amber-50 text-zinc-700',
                            default => 'bg-stone-100 text-zinc-700',
                        };
                    @endphp
                    <li class="flex flex-col rounded-2xl border border-stone-200 bg-white p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-display text-lg font-bold text-zinc-900">{{ $p['nama_hewan'] }}</p>
                                <p class="text-sm text-zinc-500">Grooming terakhir {{ $p['terakhir']->locale('id')->translatedFormat('j F Y') }} ({{ $p['paket'] }})</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold {{ $kelasLabel }}">{{ $label }}</span>
                        </div>

                        <p class="mt-4 text-sm text-zinc-500">Rekomendasi grooming berikutnya</p>
                        <p class="font-display text-xl font-extrabold text-zinc-900">{{ $p['jatuh_tempo']->locale('id')->translatedFormat('l, j F Y') }}</p>

                        @if (filled($p['saran']))
                            <div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm">
                                <p class="font-semibold text-zinc-700">Saran perawatan dari groomer</p>
                                <p class="mt-0.5 whitespace-pre-line leading-relaxed text-zinc-700">{{ $p['saran'] }}</p>
                            </div>
                        @endif

                        <div class="mt-4 flex-1"></div>
                        <a href="{{ $p['url_pesan'] }}" class="{{ $primer }} w-full sm:w-auto">Pesan Lagi (1-Klik)</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
