{{-- Akun Saya. Pelanggan memakai layout dashboard, admin memakai layout admin. Tanpa form verifikasi email Breeze. --}}
@extends($user->isAdmin() ? 'layouts.admin' : 'layouts.dashboard')

@section('judul', 'Akun Saya')

@section('content')
    @php
        $kartu = 'rounded-2xl border border-stone-200 bg-white p-5 sm:p-6';
        $err = 'mt-1.5 text-sm font-medium text-rose-700';
        $kolom = 'mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
    @endphp

    <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Akun Saya</h1>
    <p class="mt-1 text-sm text-zinc-500">Ubah data diri dan kata sandi akun Anda.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Data akun --}}
        <section class="{{ $kartu }}" aria-labelledby="h-data">
            <h2 id="h-data" class="text-base font-bold text-zinc-900">Data akun</h2>
            <p class="mt-0.5 text-sm text-zinc-500">Nomor WhatsApp dipakai admin untuk menghubungi Anda soal reservasi.</p>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4" novalidate>
                @csrf
                @method('PATCH')

                <div>
                    <label for="p-name" class="block text-sm font-semibold text-zinc-800">Nama</label>
                    <input id="p-name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name" class="{{ $kolom }}">
                    @error('name', 'updateProfile')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="p-email" class="block text-sm font-semibold text-zinc-800">Email</label>
                    <input id="p-email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username" inputmode="email" class="{{ $kolom }}">
                    @error('email', 'updateProfile')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="p-wa" class="block text-sm font-semibold text-zinc-800">
                        Nomor WhatsApp @if ($user->isAdmin())<span class="font-normal text-zinc-500">(opsional)</span>@endif
                    </label>
                    <input id="p-wa" name="no_wa" type="tel" value="{{ old('no_wa', $user->no_wa) }}" autocomplete="tel" inputmode="tel" placeholder="0812 3456 7890" class="{{ $kolom }}">
                    @error('no_wa', 'updateProfile')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>

                <x-ui.tombol>Simpan perubahan</x-ui.tombol>
            </form>
        </section>

        {{-- Kata sandi --}}
        <section class="{{ $kartu }}" aria-labelledby="h-sandi" x-data="{ lihat: false }">
            <h2 id="h-sandi" class="text-base font-bold text-zinc-900">Ganti kata sandi</h2>
            <p class="mt-0.5 text-sm text-zinc-500">Minimal 8 karakter.</p>

            <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4" novalidate>
                @csrf
                @method('PUT')

                <div>
                    <label for="p-lama" class="block text-sm font-semibold text-zinc-800">Kata sandi saat ini</label>
                    <input id="p-lama" name="current_password" :type="lihat ? 'text' : 'password'" autocomplete="current-password" class="{{ $kolom }}">
                    @error('current_password', 'updatePassword')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="p-baru" class="block text-sm font-semibold text-zinc-800">Kata sandi baru</label>
                    <input id="p-baru" name="password" :type="lihat ? 'text' : 'password'" autocomplete="new-password" class="{{ $kolom }}">
                    @error('password', 'updatePassword')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="p-ulang" class="block text-sm font-semibold text-zinc-800">Ulangi kata sandi baru</label>
                    <input id="p-ulang" name="password_confirmation" :type="lihat ? 'text' : 'password'" autocomplete="new-password" class="{{ $kolom }}">
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-zinc-600">
                    <input type="checkbox" x-model="lihat" class="rounded border-stone-300 text-zinc-900 focus:ring-zinc-900/20"> Tampilkan kata sandi
                </label>

                <div><x-ui.tombol varian="gelap">Ganti kata sandi</x-ui.tombol></div>
            </form>
        </section>

        @unless ($user->isAdmin())
            {{-- Hapus akun (pelanggan) --}}
            <section class="{{ $kartu }} lg:col-span-2" aria-labelledby="h-hapus" x-data="{ yakin: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
                <h2 id="h-hapus" class="text-base font-bold text-rose-700">Hapus akun</h2>
                <p class="mt-0.5 text-sm text-zinc-500">Profil anabul ikut terhapus. Riwayat reservasi tetap tersimpan di toko untuk keperluan pembukuan.</p>

                <x-ui.tombol varian="bahaya" type="button" class="mt-4" x-show="!yakin" @click="yakin = true">Hapus akun saya</x-ui.tombol>

                <form method="POST" action="{{ route('profile.destroy') }}" x-show="yakin" x-cloak class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end" novalidate>
                    @csrf
                    @method('DELETE')
                    <div class="sm:w-72">
                        <label for="p-hapus" class="block text-sm font-semibold text-zinc-800">Ketik kata sandi untuk konfirmasi</label>
                        <input id="p-hapus" name="password" type="password" autocomplete="current-password" class="{{ $kolom }}">
                        @error('password', 'userDeletion')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex gap-2">
                        <x-ui.tombol varian="bahaya">Ya, hapus akun</x-ui.tombol>
                        <x-ui.tombol varian="garis" type="button" @click="yakin = false">Batal</x-ui.tombol>
                    </div>
                </form>
            </section>
        @endunless
    </div>
@endsection
