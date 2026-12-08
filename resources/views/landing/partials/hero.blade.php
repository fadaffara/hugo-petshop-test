@use('App\Support\ReservasiLink')
@use('App\Support\WhatsAppLink')

<section id="atas" class="mx-auto grid max-w-6xl items-center gap-14 px-5 pb-20 pt-12 lg:grid-cols-[1.1fr_0.9fr] lg:pb-28 lg:pt-20">
    <div>
        <h1 class="font-display text-[2.6rem] font-extrabold leading-[1.04] tracking-tight text-lagoon sm:text-6xl">
            Grooming dan Pet Hotel dengan laporan perawatan di setiap kunjungan
        </h1>
        <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink/80">
            Buat akun, simpan profil anabul Anda, pilih jadwal, lalu bayar DP 50% lewat QRIS.
            Admin memeriksa bukti transfer Anda dan jadwal pun terkunci.
        </p>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ ReservasiLink::mulai() }}"
               class="rounded-full bg-pawpad px-7 py-3.5 font-bold text-white hover:bg-pawpad-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pawpad focus-visible:ring-offset-2">
                Reservasi
            </a>
            <a href="#layanan"
               class="rounded-full border-2 border-lagoon px-7 py-3.5 font-bold text-lagoon hover:bg-lagoon hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon focus-visible:ring-offset-2">
                Lihat paket dan harga
            </a>
        </div>

        {{-- WhatsApp hanya untuk konsultasi sebelum daftar atau memesan --}}
        <p class="mt-4 text-sm text-ink/75">
            Masih ragu memilih paket?
            <a href="{{ WhatsAppLink::konsultasi() }}" target="_blank" rel="noopener" class="font-bold text-lagoon underline underline-offset-4 hover:text-lagoon-700">Konsultasi dulu lewat WhatsApp</a>
        </p>

        <ul class="mt-10 space-y-3 text-sm font-semibold text-ink/80">
            @foreach ([
                'DP 50% dibayar lewat QRIS, bukti transfer diunggah langsung di akun Anda',
                'DP yang belum dibayar dalam 1 jam dibatalkan otomatis dan kuota dilepas',
                'Setiap perawatan dicatat dan bisa diunduh sebagai Healthy Report Card',
            ] as $poin)
                <li class="flex items-start gap-3">
                    <svg viewBox="0 0 20 20" class="mt-0.5 h-5 w-5 shrink-0 text-lagoon" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/>
                    </svg>
                    {{ $poin }}
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Contoh Healthy Report Card: elemen visual utama halaman --}}
    <figure class="relative mx-auto w-full max-w-md rotate-[2deg] motion-reduce:rotate-0" aria-label="Contoh Healthy Report Card">
        <div class="rounded-sm bg-butter p-6 shadow-[0_18px_40px_-12px_rgba(15,76,92,0.45)] sm:p-7">
            <div class="flex items-start justify-between gap-4 border-b-2 border-dashed border-lagoon/30 pb-4">
                <div>
                    <p class="font-display text-xl font-extrabold text-lagoon">Healthy Report Card</p>
                    <p class="text-sm text-ink/70">{{ config('hugo.nama') }}</p>
                </div>
                <span class="rounded-full bg-lagoon px-3 py-1 text-xs font-bold text-white">Contoh</span>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                <div>
                    <dt class="text-ink/70">Nama hewan</dt>
                    <dd class="font-semibold">Mochi, kucing Persia</dd>
                </div>
                <div>
                    <dt class="text-ink/70">Paket</dt>
                    <dd class="font-semibold">Grooming Paket B</dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-ink/70">Pemeriksaan awal</dt>
                    <dd class="font-semibold">Bulu kusut di area leher, telinga bersih, tidak ditemukan kutu.</dd>
                </div>
            </dl>

            <ul class="mt-4 space-y-1.5 text-sm">
                @foreach (['Mandi dengan shampo sesuai jenis bulu', 'Pengeringan dan sisir bulu', 'Potong kuku', 'Bersihkan telinga'] as $item)
                    <li class="flex items-center gap-2.5">
                        <svg viewBox="0 0 20 20" class="h-4 w-4 shrink-0 text-lagoon" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/>
                        </svg>
                        {{ $item }}
                    </li>
                @endforeach
            </ul>

            <div class="mt-5 rounded bg-white/70 p-3 text-sm">
                <p class="font-semibold">Saran perawatan di rumah</p>
                <p class="mt-0.5 text-ink/80">Sisir bulu setiap dua hari supaya tidak kusut lagi.</p>
            </div>
        </div>

        <span class="absolute -bottom-4 -left-3 -rotate-[10deg] rounded-md border-4 border-pawpad bg-white px-4 py-1 font-display text-xl font-extrabold text-pawpad">
            Lunas
        </span>
    </figure>
</section>
