{{--
    Panel detail reservasi (slide-over kanan), dibuka lewat ?detail=ID di halaman Reservasi.
    Berisi foto bukti DP QRIS dan tombol Setujui/Konfirmasi DP, Reschedule, Mulai Layanan, Batalkan.
--}}
@use('App\Support\Format')
@use('App\Support\ReservasiView')
@php
    /** @var \App\Models\Reservation $r */
    $urlTutup = route('admin.reservasi.index', array_diff_key(request()->query(), ['detail' => true]));
    $dp = Format::rupiah($r->nominal_dp);
    $adaBukti = $r->sudahUnggahBukti();
    $bisaUbah = in_array($r->status, ['pending_dp', 'confirmed'], true) && ! $r->isDpKedaluwarsa();

    $jadwalUlang = [
        'id' => $r->id,
        'kode' => $r->kode_booking,
        'kategori' => $r->service->kategori,
        'jenis_hewan' => $r->jenis_hewan,
        'hewan' => $r->nama_hewan,
        'tanggal_mulai' => $r->tanggal_mulai->toDateString(),
        'jam_slot' => $r->jam_slot ? substr($r->jam_slot, 0, 5) : '',
        'tanggal_selesai' => $r->tanggal_selesai?->toDateString() ?? '',
        'label' => ReservasiView::jadwal($r, true),
    ];
    $pesanDp = $adaBukti
        ? "Bukti transfer DP {$dp} sudah diunggah. Pastikan nominal dan penerimanya sesuai mutasi QRIS/rekening. Setelah disetujui, jadwal terkunci permanen."
        : "Pelanggan BELUM mengunggah bukti transfer. Setujui hanya jika DP {$dp} sudah Anda pastikan masuk lewat jalur lain.";
    $sub = 'text-[11px] font-bold uppercase tracking-wider text-zinc-400';
@endphp

<div x-data="{ tutup() { window.location.href = @js($urlTutup) } }" @keydown.escape.window="if (! document.body.classList.contains('modal-terbuka')) tutup()" class="relative z-40" role="dialog" aria-modal="true" aria-labelledby="judul-panel">
    <a href="{{ $urlTutup }}" class="fixed inset-0 bg-zinc-900/30" aria-label="Tutup panel detail"></a>

    <div class="fixed inset-y-0 right-0 flex w-full max-w-lg flex-col bg-white shadow-2xl">
        <header class="flex items-start justify-between gap-4 border-b border-stone-200 px-5 py-4">
            <div>
                <p class="font-mono text-xs font-semibold text-zinc-500">{{ $r->kode_booking }}</p>
                <h2 id="judul-panel" class="mt-0.5 text-lg font-bold text-zinc-900">{{ $r->nama_hewan }} · {{ $r->nama_pemilik }}</h2>
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    <x-admin.status-badge :r="$r" />
                    @if (in_array($r->status, ['confirmed', 'in_progress', 'completed'], true))
                        <x-admin.lunas-badge :lunas="$r->is_paid" />
                    @endif
                </div>
            </div>
            <a href="{{ $urlTutup }}" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-zinc-500 hover:bg-stone-100 hover:text-zinc-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900" aria-label="Tutup">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </a>
        </header>

        <div class="flex-1 space-y-6 overflow-y-auto px-5 py-5 text-sm">
            {{-- Bukti DP QRIS --}}
            <section aria-labelledby="h-bukti">
                <h3 id="h-bukti" class="{{ $sub }}">Bukti DP QRIS</h3>
                @if ($adaBukti && $r->bukti_dp_url)
                    <a href="{{ $r->bukti_dp_url }}" target="_blank" rel="noopener" class="mt-2 block overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                        <img src="{{ $r->bukti_dp_url }}" alt="Bukti transfer DP {{ $r->kode_booking }}" class="mx-auto max-h-80 w-full object-contain">
                    </a>
                    <p class="mt-1.5 text-xs text-zinc-500">Diunggah {{ $r->bukti_dp_uploaded_at?->locale('id')->translatedFormat('j F Y, H.i') }} WIB · klik gambar untuk ukuran penuh. Cocokkan dengan nominal {{ $dp }}.</p>
                @elseif ($r->status === 'pending_dp')
                    <div class="mt-2 rounded-xl border border-dashed border-stone-300 bg-stone-50 px-4 py-5 text-center">
                        <p class="font-semibold text-zinc-700">Pelanggan belum mengunggah bukti</p>
                        @if ($r->dp_expires_at)
                            <p class="mt-0.5 text-xs text-zinc-500">Batas bayar {{ $r->dp_expires_at->format('H.i') }} WIB ({{ $r->dp_expires_at->locale('id')->diffForHumans() }})</p>
                        @endif
                    </div>
                @else
                    <p class="mt-2 text-zinc-500">{{ $r->status === 'cancelled' ? 'Tidak ada bukti (dibatalkan).' : 'DP sudah dikonfirmasi.' }}</p>
                @endif
            </section>

            {{-- Pembayaran --}}
            <section aria-labelledby="h-bayar">
                <h3 id="h-bayar" class="{{ $sub }}">Pembayaran</h3>
                <dl class="mt-2 divide-y divide-stone-100 rounded-xl border border-stone-200">
                    <div class="flex justify-between gap-3 px-3.5 py-2.5">
                        <dt class="text-zinc-500">{{ $r->service->isPenitipan() ? Format::rupiah($r->hargaSatuanBerlaku()) . ' × ' . $r->jumlah_malam . ' hari' : 'Total biaya' }}</dt>
                        <dd class="font-semibold">{{ Format::rupiah($r->total_biaya) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 px-3.5 py-2.5">
                        <dt class="text-zinc-500">DP {{ $r->persenDp() }}% (QRIS)</dt>
                        <dd class="font-semibold">{{ $dp }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 px-3.5 py-2.5">
                        <dt class="text-zinc-500">Sisa dilunasi di toko</dt>
                        <dd class="font-semibold">{{ $r->is_paid ? 'Lunas' : Format::rupiah($r->sisa_tagihan) }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Pelanggan & hewan --}}
            <section aria-labelledby="h-data" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <h3 id="h-data" class="{{ $sub }}">Pelanggan</h3>
                    <p class="mt-1.5 font-semibold text-zinc-900">{{ $r->nama_pemilik }}</p>
                    @if ($r->user)<p class="text-zinc-500">{{ $r->user->email }}</p>@endif
                    <a href="{{ ReservasiView::waPelanggan($r) }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:underline">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z"/></svg>
                        +{{ $r->no_wa }}
                    </a>
                </div>
                <div>
                    <h3 class="{{ $sub }}">Hewan</h3>
                    <p class="mt-1.5 font-semibold text-zinc-900">{{ $r->nama_hewan }}</p>
                    <p class="text-zinc-500">{{ $r->profil_hewan }}@if ($r->ras) · {{ $r->ras }}@endif</p>
                    <p class="text-zinc-500">Vaksin: {{ ReservasiView::vaksin($r->status_vaksin) }}</p>
                </div>
            </section>

            <section>
                <h3 class="{{ $sub }}">Layanan & jadwal</h3>
                <p class="mt-1.5 font-semibold text-zinc-900">{{ $r->service->nama_paket }} <span class="font-normal text-zinc-500">({{ $r->service->isGrooming() ? 'Grooming' : 'Pet Hotel' }})</span></p>
                <p class="text-zinc-700">{{ ReservasiView::jadwal($r) }}</p>
            </section>

            @if (! empty($r->keluhan_tags) || filled($r->catatan_keluhan) || filled($r->catatan_groomer))
                <section>
                    <h3 class="{{ $sub }}">Keluhan & catatan</h3>
                    @if (! empty($r->keluhan_tags))
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($r->keluhan_tags as $tag)<x-ui.lencana warna="kuning">{{ $tag }}</x-ui.lencana>@endforeach
                        </div>
                    @endif
                    @if (filled($r->catatan_keluhan))<p class="mt-2 whitespace-pre-line text-zinc-700">{{ $r->catatan_keluhan }}</p>@endif
                    @if (filled($r->catatan_groomer))<p class="mt-2 rounded-lg bg-cream px-3 py-2 text-zinc-700"><span class="font-semibold">Kebiasaan:</span> {{ $r->catatan_groomer }}</p>@endif
                </section>
            @endif
        </div>

        {{-- Aksi --}}
        <footer class="border-t border-stone-200 bg-stone-50 px-5 py-4">
            <div class="flex flex-wrap gap-2">
                @if ($r->status === 'pending_dp')
                    <form method="POST" action="{{ route('admin.reservasi.konfirmasi-dp', $r) }}"
                          @submit.prevent="$dispatch('minta-konfirmasi', { judul: 'Setujui & konfirmasi DP?', pesan: @js($pesanDp), tombol: 'Ya, setujui', form: $el })">
                        @csrf
                        <x-ui.tombol>Setujui / Konfirmasi DP</x-ui.tombol>
                    </form>
                @endif

                @if ($r->status === 'confirmed')
                    <form method="POST" action="{{ route('admin.reservasi.mulai', $r) }}"
                          @submit.prevent="$dispatch('minta-konfirmasi', { judul: 'Mulai layanan?', pesan: @js($r->nama_hewan . ' sudah tiba di toko? Status berubah menjadi Sedang Dirawat dan Anda diarahkan ke Rapor Perawatan.'), tombol: 'Ya, mulai', form: $el })">
                        @csrf
                        <x-ui.tombol>Mulai Layanan</x-ui.tombol>
                    </form>
                @endif

                @if (in_array($r->status, ['in_progress', 'completed'], true))
                    <x-ui.tombol varian="gelap" :href="route('admin.rapor.index', ['r' => $r->id])">{{ $r->status === 'completed' ? 'Lihat rapor' : 'Isi rapor' }}</x-ui.tombol>
                @endif
                @if (in_array($r->status, ['in_progress', 'completed'], true) && ! $alasanCetak)
                    <x-ui.tombol varian="garis" :href="route('admin.reservasi.report-card', $r)" target="_blank">Cetak PDF</x-ui.tombol>
                @endif

                @if ($bisaUbah)
                    {{-- tombol HTML biasa: @js() tidak dikompilasi Blade di dalam atribut tag komponen <x-...> --}}
                    <button type="button" @click="$dispatch('buka-reschedule', @js($jadwalUlang))"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-zinc-800 transition hover:border-zinc-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2">Reschedule</button>
                @endif

                @if (in_array($r->status, ['confirmed', 'in_progress', 'completed'], true))
                    <form method="POST" action="{{ route('admin.reservasi.lunas', $r) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_paid" value="{{ $r->is_paid ? 0 : 1 }}">
                        <x-ui.tombol varian="garis">{{ $r->is_paid ? 'Batalkan status lunas' : 'Tandai Lunas' }}</x-ui.tombol>
                    </form>
                @endif

                @if (in_array($r->status, ['pending_dp', 'confirmed'], true))
                    <form method="POST" action="{{ route('admin.reservasi.batalkan', $r) }}" class="ml-auto"
                          @submit.prevent="$dispatch('minta-konfirmasi', { judul: 'Batalkan reservasi?', pesan: @js('Reservasi ' . $r->kode_booking . ' untuk ' . $r->nama_hewan . ' dibatalkan dan kuotanya dilepas. Tindakan ini tidak bisa diurungkan.'), tombol: 'Ya, batalkan', bahaya: true, form: $el })">
                        @csrf
                        <x-ui.tombol varian="bahaya">Batalkan</x-ui.tombol>
                    </form>
                @endif
            </div>
            @if ($r->status === 'cancelled')
                <p class="text-sm text-zinc-500">Reservasi ini sudah dibatalkan. Tidak ada aksi yang tersedia.</p>
            @endif
        </footer>
    </div>
</div>
