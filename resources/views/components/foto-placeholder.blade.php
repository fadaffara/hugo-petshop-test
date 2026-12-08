@props(['kategori' => 'grooming', 'judul' => null])
{{-- Placeholder SVG estetis bila foto asli belum diupload --}}
@php
    $warna = ['grooming' => ['#FDE68A', '#F59E0B'], 'pet_hotel' => ['#FED7AA', '#EA580C'], 'toko' => ['#E7E5E4', '#78716C']][$kategori] ?? ['#FDE68A', '#F59E0B'];
@endphp
<div {{ $attributes->merge(['class' => 'relative h-full w-full overflow-hidden']) }} style="background: linear-gradient(135deg, #FFFCF7, {{ $warna[0] }});" role="img" aria-label="{{ $judul ?? 'Ilustrasi fasilitas' }}">
    <svg viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" class="absolute inset-0 h-full w-full" aria-hidden="true">
        <g opacity=".18" fill="none" stroke="{{ $warna[1] }}" stroke-width="2">
            <path d="M-20 200c60-40 120 10 180-30s120-60 260-10"/><path d="M-20 230c80-30 140 20 200-10s140-40 240 0"/>
        </g>
        @if ($kategori === 'pet_hotel')
            <rect x="120" y="70" width="160" height="120" rx="14" fill="#FFFFFF" stroke="#18181B" stroke-width="3"/>
            <path d="M150 70v120M180 70v120M210 70v120M240 70v120" stroke="#18181B" stroke-width="2.5"/>
            <ellipse cx="200" cy="168" rx="40" ry="14" fill="{{ $warna[1] }}" opacity=".85"/>
            <circle cx="200" cy="150" r="20" fill="#F59E0B" stroke="#18181B" stroke-width="2.5"/>
            <path d="M184 136l-4-12 12 8M216 136l4-12-12 8" fill="#F59E0B" stroke="#18181B" stroke-width="2.5" stroke-linejoin="round"/>
        @elseif ($kategori === 'toko')
            <path d="M100 100l20-35h160l20 35z" fill="{{ $warna[1] }}" stroke="#18181B" stroke-width="3" stroke-linejoin="round"/>
            <rect x="110" y="100" width="180" height="100" rx="6" fill="#FFFFFF" stroke="#18181B" stroke-width="3"/>
            <rect x="130" y="120" width="40" height="55" rx="4" fill="#FDE68A" stroke="#18181B" stroke-width="2.5"/>
            <rect x="185" y="120" width="25" height="30" rx="3" fill="#F59E0B" stroke="#18181B" stroke-width="2"/>
            <rect x="218" y="120" width="25" height="30" rx="3" fill="#FED7AA" stroke="#18181B" stroke-width="2"/>
            <rect x="251" y="120" width="25" height="30" rx="3" fill="#FDE68A" stroke="#18181B" stroke-width="2"/>
        @else
            <rect x="110" y="150" width="180" height="16" rx="8" fill="#18181B"/>
            <path d="M130 166v40M270 166v40" stroke="#18181B" stroke-width="5" stroke-linecap="round"/>
            <ellipse cx="200" cy="128" rx="44" ry="26" fill="#FFFFFF" stroke="#18181B" stroke-width="3"/>
            <circle cx="238" cy="104" r="20" fill="#FFFFFF" stroke="#18181B" stroke-width="3"/>
            <path d="M230 86l-2-12 10 8M248 88l6-10 0 12" fill="#FFFFFF" stroke="#18181B" stroke-width="3" stroke-linejoin="round"/>
            <circle cx="244" cy="102" r="2.5" fill="#18181B"/>
            <circle cx="150" cy="90" r="9" fill="#BFDBFE" stroke="#18181B" stroke-width="2"/><circle cx="170" cy="74" r="6" fill="#BFDBFE" stroke="#18181B" stroke-width="2"/><circle cx="135" cy="70" r="5" fill="#BFDBFE" stroke="#18181B" stroke-width="2"/>
        @endif
        <g fill="{{ $warna[1] }}" opacity=".5">
            <circle cx="52" cy="52" r="5"/><circle cx="64" cy="42" r="4"/><circle cx="76" cy="46" r="4"/><circle cx="80" cy="58" r="4"/><ellipse cx="66" cy="62" rx="9" ry="7"/>
        </g>
    </svg>
</div>
