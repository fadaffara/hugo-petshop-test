@extends('layouts.panel')
@section('judul', 'Anabul Saya')

@php
    $modalAwal = $errors->any() ? (old('_pet_id') ? 'edit-' . old('_pet_id') : 'tambah') : ($onboarding || request('tambah') ? 'tambah' : null);
@endphp

@section('konten')
<div x-data="{ modal: @js($modalAwal), hapus: null }">
    @if ($onboarding)
        <div class="kartu mb-6 flex flex-wrap items-center gap-4 p-5">
            <ol class="flex items-center gap-3 text-sm">
                <li class="flex items-center gap-2 text-stone-500"><span class="grid h-6 w-6 place-items-center rounded-full bg-hugo text-ink"><x-ikon nama="centang" class="h-3.5 w-3.5"/></span>Akun</li>
                <li class="h-px w-10 bg-garis"></li>
                <li class="flex items-center gap-2 font-semibold"><span class="grid h-6 w-6 place-items-center rounded-full bg-ink text-xs text-white">2</span>Data anabul</li>
            </ol>
            <p class="flex-1 text-sm text-stone-500">Kenalkan anabulmu sekarang supaya reservasi berikutnya tinggal klik.</p>
            <a href="{{ route('dashboard') }}" class="btn-garis">Lewati dulu</a>
        </div>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Anabul Saya</h1>
            <p class="mt-1 text-sm text-stone-500">Data ini dipakai otomatis setiap kamu buat reservasi.</p>
        </div>
        <button type="button" @click.stop="modal = 'tambah'" class="btn-kuning px-6 py-3 text-base">Tambah anabul <x-ikon nama="tambah"/></button>
    </div>

    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($pets as $pet)
            <article id="anabul-{{ $pet->id }}" class="kartu flex flex-col p-5">
                <div class="aspect-[16/9] overflow-hidden rounded-xl bg-hugo-soft">
                    @if ($pet->fotoUrl())
                        <img src="{{ $pet->fotoUrl() }}" alt="Foto {{ $pet->nama_hewan }}" class="h-full w-full object-cover">
                    @else
                        <div class="grid h-full place-items-center"><x-avatar-anabul :jenis="$pet->jenis_hewan" class="h-24 w-24 bg-transparent"/></div>
                    @endif
                </div>
                <div class="mt-4 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold">{{ $pet->nama_hewan }}</h2>
                        <p class="text-xs text-stone-400">{{ $pet->labelJenis() }} · {{ $pet->labelKelamin() }}</p>
                    </div>
                    <span @class(['badge', 'bg-emerald-100 text-emerald-800' => $pet->status_vaksin === 'sudah_vaksin', 'bg-amber-100 text-amber-800' => $pet->status_vaksin !== 'sudah_vaksin'])>{{ $pet->labelVaksin() }}</span>
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-xs text-stone-400">Ras / breed</dt><dd class="font-semibold">{{ $pet->ras ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-stone-400">Umur</dt><dd class="font-semibold">{{ $pet->umur ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-stone-400">Berat</dt><dd class="font-semibold">{{ $pet->beratTeks() }}</dd></div>
                    <div><dt class="text-xs text-stone-400">Ukuran Pet Hotel</dt><dd><span class="badge badge-tanpa-titik mt-0.5 bg-hugo-soft text-ink">{{ $pet->labelUkuran() }}</span></dd></div>
                </dl>
                <div class="mt-4 rounded-xl bg-cream-100 px-3.5 py-3">
                    <p class="text-xs text-stone-400">Catatan pemilik</p>
                    <p class="mt-1 text-sm {{ $pet->catatan ? 'text-ink' : 'text-stone-400' }}">{{ $pet->catatan ?: 'Belum ada catatan' }}</p>
                </div>
                <div class="mt-4 flex gap-2">
                    <span class="badge badge-tanpa-titik bg-cream-100 text-stone-600">{{ $pet->reservations_count }} reservasi</span>
                    <span class="badge badge-tanpa-titik bg-cream-100 text-stone-600">{{ $pet->report_count }} Health Report</span>
                </div>
                <div class="mt-auto pt-5">
                    <a href="{{ route('dashboard.reservasi.create', ['pet' => $pet->id]) }}" class="btn-kuning w-full py-3">Buat reservasi untuk {{ $pet->nama_hewan }} <x-ikon nama="kalender-tambah"/></a>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <button type="button" @click.stop="modal = 'edit-{{ $pet->id }}'" class="btn-garis">Edit</button>
                        <button type="button" @click.stop="hapus = @js(['nama' => $pet->nama_hewan, 'url' => route('dashboard.pets.destroy', $pet)])" class="btn-merah w-full">Hapus</button>
                    </div>
                </div>
            </article>
        @endforeach

        <button type="button" @click.stop="modal = 'tambah'" class="grid min-h-[160px] place-items-center rounded-2xl border-2 border-dashed border-ink/70 p-6 text-center hover:bg-white">
            <span>
                <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-hugo-soft"><x-ikon nama="tambah"/></span>
                <span class="mt-3 block text-sm font-semibold">Tambah anabul</span>
                <span class="mt-1 block text-xs text-stone-400">Nama, jenis, ras, umur, berat, catatan</span>
            </span>
        </button>
    </div>

    {{-- Modal tambah --}}
    <template x-if="modal === 'tambah'">
        <div class="fixed inset-0 z-[60] grid place-items-center overflow-y-auto bg-ink/50 p-4" @keydown.escape.window="modal = null">
            <form method="POST" action="{{ route('dashboard.pets.store') }}" enctype="multipart/form-data" class="w-full max-w-xl rounded-3xl bg-white" @click.outside="modal = null">
                @csrf
                @if ($onboarding) <input type="hidden" name="onboarding" value="1"> @endif
                <div class="flex items-start justify-between p-6 pb-0">
                    <div>
                        <h2 class="text-lg font-semibold">Tambah anabul</h2>
                        <p class="text-xs text-stone-500">Tersimpan ke Anabul Saya.</p>
                    </div>
                    <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
                </div>
                <div class="p-6">
                    @if ($errors->any() && ! old('_pet_id'))
                        <div class="mb-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
                    @endif
                    @include('pelanggan._form-anabul', ['pet' => null])
                </div>
                <div class="flex justify-end gap-2 border-t border-garis p-5">
                    <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                    <button class="btn-kuning">Simpan <x-ikon nama="centang" class="h-4 w-4"/></button>
                </div>
            </form>
        </div>
    </template>

    {{-- Modal konfirmasi hapus --}}
    <div x-show="hapus" x-cloak x-transition.opacity class="fixed inset-0 z-[60] grid place-items-center bg-ink/40 p-4 backdrop-blur-[2px]" @keydown.escape.window="hapus = null">
        <form method="POST" :action="hapus?.url" class="w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl" @click.outside="hapus = null"
              role="alertdialog" aria-modal="true" aria-labelledby="hapus-judul" aria-describedby="hapus-teks">
            @csrf @method('DELETE')
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-rose-50 text-rose-600"><x-ikon nama="peringatan" class="h-7 w-7"/></span>
            <h2 id="hapus-judul" class="mt-4 text-lg font-semibold">Hapus data anabul?</h2>
            <p id="hapus-teks" class="mt-2 text-sm text-stone-500">Data <b class="text-ink" x-text="hapus?.nama"></b> akan dihapus dari daftar Anabul Saya. Riwayat reservasi sebelumnya tetap tersimpan.</p>
            <div class="mt-6 grid grid-cols-2 gap-2">
                <button type="button" @click="hapus = null" class="btn-garis py-3">Batal</button>
                <button class="btn border border-rose-700 bg-rose-700 py-3 text-white hover:bg-rose-800">Ya, Hapus</button>
            </div>
        </form>
    </div>

    {{-- Modal edit --}}
    @foreach ($pets as $pet)
        <template x-if="modal === 'edit-{{ $pet->id }}'">
            <div class="fixed inset-0 z-[60] grid place-items-center overflow-y-auto bg-ink/50 p-4" @keydown.escape.window="modal = null">
                <form method="POST" action="{{ route('dashboard.pets.update', $pet) }}" enctype="multipart/form-data" class="w-full max-w-xl rounded-3xl bg-white" @click.outside="modal = null">
                    @csrf @method('PUT')
                    <input type="hidden" name="_pet_id" value="{{ $pet->id }}">
                    <div class="flex items-start justify-between p-6 pb-0">
                        <h2 class="text-lg font-semibold">Edit {{ $pet->nama_hewan }}</h2>
                        <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
                    </div>
                    <div class="p-6">
                        @if ($errors->any() && (int) old('_pet_id') === $pet->id)
                            <div class="mb-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
                        @endif
                        @include('pelanggan._form-anabul', ['pet' => (int) old('_pet_id') === $pet->id ? null : $pet])
                    </div>
                    <div class="flex justify-end gap-2 border-t border-garis p-5">
                        <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                        <button class="btn-kuning">Simpan perubahan</button>
                    </div>
                </form>
            </div>
        </template>
    @endforeach
</div>
@endsection
