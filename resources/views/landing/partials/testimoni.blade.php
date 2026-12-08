@use('App\Support\Toko')

{{-- Testimoni bergaya percakapan WhatsApp: pesan pelanggan (kiri) dan balasan resmi admin (kanan) --}}
<section id="testimoni" class="scroll-mt-20 bg-bubble py-20">
    <div class="mx-auto max-w-6xl px-5">
        <h2 class="font-display text-3xl font-extrabold tracking-tight text-lagoon sm:text-4xl">Kata pemilik hewan</h2>
        <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink/75">Pesan dari pelanggan setelah grooming dan menginap, lengkap dengan balasan kami.</p>

        @if ($testimoni->isEmpty())
            <p class="mt-10 rounded-2xl bg-white p-6 text-sm text-ink/75">Belum ada testimoni. Jadilah yang pertama setelah berkunjung ke {{ Toko::nama() }}.</p>
        @else
            <div class="mt-10 grid items-stretch gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimoni as $t)
                    <article class="flex h-full flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-black/5">
                        {{-- Kepala obrolan --}}
                        <header class="flex items-center gap-3 bg-[#075E54] px-4 py-3 text-white">
                            @if ($t->foto_url)
                                <img src="{{ $t->foto_url }}" alt="" class="h-10 w-10 shrink-0 rounded-full object-cover">
                            @else
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/20 font-display text-lg font-extrabold" aria-hidden="true">{{ mb_strtoupper(mb_substr($t->nama_pemilik, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">{{ $t->nama_pemilik }}</p>
                                <p class="truncate text-xs text-white/80">Pemilik {{ $t->nama_hewan }} · {{ ucfirst($t->jenis_hewan) }}</p>
                            </div>
                        </header>

                        {{-- Isi obrolan --}}
                        <div class="flex flex-1 flex-col gap-3 bg-[#EFEAE2] p-4">
                            <div class="relative max-w-[90%] self-start rounded-2xl rounded-tl-sm bg-white px-4 py-3 text-sm leading-relaxed text-ink shadow-sm">
                                {{ $t->pesan_pelanggan }}
                                <span class="mt-1 block text-right text-[11px] text-ink/50">{{ $t->created_at?->format('H.i') ?? '10.15' }}</span>
                            </div>

                            @if ($t->balasan_admin)
                                <div class="mt-auto max-w-[90%] self-end rounded-2xl rounded-tr-sm bg-[#D9FDD3] px-4 py-3 text-sm leading-relaxed text-ink shadow-sm">
                                    <p class="text-xs font-bold text-[#075E54]">Admin {{ Toko::nama() }}</p>
                                    <p class="mt-0.5">{{ $t->balasan_admin }}</p>
                                    <span class="mt-1 flex items-center justify-end gap-1 text-[11px] text-ink/50">
                                        {{ $t->updated_at?->format('H.i') ?? '10.20' }}
                                        <svg viewBox="0 0 18 12" class="h-3 w-4 text-sky-500" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-label="Dibaca"><path d="M1 6.5 4.5 10 11 2M7 10l1 0 7-8"/></svg>
                                    </span>
                                </div>
                            @else
                                <p class="mt-auto self-center rounded-full bg-white/70 px-3 py-1 text-[11px] text-ink/60">Menunggu balasan admin</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
