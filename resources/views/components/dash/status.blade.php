{{-- Status pesanan dengan bahasa pelanggan. Warna sama dengan admin: kuning bayar, biru verifikasi, hijau disetujui, hitam selesai. --}}
@props(['r'])
@php
    [$teks, $warna] = [
        'menunggu_dp' => ['Menunggu Pembayaran DP', 'kuning'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi Admin', 'biru'],
        'kedaluwarsa' => ['Waktu Bayar Habis', 'merah'],
        'terkonfirmasi' => ['Terkonfirmasi', 'hijau'],
        'dirawat' => ['Sedang Dirawat', 'ungu'],
        'selesai' => ['Selesai', 'hitam'],
        'dibatalkan' => ['Dibatalkan', 'merah'],
    ][$r->tahapPelanggan()] ?? ['-', 'abu'];
@endphp
<x-ui.lencana :warna="$warna" {{ $attributes }}>{{ $teks }}</x-ui.lencana>
