@props(['r', 'laporan', 'pdf' => null])
{{-- Healthy Report Card (tampilan web). Tanpa suhu tubuh. --}}
<section {{ $attributes->merge(['class' => 'kartu overflow-hidden']) }}>
    <div class="flex flex-wrap items-center gap-4 bg-hugo-soft px-5 py-4">
        <x-ikon nama="klipboard" class="h-6 w-6"/>
        <div class="min-w-0 flex-1">
            <p class="label-kecil text-ink/70">Healthy Report Card</p>
            <p class="text-lg font-semibold">{{ $r->nama_hewan }} · {{ $r->isPetHotel() ? 'Pet Hotel' : 'Grooming' }} · {{ ($r->selesai_at ?? $r->tanggal)->locale('id')->translatedFormat('j M Y') }}</p>
        </div>
        @if ($pdf)
            <a href="{{ $pdf }}" class="btn-hitam">Unduh PDF <x-ikon nama="unduh" class="h-4 w-4"/></a>
        @endif
    </div>
    <div class="p-5">
        <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <div><dt class="text-xs text-stone-400">{{ $r->isPetHotel() ? 'Penjaga' : 'Groomer' }}</dt><dd class="font-semibold">{{ $laporan->nama_groomer ?: '—' }}</dd></div>
            <div><dt class="text-xs text-stone-400">Berat saat datang</dt><dd class="font-semibold">{{ $laporan->berat_saat_datang ? rtrim(rtrim(number_format($laporan->berat_saat_datang, 1, ',', ''), '0'), ',') . ' kg' : '—' }}</dd></div>
            <div><dt class="text-xs text-stone-400">Kondisi umum</dt><dd class="font-semibold">{{ $laporan->kondisi_umum ?: '—' }}</dd></div>
            @if ($laporan->sent_at)
                <div><dt class="text-xs text-stone-400">Dikirim</dt><dd class="font-semibold">{{ $laporan->sent_at->locale('id')->translatedFormat('j M Y, H.i') }}</dd></div>
            @endif
        </dl>

        <p class="label-kecil mt-5">{{ $r->isPetHotel() ? 'Checklist penitipan' : 'Checklist perawatan' }}</p>
        <div class="mt-2 flex flex-wrap gap-2">
            @forelse ((array) $laporan->checklist_hasil as $c)
                <span @class(['inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium', 'border-garis bg-cream-100' => $c['ok'] ?? false, 'border-dashed border-garis text-stone-400 line-through' => ! ($c['ok'] ?? false)])>
                    <x-ikon :nama="($c['ok'] ?? false) ? 'centang' : 'silang'" class="h-3.5 w-3.5"/>{{ $c['item'] }}
                </span>
            @empty
                <span class="text-sm text-stone-400">—</span>
            @endforelse
        </div>

        @php $foto = $laporan->fotoUrls(); @endphp
        <p class="label-kecil mt-5">Foto</p>
        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
            @forelse ($foto as $i => $u)
                <a href="{{ $u }}" target="_blank" rel="noopener" class="block aspect-[4/3] overflow-hidden rounded-xl bg-hugo-soft/50">
                    <img src="{{ $u }}" alt="Foto {{ $r->nama_hewan }} {{ $i + 1 }}" class="h-full w-full object-cover" loading="lazy">
                </a>
            @empty
                @for ($i = 0; $i < 4; $i++)<div class="aspect-[4/3] rounded-xl bg-hugo-soft/40"></div>@endfor
            @endforelse
        </div>

        <p class="label-kecil mt-5">Catatan {{ $r->isPetHotel() ? 'penjaga' : 'groomer' }}</p>
        <p class="mt-1 whitespace-pre-line text-sm text-stone-700">{{ $laporan->catatan_groomer ?: '—' }}</p>
    </div>
</section>
