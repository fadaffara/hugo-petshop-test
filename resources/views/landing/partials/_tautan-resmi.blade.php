{{--
    Lima tautan resmi toko. Dipakai di bagian Kontak (varian "kartu") dan footer (varian "ringkas").
    Variabel: $varian = 'kartu' | 'ringkas'
--}}
@use('App\Support\Toko')
@use('App\Support\WhatsAppLink')
@php
    $varian ??= 'kartu';
    $tautan = [
        [
            'nama' => 'Google Maps',
            'ket' => 'Petunjuk arah ke toko',
            'url' => Toko::tautan('maps'),
            'warna' => 'bg-[#EA4335]',
            'ikon' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        ],
        [
            'nama' => 'WhatsApp ' . Toko::telepon(),
            'ket' => 'Khusus konsultasi',
            'url' => WhatsAppLink::konsultasi(),
            'warna' => 'bg-[#25D366]',
            'ikon' => '<path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1c-1-.4-2-1.4-2.4-2.4l1-1-1-2z"/>',
        ],
        [
            'nama' => 'Shopee',
            'ket' => 'hugo.petshop',
            'url' => Toko::tautan('shopee'),
            'warna' => 'bg-[#EE4D2D]',
            'ikon' => '<path d="M5 8h14l-1 12H6z"/><path d="M9 8a3 3 0 0 1 6 0"/><path d="M10 13.5c.5.7 3.5.7 4-.5s-4-1.2-3.5-2.5 3-.8 3.5-.3"/>',
        ],
        [
            'nama' => 'TikTok',
            'ket' => '@hugo.petshop',
            'url' => Toko::tautan('tiktok'),
            'warna' => 'bg-[#111111]',
            'ikon' => '<path d="M14 4v10.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 4c.5 2.5 2.3 4 5 4"/>',
        ],
        [
            'nama' => 'Grab',
            'ket' => 'Pesan antar lewat Grab',
            'url' => Toko::tautan('grab'),
            'warna' => 'bg-[#00B14F]',
            'ikon' => '<circle cx="7" cy="17" r="2.5"/><circle cx="17" cy="17" r="2.5"/><path d="M9.5 17h5M5 13l2-5h6l3 5M13 8l1-3h3"/>',
        ],
    ];
@endphp

@if ($varian === 'kartu')
    <ul class="grid gap-3 sm:grid-cols-2">
        @foreach ($tautan as $t)
            <li @class(['sm:col-span-2' => $loop->first])>
                <a href="{{ $t['url'] }}" target="_blank" rel="noopener"
                   class="flex items-center gap-4 rounded-2xl bg-white p-4 ring-1 ring-lagoon/10 transition hover:-translate-y-0.5 hover:ring-lagoon/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon motion-reduce:transition-none">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $t['warna'] }} text-white">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $t['ikon'] !!}</svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-bold text-ink">{{ $t['nama'] }}</span>
                        <span class="block truncate text-sm text-ink/70">{{ $t['ket'] }}</span>
                    </span>
                    <svg viewBox="0 0 24 24" class="ml-auto h-5 w-5 shrink-0 text-ink/40" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
            </li>
        @endforeach
    </ul>
@else
    <ul class="flex flex-wrap gap-2" aria-label="Tautan resmi {{ Toko::nama() }}">
        @foreach ($tautan as $t)
            <li>
                <a href="{{ $t['url'] }}" target="_blank" rel="noopener" title="{{ $t['nama'] }}"
                   class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-2 text-sm font-semibold text-white hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-butter">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $t['ikon'] !!}</svg>
                    {{ \Illuminate\Support\Str::before($t['nama'], ' 0') }}
                </a>
            </li>
        @endforeach
    </ul>
@endif
