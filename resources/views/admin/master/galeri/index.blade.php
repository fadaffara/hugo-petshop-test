@extends('layouts.admin')

@use('App\Models\Gallery')

@section('judul', 'Galeri Fasilitas')

@section('content')
    @php
        $pill = 'inline-flex items-center gap-2 whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900';
        $kolom = 'mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
        $bukaUnggah = $errors->unggah->isNotEmpty();
    @endphp

    <div x-data="{ unggah: @js($bukaUnggah) }" @keydown.escape.window="unggah = false">
        <x-admin.header judul="Galeri Fasilitas" deskripsi="Foto ruang grooming, kandang Pet Hotel, dan area toko untuk halaman depan. {{ $tampil }} dari {{ $total }} foto sedang tampil.">
            <x-slot:aksi>
                <x-ui.tombol varian="garis" :href="route('admin.master.testimoni.index')">Kelola testimoni</x-ui.tombol>
                <x-ui.tombol type="button" @click="unggah = true">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 16V5m0 0L8 9m4-4 4 4M5 15v3.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V15"/></svg>
                    Upload foto
                </x-ui.tombol>
            </x-slot:aksi>
        </x-admin.header>

        {{-- Tab kategori --}}
        <nav class="-mx-4 mt-6 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Kategori galeri">
            <ul class="flex gap-2">
                <li>
                    <a href="{{ route('admin.master.galeri.index') }}" @if (! $kategori) aria-current="page" @endif
                       class="{{ $pill }} {{ ! $kategori ? 'bg-zinc-900 text-white' : 'border border-stone-300 bg-white text-zinc-700 hover:bg-stone-50' }}">
                        Semua <span class="rounded-full px-1.5 text-xs {{ ! $kategori ? 'bg-white/20' : 'bg-stone-100' }}">{{ $total }}</span>
                    </a>
                </li>
                @foreach (Gallery::LABEL as $nilai => $label)
                    @php $aktif = $kategori === $nilai; @endphp
                    <li>
                        <a href="{{ route('admin.master.galeri.index', ['kategori' => $nilai]) }}" @if ($aktif) aria-current="page" @endif
                           class="{{ $pill }} {{ $aktif ? 'bg-zinc-900 text-white' : 'border border-stone-300 bg-white text-zinc-700 hover:bg-stone-50' }}">
                            {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $aktif ? 'bg-white/20' : 'bg-stone-100' }}">{{ $jumlah[$nilai] ?? 0 }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Grid kartu foto --}}
        @if ($galeri->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-14 text-center">
                <p class="font-semibold text-zinc-900">Belum ada foto</p>
                <p class="mt-1 text-sm text-zinc-500">Selama kosong, halaman depan menampilkan ilustrasi bawaan.</p>
            </div>
        @else
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($galeri as $g)
                    <li x-data="{ edit: false }" class="flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white">
                        <div class="relative aspect-[4/3] bg-cream">
                            <img src="{{ $g->image_url }}" alt="{{ $g->judul }}" loading="lazy" class="h-full w-full object-cover {{ $g->is_published ? '' : 'opacity-50 grayscale' }}">
                            @if ($g->isIlustrasi())
                                <span class="absolute left-2 top-2 rounded-full bg-white/90 px-2 py-0.5 text-[10px] font-bold text-zinc-700">Ilustrasi bawaan</span>
                            @endif
                            @unless ($g->is_published)
                                <span class="absolute right-2 top-2 rounded-full bg-zinc-900 px-2 py-0.5 text-[10px] font-bold text-white">Disembunyikan</span>
                            @endunless
                        </div>

                        <div class="flex flex-1 flex-col p-3.5" x-show="!edit">
                            <p class="line-clamp-2 text-sm font-semibold text-zinc-900">{{ $g->judul }}</p>
                            <p class="text-xs text-zinc-500">{{ $g->kategori_label }}</p>

                            <form method="POST" action="{{ route('admin.master.galeri.toggle', $g) }}" class="mt-3">
                                @csrf
                                @method('PATCH')
                                <button type="submit" role="switch" aria-checked="{{ $g->is_published ? 'true' : 'false' }}"
                                        class="flex w-full items-center justify-between gap-3 rounded-xl bg-cream px-3 py-2 text-left text-xs font-semibold text-zinc-800 hover:bg-cream-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                                    Tampil di landing
                                    <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition {{ $g->is_published ? 'bg-zinc-900' : 'bg-stone-300' }}">
                                        <span class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition {{ $g->is_published ? 'left-[1.15rem]' : 'left-0.5' }}"></span>
                                    </span>
                                </button>
                            </form>

                            <div class="mt-2 flex items-center gap-2">
                                <x-ui.tombol kecil varian="garis" type="button" @click="edit = true" class="flex-1">Edit</x-ui.tombol>
                                <x-admin.form-hapus :action="route('admin.master.galeri.destroy', $g)" judul="Hapus foto ini?"
                                    :pesan="'Foto ' . $g->judul . ' dihapus permanen dari galeri.'" />
                            </div>
                        </div>

                        {{-- Edit judul / kategori / ganti foto --}}
                        <form x-show="edit" x-cloak method="POST" action="{{ route('admin.master.galeri.update', $g) }}" enctype="multipart/form-data" class="space-y-2.5 p-3.5">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="judul-{{ $g->id }}" class="text-xs font-semibold text-zinc-700">Judul</label>
                                <input id="judul-{{ $g->id }}" type="text" name="judul" value="{{ $g->judul }}" maxlength="100" required class="mt-1 block w-full rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm">
                            </div>
                            <div>
                                <label for="kat-{{ $g->id }}" class="text-xs font-semibold text-zinc-700">Kategori</label>
                                <select id="kat-{{ $g->id }}" name="kategori" class="mt-1 block w-full rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm">
                                    @foreach (Gallery::LABEL as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected($g->kategori === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="foto-{{ $g->id }}" class="text-xs font-semibold text-zinc-700">Ganti foto <span class="font-normal text-zinc-400">(opsional)</span></label>
                                <input id="foto-{{ $g->id }}" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                            </div>
                            <div class="flex gap-2 pt-1">
                                <x-ui.tombol kecil class="flex-1">Simpan</x-ui.tombol>
                                <x-ui.tombol kecil varian="garis" type="button" @click="edit = false">Batal</x-ui.tombol>
                            </div>
                        </form>
                    </li>
                @endforeach
            </ul>
            <div class="mt-5">{{ $galeri->links() }}</div>
        @endif

        {{-- Modal upload --}}
        <div x-show="unggah" x-cloak class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-zinc-900/40 p-4" @click.self="unggah = false" role="dialog" aria-modal="true" aria-labelledby="judul-unggah">
            <form method="POST" action="{{ route('admin.master.galeri.store') }}" enctype="multipart/form-data" x-data="fotoPerawatan(null)"
                  class="w-full max-w-md space-y-4 rounded-2xl border border-stone-200 bg-white p-6 shadow-xl">
                @csrf
                <h2 id="judul-unggah" class="text-lg font-bold text-zinc-900">Upload foto</h2>

                <label class="relative grid aspect-[4/3] cursor-pointer place-items-center overflow-hidden rounded-xl border-2 border-dashed border-stone-300 bg-cream hover:border-zinc-900 focus-within:ring-2 focus-within:ring-amber-500">
                    <input type="file" name="foto" required accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pilih($event)">
                    <img x-show="tampil" :src="preview" alt="Pratinjau foto" class="absolute inset-0 h-full w-full object-cover">
                    <span x-show="!tampil" class="text-center text-sm font-semibold text-zinc-500">Pilih foto<span class="block text-xs font-normal">JPG, PNG, WebP · maks. 8 MB</span></span>
                </label>
                @error('foto', 'unggah')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror

                <div>
                    <label for="u-judul" class="block text-sm font-semibold text-zinc-800">Judul</label>
                    <input id="u-judul" type="text" name="judul" value="{{ old('judul') }}" maxlength="100" required placeholder="Contoh: Ruang grooming ber-AC" class="{{ $kolom }}">
                    @error('judul', 'unggah')<p class="mt-1.5 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="u-kat" class="block text-sm font-semibold text-zinc-800">Kategori</label>
                    <select id="u-kat" name="kategori" class="{{ $kolom }}">
                        @foreach (Gallery::LABEL as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('kategori', $kategori) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm text-zinc-700">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" checked class="rounded border-stone-400 text-zinc-900 focus:ring-amber-500"> Tampil di landing
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.tombol varian="garis" type="button" @click="unggah = false">Batal</x-ui.tombol>
                    <x-ui.tombol>Upload</x-ui.tombol>
                </div>
            </form>
        </div>
    </div>
@endsection
