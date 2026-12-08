{{-- Lencana warna. warna: kuning | biru | hijau | hitam | merah | abu | ungu --}}
@props(['warna' => 'abu'])
@php
    $kelas = [
        'kuning' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'biru' => 'bg-sky-100 text-sky-800 ring-sky-200',
        'hijau' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'hitam' => 'bg-zinc-900 text-white ring-zinc-900',
        'merah' => 'bg-rose-100 text-rose-700 ring-rose-200',
        'ungu' => 'bg-violet-100 text-violet-800 ring-violet-200',
        'abu' => 'bg-stone-100 text-zinc-700 ring-stone-200',
    ][$warna] ?? 'bg-stone-100 text-zinc-700 ring-stone-200';
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset', $kelas]) }}>{{ $slot }}</span>
