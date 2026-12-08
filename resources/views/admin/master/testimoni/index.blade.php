@extends('layouts.admin')

@use('App\Support\GambarUpload')

@section('judul', 'Testimoni pelanggan')

@section('content')
    <x-admin.header judul="Testimoni pelanggan" deskripsi="Ulasan dan balasan admin yang tampil di halaman depan. Lima testimoni terbaru yang ditampilkan.">
        <x-slot:aksi>
            <x-admin.tombol varian="primer" :href="route('admin.master.testimoni.create')">Tambah testimoni</x-admin.tombol>
        </x-slot:aksi>
    </x-admin.header>

    @if ($testimoni->isEmpty())
        <p class="mt-6 rounded-2xl border border-dashed border-stone-200 bg-white p-10 text-center text-sm text-zinc-500">Belum ada testimoni.</p>
    @else
        <ul class="mt-6 space-y-4">
            @foreach ($testimoni as $t)
                <li class="flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-5 sm:flex-row">
                    @if ($t->foto_path)
                        <img src="{{ GambarUpload::url($t->foto_path) }}" alt="Foto {{ $t->nama_hewan }}" loading="lazy" class="h-24 w-24 shrink-0 rounded-2xl bg-stone-50 object-cover">
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">{{ $t->nama_pemilik }} <span class="font-normal text-zinc-500">pemilik {{ $t->nama_hewan }} ({{ $t->jenis_hewan }})</span></p>
                        <blockquote class="mt-2 text-sm leading-relaxed text-zinc-900/90">{{ $t->pesan_pelanggan }}</blockquote>
                        @if ($t->balasan_admin)
                            <p class="mt-3 border-l-4 border-stone-200 pl-3 text-sm text-zinc-600"><span class="font-semibold text-zinc-900">Balasan:</span> {{ $t->balasan_admin }}</p>
                        @else
                            <p class="mt-3 text-xs font-semibold text-zinc-500">Belum dibalas.</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-start gap-1">
                        <x-admin.tombol varian="sekunder" kecil :href="route('admin.master.testimoni.edit', $t)">Edit atau balas</x-admin.tombol>
                        <x-admin.form-hapus :action="route('admin.master.testimoni.destroy', $t)" judul="Hapus testimoni?"
                            :pesan="'Testimoni dari ' . $t->nama_pemilik . ' dihapus dari halaman depan.'" />
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $testimoni->links() }}</div>
    @endif
@endsection
