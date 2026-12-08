@props(['varian' => 'primer', 'href' => null, 'type' => 'submit', 'kecil' => false])
@php
    $warna = [
        'primer' => 'bg-pawpad text-white hover:bg-pawpad-dark focus-visible:ring-pawpad',
        'lagoon' => 'bg-lagoon text-white hover:bg-lagoon-700 focus-visible:ring-lagoon',
        'sekunder' => 'border-2 border-lagoon text-lagoon hover:bg-lagoon hover:text-white focus-visible:ring-lagoon',
        'bahaya' => 'text-pawpad-dark hover:bg-pawpad-soft focus-visible:ring-pawpad',
    ][$varian];
    $ukuran = $kecil ? 'px-4 py-1.5 text-xs' : 'px-5 py-2.5 text-sm';
    $dasar = 'inline-flex items-center justify-center rounded-full font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60';
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$dasar, $ukuran, $warna]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$dasar, $ukuran, $warna]) }}>{{ $slot }}</button>
@endif
