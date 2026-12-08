<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('judul', 'Masuk') | {{ config('hugo.nama') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data class="bg-bubble-50 font-sans text-ink antialiased">
    <div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

        {{-- Panel merek (desktop) --}}
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-lagoon p-12 text-white lg:flex">
            <a href="{{ route('landing') }}" class="flex items-center gap-2 font-display text-2xl font-extrabold tracking-tight">
                <svg viewBox="0 0 32 32" class="h-8 w-8 text-butter" fill="currentColor" aria-hidden="true">
                    <ellipse cx="7" cy="14" rx="3" ry="4"/><ellipse cx="13" cy="8" rx="3" ry="4.5"/>
                    <ellipse cx="20" cy="8" rx="3" ry="4.5"/><ellipse cx="26" cy="14" rx="3" ry="4"/>
                    <path d="M16 15c-4.5 0-9 4.2-9 8.2 0 2.6 2 3.8 4.3 3.8 1.6 0 2.9-.8 4.7-.8s3.1.8 4.7.8c2.3 0 4.3-1.2 4.3-3.8C25 19.2 20.5 15 16 15z"/>
                </svg>
                {{ config('hugo.nama') }}
            </a>

            <div class="max-w-md">
                <h2 class="font-display text-4xl font-extrabold leading-[1.1] tracking-tight">
                    Reservasi, bayar DP, dan pantau perawatan anabul di satu tempat
                </h2>
                <ul class="mt-8 space-y-4 text-sm font-semibold text-white/90">
                    @foreach ([
                        'Simpan profil anabul sekali, pesan berikutnya tinggal satu klik',
                        'Bayar DP 50% lewat QRIS, lalu unggah bukti transfernya',
                        'Unduh Healthy Report Card setiap perawatan selesai',
                    ] as $poin)
                        <li class="flex items-start gap-3">
                            <svg viewBox="0 0 20 20" class="mt-0.5 h-5 w-5 shrink-0 text-butter" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/>
                            </svg>
                            {{ $poin }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="text-xs text-white/60">&copy; {{ date('Y') }} {{ config('hugo.nama') }}</p>
        </aside>

        {{-- Form --}}
        <main class="flex flex-col">
            <header class="flex h-16 items-center justify-between px-5 sm:px-8">
                <a href="{{ route('landing') }}" class="flex items-center gap-2 font-display text-lg font-extrabold tracking-tight text-lagoon lg:invisible">
                    <svg viewBox="0 0 32 32" class="h-6 w-6" fill="currentColor" aria-hidden="true">
                        <ellipse cx="7" cy="14" rx="3" ry="4"/><ellipse cx="13" cy="8" rx="3" ry="4.5"/>
                        <ellipse cx="20" cy="8" rx="3" ry="4.5"/><ellipse cx="26" cy="14" rx="3" ry="4"/>
                        <path d="M16 15c-4.5 0-9 4.2-9 8.2 0 2.6 2 3.8 4.3 3.8 1.6 0 2.9-.8 4.7-.8s3.1.8 4.7.8c2.3 0 4.3-1.2 4.3-3.8C25 19.2 20.5 15 16 15z"/>
                    </svg>
                    {{ config('hugo.nama') }}
                </a>
                <a href="{{ route('landing') }}" class="text-sm font-semibold text-lagoon hover:underline">Kembali ke beranda</a>
            </header>

            <div class="flex flex-1 items-center justify-center px-5 pb-12 pt-4 sm:px-8">
                <div class="w-full max-w-md">
                    {{-- Pesan: info (mis. dari tombol reservasi), status (Breeze), sukses --}}
                    @foreach (['info' => 'bg-butter text-lagoon-700', 'status' => 'bg-emerald-100 text-emerald-900', 'sukses' => 'bg-emerald-100 text-emerald-900', 'galat' => 'bg-pawpad-soft text-pawpad-dark'] as $kunci => $kelas)
                        @if (session($kunci))
                            <p role="{{ $kunci === 'galat' ? 'alert' : 'status' }}" class="mb-6 rounded-2xl px-4 py-3 text-sm font-semibold {{ $kelas }}">{{ session($kunci) }}</p>
                        @endif
                    @endforeach

                    @yield('content')
                </div>
            </div>
        </main>
    </div>
</body>
</html>
