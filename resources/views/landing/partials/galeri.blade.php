@php
    $tabs = ['Semua' => 'Semua'] + \App\Models\Gallery::LABEL;
@endphp

<section id="galeri" class="scroll-mt-20 bg-white py-20" x-data="{ tab: 'Semua' }">
    <div class="mx-auto max-w-6xl px-5">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-3xl font-extrabold tracking-tight text-lagoon sm:text-4xl">Galeri fasilitas</h2>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink/75">Ruang grooming, kandang Pet Hotel, dan area toko Hugo Petshop.</p>
            </div>

            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Kategori galeri">
                @foreach ($tabs as $nilai => $label)
                    <button type="button" role="tab" @click="tab = @js($nilai)" :aria-selected="tab === @js($nilai)"
                            :class="tab === @js($nilai) ? 'bg-lagoon text-white' : 'bg-bubble text-lagoon hover:bg-bubble-200'"
                            class="rounded-full px-4 py-2 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon focus-visible:ring-offset-2">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-10 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4">
            @foreach ($galeri as $g)
                <figure x-show="tab === 'Semua' || tab === @js($g->kategori)" x-transition.opacity
                        class="group overflow-hidden rounded-2xl bg-bubble ring-1 ring-lagoon/10">
                    <div class="aspect-[4/3] overflow-hidden bg-bubble-50">
                        <img src="{{ $g->image_url }}" alt="{{ $g->judul }}" loading="lazy" width="800" height="600"
                             class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03] motion-reduce:transition-none">
                    </div>
                    <figcaption class="bg-white px-4 py-3 text-sm">
                        <span class="line-clamp-1 font-semibold text-ink">{{ $g->judul }}</span>
                        <span class="block text-xs text-ink/70">{{ $g->kategori_label }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
