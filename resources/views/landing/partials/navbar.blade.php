@use('App\Support\Toko')
@php
    // Tombol pojok kanan atas bergantung pada status login
    $pengguna = auth()->user();
    if (! $pengguna) {
        [$teksAkun, $urlAkun] = ['Masuk / Daftar', route('login')];
    } elseif ($pengguna->isAdmin()) {
        [$teksAkun, $urlAkun] = ['Dashboard Admin', route('admin.dashboard')];
    } else {
        [$teksAkun, $urlAkun] = ['Dashboard Saya', route('dashboard')];
    }
    $menu = ['layanan' => 'Layanan', 'alur' => 'Cara reservasi', 'galeri' => 'Galeri', 'testimoni' => 'Testimoni', 'faq' => 'FAQ', 'kontak' => 'Kontak'];
@endphp

{{-- Tautan #id bergulir halus (scroll-behavior: smooth di app.css); scroll-mt-20 pada setiap bagian menghindari navbar menutupi judul --}}
<header x-data="{ menu: false }" class="sticky top-0 z-30 border-b border-lagoon/10 bg-bubble-50/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5">
        <a href="#atas" class="flex shrink-0 items-center gap-2 font-display text-xl font-extrabold tracking-tight text-lagoon">
            <svg viewBox="0 0 32 32" class="h-7 w-7" fill="currentColor" aria-hidden="true">
                <ellipse cx="7" cy="14" rx="3" ry="4"/><ellipse cx="13" cy="8" rx="3" ry="4.5"/>
                <ellipse cx="20" cy="8" rx="3" ry="4.5"/><ellipse cx="26" cy="14" rx="3" ry="4"/>
                <path d="M16 15c-4.5 0-9 4.2-9 8.2 0 2.6 2 3.8 4.3 3.8 1.6 0 2.9-.8 4.7-.8s3.1.8 4.7.8c2.3 0 4.3-1.2 4.3-3.8C25 19.2 20.5 15 16 15z"/>
            </svg>
            {{ Toko::nama() }}
        </a>

        <nav class="hidden items-center gap-6 text-sm font-semibold text-ink/80 lg:flex" aria-label="Menu utama">
            @foreach ($menu as $id => $nama)
                <a href="#{{ $id }}" class="rounded hover:text-lagoon focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon">{{ $nama }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ $urlAkun }}"
               class="whitespace-nowrap rounded-full bg-pawpad px-4 py-2 text-sm font-bold text-white hover:bg-pawpad-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pawpad focus-visible:ring-offset-2 sm:px-5 sm:py-2.5">
                {{ $teksAkun }}
            </a>
            <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-controls="menu-seluler" aria-label="Buka menu"
                    class="grid h-10 w-10 place-items-center rounded-full text-lagoon hover:bg-lagoon/10 lg:hidden">
                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path x-show="!menu" d="M4 7h16M4 12h16M4 17h16"/><path x-show="menu" x-cloak d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>
    </div>

    <nav id="menu-seluler" x-show="menu" x-cloak aria-label="Menu seluler" class="border-t border-lagoon/10 bg-bubble-50 lg:hidden">
        <div class="mx-auto flex max-w-6xl flex-col px-5 py-2 text-base font-semibold">
            @foreach ($menu as $id => $nama)
                <a href="#{{ $id }}" @click="menu = false" class="border-b border-lagoon/10 py-3 last:border-0">{{ $nama }}</a>
            @endforeach
        </div>
    </nav>
</header>
