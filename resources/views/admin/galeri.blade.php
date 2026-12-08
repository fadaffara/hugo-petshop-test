@extends('layouts.panel')
@use('App\Models\Gallery')
@section('judul', 'Galeri Fasilitas')

@section('konten')
<div x-data="{ modal: @js($errors->any() ? 'tambah' : null), edit: null }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Galeri Fasilitas</h1>
            <p class="mt-1 text-sm text-stone-500">Foto yang tampil di landing page. Tanpa foto, landing memakai ilustrasi.</p>
        </div>
        <button type="button" @click="modal = 'tambah'" class="btn-kuning">Upload foto <x-ikon nama="unggah" class="h-4 w-4"/></button>
    </div>

    @if ($errors->any())<div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif

    <nav class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.galeri.index') }}" @class(['pil', 'pil-aktif' => ! $kat])>Semua ({{ $total }})</a>
        @foreach (Gallery::KATEGORI as $k => $l)
            <a href="{{ route('admin.galeri.index', ['kategori' => $k]) }}" @class(['pil', 'pil-aktif' => $kat === $k])>{{ $l }} ({{ $hitung[$k] ?? 0 }})</a>
        @endforeach
    </nav>

    <div class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
        @forelse ($daftar as $g)
            <article class="kartu overflow-hidden">
                <div class="relative aspect-[4/3]">
                    @if ($g->url())<img src="{{ $g->url() }}" alt="{{ $g->judul }}" class="h-full w-full object-cover">@else<x-foto-placeholder :kategori="$g->kategori" :judul="$g->judul"/>@endif
                    <span @class(['badge absolute left-2 top-2', 'bg-emerald-100 text-emerald-800' => $g->is_published, 'bg-stone-200 text-stone-600' => ! $g->is_published])>{{ $g->is_published ? 'Tampil' : 'Disembunyikan' }}</span>
                </div>
                <div class="p-3">
                    <p class="truncate text-sm font-semibold">{{ $g->judul }}</p>
                    <p class="text-xs text-stone-400">{{ $g->labelKategori() }}{{ $g->url() ? '' : ' · ilustrasi' }}</p>
                    <div class="mt-3 flex gap-1.5">
                        <button type="button" @click.stop="edit = @js(['id' => $g->id, 'judul' => $g->judul, 'kategori' => $g->kategori, 'url' => route('admin.galeri.update', $g)]); modal = 'edit'" class="btn-garis btn-kecil flex-1">Edit</button>
                        <form method="POST" action="{{ route('admin.galeri.toggle', $g) }}">@csrf @method('PATCH')<button class="btn-garis btn-kecil" title="{{ $g->is_published ? 'Sembunyikan' : 'Tampilkan' }}"><x-ikon :nama="$g->is_published ? 'mata-tutup' : 'mata'" class="h-4 w-4"/></button></form>
                        <form method="POST" action="{{ route('admin.galeri.destroy', $g) }}" onsubmit="return confirm('Hapus foto ini?')">@csrf @method('DELETE')<button class="btn-merah btn-kecil" aria-label="Hapus"><x-ikon nama="sampah" class="h-4 w-4"/></button></form>
                    </div>
                </div>
            </article>
        @empty
            <p class="col-span-full py-14 text-center text-stone-500">Belum ada foto di kategori ini.</p>
        @endforelse
    </div>

    {{-- Modal upload --}}
    <div x-show="modal === 'tambah'" x-cloak class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
        <form method="POST" action="{{ route('admin.galeri.store') }}" enctype="multipart/form-data" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null" x-data="{ pratinjau: [] }">
            @csrf
            <div class="flex items-start justify-between"><div><h3 class="text-lg font-semibold">Upload foto fasilitas</h3><p class="text-sm text-stone-500">Bisa beberapa foto sekaligus (maks 10).</p></div><button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button></div>
            <label class="mt-5 block cursor-pointer rounded-2xl border border-dashed border-ink/60 bg-cream-100 p-6 text-center">
                <input type="file" name="foto[]" multiple required accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pratinjau = [...$event.target.files].map(f => URL.createObjectURL(f))">
                <x-ikon nama="unggah" class="mx-auto h-5 w-5"/><span class="mt-2 block text-sm font-semibold">Klik untuk pilih foto</span><span class="text-xs text-stone-400">JPG / PNG · maks 3 MB per foto</span>
                <span class="mt-3 flex flex-wrap justify-center gap-2"><template x-for="u in pratinjau" :key="u"><img :src="u" class="h-16 w-16 rounded-lg object-cover" alt=""></template></span>
            </label>
            <label class="label mt-4">Judul</label><input name="judul" value="{{ old('judul') }}" required maxlength="120" class="input" placeholder="Contoh: Meja grooming">
            <p class="label mt-4">Kategori</p>
            <div class="flex flex-wrap gap-2">
                @foreach (Gallery::KATEGORI as $k => $l)<label><input type="radio" name="kategori" value="{{ $k }}" @checked(old('kategori', $kat ?? 'grooming') === $k) class="peer sr-only"><span class="pil peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white">{{ $l }}</span></label>@endforeach
            </div>
            <label class="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" checked class="rounded text-ink focus:ring-ink">Langsung tampilkan di landing page</label>
            <div class="mt-5 flex justify-end gap-2"><button type="button" @click="modal = null" class="btn-garis">Batal</button><button class="btn-kuning">Upload</button></div>
        </form>
    </div>

    {{-- Modal edit --}}
    <template x-if="modal === 'edit' && edit">
        <div class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
            <form method="POST" :action="edit.url" enctype="multipart/form-data" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null">
                @csrf @method('PUT')
                <div class="flex items-start justify-between"><h3 class="text-lg font-semibold">Edit foto</h3><button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button></div>
                <label class="label mt-4">Judul</label><input name="judul" x-model="edit.judul" required maxlength="120" class="input">
                <p class="label mt-4">Kategori</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (Gallery::KATEGORI as $k => $l)<label><input type="radio" name="kategori" value="{{ $k }}" x-model="edit.kategori" class="peer sr-only"><span class="pil peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white">{{ $l }}</span></label>@endforeach
                </div>
                <label class="label mt-4">Ganti foto (opsional)</label><input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="input py-2">
                <div class="mt-5 flex justify-end gap-2"><button type="button" @click="modal = null" class="btn-garis">Batal</button><button class="btn-kuning">Simpan</button></div>
            </form>
        </div>
    </template>
</div>
@endsection
