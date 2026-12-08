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
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ Toko::nama() }} · Grooming & Pet Hotel {{ config('hugo.kota') }}</title>
    <meta name="description" content="Grooming & pet hotel kucing dan anjing di {{ config('hugo.kota') }}. Cek jadwal kosong, reservasi online, bayar DP, dan dapatkan Healthy Report Card.">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="cekJadwal(@js(route('landing.ketersediaan', [], false)))" class="min-h-screen">

{{-- NAVBAR --}}
<header x-data="{ menu: false }" class="sticky top-0 z-40 border-b border-garis/70 bg-cream/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-[1200px] items-center gap-6 px-5">
        <a href="#beranda" class="flex items-center gap-2"><x-logo class="h-9 w-9"/><span class="font-semibold uppercase tracking-wide">{{ Toko::nama() }}</span></a>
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
        <p class="label-kecil">Petshop &amp; grooming {{ config('hugo.kota') }}</p>
        <h1 class="mx-auto mt-4 max-w-3xl font-display text-4xl font-bold leading-[1.05] tracking-tight sm:text-6xl">Sentuhan lembut, bulu sehat, anabul bahagia.</h1>
        <p class="mx-auto mt-5 max-w-xl text-stone-600">Grooming yang teliti dan pemantauan kesehatan digital supaya anabul kesayanganmu tetap sehat, bersih, dan ceria.</p>
        <div class="mt-7 flex justify-center gap-3">
            <a href="#layanan" class="btn-kuning">Lihat layanan</a>
            <a href="#galeri" class="btn-garis">Lihat fasilitas</a>
        </div>
        <div class="relative mx-auto mt-10 aspect-[16/7] max-w-5xl overflow-hidden rounded-[2rem] border-4 border-hugo">
            @include('layouts._ilustrasi-auth', ['id' => 'hero'])
            <div class="absolute bottom-4 left-1/2 flex -translate-x-1/2 flex-wrap justify-center gap-2 rounded-full bg-white/95 p-1.5 text-xs font-semibold shadow-kartu">
                <span class="rounded-full bg-ink px-4 py-2 text-white">Grooming</span>
                <span class="rounded-full border border-garis px-4 py-2">Penitipan</span>
                <span class="hidden rounded-full border border-garis px-4 py-2 sm:inline">Produk &amp; Pakan</span>
                <span class="rounded-full bg-hugo px-4 py-2">Gratis Ongkir {{ config('hugo.kota') }}</span>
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
                    <div>
                        <p class="label-kecil">Sudah termasuk</p>
                        <ul class="mt-3 space-y-3">
                            @foreach ($grooming->flatMap->daftarIsi()->unique()->take(8) as $isi)
                                <li class="flex gap-3"><x-ikon nama="centang" class="h-5 w-5"/>{{ $isi }}</li>
                            @endforeach
                        </ul>
                    </div>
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
                        <p class="text-sm text-stone-600">DP {{ $gMin ? Format::rupiah(\App\Support\Tarif::dp($gMin->harga, $gMin->dpPersenEfektif())) : '' }} untuk mengunci jadwal. Sisanya dibayar di tempat.</p>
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
                            <p class="text-sm text-stone-600">DP mulai {{ Format::rupiah(\App\Support\Tarif::dp($hotel->hargaMulai(), $hotel->dpPersenEfektif())) }}/hari untuk mengunci kandang. Sisanya dibayar saat penjemputan. Check-out lewat 12.00 dihitung +1 hari.</p>
                            <div class="flex flex-wrap gap-3">
                                <button type="button" @click="tampil('pet_hotel')" class="btn-hitam px-6 py-3">Cek kandang kosong</button>
                                <a href="{{ $tujuanReservasi('pet_hotel') }}" class="btn-kuning px-6 py-3">Reservasi Pet Hotel</a>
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

    {{-- GALERI --}}
    <section id="galeri" class="mx-auto max-w-[1200px] scroll-mt-20 px-5 py-20" x-data="{ kat: 'semua' }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-kecil">Galeri fasilitas</p>
                <h2 class="mt-2 text-3xl font-semibold sm:text-4xl">Intip tempat anabulmu dirawat.</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="kat = 'semua'" :class="kat === 'semua' && 'pil-aktif'" class="pil">Semua ({{ $galeri->count() }})</button>
                @foreach (\App\Models\Gallery::KATEGORI as $k => $l)
                    <button type="button" @click="kat = '{{ $k }}'" :class="kat === '{{ $k }}' && 'pil-aktif'" class="pil">{{ $l }} ({{ $galeri->where('kategori', $k)->count() }})</button>
                @endforeach
            </div>
        </div>
        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
            @forelse ($galeri as $g)
                <figure x-show="kat === 'semua' || kat === '{{ $g->kategori }}'" class="group overflow-hidden rounded-2xl border border-garis bg-white">
                    <div class="aspect-[4/3] overflow-hidden">
                        @if ($g->url())
                            <img src="{{ $g->url() }}" alt="{{ $g->judul }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                        @else
                            <x-foto-placeholder :kategori="$g->kategori" :judul="$g->judul"/>
                        @endif
                    </div>
                    <figcaption class="flex items-center justify-between gap-2 px-4 py-3 text-sm"><span class="font-semibold">{{ $g->judul }}</span><span class="text-xs text-stone-400">{{ $g->labelKategori() }}</span></figcaption>
                </figure>
            @empty
                <p class="col-span-full text-center text-stone-500">Foto fasilitas segera hadir.</p>
            @endforelse
        </div>
    </section>

    {{-- TESTIMONI --}}
    <section id="testimoni" class="scroll-mt-16 bg-white py-20">
        <div class="mx-auto max-w-[1200px] px-5">
            <p class="label-kecil text-center">Apa yang mereka katakan tentang Hugo?</p>
            <h2 class="mt-3 text-center text-3xl font-semibold sm:text-4xl">Cerita kecil dari pawrents Hugo</h2>
            <p class="mt-2 text-center text-stone-500">Setiap anabul punya ceritanya sendiri setelah pulang dari sini.</p>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($testimoni as $i => $t)
                    <article class="overflow-hidden rounded-3xl border border-garis bg-cream">
                        <header class="flex items-center gap-3 border-b border-garis bg-white px-4 py-3">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-ink text-xs font-bold text-white">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span><span class="block text-sm font-semibold">{{ $t->nama_pemilik }} &amp; {{ $t->nama_hewan }}</span><span class="text-xs text-stone-400">{{ ucfirst($t->jenis_hewan) }} · via WhatsApp</span></span>
                        </header>
                        <div class="space-y-3 bg-[#EFE9DF] p-4">
                            @if ($t->fotoUrl())<img src="{{ $t->fotoUrl() }}" alt="{{ $t->nama_hewan }}" class="w-3/4 rounded-xl">@endif
                            @foreach ((array) $t->percakapan as $c)
                                <div @class(['max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm', 'bg-white' => ($c['dari'] ?? '') !== 'hugo', 'ml-auto bg-hugo-muda' => ($c['dari'] ?? '') === 'hugo'])>
                                    {{ $c['teks'] }}<span class="mt-1 block text-right text-[10px] text-stone-500">{{ $c['jam'] ?? '' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="mt-6 text-center text-xs text-stone-400">* Nama dan nomor telepon disamarkan demi privasi. Seluruh testimoni ditampilkan atas izin pelanggan.</p>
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
            <div class="flex items-center gap-2"><x-logo class="h-10 w-10"/><span class="text-lg font-semibold">{{ Toko::nama() }}</span></div>
            <p class="mt-4 text-sm text-white/70">Pet shop dan grooming untuk anjing &amp; kucing di {{ config('hugo.kota') }}. Dirawat dengan tangan yang lembut, dipesan cukup dari rumah.</p>
            <dl class="mt-6 space-y-4 text-sm">
                <div><dt class="label-kecil text-white/50">Alamat</dt><dd class="mt-1">{{ Toko::alamat() }}</dd></div>
                <div><dt class="label-kecil text-white/50">WhatsApp</dt><dd class="mt-1"><a href="{{ Toko::tautan('whatsapp') }}" target="_blank" rel="noopener" class="hover:underline">{{ Toko::telepon() }}</a></dd></div>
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
