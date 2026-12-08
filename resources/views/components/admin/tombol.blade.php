{{-- Kompatibilitas halaman lama: varian primer/lagoon/sekunder/bahaya dipetakan ke tema baru (x-ui.tombol). --}}
@props(['varian' => 'primer', 'href' => null, 'type' => 'submit', 'kecil' => false])
@php
    $peta = ['primer' => 'amber', 'lagoon' => 'gelap', 'sekunder' => 'garis', 'bahaya' => 'bahaya'];
@endphp
<x-ui.tombol :varian="$peta[$varian] ?? $varian" :href="$href" :type="$type" :kecil="$kecil" {{ $attributes }}>{{ $slot }}</x-ui.tombol>
