@extends('layouts.panel')
@section('judul', 'Pengaturan')

@php
    $saklar = function (string $nama, bool $nyala) {
        return '<span class="relative shrink-0"><input type="hidden" name="' . e($nama) . '" value="0"><input type="checkbox" name="' . e($nama) . '" value="1" ' . ($nyala ? 'checked' : '') . ' class="peer sr-only"><span class="block h-6 w-11 rounded-full bg-hugo-soft transition peer-checked:bg-ink"></span><span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span></span>';
    };
    $err = fn ($k) => $errors->has($k) ? '<p class="galat">' . e($errors->first($k)) . '</p>' : '';
@endphp

@section('konten')
<form method="POST" action="{{ route('admin.pengaturan.simpan') }}" enctype="multipart/form-data" x-data="{ gantiPassword: {{ $errors->hasAny(['password_lama', 'password_baru']) ? 'true' : 'false' }} }">
    @csrf @method('PUT')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Pengaturan</h1>
            <p class="mt-1 text-sm text-stone-500">Info toko, pembayaran DP, notifikasi, dan akun admin</p>
        </div>
        <button class="btn-kuning">Simpan perubahan</button>
    </div>

    @if ($errors->any())<div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">Periksa kembali isian yang ditandai.</div>@endif

    <div class="mt-6 grid items-start gap-5 lg:grid-cols-[1.1fr_1fr]">
        <div class="space-y-5">
            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Profil toko</h2>
                <label class="label mt-4">Nama toko</label><input name="toko_nama" value="{{ old('toko_nama', $toko['nama']) }}" class="input">{!! $err('toko_nama') !!}
                <label class="label mt-3">Alamat</label><input name="toko_alamat" value="{{ old('toko_alamat', $toko['alamat']) }}" class="input">{!! $err('toko_alamat') !!}
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div><label class="label">No. telepon</label><input name="toko_telepon" value="{{ old('toko_telepon', $toko['telepon']) }}" class="input">{!! $err('toko_telepon') !!}</div>
                    <div><label class="label">Email toko</label><input type="email" name="toko_email" value="{{ old('toko_email', $toko['email']) }}" class="input">{!! $err('toko_email') !!}</div>
                </div>
                <label class="label mt-3">Jam buka</label><input name="toko_jam_buka" value="{{ old('toko_jam_buka', $toko['jam_buka']) }}" class="input">{!! $err('toko_jam_buka') !!}
                <p class="label mt-4">Logo toko</p>
                <div class="flex flex-wrap items-start gap-4" x-data="unggah(2)">
                    <div class="grid h-20 w-20 place-items-center overflow-hidden rounded-full border border-garis bg-cream-100">
                        <img x-show="pratinjau" :src="pratinjau" class="h-full w-full object-contain" alt="">
                        <x-brand-logo x-show="!pratinjau" class="h-full w-full"/>
                    </div>
                    <div class="flex-1">
                        <label class="btn-garis cursor-pointer">{{ $toko['logo'] ? 'Ganti logo' : 'Upload logo' }}<input type="file" name="logo" x-ref="berkas" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pilih"></label>
                        <p class="mt-2 text-xs text-stone-400" x-text="nama ? nama + ' · tersimpan saat klik Simpan perubahan' : 'PNG / JPG / WEBP persegi · maks 2 MB. Dipakai di semua halaman, favicon, dan PDF.'"></p>
                        <p x-show="galat" class="galat" x-text="galat"></p>
                        {!! $err('logo') !!}
                        @if ($toko['logo'])
                            <button type="submit" form="hapus-logo" class="mt-2 text-xs font-semibold text-rose-700 underline" onclick="return confirm('Hapus logo toko?')">Hapus logo</button>
                        @endif
                    </div>
                </div>
            </section>

            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Pembayaran DP</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label">Persentase DP global (%)</label>
                        <input type="number" name="dp_persen" min="0" max="100" value="{{ old('dp_persen', $dp['persen']) }}" class="input">{!! $err('dp_persen') !!}
                        <p class="mt-1 text-xs text-stone-400">0% = tanpa DP, reservasi langsung disetujui. Paket bisa punya Custom DP sendiri.</p>
                    </div>
                    <div>
                        <label class="label">Batas waktu bayar (jam setelah reservasi)</label>
                        <input type="number" name="dp_batas_jam" min="1" max="48" value="{{ old('dp_batas_jam', $dp['batas_jam']) }}" class="input">{!! $err('dp_batas_jam') !!}
                    </div>
                </div>
                <p class="label mt-4">Rekening tujuan</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div><input name="rekening_bank" value="{{ old('rekening_bank', $dp['rekening']['bank']) }}" placeholder="Bank" class="input">{!! $err('rekening_bank') !!}</div>
                    <div><input name="rekening_nomor" value="{{ old('rekening_nomor', $dp['rekening']['nomor']) }}" placeholder="No. rekening" class="input">{!! $err('rekening_nomor') !!}</div>
                    <div><input name="rekening_nama" value="{{ old('rekening_nama', $dp['rekening']['atas_nama']) }}" placeholder="Atas nama" class="input">{!! $err('rekening_nama') !!}</div>
                </div>

                <p class="label mt-4">QRIS statis</p>
                <div class="flex flex-wrap items-start gap-4" x-data="unggah(3)">
                    <div class="grid h-32 w-32 place-items-center overflow-hidden rounded-xl border border-garis bg-cream-100">
                        <img x-show="pratinjau" :src="pratinjau" class="h-full w-full object-contain" alt="">
                        @if ($dp['qris'])
                            <img x-show="!pratinjau" src="{{ $dp['qris'] }}" alt="QRIS" class="h-full w-full object-contain">
                        @else
                            <span x-show="!pratinjau" class="p-2 text-center text-xs text-stone-400"><x-ikon nama="qr" class="mx-auto mb-1 h-6 w-6"/>Belum ada QRIS</span>
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="btn-garis cursor-pointer">{{ $dp['qris'] ? 'Ganti gambar QRIS' : 'Upload gambar QRIS' }}<input type="file" name="qris" x-ref="berkas" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pilih"></label>
                        <p class="mt-2 text-xs text-stone-400" x-text="nama ? nama + ' · tersimpan saat klik Simpan perubahan' : 'PNG / JPG · maks 3 MB. Ditampilkan di langkah Bayar DP.'"></p>
                        <p x-show="galat" class="galat" x-text="galat"></p>
                        {!! $err('qris') !!}
                        @if ($dp['qris'])
                            <button type="submit" form="hapus-qris" class="mt-2 text-xs font-semibold text-rose-700 underline" onclick="return confirm('Hapus gambar QRIS?')">Hapus QRIS</button>
                        @endif
                    </div>
                </div>

                <label class="mt-5 flex cursor-pointer items-center justify-between gap-3">
                    <span><span class="block text-sm font-semibold">Batalkan otomatis jika lewat batas bayar</span><span class="text-xs text-stone-400">Slot dibuka kembali untuk pelanggan lain</span></span>
                    {!! $saklar('dp_batal_otomatis', (bool) old('dp_batal_otomatis', $dp['otomatis'])) !!}
                </label>
            </section>
        </div>

        <div class="space-y-5">
            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Notifikasi email</h2>
                <div class="mt-4 space-y-4">
                    @foreach ($notif as $k => [$judul, $ket, $nyala])
                        <label class="flex cursor-pointer items-center justify-between gap-3">
                            <span><span class="block text-sm font-semibold">{{ $judul }}</span><span class="text-xs text-stone-400">{{ $ket }}</span></span>
                            {!! $saklar($k, (bool) $nyala) !!}
                        </label>
                    @endforeach
                </div>
                <p class="mt-4 text-xs text-stone-400">Notifikasi di lonceng dashboard selalu aktif.</p>
            </section>

            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Akun admin</h2>
                <label class="label mt-4">Email login</label><input type="email" name="admin_email" value="{{ old('admin_email', $admin->email) }}" class="input">{!! $err('admin_email') !!}
                <label class="label mt-3">Password</label>
                <div class="flex gap-2" x-show="!gantiPassword">
                    <input type="password" value="********" disabled class="input">
                    <button type="button" @click="gantiPassword = true" class="btn-hitam shrink-0">Ganti password</button>
                </div>
                <div x-show="gantiPassword" x-cloak class="space-y-3">
                    <div><input type="password" name="password_lama" :disabled="!gantiPassword" placeholder="Password lama" autocomplete="current-password" class="input">{!! $err('password_lama') !!}</div>
                    <div><input type="password" name="password_baru" :disabled="!gantiPassword" placeholder="Password baru (min. 8 karakter)" autocomplete="new-password" class="input">{!! $err('password_baru') !!}</div>
                    <div><input type="password" name="password_baru_confirmation" :disabled="!gantiPassword" placeholder="Ulangi password baru" autocomplete="new-password" class="input"></div>
                    <button type="button" @click="gantiPassword = false" class="text-xs font-semibold underline">Batal ganti password</button>
                </div>
            </section>
        </div>
    </div>
</form>
@if ($dp['qris'])
    <form id="hapus-qris" method="POST" action="{{ route('admin.pengaturan.qris.hapus') }}" class="hidden">@csrf @method('DELETE')</form>
@endif
@if ($toko['logo'])
    <form id="hapus-logo" method="POST" action="{{ route('admin.pengaturan.logo.hapus') }}" class="hidden">@csrf @method('DELETE')</form>
@endif
@endsection
