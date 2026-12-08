@use('App\Support\ReservasiLink')
@use('App\Support\Format')
@use('App\Support\Toko')

<section id="layanan" class="scroll-mt-20 bg-white py-20">
    <div class="mx-auto max-w-6xl px-5">
        <h2 class="max-w-2xl font-display text-3xl font-extrabold leading-tight tracking-tight text-lagoon sm:text-4xl">
            Pilih paket sesuai kebutuhan hewan Anda
        </h2>
        <p class="mt-3 max-w-2xl leading-relaxed text-ink/75">
            Grooming dipesan per jam dengan kuota terbatas. Pet Hotel dihitung per hari dan dibatasi jumlah kandang.
            Semua paket cukup dibayar DP {{ Toko::dpPersen() }}% di awal lewat QRIS, sisanya dilunasi di toko setelah layanan selesai.
        </p>

        <div class="mt-12 grid gap-12 lg:grid-cols-12">
            {{-- Grooming: daftar harga --}}
            <div class="lg:col-span-6">
                <h3 class="font-display text-xl font-bold text-ink">Grooming</h3>
                <ul class="mt-4 divide-y divide-lagoon/15 border-y border-lagoon/15">
                    @forelse ($grooming as $s)
                        <li class="flex flex-col gap-4 py-6 sm:flex-row sm:items-center sm:justify-between">
                            <div class="sm:max-w-xs">
                                <p class="font-display text-lg font-bold text-ink">{{ $s->nama_paket }}</p>
                                <p class="mt-1 text-sm leading-relaxed text-ink/75">{{ $s->deskripsi }}</p>
                                <p class="mt-1.5 text-xs font-semibold text-lagoon">
                                    {{ $s->jenis_hewan === 'semua' ? 'Kucing & anjing' : ucfirst($s->jenis_hewan) }}@if ($s->durasi_menit) · sekitar {{ $s->durasi_menit }} menit @endif
                                </p>
                            </div>
                            <div class="flex items-center justify-between gap-5 sm:justify-end">
                                <p class="whitespace-nowrap font-display text-2xl font-extrabold text-lagoon">{{ $s->harga_rupiah }}</p>
                                <a href="{{ ReservasiLink::mulai($s->id) }}"
                                   class="shrink-0 rounded-full border-2 border-lagoon px-5 py-2 text-sm font-bold text-lagoon hover:bg-lagoon hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon focus-visible:ring-offset-2">
                                    Pilih paket
                                </a>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-sm text-ink/70">Paket grooming belum tersedia. Hubungi kami lewat WhatsApp.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Pet Hotel: blok gelap, harga per hari --}}
            <div class="lg:col-span-6">
                <div class="rounded-3xl bg-lagoon p-7 text-white sm:p-9">
                    <h3 class="font-display text-xl font-bold">Pet Hotel</h3>
                    <p class="mt-2 text-sm leading-relaxed text-white/80">
                        Harga per hari (per malam). Hari check-out tidak dihitung: menginap tanggal 5 sampai 8 dihitung 3 hari.
                    </p>

                    <ul class="mt-6 space-y-4">
                        @forelse ($penitipan as $s)
                            <li class="rounded-2xl bg-white/10 p-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <p class="font-semibold">{{ $s->nama_paket }}</p>
                                    @unless ($s->punyaHargaUkuran())
                                        <p class="whitespace-nowrap font-display text-2xl font-extrabold">{{ $s->harga_rupiah }}<span class="ml-1 text-sm font-semibold text-white/75">/ hari</span></p>
                                    @endunless
                                </div>

                                @if ($s->punyaHargaUkuran())
                                    <dl class="mt-3 divide-y divide-white/15 rounded-xl bg-white/10 text-sm">
                                        @foreach ($s->rincianUkuran() as $u)
                                            <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                                <dt class="text-white/85">{{ \App\Support\Tarif::LABEL[$u['ukuran']] }}</dt>
                                                <dd class="whitespace-nowrap font-display text-lg font-extrabold">{{ Format::rupiah($u['harga']) }}<span class="ml-1 text-xs font-semibold text-white/70">/ hari</span></dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif

                                @if ($s->daftarFasilitas())
                                    <p class="mt-4 text-xs font-bold uppercase tracking-wide text-butter">Harga sudah termasuk</p>
                                    <ul class="mt-2 grid gap-1.5 text-sm text-white/90 sm:grid-cols-2">
                                        @foreach ($s->daftarFasilitas() as $f)
                                            <li class="flex items-start gap-2">
                                                <svg viewBox="0 0 20 20" class="mt-0.5 h-4 w-4 shrink-0 text-butter" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                                                {{ $f }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                <a href="{{ ReservasiLink::mulai($s->id) }}"
                                   class="mt-5 inline-block rounded-full bg-butter px-5 py-2 text-sm font-bold text-lagoon hover:bg-butter-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-butter focus-visible:ring-offset-2 focus-visible:ring-offset-lagoon">
                                    Titipkan di sini
                                </a>
                            </li>
                        @empty
                            <li class="text-sm text-white/80">Pet Hotel belum tersedia. Hubungi kami lewat WhatsApp.</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Syarat penitipan: wajib terlihat jelas --}}
                <div class="mt-5 rounded-3xl border-2 border-pawpad/30 bg-pawpad-soft/50 p-6" aria-labelledby="judul-syarat">
                    <h3 id="judul-syarat" class="flex items-center gap-2 font-display text-lg font-extrabold text-pawpad-dark">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
                        Syarat penitipan
                    </h3>
                    <ol class="mt-3 space-y-2 text-sm leading-relaxed text-ink/85">
                        @foreach (config('hugo.syarat_penitipan') as $i => $syarat)
                            <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-pawpad text-xs font-bold text-white">{{ $i + 1 }}</span><span>{{ $syarat }}</span></li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>
