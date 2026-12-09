@use('App\Support\Toko')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Masuk') · {{ Toko::nama() }}</title>
    <link rel="icon" href="{{ \App\Support\Logo::faviconUrl() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="mx-auto grid min-h-screen max-w-[1440px] lg:grid-cols-2">
        <main class="flex flex-col px-5 py-6 sm:px-10 lg:px-28 lg:py-10">
            <header class="flex items-center justify-between">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                    <x-brand-logo class="h-10 w-10"/>
                    <span class="text-lg font-semibold">{{ Toko::nama() }}</span>
                </a>
                <a href="{{ route('landing') }}" class="flex items-center gap-2 text-sm font-medium text-stone-600 hover:text-ink" aria-label="Kembali ke beranda">
                    <x-ikon nama="panah-kiri" class="h-5 w-5 max-sm:h-10 max-sm:w-10 max-sm:rounded-full max-sm:border max-sm:border-garis max-sm:bg-white max-sm:p-2.5"/>
                    <span class="hidden sm:inline">Kembali ke beranda</span>
                </a>
            </header>

            {{-- Ilustrasi versi mobile --}}
            <div class="mt-5 h-44 overflow-hidden rounded-2xl lg:hidden">@include('layouts._ilustrasi-auth', ['id' => 'm'])</div>

            <div class="w-full max-w-[420px] flex-1 py-8 lg:py-12">
                @yield('konten')
            </div>

            <p class="text-xs text-stone-400">&copy; {{ date('Y') }} {{ Toko::nama() }} · {{ config('hugo.kota') }}</p>
        </main>

        <aside class="relative hidden p-4 lg:block">
            <div class="sticky top-4 h-[calc(100vh-2rem)] overflow-hidden rounded-3xl">
                @include('layouts._ilustrasi-auth')
                <div class="absolute bottom-6 left-6 max-w-sm rounded-2xl border border-white/30 bg-ink/40 p-5 text-white backdrop-blur-md">
                    <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.18em]"><x-ikon nama="cakar" class="h-4 w-4"/>@yield('kartu_judul', 'Satu akun, banyak anabul')</p>
                    <p class="mt-3 text-lg leading-snug">@yield('kartu_teks', 'Tambahkan kucing dan anjingmu kapan saja dari dashboard.')</p>
                </div>
            </div>
        </aside>
    </div>
</body>
</html>
