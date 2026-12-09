@use('App\Support\Toko')
@use('App\Support\Format')
@php
    $user = auth()->user();
    $tujuanReservasi = fn ($layanan = null) => route('reservasi.mulai', array_filter(['layanan' => $layanan]));
    $hotel = $petHotel->first();
    $nav = ['layanan' => 'Layanan', 'cara-reservasi' => 'Cara Reservasi', 'galeri' => 'Galeri', 'testimoni' => 'Testimoni', 'faq' => 'FAQ', 'kontak' => 'Kontak'];
    $tautan = [
        'maps' => ['Google Maps', 'peta'], 'whatsapp' => ['WhatsApp', 'whatsapp'], 'shopee' => ['Shopee', 'toko'],
        'tiktok' => ['TikTok Shop', 'panah-serong'], 'grab' => ['GrabMart', 'panah-serong'],
    ];
    $faq = [
        'Reservasi & DP' => [
            ['Bagaimana cara reservasi grooming?', 'Masuk ke akunmu, pilih anabul, layanan, tanggal & jam yang masih kosong. Bayar DP lewat QRIS atau transfer, lalu upload bukti. Setelah admin memverifikasi, jadwal langsung terkunci.'],
            ['Berapa DP yang harus dibayar dan kapan batasnya?', 'DP sebesar ' . Toko::dpPersen() . '% dari total (kecuali paket tertentu). Bayar dan upload bukti maksimal ' . Toko::batasBayarJam() . ' jam setelah reservasi dibuat, lewat batas reservasi otomatis dibatalkan.'],
            ['Apakah perlu membuat akun untuk reservasi?', 'Ya. Akun dipakai untuk menyimpan data anabul, status pembayaran, dan Healthy Report Card setiap perawatan.'],
        ],
        'Grooming' => [
            ['Bisakah saya mengubah jadwal atau membatalkan?', 'Hubungi admin lewat WhatsApp minimal sehari sebelumnya. Admin akan membantu mengatur ulang jadwal bila slot tersedia.'],
            ['Apakah ada skrining sebelum grooming?', 'Ada. Kamu mengisi skrining singkat (kondisi sehat, vaksin, kutu, perilaku) saat reservasi, lalu groomer cek ulang saat anabul datang.'],
        ],
        'Pet Hotel' => [
            ['Bagaimana hitungan hari Pet Hotel?', 'Check-in hari ini sampai check-out besok paling lambat pukul 12.00 dihitung 1 hari. Check-out lewat pukul 12.00 otomatis ditambah 1 hari.'],
            ['Anabul saya belum vaksin, apakah boleh dititip?', 'Boleh reservasi, tetapi ditandai "Perlu Pertimbangan Toko" dan admin akan menghubungimu sebelum check-in.'],
        ],
        'Produk & Pengiriman' => [
            ['Apakah bisa beli pakan secara online?', 'Bisa lewat Shopee, TikTok Shop, GrabMart, atau chat WhatsApp untuk area Purwokerto.'],
            ['Apakah ada gratis ongkir?', 'Gratis ongkir untuk area Purwokerto dengan minimal belanja ' . Format::rupiah(config('hugo.gratis_ongkir_min', 150000)) . '.'],
        ],
    ];
    $kota = config('hugo.kota');
    $ongkirMin = Format::rupiah(config('hugo.gratis_ongkir_min', 150000));

    // Foto pertama tiap kategori galeri (dipakai kartu Hero bila sudah diupload)
    $fotoPertama = fn (string $kat) => $galeri->where('kategori', $kat)->first(fn ($g) => $g->url())?->url();
    $heroTab = [
        'grooming' => ['Grooming', 'grooming', 'grooming', 'Grooming higienis, laporan digital.', 'Perawatan mandi, cukur bulu higienis dengan sterilisasi alat & Healthy Report Card digital.'],
        'penitipan' => ['Penitipan', 'pet_hotel', 'pet_hotel', 'Pet Hotel kucing & anjing terpisah.', "Pet Hotel terpisah untuk {$jadwal->kapasitas_kucing} kandang kucing & {$jadwal->kapasitas_anjing} kandang anjing dengan jadwal makan & bermain rutin."],
        'produk' => ['Produk & Pakan', 'toko', 'toko', 'Semua kebutuhan anabul, satu tempat.', 'Beragam pakan, vitamin, pasir kucing, dan perlengkapan anabul lengkap di toko maupun marketplace.'],
        'ongkir' => ["Gratis Ongkir {$kota}", 'toko', 'ongkir', "Gratis antar area {$kota}.", "Layanan antar gratis area {$kota} untuk minimal pembelian {$ongkirMin}."],
    ];

    // Galeri fasilitas: foto dikelompokkan per kategori (Grooming → Pet Hotel → Toko)
    $fasilitas = [
        'grooming' => ['Grooming', '01 · Grooming', 'Ruang grooming yang bersih, aman, dan nyaman.', 'Setiap layanan dimulai dari cek kesehatan awal, supaya anabul tenang dan tim kami bisa bekerja sesuai SOP dari awal sampai akhir.', ['Ruang steril & sterilizer room', 'Pengerjaan efisien dan sesuai dengan riwayat anabul', 'Booking cepat, tanpa ribet, cukup pilih tanggal dan bayar!']],
        'pet_hotel' => ['Pet Hotel', '02 · Pet Hotel', 'Kandang kucing & anjing yang terpisah.', "{$jadwal->kapasitas_kucing} kandang kucing dan {$jadwal->kapasitas_anjing} kandang anjing dengan jadwal makan pagi & sore serta waktu bermain di luar kandang setiap hari.", ['Kandang kucing & anjing terpisah', 'Jadwal makan pagi & sore, lepas kandang rutin', 'Update video 1x sehari via WhatsApp']],
        'toko' => ['Toko', '03 · Toko', 'Pakan & perlengkapan anabul dalam satu tempat.', 'Pakan, vitamin, pasir kucing, hingga aksesori tersedia di toko dan bisa dibeli lewat marketplace.', ['Pakan, vitamin & pasir kucing lengkap', 'Tersedia di Shopee, TikTok Shop & GrabMart', "Gratis ongkir area {$kota} min. {$ongkirMin}"]],
    ];
    $foto = collect(array_keys($fasilitas))->flatMap(fn ($k) => $galeri->where('kategori', $k))->values();
    $jumlahKat = collect($fasilitas)->map(fn ($v, $k) => $foto->where('kategori', $k)->count());
    $thumbMaks = 3; // thumbnail per kategori di strip; sisanya lewat "Lihat semua foto"
    $thumbTampil = $jumlahKat->sum(fn ($n) => min($n, $thumbMaks));
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ Toko::nama() }} · Grooming & Pet Hotel {{ config('hugo.kota') }}</title>
    <meta name="description" content="Grooming & pet hotel kucing dan anjing di {{ config('hugo.kota') }}. Cek jadwal kosong, reservasi online, bayar DP, dan dapatkan Healthy Report Card.">
    <link rel="icon" href="{{ \App\Support\Logo::faviconUrl() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="cekJadwal(@js(route('landing.ketersediaan', [], false)))" class="min-h-screen">

{{-- NAVBAR --}}
<header x-data="{ menu: false }" class="sticky top-0 z-40 border-b border-garis/70 bg-cream/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-[1200px] items-center gap-6 px-5">
        <a href="#beranda" class="flex items-center gap-2"><x-brand-logo class="h-9 w-9"/><span class="font-semibold uppercase tracking-wide">{{ Toko::nama() }}</span></a>
        <nav class="mx-auto hidden items-center gap-7 text-sm font-medium text-stone-600 lg:flex" aria-label="Navigasi utama">
            @foreach ($nav as $id => $label)<a href="#{{ $id }}" class="hover:text-ink">{{ $label }}</a>@endforeach
        </nav>
        <div class="ml-auto flex items-center gap-2 lg:ml-0">
            @if ($user)
                <a href="{{ $user->halamanAwal() }}" class="btn-kuning">Dashboard Saya</a>
            @else
                <a href="{{ route('login') }}" class="btn-kuning">Masuk / Daftar</a>
            @endif
            <button type="button" @click="menu = !menu" class="grid h-10 w-10 place-items-center rounded-full border border-garis bg-white lg:hidden" aria-label="Menu"><x-ikon nama="garis-tiga"/></button>
        </div>
    </div>
    <nav x-show="menu" x-cloak x-transition class="border-t border-garis bg-cream px-5 py-3 lg:hidden">
        @foreach ($nav as $id => $label)<a href="#{{ $id }}" @click="menu = false" class="block py-2 font-medium">{{ $label }}</a>@endforeach
    </nav>
</header>

<main>
    {{-- HERO --}}
    <section id="beranda" class="mx-auto max-w-[1200px] px-5 pb-10 pt-14 text-center">
        <p class="label-kecil">Petshop &amp; Grooming {{ $kota }}</p>
        <h1 class="mx-auto mt-4 max-w-3xl font-display text-4xl font-bold leading-[1.05] tracking-tight sm:text-6xl">Soft touches, healthy paws, and hearts full of joy.</h1>
        <p class="mx-auto mt-5 max-w-xl text-stone-600">Thoughtful grooming and digital health tracking crafted to keep your little companion healthy, clean, and endlessly happy.</p>
        <div class="mt-7 flex justify-center gap-3">
            <a href="#layanan" class="btn-kuning">Lihat layanan</a>
            <a href="#galeri" class="btn-garis">Lihat fasilitas</a>
        </div>
        <div x-data="{ activeHeroTab: 'grooming' }" class="relative mx-auto mt-10 aspect-[4/5] max-w-5xl overflow-hidden rounded-[2rem] border-4 border-hugo text-left sm:aspect-[16/8]">
            @foreach ($heroTab as $k => [$label, $galKat, $ilustrasi, $judul, $desk])
                <div x-show="activeHeroTab === '{{ $k }}'" @if (! $loop->first) x-cloak @endif
                     x-transition:enter="transition duration-500" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     class="absolute inset-0" id="hero-panel-{{ $k }}" role="tabpanel">
                    @if ($url = $fotoPertama($galKat))
                        <img src="{{ $url }}" alt="{{ $label }}" class="h-full w-full object-cover">
                    @elseif ($ilustrasi === 'grooming')
                        @include('layouts._ilustrasi-auth', ['id' => 'hero'])
                    @elseif ($ilustrasi === 'ongkir')
                        <div class="relative h-full w-full bg-gradient-to-br from-cream to-hugo-muda" role="img" aria-label="Ilustrasi pengantaran gratis">
                            <svg viewBox="0 0 400 220" preserveAspectRatio="xMidYMid slice" class="absolute inset-0 h-full w-full" aria-hidden="true">
                                <path d="M-10 190h420" stroke="#18181B" stroke-width="3" stroke-dasharray="14 10"/>
                                <rect x="150" y="96" width="110" height="64" rx="8" fill="#FFFFFF" stroke="#18181B" stroke-width="3"/>
                                <path d="M260 112h34l22 24v24h-56z" fill="#F59E0B" stroke="#18181B" stroke-width="3" stroke-linejoin="round"/>
                                <circle cx="180" cy="166" r="13" fill="#18181B"/><circle cx="292" cy="166" r="13" fill="#18181B"/>
                                <rect x="172" y="112" width="40" height="30" rx="3" fill="#FDE68A" stroke="#18181B" stroke-width="2.5"/>
                                <path d="M100 120h34M90 136h44M108 152h26" stroke="#F59E0B" stroke-width="4" stroke-linecap="round"/>
                            </svg>
                        </div>
                    @else
                        <x-foto-placeholder :kategori="$ilustrasi" :judul="$label"/>
                    @endif
                    <div class="absolute left-4 right-4 top-4 max-w-sm rounded-2xl bg-white/95 p-5 shadow-kartu sm:left-6 sm:top-6">
                        <p class="label-kecil">{{ $label }}</p>
                        <p class="mt-1.5 font-display text-xl font-bold leading-snug sm:text-2xl">{{ $judul }}</p>
                        <p class="mt-2 text-sm text-stone-600">{{ $desk }}</p>
                    </div>
                </div>
            @endforeach
            <div class="absolute bottom-4 left-1/2 flex w-max max-w-[calc(100%-2rem)] -translate-x-1/2 flex-wrap justify-center gap-2 rounded-[1.75rem] bg-white/95 p-1.5 text-xs font-semibold shadow-kartu" role="tablist" aria-label="Layanan Hugo">
                @foreach ($heroTab as $k => [$label])
                    <button type="button" role="tab" @click="activeHeroTab = '{{ $k }}'" :aria-selected="activeHeroTab === '{{ $k }}'" aria-controls="hero-panel-{{ $k }}"
                            :class="activeHeroTab === '{{ $k }}' ? 'bg-[#18181B] text-white border-[#18181B]' : 'bg-white text-[#18181B] border-garis hover:border-ink'"
                            class="rounded-full border px-4 py-2 transition">{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- PROFIL --}}
    <section class="mx-auto max-w-[1000px] px-5 py-14 text-center">
        <p class="label-kecil">Cerita Hugo</p>
        <p class="mt-5 font-display text-2xl font-semibold leading-snug sm:text-4xl">
            <span class="text-stone-500">Hadir di {{ config('hugo.kota') }} sejak 2023,</span>
            <span class="mx-1 inline-block h-9 w-16 translate-y-1.5 overflow-hidden rounded-full align-baseline"><x-avatar-anabul jenis="anjing" class="h-full w-full rounded-none"/></span>
            <span class="text-hugo-tua">{{ Toko::nama() }}</span>
            merupakan pusat kebutuhan dan layanan perawatan hewan
            <span class="text-emerald-800">yang lengkap</span>
            <span class="mx-1 inline-block h-9 w-16 translate-y-1.5 overflow-hidden rounded-full align-baseline"><x-avatar-anabul jenis="kucing" class="h-full w-full rounded-none"/></span>
            <span class="text-emerald-800">dan tepercaya</span> untuk mendampingi
            <span class="text-stone-400">setiap langkah</span> <span class="text-hugo-tua">sahabat berbulumu.</span>
        </p>
        <div class="mt-6 inline-flex items-center gap-3 text-left">
            <x-avatar-anabul jenis="kucing" class="h-11 w-11"/>
            <span><span class="block text-sm font-semibold">Julio Adinugroho</span><span class="text-xs text-stone-500">Owner {{ Toko::nama() }}</span></span>
        </div>
    </section>

    {{-- LAYANAN --}}
    <section id="layanan" class="mx-auto max-w-[1200px] scroll-mt-20 px-5 py-14" x-data="{ buka: null }">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-ink pb-6">
            <div>
                <p class="label-kecil">Layanan Hugo</p>
                <h2 class="mt-2 text-3xl font-semibold leading-tight sm:text-4xl">Perawatan yang pas<br>untuk setiap anabul.</h2>
            </div>
            <p class="max-w-xs text-sm text-stone-500">Buat akun, pilih layanan, cek jadwal yang masih kosong, lalu kirim reservasi.</p>
        </div>

        {{-- 01 Grooming --}}
        <article class="border-b border-ink">
            <button type="button" @click="buka = buka === 1 ? null : 1" :aria-expanded="buka === 1" class="grid w-full items-center gap-4 py-8 text-left md:grid-cols-[1fr_1.2fr_auto]">
                <span class="flex items-end gap-3"><span class="text-sm">01</span><span class="font-display text-4xl font-bold sm:text-5xl">Grooming</span></span>
                <span>
                    <span class="block text-stone-600">Mandi, bersih-bersih, dan rapi lagi, ditangani pelan-pelan supaya anabul tetap nyaman.</span>
                    <span class="mt-3 flex flex-wrap gap-2 text-sm font-semibold"><span class="rounded-full border border-ink px-3 py-1">Anjing</span><span class="rounded-full border border-ink px-3 py-1">Kucing</span><span class="rounded-full border border-ink px-3 py-1">Skrining sebelum grooming</span></span>
                </span>
                <span class="flex items-center gap-5">
                    <span class="text-right"><span class="block text-sm text-stone-500">Mulai dari</span><span class="text-4xl font-semibold">{{ number_format($grooming->min(fn ($p) => $p->hargaMulai()) ?? 0, 0, ',', '.') }}</span></span>
                    <span class="grid h-14 w-14 place-items-center rounded-full bg-ink text-white"><x-ikon nama="tambah" class="h-7 w-7" x-show="buka !== 1"/><x-ikon nama="kurang" class="h-7 w-7" x-show="buka === 1"/></span>
                </span>
            </button>
            <div x-show="buka === 1" x-cloak class="pb-8">
                <div class="kartu grid gap-8 p-8 md:grid-cols-3">
                    <div>
                        <p class="label-kecil">Daftar harga</p>
                        <ul class="mt-3">
                            @foreach ($grooming as $p)
                                <li class="flex items-center justify-between gap-3 border-b border-garis py-4">
                                    <span><span class="block">{{ $p->nama_paket }}</span>@if ($p->deskripsi)<span class="text-xs text-stone-400">{{ $p->deskripsi }}</span>@endif</span>
                                    <span class="text-2xl font-semibold">{{ number_format($p->harga, 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-3 text-xs text-stone-400">Harga sama untuk semua ukuran.</p>
                    </div>
                    @if (($isiGrooming = $grooming->flatMap->daftarIsi()->unique()->take(8))->isNotEmpty())
                        <div>
                            <p class="label-kecil">Sudah termasuk</p>
                            <ul class="mt-3 space-y-3">
                                @foreach ($isiGrooming as $isi)
                                    <li class="flex gap-3"><x-ikon nama="centang" class="h-5 w-5"/>{{ $isi }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div>
                        <p class="label-kecil">Catatan</p>
                        <ul class="mt-3 space-y-3">
                            @foreach (config('hugo.ketentuan_grooming') as $k)
                                <li class="flex gap-3"><x-ikon nama="info" class="h-5 w-5"/><span>{!! $k !!}</span></li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-garis pt-6 md:col-span-3">
                        @php $gMin = $grooming->sortBy('harga')->first(); @endphp
                        <p class="text-sm text-stone-600">DP {{ $gMin?->dpPersenEfektif() ?? Toko::dpPersen() }}% untuk mengunci jadwal. Sisanya dibayar di tempat.</p>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" @click="tampil('grooming')" class="btn-hitam px-6 py-3">Lihat jadwal kosong</button>
                            <a href="{{ $tujuanReservasi('grooming') }}" class="btn-kuning px-6 py-3">Reservasi grooming</a>
                        </div>
                    </div>
                </div>
            </div>
        </article>

        {{-- 02 Pet Hotel --}}
        @if ($hotel)
            <article class="border-b border-ink">
                <button type="button" @click="buka = buka === 2 ? null : 2" :aria-expanded="buka === 2" class="grid w-full items-center gap-4 py-8 text-left md:grid-cols-[1fr_1.2fr_auto]">
                    <span class="flex items-end gap-3"><span class="text-sm">02</span><span class="font-display text-4xl font-bold sm:text-5xl">Pet Hotel</span></span>
                    <span>
                        <span class="block text-stone-600">Titip anabul saat kamu bepergian. Ada waktu main pagi &amp; sore.</span>
                        <span class="mt-3 flex flex-wrap gap-2 text-sm font-semibold"><span class="rounded-full border border-ink px-3 py-1">Anjing</span><span class="rounded-full border border-ink px-3 py-1">Kucing</span><span class="rounded-full border border-ink px-3 py-1">Harian</span></span>
                    </span>
                    <span class="flex items-center gap-5">
                        <span class="text-right"><span class="block text-sm text-stone-500">Mulai dari</span><span class="text-4xl font-semibold">{{ number_format($hotel->hargaMulai(), 0, ',', '.') }}/<span class="text-base">hari</span></span></span>
                        <span class="grid h-14 w-14 place-items-center rounded-full bg-ink text-white"><x-ikon nama="tambah" class="h-7 w-7" x-show="buka !== 2"/><x-ikon nama="kurang" class="h-7 w-7" x-show="buka === 2"/></span>
                    </span>
                </button>
                <div x-show="buka === 2" x-cloak class="pb-8">
                    <div class="kartu grid gap-8 p-8 md:grid-cols-3">
                        <div>
                            <p class="label-kecil">Harga per hari</p>
                            <p class="mt-3 text-stone-400">Anjing</p>
                            <ul>
                                @foreach ([['small', 'Small', 'di bawah 4 kg'], ['medium', 'Medium', '4 – 10 kg'], ['large', 'Large', 'di atas 10 kg']] as [$u, $l, $k])
                                    <li class="flex items-center justify-between border-b border-garis py-4"><span><span class="block">{{ $l }}</span><span class="text-xs text-stone-400">{{ $k }}</span></span><span class="text-2xl font-semibold">{{ number_format($hotel->{'harga_' . $u}, 0, ',', '.') }}</span></li>
                                @endforeach
                            </ul>
                            <p class="mt-4 text-stone-400">Kucing</p>
                            <p class="flex items-center justify-between border-b border-garis py-4"><span>Semua ukuran</span><span class="text-2xl font-semibold">{{ number_format($hotel->harga_kucing, 0, ',', '.') }}</span></p>
                        </div>
                        <div>
                            <p class="label-kecil">Sudah termasuk</p>
                            <ul class="mt-3 space-y-3">@foreach ($hotel->daftarIsi() as $isi)<li class="flex gap-3"><x-ikon nama="centang" class="h-5 w-5"/>{{ $isi }}</li>@endforeach</ul>
                        </div>
                        <div>
                            <p class="label-kecil">Syarat penitipan</p>
                            <ul class="mt-3 space-y-3">@foreach ((array) $hotel->syarat as $s)<li class="flex gap-3"><x-ikon nama="info" class="h-5 w-5"/>{{ $s }}</li>@endforeach</ul>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-garis pt-6 md:col-span-3">
                            <p class="text-sm text-stone-600">DP {{ $hotel->dpPersenEfektif() }}% untuk mengunci jadwal. Sisanya dibayar di tempat.</p>
                            <div class="flex flex-wrap gap-3">
                                <button type="button" @click="tampil('pet_hotel')" class="btn-hitam px-6 py-3">Cek kandang kosong</button>
                                <a href="{{ $tujuanReservasi('pet_hotel') }}" class="btn-kuning px-6 py-3">Reservasi pet hotel</a>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-4 rounded-full border border-ink px-5 py-3">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-hugo-soft"><x-ikon nama="toko"/></span>
            <span class="flex-1"><span class="block text-sm font-semibold">Pakan dan Perlengkapan Hewan</span><span class="text-xs text-stone-500">Belanja kebutuhan harian anabul, gratis ongkir area {{ config('hugo.kota') }} min. {{ Format::rupiah(config('hugo.gratis_ongkir_min', 150000)) }}.</span></span>
            <a href="{{ Toko::tautan('shopee') }}" target="_blank" rel="noopener" class="btn btn-kecil bg-orange-500 text-white">Shopee</a>
            <a href="{{ Toko::tautan('tiktok') }}" target="_blank" rel="noopener" class="btn btn-kecil bg-ink text-white">TikTok Shop</a>
            <a href="{{ Toko::tautan('whatsapp') }}" target="_blank" rel="noopener" class="btn btn-kecil bg-emerald-500 text-white">WhatsApp</a>
        </div>
    </section>

    {{-- CARA RESERVASI --}}
    <section id="cara-reservasi" class="scroll-mt-16 bg-ink py-20 text-white">
        <div class="mx-auto grid max-w-[1200px] gap-12 px-5 lg:grid-cols-2">
            <div>
                <p class="label-kecil text-white/60">Cara reservasi</p>
                <h2 class="mt-3 font-display text-4xl font-bold leading-tight text-hugo">Dirawat tuntas,<br>dilaporkan jelas.</h2>
                <p class="mt-4 max-w-md text-white/70">Setiap layanan dimulai dari cek kesehatan dan ditutup dengan laporan, supaya kamu tahu persis apa saja yang dilakukan.</p>
                <ol class="mt-8 max-w-md space-y-3">
                    @foreach (['Buat akun & isi data anabul', 'Pilih layanan, tanggal & jam kosong', 'Isi skrining singkat & setujui syarat', 'Bayar DP via QRIS / transfer, upload bukti', 'Terima Healthy Report Card setelah selesai'] as $i => $l)
                        <li class="flex items-center gap-3 rounded-xl bg-hugo px-4 py-2.5 text-sm font-semibold text-ink"><span class="grid h-6 w-6 place-items-center rounded-full bg-white text-xs">{{ $i + 1 }}</span>{{ $l }}</li>
                    @endforeach
                </ol>
                <a href="{{ $tujuanReservasi() }}" class="btn-kuning mt-8 px-6 py-3">Mulai reservasi</a>
            </div>
            <div class="relative">
                <div class="mx-auto max-w-sm rotate-2 rounded-3xl border-4 border-hugo bg-cream p-6 text-ink shadow-2xl">
                    <p class="font-display text-2xl font-extrabold text-hugo-tua">HEALTHY REPORT CARD</p>
                    <div class="mt-4 flex items-center gap-4 rounded-2xl bg-hugo-soft p-4">
                        <x-avatar-anabul jenis="kucing" class="h-16 w-16"/>
                        <div><p class="text-xl font-bold">Momo</p><p class="text-xs">Kucing · Persia · 3,8 kg</p></div>
                    </div>
                    <ul class="mt-4 grid grid-cols-2 gap-2 text-xs">
                        @foreach (['Cek telinga & kutu', 'Potong kuku', 'Kondisi kulit', 'Blow dry & sisir'] as $c)<li class="flex items-center gap-1.5"><x-ikon nama="centang-bulat" class="h-4 w-4 text-emerald-700"/>{{ $c }}</li>@endforeach
                    </ul>
                    <p class="mt-4 rounded-xl bg-white p-3 text-xs"><b>Catatan groomer:</b> Momo kooperatif, telinga bersih, bulu sedikit kusut di bagian perut.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- GALERI / FASILITAS HUGO --}}
    <section id="galeri" class="mx-auto max-w-[1000px] scroll-mt-20 px-5 py-20"
             x-data="galeriFasilitas(@js($foto->pluck('kategori')), @js(collect($fasilitas)->map(fn ($f) => $f[0])))">
        <h2 class="sr-only">Fasilitas {{ Toko::nama() }}</h2>
        @if ($foto->isEmpty())
            <p class="text-center text-stone-500">Foto fasilitas segera hadir.</p>
        @else
            {{-- Bingkai foto utama --}}
            <div class="relative aspect-[4/3] overflow-hidden rounded-3xl border border-ink/80 bg-cream-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-hugo sm:aspect-[16/10]"
                 tabindex="0" role="region" aria-roledescription="carousel" aria-label="Foto fasilitas, gunakan panah kiri/kanan untuk berpindah"
                 @keydown.arrow-left.prevent="geser(-1)" @keydown.arrow-right.prevent="geser(1)">
                @foreach ($foto as $i => $g)
                    <div x-show="aktif === {{ $i }}" @if ($i > 0) x-cloak @endif x-transition.opacity.duration.400ms class="absolute inset-0">
                        @if ($g->url())
                            <img src="{{ $g->url() }}" alt="{{ $g->judul }}" class="h-full w-full object-cover" @if ($i > 0) loading="lazy" @endif>
                        @else
                            <x-foto-placeholder :kategori="$g->kategori" :judul="$g->judul"/>
                        @endif
                    </div>
                @endforeach
                <span class="absolute left-4 top-4 rounded-full border border-ink bg-white px-3.5 py-1.5 text-xs font-semibold">Fasilitas Hugo</span>
                <span class="absolute right-4 top-4 rounded-full border border-ink bg-hugo px-3.5 py-1.5 text-xs font-semibold" x-text="label[kat] + ' ' + posisi + '/' + jumlah" aria-live="polite"></span>
                <button type="button" @click="geser(-1)" class="absolute left-4 top-1/2 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-full border border-ink bg-white transition hover:bg-hugo-soft" aria-label="Foto sebelumnya"><x-ikon nama="panah-kiri" class="h-5 w-5"/></button>
                <button type="button" @click="geser(1)" class="absolute right-4 top-1/2 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-full border border-ink bg-white transition hover:bg-hugo-soft" aria-label="Foto berikutnya"><x-ikon nama="panah-kanan" class="h-5 w-5"/></button>
                <span class="absolute bottom-5 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full border-2 border-ink bg-hugo px-8 py-2 font-display text-2xl font-bold sm:text-4xl" x-text="label[kat]"></span>
            </div>

            {{-- Filter kategori + lihat semua --}}
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    @foreach ($fasilitas as $k => [$label])
                        <button type="button" @click="pilihKat('{{ $k }}')" @disabled($jumlahKat[$k] === 0)
                                :class="kat === '{{ $k }}' ? 'border-ink bg-hugo' : 'border-ink'" :aria-pressed="kat === '{{ $k }}'"
                                class="pil disabled:cursor-not-allowed disabled:opacity-40">{{ $label }} ({{ $jumlahKat[$k] }})</button>
                    @endforeach
                </div>
                <button type="button" @click="semua = true" class="pil border-ink">Lihat semua foto ({{ $foto->count() }})</button>
            </div>

            {{-- Strip thumbnail per kategori --}}
            <div class="mt-4 flex items-center gap-2 overflow-x-auto pb-1">
                @foreach ($fasilitas as $k => $f)
                    @continue($jumlahKat[$k] === 0)
                    @if ($adaGrup ?? false)
                        <span class="mx-2 h-8 w-px shrink-0 bg-ink/40" aria-hidden="true"></span>
                    @endif
                    @php($adaGrup = true)
                    @foreach ($foto->filter(fn ($g) => $g->kategori === $k)->take($thumbMaks) as $i => $g)
                        <button type="button" @click="aktif = {{ $i }}" :class="aktif === {{ $i }} ? 'border-ink' : 'border-transparent opacity-70 hover:opacity-100'"
                                class="h-12 w-16 shrink-0 overflow-hidden rounded-lg border-2 transition" aria-label="Tampilkan foto: {{ $g->judul }}">
                            @if ($g->url())
                                <img src="{{ $g->url() }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <x-foto-placeholder :kategori="$g->kategori" :judul="$g->judul"/>
                            @endif
                        </button>
                    @endforeach
                @endforeach
                <span class="label-kecil ml-auto shrink-0 pl-4 text-stone-500">{{ $thumbTampil }} dari {{ $foto->count() }} ditampilkan</span>
            </div>
        @endif

        {{-- Penjelasan kategori aktif --}}
        @foreach ($fasilitas as $k => [$label, $nomor, $headline, $paragraf, $poin])
            <div x-show="(kat ?? 'grooming') === '{{ $k }}'" @if (! $loop->first) x-cloak @endif class="mt-12 grid items-start gap-8 md:grid-cols-2">
                <div>
                    <p class="font-display text-3xl font-bold uppercase sm:text-4xl">{{ $nomor }}</p>
                    <p class="mt-3 text-lg font-semibold leading-snug">{{ $headline }}</p>
                    <p class="mt-3 text-sm leading-relaxed text-stone-500">{{ $paragraf }}</p>
                </div>
                <ul class="space-y-3">
                    @foreach ($poin as $p)
                        <li class="flex items-center gap-3 rounded-full border border-ink bg-white px-4 py-3 text-sm font-medium">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-ink text-white"><x-ikon nama="centang" class="h-3.5 w-3.5"/></span>{{ $p }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        {{-- Modal semua foto --}}
        <div x-show="semua" x-cloak x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-ink/50 p-4" @keydown.escape.window="semua = false">
            <div class="max-h-[85vh] w-full max-w-4xl overflow-y-auto rounded-3xl bg-white p-6" @click.outside="semua = false" role="dialog" aria-modal="true" aria-label="Semua foto fasilitas">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-xl font-semibold">Semua foto fasilitas ({{ $foto->count() }})</h3>
                    <button type="button" @click="semua = false" aria-label="Tutup"><x-ikon nama="silang"/></button>
                </div>
                @foreach ($fasilitas as $k => [$label])
                    @continue($jumlahKat[$k] === 0)
                    <p class="label-kecil mt-6">{{ $label }} ({{ $jumlahKat[$k] }})</p>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($foto->filter(fn ($g) => $g->kategori === $k) as $i => $g)
                            <button type="button" @click="aktif = {{ $i }}; semua = false" class="group overflow-hidden rounded-2xl border border-garis text-left">
                                <span class="block aspect-[4/3] overflow-hidden">
                                    @if ($g->url())
                                        <img src="{{ $g->url() }}" alt="{{ $g->judul }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                                    @else
                                        <x-foto-placeholder :kategori="$g->kategori" :judul="$g->judul"/>
                                    @endif
                                </span>
                                <span class="block px-3 py-2 text-sm font-semibold">{{ $g->judul }}</span>
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- TESTIMONI --}}
    <section id="testimoni" class="scroll-mt-16 bg-white py-20">
        <div class="mx-auto max-w-[1200px] px-5">
            <p class="label-kecil text-center">Apa yang mereka katakan tentang Hugo?</p>
            <h2 class="mt-3 text-center text-3xl font-semibold sm:text-4xl">Cerita kecil dari pawrents Hugo</h2>
            <p class="mt-2 text-center text-stone-500">Setiap anabul punya ceritanya sendiri setelah pulang dari sini.</p>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($testimoni as $t)
                    <article class="flex flex-col rounded-3xl border border-garis bg-cream p-5">
                        <header class="flex items-center gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($t->nama_pemilik, 0, 1)) }}</span>
                            <span class="flex-1"><span class="block text-sm font-semibold">{{ $t->nama_pemilik }}</span><span class="text-xs text-stone-400">Ulasan Google · {{ $t->nama_hewan }} ({{ ucfirst($t->jenis_hewan) }})</span></span>
                        </header>
                        <div class="mt-3 flex items-center gap-2">
                            <span class="flex text-hugo" aria-label="Rating {{ $t->rating }} dari 5">@for ($b = 1; $b <= 5; $b++)<svg viewBox="0 0 20 20" @class(['h-4 w-4', 'fill-current' => $b <= $t->rating, 'fill-stone-300' => $b > $t->rating]) aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.5 7.7l5.9-.9z"/></svg>@endfor</span>
                            <span class="badge badge-tanpa-titik bg-white text-ink">{{ $t->labelLayanan() }}</span>
                        </div>
                        @if ($t->fotoUrl())<img src="{{ $t->fotoUrl() }}" alt="{{ $t->nama_hewan }}" class="mt-3 w-full rounded-xl">@endif
                        <p class="mt-3 text-sm leading-relaxed text-stone-700">{{ $t->ulasan }}</p>
                    </article>
                @endforeach
            </div>
            <p class="mt-6 text-center text-xs text-stone-400">* Nama pelanggan disingkat demi privasi. <a href="{{ Toko::tautan('maps') }}" target="_blank" rel="noopener" class="font-semibold underline">Lihat semua ulasan di Google Maps</a></p>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="mx-auto max-w-[1200px] scroll-mt-20 px-5 py-20" x-data="{ kat: @js(array_key_first($faq)), buka: 0 }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-kecil">Pertanyaan umum | FAQ</p>
                <h2 class="mt-2 text-3xl font-semibold leading-tight sm:text-4xl">Hal yang sering ditanyakan oleh pawrents</h2>
            </div>
            <p class="max-w-xs text-sm text-stone-500">Buat akun, pilih layanan dan jadwal, lalu bayar DP dan upload buktinya. Status reservasi bisa dipantau dari dashboard.</p>
        </div>
        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ($faq as $k => $isi)
                <button type="button" @click="kat = @js($k); buka = 0" :class="kat === @js($k) && 'pil-aktif'" class="pil">{{ $k }} ({{ count($isi) }})</button>
            @endforeach
        </div>
        @foreach ($faq as $k => $isi)
            <div x-show="kat === @js($k)" class="mt-6 grid gap-x-10 md:grid-cols-2">
                @foreach ($isi as $j => [$q, $a])
                    <div class="border-b border-garis py-5">
                        <button type="button" @click="buka = buka === {{ $j }} ? null : {{ $j }}" :aria-expanded="buka === {{ $j }}" class="flex w-full items-start justify-between gap-4 text-left font-semibold">
                            {{ $q }}
                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border border-ink"><x-ikon nama="tambah" class="h-4 w-4" x-show="buka !== {{ $j }}"/><x-ikon nama="kurang" class="h-4 w-4" x-show="buka === {{ $j }}"/></span>
                        </button>
                        <p x-show="buka === {{ $j }}" class="mt-3 text-sm leading-relaxed text-stone-600">{{ $a }}</p>
                    </div>
                @endforeach
            </div>
        @endforeach
        <div class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-full border border-ink px-6 py-3">
            <span><span class="block text-sm font-semibold">Masih punya pertanyaan terkait {{ Toko::nama() }}?</span><span class="text-xs text-stone-500">Hubungi kami untuk pertanyaan lebih lanjut</span></span>
            <a href="{{ Toko::wa('Halo Hugo Petshop, saya mau bertanya.') }}" target="_blank" rel="noopener" class="btn btn-kecil bg-emerald-500 text-white">WhatsApp <x-ikon nama="panah-serong" class="h-4 w-4"/></a>
        </div>
    </section>

    {{-- CTA --}}
    <section class="bg-hugo-soft/50 py-14">
        <div class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-6 px-5">
            <div>
                <p class="label-kecil text-hugo-tua">Datang &amp; reservasi</p>
                <h2 class="mt-2 font-display text-3xl font-bold text-hugo-tua">Kapan terakhir kali<br>anabul kamu pulang wangi?</h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="button" @click="tampil('grooming')" class="btn-kuning px-6 py-3">Cek jadwal kosong</button>
                <a href="{{ Toko::wa('Halo Hugo Petshop, saya mau reservasi.') }}" target="_blank" rel="noopener" class="btn bg-emerald-500 px-6 py-3 text-white">Tanya via WhatsApp</a>
            </div>
        </div>
    </section>
</main>

{{-- KONTAK / FOOTER --}}
<footer id="kontak" class="scroll-mt-16 bg-ink py-16 text-white">
    <div class="mx-auto grid max-w-[1200px] gap-10 px-5 md:grid-cols-3">
        <div>
            <div class="flex items-center gap-2"><x-brand-logo class="h-10 w-10"/><span class="text-lg font-semibold">{{ Toko::nama() }}</span></div>
            <p class="mt-4 text-sm text-white/70">Pet shop dan grooming untuk anjing &amp; kucing di {{ config('hugo.kota') }}. Dirawat dengan tangan yang lembut, dipesan cukup dari rumah.</p>
            <dl class="mt-6 space-y-4 text-sm">
                <div><dt class="label-kecil text-white/50">Alamat</dt><dd class="mt-1">{{ Toko::alamat() }}</dd></div>
                <div><dt class="label-kecil text-white/50">WhatsApp</dt><dd class="mt-1"><a href="{{ Toko::tautan('whatsapp') }}" target="_blank" rel="noopener" class="hover:underline">{{ Toko::telepon() }}</a></dd></div>
                @if (Toko::email())<div><dt class="label-kecil text-white/50">Email</dt><dd class="mt-1"><a href="mailto:{{ Toko::email() }}" class="hover:underline">{{ Toko::email() }}</a></dd></div>@endif
            </dl>
        </div>
        <div class="rounded-2xl bg-white/5 p-6">
            <div class="flex items-center justify-between"><p class="font-semibold">Jam Buka</p><span class="rounded-full bg-hugo px-3 py-1 text-[10px] font-bold uppercase text-ink">Buka hari ini</span></div>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between border-b border-white/10 pb-3"><dt class="text-white/60">Senin – Sabtu</dt><dd>09.00 – 20.00 WIB</dd></div>
                <div class="flex justify-between border-b border-white/10 pb-3"><dt class="text-white/60">Minggu</dt><dd>09.00 – 17.00 WIB</dd></div>
                <div class="flex justify-between text-hugo"><dt>Grooming</dt><dd>Reservasi terakhir {{ str_replace(':', '.', substr($jadwal->last_slot_weekday, 0, 5)) }} (Minggu {{ str_replace(':', '.', substr($jadwal->last_slot_sunday, 0, 5)) }})</dd></div>
            </dl>
            <a href="{{ Toko::tautan('maps') }}" target="_blank" rel="noopener" class="mt-5 flex items-center gap-2 rounded-xl bg-white p-4 text-sm font-semibold text-ink"><x-ikon nama="peta"/>Lihat di Google Maps <x-ikon nama="panah-serong" class="ml-auto h-4 w-4"/></a>
        </div>
        <div>
            <p class="font-semibold">Terhubung dengan Hugo</p>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($tautan as $k => [$l, $ikon])
                    <a href="{{ Toko::tautan($k) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-white/20 px-3.5 py-2 text-xs font-semibold hover:bg-white hover:text-ink"><x-ikon :nama="$ikon" class="h-4 w-4"/>{{ $l }}</a>
                @endforeach
            </div>
            <a href="{{ $tujuanReservasi() }}" class="btn-kuning mt-6">Reservasi Sekarang</a>
            <p class="label-kecil mt-8 text-white/50">Menu</p>
            <nav class="mt-2 flex flex-wrap gap-4 text-sm">@foreach ($nav as $id => $label)<a href="#{{ $id }}" class="hover:underline">{{ $label }}</a>@endforeach</nav>
        </div>
    </div>
    <p class="mx-auto mt-12 max-w-[1200px] border-t border-white/10 px-5 pt-6 text-xs text-white/50">&copy; {{ date('Y') }} {{ Toko::nama() }} {{ config('hugo.kota') }}. Dirawat dengan sepenuh hati.</p>
</footer>

{{-- MODAL KETERSEDIAAN --}}
<div x-show="terbuka" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-ink/50 p-4" @keydown.escape.window="terbuka = false">
    <div class="w-full max-w-2xl rounded-3xl bg-white p-6" @click.outside="terbuka = false" role="dialog" aria-modal="true">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold" x-text="mode === 'grooming' ? 'Jadwal grooming kosong' : 'Kandang Pet Hotel kosong'"></h2>
                <p class="text-sm text-stone-500">Hari ini &amp; besok · diperbarui langsung dari sistem.</p>
            </div>
            <button type="button" @click="terbuka = false" aria-label="Tutup"><x-ikon nama="silang"/></button>
        </div>
        <p x-show="memuat" class="mt-6 text-sm text-stone-500">Memuat…</p>
        <p x-show="galat" class="mt-6 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800" x-text="galat"></p>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <template x-for="h in hari" :key="h.label">
                <div class="rounded-2xl border border-garis p-4">
                    <p class="font-semibold" x-text="h.label"></p>
                    <p class="text-xs text-stone-400" x-text="h.tanggal"></p>
                    <template x-if="mode === 'grooming'">
                        <div class="mt-3">
                            <p x-show="h.grooming_tutup" class="text-sm text-stone-500">Grooming tutup.</p>
                            <div x-show="!h.grooming_tutup" class="grid grid-cols-3 gap-1.5">
                                <template x-for="s in h.slot" :key="s.label">
                                    <span :class="s.sisa > 0 ? 'border-garis bg-white' : 'border-dashed border-garis bg-cream-100 text-stone-400'" class="rounded-lg border px-2 py-1.5 text-center text-xs">
                                        <b class="block" x-text="s.label"></b><span x-text="s.status"></span>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template x-if="mode === 'pet_hotel'">
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between rounded-xl bg-cream-100 px-3 py-2"><dt>Kandang kucing</dt><dd class="font-semibold" x-text="h.kucing === null ? 'Tutup' : h.kucing + ' sisa'"></dd></div>
                            <div class="flex justify-between rounded-xl bg-cream-100 px-3 py-2"><dt>Kandang anjing</dt><dd class="font-semibold" x-text="h.anjing === null ? 'Tutup' : h.anjing + ' sisa'"></dd></div>
                        </dl>
                    </template>
                </div>
            </template>
        </div>
        <div class="mt-6 flex justify-end">
            <a :href="mode === 'grooming' ? @js($tujuanReservasi('grooming')) : @js($tujuanReservasi('pet_hotel'))" class="btn-kuning px-6 py-3">Reservasi sekarang</a>
        </div>
    </div>
</div>
</body>
</html>
