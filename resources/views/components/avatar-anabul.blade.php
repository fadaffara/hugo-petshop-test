@props(['jenis' => 'kucing', 'foto' => null])
{{-- Avatar anabul: foto bila ada, selain itu ilustrasi kucing/anjing lucu --}}
<span {{ $attributes->merge(['class' => 'relative grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-hugo-soft']) }}>
    @if ($foto)
        <img src="{{ $foto }}" alt="" class="h-full w-full object-cover" loading="lazy">
    @elseif ($jenis === 'anjing')
        <svg viewBox="0 0 40 40" class="h-[82%] w-[82%]" aria-hidden="true">
            <path d="M8 13c-3 2-3 9 0 11l3-1V13z" fill="#B45309"/><path d="M32 13c3 2 3 9 0 11l-3-1V13z" fill="#B45309"/>
            <ellipse cx="20" cy="21" rx="11" ry="11" fill="#F59E0B"/>
            <ellipse cx="20" cy="26" rx="6" ry="4.5" fill="#FDE68A"/>
            <circle cx="16" cy="19.5" r="1.5" fill="#18181B"/><circle cx="24" cy="19.5" r="1.5" fill="#18181B"/>
            <ellipse cx="20" cy="24" rx="2" ry="1.4" fill="#18181B"/>
            <path d="M20 25.4v1.6M17.5 27.5c1.2 1 3.8 1 5 0" stroke="#18181B" stroke-width="1" fill="none" stroke-linecap="round"/>
        </svg>
    @else
        <svg viewBox="0 0 40 40" class="h-[82%] w-[82%]" aria-hidden="true">
            <path d="M9 9l4 9h-5zM31 9l-4 9h5z" fill="#F59E0B"/>
            <ellipse cx="20" cy="22" rx="12" ry="10.5" fill="#F59E0B"/>
            <path d="M16 13.5l1 3M20 13l0 3M24 13.5l-1 3" stroke="#B45309" stroke-width="1.3" stroke-linecap="round"/>
            <circle cx="15.5" cy="21.5" r="1.5" fill="#18181B"/><circle cx="24.5" cy="21.5" r="1.5" fill="#18181B"/>
            <path d="M19 24.5h2l-1 1.1z" fill="#18181B"/>
            <path d="M20 25.6c-.5 1.1-1.7 1.4-2.6.7M20 25.6c.5 1.1 1.7 1.4 2.6.7M8 23.5l5 .5M8 26.5l5-.8M32 23.5l-5 .5M32 26.5l-5-.8" stroke="#18181B" stroke-width=".9" fill="none" stroke-linecap="round"/>
            <circle cx="13" cy="25.5" r="1.6" fill="#FB923C" opacity=".5"/><circle cx="27" cy="25.5" r="1.6" fill="#FB923C" opacity=".5"/>
        </svg>
    @endif
</span>
