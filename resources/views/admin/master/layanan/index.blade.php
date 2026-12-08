@extends('layouts.admin')

@use('App\Support\Format')

@section('judul', 'Paket & Harga')

@section('content')
    <x-admin.header judul="Paket & Harga" deskripsi="Paket grooming dan Pet Hotel yang tampil di halaman depan dan form reservasi. Harga baru hanya berlaku untuk reservasi berikutnya.">
        <x-slot:aksi>
            <x-ui.tombol varian="garis" :href="route('admin.master.checklist.index')">Checklist tindakan</x-ui.tombol>
            <x-ui.tombol :href="route('admin.master.layanan.create')">+ Tambah paket</x-ui.tombol>
        </x-slot:aksi>
    </x-admin.header>

    @foreach (['grooming' => 'Grooming', 'penitipan' => 'Pet Hotel'] as $kategori => $judul)
        @php $daftar = $layanan->get($kategori, collect()); @endphp
        <section class="mt-8" aria-labelledby="h-{{ $kategori }}">
            <div class="flex items-center justify-between gap-3">
                <h2 id="h-{{ $kategori }}" class="text-lg font-bold text-zinc-900">{{ $judul }} <span class="text-sm font-normal text-zinc-500">· {{ $daftar->count() }} paket</span></h2>
                <a href="{{ route('admin.master.layanan.create', ['kategori' => $kategori]) }}" class="text-sm font-semibold text-zinc-700 underline-offset-4 hover:underline">+ Paket {{ strtolower($judul) }}</a>
            </div>

            @if ($daftar->isEmpty())
                <p class="mt-3 rounded-2xl border border-dashed border-stone-300 bg-white px-5 py-8 text-center text-sm text-zinc-500">Belum ada paket {{ strtolower($judul) }}.</p>
            @else
                <ul class="mt-3 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($daftar as $s)
                        <li @class(['flex flex-col rounded-2xl border bg-white p-5', 'border-stone-200' => $s->is_active, 'border-dashed border-stone-300 opacity-75' => ! $s->is_active])>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-base font-bold text-zinc-900">{{ $s->nama_paket }}</h3>
                                    <p class="text-xs text-zinc-500">
                                        {{ $s->jenis_hewan === 'semua' ? 'Kucing & anjing' : ucfirst($s->jenis_hewan) }}@if ($s->durasi_menit) · {{ $s->durasi_menit }} menit @endif · {{ $s->reservations_count }} reservasi
                                    </p>
                                </div>
                                {{-- Toggle aktif / nonaktif --}}
                                <form method="POST" action="{{ route('admin.master.layanan.toggle', $s) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" role="switch" aria-checked="{{ $s->is_active ? 'true' : 'false' }}" aria-label="{{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $s->nama_paket }}"
                                            class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 {{ $s->is_active ? 'bg-zinc-900' : 'bg-stone-300' }}">
                                        <span class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition {{ $s->is_active ? 'left-[1.375rem]' : 'left-0.5' }}"></span>
                                    </button>
                                </form>
                            </div>

                            <p class="mt-3 font-display text-2xl font-extrabold text-zinc-900">
                                @if ($s->punyaHargaUkuran())<span class="text-sm font-semibold text-zinc-500">mulai </span>@endif{{ Format::rupiah($s->hargaMulai()) }}<span class="text-sm font-semibold text-zinc-500">{{ $s->isPenitipan() ? ' / hari' : '' }}</span>
                            </p>

                            @if ($s->punyaHargaUkuran())
                                <dl class="mt-3 divide-y divide-stone-100 rounded-xl border border-stone-200 text-sm">
                                    @foreach ($s->rincianUkuran() as $u)
                                        <div class="flex items-center justify-between gap-3 px-3 py-2">
                                            <dt class="text-zinc-600">{{ \Illuminate\Support\Str::before($u['label'], ' ·') }} <span class="text-xs text-zinc-400">{{ \Illuminate\Support\Str::after($u['label'], '· ') }}</span></dt>
                                            <dd class="font-semibold">{{ Format::rupiah($u['harga']) }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif

                            @if ($s->deskripsi)
                                <p class="mt-3 text-sm leading-relaxed text-zinc-600">{{ $s->deskripsi }}</p>
                            @endif

                            @if ($s->daftarFasilitas())
                                <ul class="mt-3 space-y-1 text-sm text-zinc-700">
                                    @foreach ($s->daftarFasilitas() as $f)
                                        <li class="flex items-start gap-2">
                                            <svg viewBox="0 0 20 20" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                                            {{ $f }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="mt-4 flex-1"></div>
                            <div class="flex items-center gap-2 border-t border-stone-100 pt-3">
                                <x-ui.lencana :warna="$s->is_active ? 'hijau' : 'abu'">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.lencana>
                                <x-ui.tombol kecil varian="garis" :href="route('admin.master.layanan.edit', $s)" class="ml-auto">Edit</x-ui.tombol>
                                @if ($s->reservations_count === 0)
                                    <x-admin.form-hapus :action="route('admin.master.layanan.destroy', $s)" judul="Hapus paket?" :pesan="'Paket ' . $s->nama_paket . ' dihapus permanen.'" />
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
@endsection
