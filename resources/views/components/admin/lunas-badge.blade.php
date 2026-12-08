@props(['lunas' => false])
<x-ui.lencana :warna="$lunas ? 'hijau' : 'kuning'" {{ $attributes }}>{{ $lunas ? 'Lunas' : 'Belum lunas' }}</x-ui.lencana>
