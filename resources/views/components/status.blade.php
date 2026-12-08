@props(['status', 'label' => null])
@php
    $kelas = [
        'menunggu_pembayaran' => 'bg-amber-100 text-amber-800',
        'menunggu_verifikasi' => 'bg-blue-100 text-blue-800',
        'disetujui' => 'bg-emerald-100 text-emerald-800',
        'selesai' => 'bg-ink text-white',
        'dibatalkan' => 'bg-rose-100 text-rose-800',
    ][$status] ?? 'bg-stone-100 text-stone-700';
    $teks = $label ?? (\App\Models\Reservation::LABEL_STATUS[$status] ?? $status);
@endphp
<span {{ $attributes->merge(['class' => "badge {$kelas}"]) }}>{{ $teks }}</span>
