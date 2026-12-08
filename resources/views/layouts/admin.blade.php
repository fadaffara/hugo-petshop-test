@use('App\Support\Toko')
@use('App\Support\AdminRingkas')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('judul', 'Beranda') | {{ Toko::nama() }} Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-cream font-sans text-zinc-900 antialiased">
    @php $notif = AdminRingkas::buktiDpPerluDicek(); @endphp

    <div x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false" class="min-h-screen">

        {{-- Latar gelap untuk sidebar di ponsel --}}
        <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-30 bg-zinc-900/40 lg:hidden" aria-hidden="true"></div>

        @include('admin.partials.sidebar')

        <div class="lg:pl-64">
            {{-- Bilah atas: tanggal hari ini + lonceng notifikasi --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-stone-200 bg-cream/90 px-4 backdrop-blur sm:px-6 lg:px-8">
                <button type="button" @click="sidebar = true" aria-label="Buka menu admin" :aria-expanded="sidebar"
                        class="grid h-10 w-10 place-items-center rounded-xl text-zinc-700 hover:bg-stone-200/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 lg:hidden">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>

                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-zinc-900">{{ today()->locale('id')->translatedFormat('l, j F Y') }}</p>
                    <p class="hidden text-xs text-zinc-500 sm:block">Selamat bekerja, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</p>
                </div>

                <div class="ml-auto flex items-center gap-2">
                    <a href="{{ route('admin.reservasi.index', ['status' => 'menunggu_verifikasi']) }}"
                       class="relative grid h-10 w-10 place-items-center rounded-xl border border-stone-200 bg-white text-zinc-700 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900"
                       aria-label="{{ $notif > 0 ? $notif . ' bukti DP perlu dicek' : 'Tidak ada bukti DP yang perlu dicek' }}"
                       title="{{ $notif > 0 ? $notif . ' bukti DP perlu dicek' : 'Tidak ada notifikasi' }}">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                        @if ($notif > 0)
                            <span class="absolute -right-1 -top-1 grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-amber-500 px-1 text-[11px] font-bold text-zinc-900">{{ $notif > 99 ? '99+' : $notif }}</span>
                        @endif
                    </a>
                </div>
            </header>

            <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                {{-- Pesan hasil aksi --}}
                @foreach (['sukses' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'galat' => 'border-rose-200 bg-rose-50 text-rose-800'] as $kunci => $kelas)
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
    </div>

    @include('admin.partials.konfirmasi-modal')
    @stack('modals')
</body>
</html>
