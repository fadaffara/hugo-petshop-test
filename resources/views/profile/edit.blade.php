@extends('layouts.panel')
@use('App\Support\Format')
@section('judul', 'Akun Saya')

@section('konten')
    <h1 class="text-2xl font-semibold">Akun Saya</h1>
    <p class="mt-1 text-sm text-stone-500">Data kontak dipakai admin untuk konfirmasi reservasi.</p>

    <div class="mt-6 grid max-w-3xl gap-5">
        <form method="POST" action="{{ route('profile.update') }}" class="kartu p-6">
            @csrf @method('PATCH')
            <h2 class="text-lg font-semibold">Data akun</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="name">Nama lengkap</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input @error('name', 'updateProfile') input-galat @enderror">
                    @error('name', 'updateProfile')<p class="galat">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="no_wa">No. HP / WhatsApp</label>
                    <input id="no_wa" name="no_wa" value="{{ old('no_wa', $user->no_wa ? Format::nomorWaTampil($user->no_wa) : '') }}" inputmode="tel" class="input @error('no_wa', 'updateProfile') input-galat @enderror">
                    @error('no_wa', 'updateProfile')<p class="galat">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="input @error('email', 'updateProfile') input-galat @enderror">
                    @error('email', 'updateProfile')<p class="galat">{{ $message }}</p>@enderror
                </div>
            </div>
            <button class="btn-kuning mt-5">Simpan</button>
        </form>

        <form method="POST" action="{{ route('password.update') }}" class="kartu p-6">
            @csrf @method('PUT')
            <h2 class="text-lg font-semibold">Ubah password</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach (['current_password' => 'Password saat ini', 'password' => 'Password baru', 'password_confirmation' => 'Ulangi password baru'] as $k => $l)
                    <div>
                        <label class="label" for="{{ $k }}">{{ $l }}</label>
                        <input id="{{ $k }}" type="password" name="{{ $k }}" autocomplete="{{ $k === 'current_password' ? 'current-password' : 'new-password' }}" class="input @error($k, 'updatePassword') input-galat @enderror">
                        @error($k, 'updatePassword')<p class="galat">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <button class="btn-hitam mt-5">Ubah password</button>
        </form>

        @unless ($user->isAdmin())
            <form method="POST" action="{{ route('profile.destroy') }}" class="kartu border-rose-200 p-6" onsubmit="return confirm('Hapus akun secara permanen?')">
                @csrf @method('DELETE')
                <h2 class="text-lg font-semibold text-rose-800">Hapus akun</h2>
                <p class="mt-1 text-sm text-stone-500">Akun tidak bisa dihapus selama masih ada reservasi berjalan.</p>
                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <div class="w-64">
                        <label class="label" for="hapus_password">Password</label>
                        <input id="hapus_password" type="password" name="password" class="input @error('password', 'userDeletion') input-galat @enderror">
                        @error('password', 'userDeletion')<p class="galat">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn-merah">Hapus akun</button>
                </div>
            </form>
        @endunless
    </div>
@endsection
