{{-- Ilustrasi hangat (tanpa foto eksternal): anjing & kucing di bantal --}}
<svg viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" class="h-full w-full" role="img" aria-label="Ilustrasi anjing dan kucing bersantai">
    <defs>
        <linearGradient id="lt{{ $id ?? '' }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3F3A36"/><stop offset=".55" stop-color="#6B5440"/><stop offset="1" stop-color="#C7924B"/></linearGradient>
        <radialGradient id="cahaya{{ $id ?? '' }}" cx=".7" cy=".25" r=".6"><stop offset="0" stop-color="#FDE68A" stop-opacity=".55"/><stop offset="1" stop-color="#FDE68A" stop-opacity="0"/></radialGradient>
    </defs>
    <rect width="600" height="800" fill="url(#lt{{ $id ?? '' }})"/>
    <rect width="600" height="800" fill="url(#cahaya{{ $id ?? '' }})"/>
    <g opacity=".25" stroke="#FAF7F2" stroke-width="3"><path d="M380 60v260M430 60v260M480 60v260M530 60v260M360 60h200v260H360z" fill="none"/></g>
    <rect x="0" y="560" width="600" height="240" fill="#8A6A45"/>
    <ellipse cx="300" cy="610" rx="250" ry="58" fill="#F59E0B"/>
    <ellipse cx="300" cy="598" rx="235" ry="44" fill="#FBBF24"/>
    {{-- anjing --}}
    <g stroke="#18181B" stroke-width="5" stroke-linejoin="round" stroke-linecap="round">
        <path d="M150 590c-10-80 30-150 110-150s120 60 110 150z" fill="#FAF7F2"/>
        <path d="M190 470c-30-10-60 30-50 80 25 0 45-20 55-50z" fill="#7C4A21"/>
        <path d="M330 470c30-10 60 30 50 80-25 0-45-20-55-50z" fill="#7C4A21"/>
        <ellipse cx="260" cy="455" rx="78" ry="70" fill="#FAF7F2"/>
        <path d="M215 420c15-25 75-30 95 0-10 20-85 20-95 0z" fill="#7C4A21"/>
        <ellipse cx="260" cy="492" rx="36" ry="26" fill="#FFFFFF"/>
        <ellipse cx="260" cy="478" rx="12" ry="9" fill="#18181B"/>
        <path d="M260 487v12M243 505c10 8 24 8 34 0" fill="none"/>
        <circle cx="232" cy="448" r="6" fill="#18181B"/><circle cx="288" cy="448" r="6" fill="#18181B"/>
        <path d="M175 590c0-20 20-30 40-30M345 590c0-20-20-30-40-30" fill="none"/>
    </g>
    {{-- kucing --}}
    <g stroke="#18181B" stroke-width="5" stroke-linejoin="round" stroke-linecap="round">
        <path d="M380 600c-5-60 15-100 60-100s65 40 60 100z" fill="#F59E0B"/>
        <path d="M495 590c40 0 55-40 35-70" fill="none" stroke-width="12" stroke="#18181B"/>
        <path d="M495 590c40 0 55-40 35-70" fill="none" stroke-width="6" stroke="#F59E0B"/>
        <path d="M402 470l-6-42 32 22zM478 470l6-42-32 22z" fill="#F59E0B"/>
        <ellipse cx="440" cy="485" rx="48" ry="42" fill="#F59E0B"/>
        <path d="M425 455l4 12M440 452v13M455 455l-4 12" fill="none" stroke="#B45309"/>
        <path d="M422 485c4-5 10-5 14 0M444 485c4-5 10-5 14 0" fill="none"/>
        <path d="M436 498h8l-4 5z" fill="#18181B"/>
    </g>
    <g fill="#FAF7F2" opacity=".5">
        <circle cx="80" cy="120" r="7"/><circle cx="96" cy="104" r="6"/><circle cx="114" cy="108" r="6"/><circle cx="120" cy="126" r="6"/><ellipse cx="100" cy="132" rx="13" ry="10"/>
    </g>
</svg>
