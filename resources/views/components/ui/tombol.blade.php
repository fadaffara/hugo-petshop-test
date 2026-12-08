{{--
    Tombol tema dashboard. varian: amber (aksi utama) | gelap | garis | bahaya | teks
    <x-ui.tombol>Simpan</x-ui.tombol>  <x-ui.tombol varian="gelap" href="...">Detail</x-ui.tombol>
--}}
@props(['varian' => 'amber', 'href' => null, 'type' => 'submit', 'kecil' => false])
@php
    $warna = [
        'amber' => 'bg-amber-500 text-zinc-900 hover:bg-amber-400 focus-visible:ring-amber-500',
        'gelap' => 'bg-zinc-900 text-white hover:bg-zinc-700 focus-visible:ring-zinc-900',
        'garis' => 'border border-stone-300 bg-white text-zinc-800 hover:border-zinc-400 hover:bg-stone-50 focus-visible:ring-zinc-900',
        'bahaya' => 'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 focus-visible:ring-rose-500',
        'teks' => 'text-zinc-700 underline-offset-4 hover:underline focus-visible:ring-zinc-900',
    ][$varian] ?? '';
    $ukuran = $varian === 'teks' ? 'px-1 py-1 text-sm' : ($kecil ? 'px-3.5 py-1.5 text-xs' : 'px-5 py-2.5 text-sm');
    $dasar = 'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$dasar, $ukuran, $warna]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$dasar, $ukuran, $warna]) }}>{{ $slot }}</button>
@endif
