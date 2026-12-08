@extends('layouts.dashboard')

@section('judul', 'Anabul Saya')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Anabul Saya</h1>
            <p class="mt-1 text-sm text-zinc-500">Profil anabul dipakai otomatis saat Anda membuat reservasi. Berat badan anjing menentukan tarif Pet Hotel.</p>
        </div>
        <x-ui.tombol :href="route('dashboard.pets.create')">+ Tambah anabul</x-ui.tombol>
    </div>

    @if ($pets->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <p class="font-display text-lg font-bold text-zinc-900">Belum ada profil anabul</p>
            <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-zinc-500">Tambahkan anabul pertama Anda. Setelah itu reservasi grooming atau Pet Hotel bisa dibuat dalam beberapa langkah.</p>
            <x-ui.tombol :href="route('dashboard.pets.create')" class="mt-5">Tambah anabul pertama</x-ui.tombol>
        </div>
    @else
        <ul class="mt-6 grid gap-4 md:grid-cols-2">
            @foreach ($pets as $pet)
                <li class="flex flex-col rounded-2xl border border-stone-200 bg-white p-5">
                    <div class="flex items-start gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-amber-100 font-display text-xl font-extrabold text-amber-800" aria-hidden="true">{{ mb_strtoupper(mb_substr($pet->nama_hewan, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate font-display text-xl font-extrabold text-zinc-900">{{ $pet->nama_hewan }}</h2>
                            <p class="text-sm text-zinc-500">{{ $pet->jenis_label }}@if (filled($pet->ras)) · {{ $pet->ras }}@endif</p>
                        </div>
                        <x-ui.lencana :warna="$pet->status_vaksin === 'sudah' ? 'hijau' : ($pet->status_vaksin === 'belum' ? 'merah' : 'kuning')" class="shrink-0">
                            {{ \App\Models\Pet::VAKSIN_PENDEK[$pet->status_vaksin] ?? $pet->vaksin_label }}
                        </x-ui.lencana>
                    </div>

                    <dl class="mt-4 grid grid-cols-3 gap-3 rounded-xl bg-cream p-3 text-sm">
                        <div>
                            <dt class="text-xs text-zinc-500">Berat</dt>
                            <dd class="font-semibold">{{ $pet->berat_label ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-500">Umur</dt>
                            <dd class="font-semibold">{{ $pet->umur ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-500">Reservasi</dt>
                            <dd class="font-semibold">{{ $pet->reservations_count }}</dd>
                        </div>
                        @if ($pet->jenis_hewan === 'anjing')
                            <div class="col-span-3 border-t border-cream-200 pt-2">
                                <dt class="text-xs text-zinc-500">Ukuran Pet Hotel</dt>
                                <dd class="font-semibold">{{ $pet->ukuran_label ?? 'Lengkapi berat badan' }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if (filled($pet->catatan_kebiasaan))
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-zinc-600"><span class="font-semibold text-zinc-800">Kebiasaan:</span> {{ $pet->catatan_kebiasaan }}</p>
                    @endif
                    @if (! in_array($pet->jenis_hewan, ['kucing', 'anjing'], true) || ! $pet->berat_kg)
                        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900">Profil ini perlu dilengkapi (jenis kucing/anjing dan berat badan) sebelum dipakai reservasi.</p>
                    @endif

                    <div class="mt-5 flex-1"></div>
                    <div class="flex flex-wrap items-center gap-2 border-t border-stone-200 pt-4">
                        <x-ui.tombol kecil :href="route('dashboard.reservasi.create', ['pet_id' => $pet->id])">Buat reservasi</x-ui.tombol>
                        <x-ui.tombol kecil varian="garis" :href="route('dashboard.pets.edit', $pet)">Ubah</x-ui.tombol>

                        {{-- Hapus: dua langkah, supaya tidak terhapus karena salah sentuh --}}
                        <form method="POST" action="{{ route('dashboard.pets.destroy', $pet) }}" x-data="{ yakin: false }" class="ml-auto flex items-center gap-2">
                            @csrf
                            @method('DELETE')
                            <button type="button" x-show="!yakin" @click="yakin = true" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-zinc-500 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">Hapus</button>
                            <template x-if="yakin">
                                <span class="flex flex-wrap items-center justify-end gap-2" role="group" aria-label="Konfirmasi hapus {{ $pet->nama_hewan }}">
                                    <span class="text-xs font-semibold text-rose-700">Hapus {{ $pet->nama_hewan }}?</span>
                                    <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">Ya, hapus</button>
                                    <button type="button" @click="yakin = false" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:bg-stone-50">Batal</button>
                                </span>
                            </template>
                        </form>
                    </div>
                    @if ($pet->reservations_count > 0)
                        <p class="mt-2 text-xs text-zinc-500">Riwayat perawatan tetap tersimpan walau profil dihapus.</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection
