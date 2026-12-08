{{--
    Status reservasi untuk admin. Kirim :r (reservasi, disarankan: pending dipecah berdasarkan bukti DP) atau status.
    Warna sesuai mockup: Menunggu Pembayaran kuning, Menunggu Verifikasi biru, Disetujui hijau, Selesai hitam.
--}}
@props(['status' => null, 'r' => null])
@php
    $kode = $r ? $r->statusAdmin() : ($status === 'pending_dp' ? 'menunggu_pembayaran' : $status);
    [$teks, $warna] = [
        'menunggu_pembayaran' => ['Menunggu Pembayaran', 'kuning'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi', 'biru'],
        'confirmed' => ['Disetujui', 'hijau'],
        'in_progress' => ['Sedang Dirawat', 'ungu'],
        'completed' => ['Selesai', 'hitam'],
        'cancelled' => ['Dibatalkan', 'merah'],
    ][$kode] ?? [$kode, 'abu'];
@endphp
<x-ui.lencana :warna="$warna" {{ $attributes }}>{{ $teks }}</x-ui.lencana>
