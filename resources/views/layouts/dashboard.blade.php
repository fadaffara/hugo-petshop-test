@use('App\Support\Toko')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('judul', 'Dashboard') | {{ Toko::nama() }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/dashboard.js'])
</head>
<body class="bg-cream font-sans text-zinc-900 antialiased">
    @php
        // [nama, route, pola route aktif, isi ikon SVG 24x24]
        $menu = [
            ['Beranda', 'dashboard', 'dashboard', '<path d="M3.5 11 12 4l8.5 7M6 9.5V20h4.5v-5.5h3V20H18V9.5"/>'],
            ['Anabul Saya', 'dashboard.pets.index', 'dashboard.pets.*', '<circle cx="6.5" cy="11" r="1.8"/><circle cx="10" cy="6.5" r="1.8"/><circle cx="14.5" cy="6.5" r="1.8"/><circle cx="18" cy="11" r="1.8"/><path d="M12 12.5c-3 0-5.5 2.6-5.5 4.9 0 1.6 1.2 2.3 2.6 2.3 1 0 1.7-.5 2.9-.5s1.9.5 2.9.5c1.4 0 2.6-.7 2.6-2.3 0-2.3-2.5-4.9-5.5-4.9z"/>'],
            ['Buat Reservasi', 'dashboard.reservasi.create', 'dashboard.reservasi.*', '<rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4M12 13v4M10 15h4"/>'],
            ['Riwayat', 'dashboard.riwayat.index', 'dashboard.riwayat.*', '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>'],
        ];
        $ikonAkun = '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c.8-3.5 3.6-5.5 7-5.5s6.2 2 7 5.5"/>';
        $nav = 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500';
        $akunAktif = request()->routeIs('profile.*');
        $pengguna = auth()->user();
    @endphp

    <div class="min-h-screen">
        {{-- ===== Sidebar (desktop): putih, border halus ===== --}}
        <aside aria-label="Menu pelanggan" class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-stone-200 bg-white lg:flex">
            <div class="flex h-16 shrink-0 items-center gap-2.5 px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-display text-lg font-extrabold tracking-tight text-zinc-900">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-500 text-zinc-900">
                        <svg viewBox="0 0 32 32" class="h-5 w-5" fill="currentColor" aria-hidden="true">
                            <ellipse cx="7" cy="14" rx="3" ry="4"/><ellipse cx="13" cy="8" rx="3" ry="4.5"/>
                            <ellipse cx="20" cy="8" rx="3" ry="4.5"/><ellipse cx="26" cy="14" rx="3" ry="4"/>
                            <path d="M16 15c-4.5 0-9 4.2-9 8.2 0 2.6 2 3.8 4.3 3.8 1.6 0 2.9-.8 4.7-.8s3.1.8 4.7.8c2.3 0 4.3-1.2 4.3-3.8C25 19.2 20.5 15 16 15z"/>
                        </svg>
                    </span>
                    <span class="leading-tight">{{ Toko::nama() }}<span class="block text-xs font-semibold text-zinc-500">Akun pelanggan</span></span>
                </a>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
                @foreach ($menu as [$nama, $rute, $pola, $ikon])
                    @php $aktif = request()->routeIs($pola); @endphp
                    <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                       class="{{ $nav }} {{ $aktif ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-stone-100 hover:text-zinc-900' }}">
                        <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon !!}</svg>
                        {{ $nama }}
                    </a>
                @endforeach
            </nav>

            {{-- Menu bawah: Akun Saya, Halaman Depan (sekunder kecil), Keluar --}}
            <div class="shrink-0 space-y-2 border-t border-stone-200 px-3 py-4">
                <a href="{{ route('profile.edit') }}" @if ($akunAktif) aria-current="page" @endif
                   class="{{ $nav }} {{ $akunAktif ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-stone-100 hover:text-zinc-900' }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonAkun !!}</svg>
                    <span class="min-w-0">
                        Akun Saya
                        <span class="block truncate text-xs font-medium {{ $akunAktif ? 'text-white/70' : 'text-zinc-400' }}" title="{{ $pengguna->email }}">{{ $pengguna->name }}</span>
                    </span>
                </a>
                <div class="flex items-center gap-2 px-1">
                    <a href="{{ route('landing') }}" class="inline-flex flex-[1.4] items-center justify-center gap-1 whitespace-nowrap rounded-lg border border-stone-300 px-2 py-1.5 text-xs font-semibold text-zinc-700 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900">
                        <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                        Halaman Depan
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2">Keluar</button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="lg:pl-64">
            {{-- ===== Bilah atas (ponsel/tablet) ===== --}}
            <header class="sticky top-0 z-20 flex h-14 items-center justify-between gap-3 border-b border-stone-200 bg-white/90 px-4 backdrop-blur lg:hidden">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-display text-base font-extrabold tracking-tight text-zinc-900">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-amber-500">
                        <svg viewBox="0 0 32 32" class="h-4 w-4" fill="currentColor" aria-hidden="true">
                            <ellipse cx="7" cy="14" rx="3" ry="4"/><ellipse cx="13" cy="8" rx="3" ry="4.5"/>
                            <ellipse cx="20" cy="8" rx="3" ry="4.5"/><ellipse cx="26" cy="14" rx="3" ry="4"/>
                            <path d="M16 15c-4.5 0-9 4.2-9 8.2 0 2.6 2 3.8 4.3 3.8 1.6 0 2.9-.8 4.7-.8s3.1.8 4.7.8c2.3 0 4.3-1.2 4.3-3.8C25 19.2 20.5 15 16 15z"/>
                        </svg>
                    </span>
                    {{ Toko::nama() }}
                </a>
                <div class="flex items-center gap-1 text-sm font-semibold">
                    <a href="{{ route('profile.edit') }}" class="rounded-lg px-3 py-2 {{ $akunAktif ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-stone-100' }}">Akun Saya</a>
                    <a href="{{ route('landing') }}" class="hidden rounded-lg px-3 py-2 text-zinc-700 hover:bg-stone-100 sm:inline">Halaman Depan</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg px-3 py-2 text-zinc-700 hover:bg-stone-100">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="mx-auto max-w-5xl px-4 py-6 pb-28 sm:px-6 lg:px-8 lg:py-8 lg:pb-10">
                {{-- Pesan hasil aksi --}}
                @foreach (['sukses' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'info' => 'border-amber-200 bg-amber-50 text-amber-900', 'galat' => 'border-rose-200 bg-rose-50 text-rose-800'] as $kunci => $kelas)
                    @if (session($kunci))
                        <div x-data="{ tampil: true }" x-show="tampil" role="{{ $kunci === 'galat' ? 'alert' : 'status' }}"
                             class="mb-6 flex items-start justify-between gap-4 rounded-2xl border px-4 py-3 text-sm font-semibold {{ $kelas }}">
                            <p>{{ session($kunci) }}</p>
                            <button type="button" @click="tampil = false" aria-label="Tutup pesan" class="-mr-1 grid h-6 w-6 shrink-0 place-items-center rounded-full hover:bg-black/10">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                            </button>
                        </div>
                    @endif
                @endforeach

                @yield('content')
            </main>
        </div>

        {{-- ===== Navigasi bawah (ponsel/tablet) ===== --}}
        <nav aria-label="Menu pelanggan" class="fixed inset-x-0 bottom-0 z-30 border-t border-stone-200 bg-white/95 backdrop-blur lg:hidden">
            <ul class="mx-auto grid max-w-xl grid-cols-4">
                @foreach ($menu as [$nama, $rute, $pola, $ikon])
                    @php $aktif = request()->routeIs($pola); @endphp
                    <li>
                        <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                           class="flex flex-col items-center gap-1 px-1 py-2.5 text-[11px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-zinc-900 {{ $aktif ? 'text-zinc-900' : 'text-zinc-500' }}">
                            <span class="grid h-7 w-12 place-items-center rounded-full {{ $aktif ? 'bg-zinc-900 text-white' : '' }}">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon !!}</svg>
                            </span>
                            {{ $nama }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    @stack('modals')
</body>
</html>
