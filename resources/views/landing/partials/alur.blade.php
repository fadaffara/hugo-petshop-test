@use('App\Support\ReservasiLink')

<section id="alur" class="scroll-mt-20 bg-bubble py-20">
    <div class="mx-auto max-w-6xl px-5">
        <h2 class="max-w-2xl font-display text-3xl font-extrabold leading-tight tracking-tight text-lagoon sm:text-4xl">
            Dari buat akun sampai laporan perawatan, empat langkah
        </h2>

        <ol class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-8">
            @foreach ([
                ['Buat akun dan tambah anabul', 'Daftar gratis, lalu simpan profil hewan Anda: ras, umur, berat badan, status vaksin, dan kebiasaannya.'],
                ['Pilih layanan dan jadwal', 'Jam grooming dan kandang Pet Hotel dicek langsung. Ringkasan biaya menampilkan DP 50% yang harus dibayar.'],
                ['Bayar DP lewat QRIS', 'Scan QRIS toko dan unggah foto bukti transfer dalam 1 jam. Bukti yang sudah diunggah aman menunggu verifikasi admin.'],
                ['Datang dan terima laporan', 'Setelah admin mengonfirmasi DP, datang sesuai jadwal. Selesai dirawat, unduh Healthy Report Card dari dashboard Anda.'],
            ] as $i => [$judul, $isi])
                <li>
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-lagoon font-display text-xl font-extrabold text-white">{{ $i + 1 }}</span>
                    <h3 class="mt-4 font-display text-lg font-bold text-ink">{{ $judul }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink/75">{{ $isi }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-12">
            <a href="{{ ReservasiLink::mulai() }}"
               class="inline-block rounded-full bg-pawpad px-7 py-3.5 font-bold text-white hover:bg-pawpad-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pawpad focus-visible:ring-offset-2">
                Mulai reservasi
            </a>
        </div>
    </div>
</section>
