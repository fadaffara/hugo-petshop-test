@extends('layouts.admin')

@section('judul', 'Pengaturan')

@section('content')
    @php
        $kartu = 'rounded-2xl border border-stone-200 bg-white p-5 sm:p-6';
        $kolom = 'mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
        $label = 'block text-sm font-semibold text-zinc-800';
        $err = 'mt-1.5 text-sm font-medium text-rose-700';
    @endphp

    <x-admin.header judul="Pengaturan" deskripsi="Profil toko, aturan pembayaran DP, dan akun admin." />

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        {{-- ===== Profil toko ===== --}}
        <section class="{{ $kartu }}" aria-labelledby="h-toko">
            <h2 id="h-toko" class="text-base font-bold text-zinc-900">Profil toko</h2>
            <p class="text-sm text-zinc-500">Tampil di halaman depan (Kontak & footer) dan PDF Healthy Report Card.</p>

            <form method="POST" action="{{ route('admin.pengaturan.toko') }}" class="mt-5 space-y-4" novalidate>
                @csrf
                @method('PUT')
                @foreach ([['nama', 'Nama toko', 'text', $toko['nama']], ['telepon', 'No. telepon / WhatsApp', 'tel', $toko['telepon']], ['email', 'Email toko', 'email', $toko['email']], ['jam_buka', 'Jam buka', 'text', $toko['jam_buka']]] as [$nama, $teks, $tipe, $nilai])
                    <div>
                        <label for="t-{{ $nama }}" class="{{ $label }}">{{ $teks }}@if ($nama === 'email') <span class="font-normal text-zinc-500">(opsional)</span>@endif</label>
                        <input id="t-{{ $nama }}" type="{{ $tipe }}" name="{{ $nama }}" value="{{ old($nama, $nilai) }}" class="{{ $kolom }}">
                        @error($nama, 'toko')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <div>
                    <label for="t-alamat" class="{{ $label }}">Alamat</label>
                    <textarea id="t-alamat" name="alamat" rows="2" class="{{ $kolom }}">{{ old('alamat', $toko['alamat']) }}</textarea>
                    @error('alamat', 'toko')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <x-ui.tombol>Simpan profil toko</x-ui.tombol>
            </form>
        </section>

        {{-- ===== Pembayaran DP ===== --}}
        <section class="{{ $kartu }}" aria-labelledby="h-dp">
            <h2 id="h-dp" class="text-base font-bold text-zinc-900">Pembayaran DP</h2>
            <p class="text-sm text-zinc-500">Berlaku untuk reservasi baru. Reservasi yang sudah dibuat tetap memakai nominal saat dipesan.</p>

            <form method="POST" action="{{ route('admin.pengaturan.pembayaran') }}" enctype="multipart/form-data" class="mt-5 space-y-4" novalidate x-data="fotoPerawatan(@js($dp['qris']))">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="d-persen" class="{{ $label }}">Besaran DP</label>
                        <div class="relative">
                            <input id="d-persen" type="number" name="dp_persen" min="10" max="100" value="{{ old('dp_persen', $dp['persen']) }}" class="{{ $kolom }} pr-10">
                            <span class="pointer-events-none absolute inset-y-0 right-0 mt-1.5 grid place-items-center pr-3.5 text-sm font-semibold text-zinc-400">%</span>
                        </div>
                        @error('dp_persen', 'dp')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="d-batas" class="{{ $label }}">Batas waktu bayar</label>
                        <div class="relative">
                            <input id="d-batas" type="number" name="dp_batas_jam" min="1" max="24" value="{{ old('dp_batas_jam', $dp['batas_jam']) }}" class="{{ $kolom }} pr-12">
                            <span class="pointer-events-none absolute inset-y-0 right-0 mt-1.5 grid place-items-center pr-3.5 text-sm font-semibold text-zinc-400">jam</span>
                        </div>
                        @error('dp_batas_jam', 'dp')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>

                <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl bg-cream px-4 py-3">
                    <span>
                        <span class="block text-sm font-semibold text-zinc-800">Batalkan otomatis jika lewat batas bayar</span>
                        <span class="block text-xs text-zinc-500">Reservasi tanpa bukti DP dibatalkan dan kuotanya dilepas.</span>
                    </span>
                    <span class="relative inline-flex shrink-0">
                        <input type="hidden" name="dp_batal_otomatis" value="0">
                        <input type="checkbox" name="dp_batal_otomatis" value="1" @checked(old('dp_batal_otomatis', $dp['batal_otomatis'])) class="peer sr-only">
                        <span class="h-6 w-11 rounded-full bg-stone-300 transition peer-checked:bg-zinc-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500"></span>
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>

                <fieldset>
                    <legend class="{{ $label }}">Rekening tujuan <span class="font-normal text-zinc-500">(cadangan bila QRIS belum ada)</span></legend>
                    <div class="mt-1.5 grid gap-3 sm:grid-cols-3">
                        <input type="text" name="rekening_bank" value="{{ old('rekening_bank', $dp['rekening']['bank']) }}" placeholder="Bank" aria-label="Bank" class="{{ $kolom }} !mt-0">
                        <input type="text" name="rekening_nomor" value="{{ old('rekening_nomor', $dp['rekening']['nomor']) }}" placeholder="No. rekening" aria-label="Nomor rekening" inputmode="numeric" class="{{ $kolom }} !mt-0">
                        <input type="text" name="rekening_nama" value="{{ old('rekening_nama', $dp['rekening']['atas_nama']) }}" placeholder="Atas nama" aria-label="Atas nama" class="{{ $kolom }} !mt-0">
                    </div>
                </fieldset>

                <div>
                    <p class="{{ $label }}">QR Code QRIS toko</p>
                    <div class="mt-1.5 flex flex-col gap-4 sm:flex-row sm:items-start">
                        <label class="relative grid aspect-square w-40 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-xl border-2 border-dashed border-stone-300 bg-cream hover:border-zinc-900 focus-within:ring-2 focus-within:ring-amber-500">
                            <input type="file" name="qris" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pilih($event)">
                            <img x-show="tampil" :src="preview" alt="QR Code QRIS" class="absolute inset-0 h-full w-full bg-white object-contain p-1.5">
                            <span x-show="!tampil" class="px-3 text-center text-xs font-semibold text-zinc-500">Upload gambar QRIS</span>
                        </label>
                        <div class="text-xs leading-relaxed text-zinc-500">
                            <p>Gambar ini tampil di halaman pembayaran pelanggan bersama nominal DP dan hitung mundur batas bayar.</p>
                            <p class="mt-1">JPG, PNG, atau WebP, maks. 5 MB. Klik kotak untuk mengganti.</p>
                            @if ($dp['qris'])
                                <button type="submit" form="hapus-qris" class="mt-2 font-semibold text-rose-700 hover:underline">Hapus QRIS</button>
                            @endif
                        </div>
                    </div>
                    @error('qris', 'dp')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>

                <x-ui.tombol>Simpan pembayaran</x-ui.tombol>
            </form>
            <form method="POST" action="{{ route('admin.pengaturan.qris.hapus') }}" id="hapus-qris" class="hidden"
                  @submit.prevent="$dispatch('minta-konfirmasi', { judul: 'Hapus QRIS?', pesan: 'Halaman pembayaran pelanggan akan menampilkan rekening tujuan sampai QRIS baru diunggah.', tombol: 'Ya, hapus', bahaya: true, form: $el })">
                @csrf
                @method('DELETE')
            </form>
        </section>

        {{-- ===== Akun admin ===== --}}
        <section class="{{ $kartu }} xl:col-span-2" aria-labelledby="h-akun" x-data="{ lihat: false }">
            <h2 id="h-akun" class="text-base font-bold text-zinc-900">Akun admin</h2>
            <p class="text-sm text-zinc-500">Ubah email login atau ganti kata sandi. Wajib memasukkan kata sandi saat ini.</p>

            <form method="POST" action="{{ route('admin.pengaturan.akun') }}" class="mt-5 grid gap-4 md:grid-cols-2" novalidate>
                @csrf
                @method('PUT')
                <div>
                    <label for="a-email" class="{{ $label }}">Email login</label>
                    <input id="a-email" type="email" name="email" value="{{ old('email', $admin->email) }}" autocomplete="username" class="{{ $kolom }}">
                    @error('email', 'akun')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="a-lama" class="{{ $label }}">Kata sandi saat ini</label>
                    <input id="a-lama" :type="lihat ? 'text' : 'password'" name="current_password" autocomplete="current-password" class="{{ $kolom }}">
                    @error('current_password', 'akun')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="a-baru" class="{{ $label }}">Kata sandi baru <span class="font-normal text-zinc-500">(kosongkan bila tidak diganti)</span></label>
                    <input id="a-baru" :type="lihat ? 'text' : 'password'" name="password" autocomplete="new-password" class="{{ $kolom }}">
                    @error('password', 'akun')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="a-ulang" class="{{ $label }}">Ulangi kata sandi baru</label>
                    <input id="a-ulang" :type="lihat ? 'text' : 'password'" name="password_confirmation" autocomplete="new-password" class="{{ $kolom }}">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm text-zinc-600">
                        <input type="checkbox" x-model="lihat" class="rounded border-stone-300 text-zinc-900 focus:ring-amber-500"> Tampilkan kata sandi
                    </label>
                    <x-ui.tombol varian="gelap">Simpan akun admin</x-ui.tombol>
                </div>
            </form>
        </section>
    </div>
@endsection
