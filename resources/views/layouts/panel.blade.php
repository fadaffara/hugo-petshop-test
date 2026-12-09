@use('App\Support\Toko')
@use('App\Models\Reservation')
@php
    $user = auth()->user();
    $admin = $user->isAdmin();
    if ($admin) {
        $perluCek = Reservation::where('status', Reservation::MENUNGGU_VERIFIKASI)->count();
        $grup = [
            null => [
                ['Beranda', 'admin.dashboard', 'admin.dashboard', 'beranda', null],
                ['Reservasi', 'admin.reservasi.index', 'admin.reservasi.*', 'kalender-grid', $perluCek ?: null],
                ['Jadwal & Kuota', 'admin.jadwal.index', 'admin.jadwal.*', 'kalender', null],
                ['Health Report', 'admin.rapor.index', 'admin.rapor.*', 'klipboard', null],
                ['Pelanggan', 'admin.pelanggan.index', 'admin.pelanggan.*', 'pengguna', null],
            ],
            'Konten' => [
                ['Galeri Fasilitas', 'admin.galeri.index', 'admin.galeri.*', 'gambar', null],
                ['Paket & Harga', 'admin.paket.index', 'admin.paket.*', 'label', null],
            ],
            'Lainnya' => [
                ['Pengaturan', 'admin.pengaturan.index', 'admin.pengaturan.*', 'gerigi', null],
            ],
        ];
    } else {
        $grup = [
            null => [
                ['Beranda', 'dashboard', 'dashboard', 'beranda', null],
                ['Anabul Saya', 'dashboard.pets.index', 'dashboard.pets.*', 'cakar', null],
                ['Buat Reservasi', 'dashboard.reservasi.create', 'dashboard.reservasi.*', 'kalender-tambah', null],
                ['Riwayat', 'dashboard.riwayat.index', 'dashboard.riwayat.*', 'jam', null],
            ],
        ];
    }
    $nav = 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition';
    $aktifKelas = 'bg-ink text-white';
    $pasifKelas = 'text-stone-600 hover:bg-cream-100 hover:text-ink';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('judul', 'Dashboard') · {{ Toko::nama() }}</title>
    <link rel="icon" href="{{ \App\Support\Logo::faviconUrl() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ menu: false }" class="min-h-screen">
    {{-- Sidebar --}}
    <div x-show="menu" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="menu = false"></div>
    <aside :class="menu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 flex w-60 -translate-x-full flex-col border-r border-garis bg-white transition-transform lg:translate-x-0"
           aria-label="Menu {{ $admin ? 'admin' : 'pelanggan' }}">
        <a href="{{ $user->halamanAwal() }}" class="flex items-center gap-2.5 px-5 pb-4 pt-6">
            <x-brand-logo class="h-9 w-9"/>
            <span class="leading-tight">
                <span class="block text-[17px] font-semibold">{{ Toko::nama() }}</span>
                <span class="block text-xs text-stone-400">{{ $admin ? 'Admin' : 'Akun pelanggan' }}</span>
            </span>
        </a>

        <nav class="flex-1 overflow-y-auto px-4 py-2">
            @foreach ($grup as $judul => $menu)
                @if ($judul)
                    <p class="label-kecil mb-2 mt-6 px-3">{{ $judul }}</p>
                @endif
                <ul class="space-y-1">
                    @foreach ($menu as [$nama, $rute, $pola, $ikon, $badge])
                        @php $aktif = request()->routeIs($pola); @endphp
                        <li>
                            <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif class="{{ $nav }} {{ $aktif ? $aktifKelas : $pasifKelas }}">
                                <x-ikon :nama="$ikon"/>
                                <span class="flex-1">{{ $nama }}</span>
                                @if ($badge)
                                    <span class="grid h-5 min-w-[22px] place-items-center rounded-full px-1.5 text-[11px] font-bold {{ $aktif ? 'bg-white text-ink' : 'bg-hugo-soft text-ink' }}">{{ $badge }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="space-y-1 px-4 pb-4">
            @unless ($admin)
                <a href="{{ route('profile.edit') }}" class="{{ $nav }} {{ request()->routeIs('profile.*') ? $aktifKelas : $pasifKelas }}">
                    <x-ikon nama="pengguna"/> Akun Saya
                </a>
            @endunless
            <a href="{{ route('landing') }}" class="{{ $nav }} {{ $pasifKelas }}">
                <x-ikon nama="rumah"/> Halaman Depan
            </a>
            <div class="mt-3 flex items-center gap-3 rounded-2xl border border-garis p-3">
                <x-avatar-anabul jenis="kucing" class="h-10 w-10"/>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold" title="{{ $user->email }}">{{ $user->name }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-xs text-stone-500 hover:text-rose-700 hover:underline">Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div class="lg:pl-60">
        <header class="sticky top-0 z-30 bg-cream/90 backdrop-blur">
            <div class="mx-auto flex h-[72px] max-w-[1200px] items-center gap-3 border-b border-garis px-4 sm:px-8">
                <button type="button" class="grid h-10 w-10 place-items-center rounded-full border border-garis bg-white lg:hidden" @click="menu = true" aria-label="Buka menu">
                    <x-ikon nama="garis-tiga"/>
                </button>
                <p class="flex items-center gap-2 text-sm font-medium text-stone-600">
                    <x-ikon nama="kalender" class="hidden h-5 w-5 text-stone-400 sm:block"/>
                    {{ now()->locale('id')->translatedFormat('l, j F Y') }}
                </p>
                <div class="ml-auto"><x-lonceng/></div>
            </div>
        </header>

        <main class="mx-auto max-w-[1200px] px-4 pb-16 pt-6 sm:px-8 sm:pt-8">
            @foreach (['sukses' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'info' => 'border-amber-200 bg-amber-50 text-amber-900', 'galat' => 'border-rose-200 bg-rose-50 text-rose-800', 'status' => 'border-emerald-200 bg-emerald-50 text-emerald-900'] as $kunci => $kelas)
                @if (session($kunci))
                    <div x-data="{ tampil: true }" x-show="tampil" role="{{ $kunci === 'galat' ? 'alert' : 'status' }}"
                         class="mb-6 flex items-start justify-between gap-4 rounded-2xl border px-4 py-3 text-sm font-medium {{ $kelas }}">
                        <p>{{ session($kunci) }}</p>
                        <button type="button" @click="tampil = false" aria-label="Tutup pesan" class="grid h-6 w-6 shrink-0 place-items-center rounded-full hover:bg-black/10">
                            <x-ikon nama="silang" class="h-4 w-4"/>
                        </button>
                    </div>
                @endif
            @endforeach

            @yield('konten')
        </main>
    </div>

    @stack('modal')
</body>
</html>
