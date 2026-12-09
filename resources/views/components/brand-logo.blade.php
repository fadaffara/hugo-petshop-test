@props(['pdf' => false])
{{-- Logo toko terpusat: upload admin → public/images/logo-hugo.* → SVG bawaan. Lihat App\Support\Logo. --}}
@php($url = \App\Support\Logo::url())
@if ($pdf)
    <img src="{{ \App\Support\Logo::dataUri() }}" alt="{{ \App\Support\Toko::nama() }}" {{ $attributes }}>
@elseif ($url)
    <img src="{{ $url }}" alt="{{ \App\Support\Toko::nama() }}" {{ $attributes->merge(['class' => 'h-10 w-10 rounded-full object-contain']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-block h-10 w-10 shrink-0 [&>svg]:h-full [&>svg]:w-full']) }} aria-hidden="true">{!! \App\Support\Logo::SVG_BAWAAN !!}</span>
@endif
