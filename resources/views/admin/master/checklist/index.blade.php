@extends('layouts.admin')

@section('judul', 'Master checklist')

@section('content')
    @php
        $tabs = ['grooming' => 'Grooming', 'penitipan' => 'Pet Hotel'];
        $input = 'block w-full min-w-0 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
        $panah = 'grid h-8 w-8 place-items-center rounded-full text-zinc-900 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent';
    @endphp

    <x-admin.header judul="Master checklist" deskripsi="Daftar tindakan yang muncul sebagai kotak centang di halaman Proses Layanan. Urutan di sini menjadi urutan di form dan di Healthy Report Card. Riwayat perawatan yang sudah tersimpan tidak ikut berubah." />

    <nav class="mt-6" aria-label="Kategori checklist">
        <ul class="flex gap-2">
            @foreach ($tabs as $kunci => $nama)
                @php $aktif = $kategori === $kunci; @endphp
                <li>
                    <a href="{{ route('admin.master.checklist.index', ['kategori' => $kunci]) }}" @if ($aktif) aria-current="page" @endif
                       class="inline-block rounded-full border-2 px-5 py-2 text-sm font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2 {{ $aktif ? 'border-zinc-900 bg-zinc-900 text-white' : 'border-stone-200 bg-white text-zinc-900 hover:border-zinc-400' }}">
                        {{ $nama }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <form method="POST" action="{{ route('admin.master.checklist.store') }}" class="mt-5 flex flex-col gap-3 rounded-2xl border border-stone-200 bg-white p-4 sm:flex-row sm:items-end">
        @csrf
        <input type="hidden" name="kategori" value="{{ $kategori }}">
        <div class="flex-1">
            <label for="nama-baru" class="block text-sm font-semibold text-zinc-900">Tambah tindakan {{ $tabs[$kategori] }}</label>
            <input id="nama-baru" type="text" name="nama_tindakan" maxlength="150" required value="{{ old('nama_tindakan') }}" placeholder="Contoh: Perawatan bulu rontok" class="mt-2 {{ $input }}">
        </div>
        <x-admin.tombol varian="primer">Tambah di urutan terakhir</x-admin.tombol>
    </form>

    @if ($items->isEmpty())
        <p class="mt-6 rounded-2xl border border-dashed border-stone-200 bg-white p-8 text-center text-sm text-zinc-500">
            Belum ada tindakan untuk {{ $tabs[$kategori] }}. Form Proses Layanan akan kosong sampai Anda menambahkannya.
        </p>
    @else
        <ol class="mt-6 divide-y divide-stone-100 overflow-hidden rounded-2xl border border-stone-200 bg-white">
            @foreach ($items as $i => $it)
                <li class="flex flex-wrap items-center gap-3 px-4 py-3 {{ $it->is_active ? '' : 'bg-stone-50/50' }}">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-stone-50 font-display text-sm font-bold text-zinc-900" aria-label="Urutan {{ $i + 1 }}">{{ $i + 1 }}</span>

                    <div class="flex shrink-0 gap-1">
                        <form method="POST" action="{{ route('admin.master.checklist.naik', $it) }}">
                            @csrf
                            <button type="submit" @disabled($loop->first) aria-label="Naikkan {{ $it->nama_tindakan }}" class="{{ $panah }}">
                                <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 12.7a1 1 0 010-1.4l4-4a1 1 0 011.4 0l4 4a1 1 0 11-1.4 1.4L10 9.4l-3.3 3.3a1 1 0 01-1.4 0z" clip-rule="evenodd"/></svg>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.master.checklist.turun', $it) }}">
                            @csrf
                            <button type="submit" @disabled($loop->last) aria-label="Turunkan {{ $it->nama_tindakan }}" class="{{ $panah }}">
                                <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M14.7 7.3a1 1 0 010 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L10 10.6l3.3-3.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('admin.master.checklist.update', $it) }}" class="flex min-w-[12rem] flex-1 items-center gap-2">
                        @csrf @method('PUT')
                        <label for="item-{{ $it->id }}" class="sr-only">Nama tindakan nomor {{ $i + 1 }}</label>
                        <input id="item-{{ $it->id }}" type="text" name="nama_tindakan" maxlength="150" value="{{ $it->nama_tindakan }}" class="{{ $input }}">
                        <x-admin.tombol varian="sekunder" kecil>Simpan</x-admin.tombol>
                    </form>

                    <form method="POST" action="{{ route('admin.master.checklist.toggle', $it) }}">
                        @csrf @method('PATCH')
                        <button type="submit" role="switch" aria-checked="{{ $it->is_active ? 'true' : 'false' }}" aria-label="{{ $it->nama_tindakan }} aktif"
                                class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2 {{ $it->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-stone-50 text-zinc-500 hover:bg-stone-200' }}">
                            <span class="h-2 w-2 rounded-full {{ $it->is_active ? 'bg-emerald-600' : 'bg-stone-400' }}" aria-hidden="true"></span>
                            {{ $it->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>

                    <x-admin.form-hapus :action="route('admin.master.checklist.destroy', $it)" judul="Hapus tindakan?"
                        :pesan="'Tindakan ' . $it->nama_tindakan . ' dihapus dari master. Riwayat perawatan lama tetap menyimpan teksnya.'" />
                </li>
            @endforeach
        </ol>
    @endif
@endsection
