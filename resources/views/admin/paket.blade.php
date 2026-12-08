@extends('layouts.panel')
@use('App\Support\Format')
@use('App\Support\Tarif')
@section('judul', 'Paket & Harga')

@php
    $kosong = ['id' => null, 'url' => route('admin.paket.store'), 'kategori' => 'grooming', 'nama_paket' => '', 'deskripsi' => '', 'jenis_hewan' => 'semua', 'harga' => '',
        'harga_small' => '', 'harga_medium' => '', 'harga_large' => '', 'harga_kucing' => '', 'durasi_menit' => '', 'custom_dp_persen' => '', 'isi_paket' => [''], 'syarat' => [], 'is_active' => true, 'foto' => null];
    $dariPaket = fn ($p) => [
        'id' => $p->id, 'url' => route('admin.paket.update', $p), 'hapus' => route('admin.paket.destroy', $p), 'kategori' => $p->kategori, 'nama_paket' => $p->nama_paket, 'deskripsi' => $p->deskripsi,
        'jenis_hewan' => $p->jenis_hewan, 'harga' => $p->harga, 'harga_small' => $p->harga_small, 'harga_medium' => $p->harga_medium, 'harga_large' => $p->harga_large,
        'harga_kucing' => $p->harga_kucing, 'durasi_menit' => $p->durasi_menit, 'custom_dp_persen' => $p->custom_dp_persen, 'isi_paket' => $p->daftarIsi() ?: [''],
        'syarat' => array_values((array) $p->syarat), 'is_active' => (bool) $p->is_active, 'foto' => $p->fotoUrl(),
    ];
    $awal = null;
    if ($errors->paket->any()) {
        $awal = array_merge($kosong, collect(old())->only(array_keys($kosong))->all(), ['isi_paket' => old('isi_paket', ['']), 'syarat' => old('syarat', []), 'is_active' => (bool) old('is_active')]);
        if (old('_id')) { $awal['id'] = (int) old('_id'); $awal['url'] = route('admin.paket.update', (int) old('_id')); }
    }
@endphp

@section('konten')
<div x-data="{ f: @js($awal), baru(kat) { this.f = { ...@js($kosong), kategori: kat }; }, ubah(d) { this.f = JSON.parse(JSON.stringify(d)); } }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Paket & Harga</h1>
            <p class="mt-1 text-sm text-stone-500">DP global {{ $dpGlobal }}% (ubah di Pengaturan). Custom DP per paket menimpa DP global.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" @click="baru('pet_hotel')" class="btn-hitam">Paket Pet Hotel <x-ikon nama="tambah" class="h-4 w-4"/></button>
            <button type="button" @click="baru('grooming')" class="btn-kuning">Paket Grooming <x-ikon nama="tambah" class="h-4 w-4"/></button>
        </div>
    </div>

    @foreach (['grooming' => 'Grooming', 'pet_hotel' => 'Pet Hotel'] as $kat => $judul)
        <h2 class="mt-8 text-lg font-semibold">{{ $judul }}</h2>
        <div class="mt-3 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($paket->where('kategori', $kat) as $p)
                <article @class(['kartu flex flex-col p-5', 'opacity-60' => ! $p->is_active])>
                    <div class="flex items-start gap-3">
                        <span class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-hugo-soft">
                            @if ($p->fotoUrl())<img src="{{ $p->fotoUrl() }}" alt="" class="h-full w-full object-cover">@else<x-ikon :nama="$kat === 'grooming' ? 'gunting' : 'rumah'"/>@endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold">{{ $p->nama_paket }}</h3>
                            <p class="text-xs text-stone-400">{{ $kat === 'grooming' ? $p->labelHewan() . ($p->durasi_menit ? ' · ± ' . $p->durasi_menit . ' menit' : '') : 'Per hari' }}</p>
                        </div>
                        <span @class(['badge', 'bg-emerald-100 text-emerald-800' => $p->is_active, 'bg-stone-200 text-stone-600' => ! $p->is_active])>{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    @if ($kat === 'grooming')
                        <p class="mt-4 text-2xl font-semibold">{{ Format::rupiah($p->harga) }}</p>
                    @else
                        <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
                            @foreach ($p->tarifPetHotel() as $t)<div class="rounded-lg bg-cream-100 px-3 py-2"><dt class="text-xs text-stone-500">{{ $t['label'] }}</dt><dd class="font-semibold">{{ Format::rupiah($t['harga']) }}</dd></div>@endforeach
                        </dl>
                    @endif
                    <p class="mt-2 text-xs text-stone-500">DP {{ $p->dpPersenEfektif() }}%{{ $p->custom_dp_persen !== null ? ' (custom)' : ' (global)' }}{{ $kat === 'grooming' ? ' · ' . Format::rupiah(Tarif::dp($p->harga, $p->dpPersenEfektif())) : '' }}</p>
                    @if ($p->daftarIsi())<p class="mt-2 line-clamp-2 text-xs text-stone-500">{{ implode(' · ', $p->daftarIsi()) }}</p>@endif
                    <div class="mt-auto flex gap-2 pt-4">
                        <button type="button" @click="ubah(@js($dariPaket($p)))" class="btn-garis btn-kecil flex-1">Edit</button>
                        <form method="POST" action="{{ route('admin.paket.toggle', $p) }}">@csrf @method('PATCH')<button class="btn-garis btn-kecil">{{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                    </div>
                </article>
            @empty
                <p class="text-sm text-stone-500">Belum ada paket {{ strtolower($judul) }}.</p>
            @endforelse
        </div>
    @endforeach

    {{-- Modal tambah / edit --}}
    <template x-if="f">
        <div class="fixed inset-0 z-[70] grid place-items-center overflow-y-auto bg-ink/50 p-4" @keydown.escape.window="f = null">
            <form method="POST" :action="f.url" enctype="multipart/form-data" class="my-8 w-full max-w-xl rounded-3xl bg-white p-6">
                @csrf
                <template x-if="f.id"><input type="hidden" name="_method" value="PUT"></template>
                <input type="hidden" name="_id" :value="f.id">
                <input type="hidden" name="kategori" :value="f.kategori">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-full bg-hugo-soft"><x-ikon nama="cakar" class="h-5 w-5 text-hugo-tua"/></span>
                    <div class="flex-1"><h3 class="text-lg font-semibold" x-text="f.id ? 'Edit paket' : 'Tambah paket'"></h3><p class="text-sm text-stone-500">Perubahan harga & DP berlaku untuk reservasi baru. Reservasi yang sudah masuk tidak berubah.</p></div>
                    <button type="button" @click="f = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
                </div>

                @if ($errors->paket->any())
                    <div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800"><ul class="list-inside list-disc">@foreach ($errors->paket->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                @endif

                <div class="mt-5 flex gap-4" x-data="{ pratinjau: null }">
                    <label class="relative grid h-24 w-24 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-2xl border border-dashed border-ink bg-cream-100 text-center text-xs">
                        <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pratinjau = URL.createObjectURL($event.target.files[0])">
                        <img x-show="pratinjau || f.foto" :src="pratinjau || f.foto" class="absolute inset-0 h-full w-full object-cover" alt="">
                        <span x-show="!pratinjau && !f.foto"><x-ikon nama="gambar" class="mx-auto h-5 w-5"/>Ganti foto</span>
                    </label>
                    <div class="flex-1">
                        <label class="label">Nama paket</label><input name="nama_paket" x-model="f.nama_paket" required maxlength="100" class="input" placeholder="Paket A">
                        <label class="label mt-3">Deskripsi singkat</label><input name="deskripsi" x-model="f.deskripsi" maxlength="255" class="input" placeholder="Mandi + potong kuku">
                    </div>
                </div>

                <p class="label-kecil mt-5">Layanan</p>
                <div class="mt-2 flex gap-2">
                    <button type="button" @click="f.kategori = 'grooming'" :class="f.kategori === 'grooming' && 'pil-aktif'" class="pil">Grooming</button>
                    <button type="button" @click="f.kategori = 'pet_hotel'" :class="f.kategori === 'pet_hotel' && 'pil-aktif'" class="pil">Pet Hotel</button>
                </div>

                <template x-if="f.kategori === 'grooming'">
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        <div><label class="label">Harga (Rp)</label><input type="number" name="harga" x-model="f.harga" min="0" required class="input"></div>
                        <div><label class="label">Durasi (menit)</label><input type="number" name="durasi_menit" x-model="f.durasi_menit" min="5" class="input"></div>
                        <div><label class="label">Untuk hewan</label>
                            <select name="jenis_hewan" x-model="f.jenis_hewan" class="input"><option value="semua">Anjing & kucing</option><option value="anjing">Anjing</option><option value="kucing">Kucing</option></select>
                        </div>
                    </div>
                </template>
                <template x-if="f.kategori === 'pet_hotel'">
                    <div class="mt-4">
                        <p class="label-kecil">Harga per hari</p>
                        <p class="text-xs text-stone-400">Dihitung per malam menginap. Check-out maks. 12.00.</p>
                        <div class="mt-2 overflow-hidden rounded-2xl border border-garis">
                            @foreach (['kucing' => 'Kucing', 'small' => 'Anjing Small (< 4 kg)', 'medium' => 'Anjing Medium (4–10 kg)', 'large' => 'Anjing Large (> 10 kg)'] as $u => $l)
                                <div class="flex items-center justify-between gap-3 border-b border-garis px-4 py-2 last:border-0">
                                    <span class="text-sm">{{ $l }}</span>
                                    <input type="number" name="harga_{{ $u }}" x-model="f.harga_{{ $u }}" min="0" required class="input w-40" placeholder="Rp">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </template>

                <p class="label-kecil mt-5">DP</p>
                <label class="label">Custom DP (%) · opsional</label>
                <input type="number" name="custom_dp_persen" x-model="f.custom_dp_persen" min="0" max="100" class="input" placeholder="Kosongkan = ikut DP global {{ $dpGlobal }}%">
                <p class="mt-1 text-xs text-stone-400">Isi 0 untuk paket tanpa DP: reservasi langsung disetujui tanpa upload bukti.</p>

                <p class="label-kecil mt-5">Termasuk</p>
                <p class="text-xs text-stone-400">Tampil sebagai daftar di landing page<span x-show="f.kategori === 'grooming'"> dan checklist Health Report</span>.</p>
                <div class="mt-2 space-y-2">
                    <template x-for="(v, i) in f.isi_paket" :key="i">
                        <div class="flex items-center gap-2 rounded-xl bg-cream-100 pr-2">
                            <input name="isi_paket[]" x-model="f.isi_paket[i]" maxlength="150" class="w-full border-0 bg-transparent px-4 py-2.5 text-sm focus:ring-0" placeholder="Contoh: Mandi aromaterapi">
                            <button type="button" @click="f.isi_paket.splice(i, 1)" aria-label="Hapus item"><x-ikon nama="silang" class="h-4 w-4"/></button>
                        </div>
                    </template>
                    <button type="button" @click="f.isi_paket.push('')" class="btn-garis btn-kecil">+ Tambah item</button>
                </div>

                <template x-if="f.kategori === 'pet_hotel'">
                    <div>
                        <p class="label-kecil mt-5">Syarat penitipan</p>
                        <div class="mt-2 space-y-2">
                            <template x-for="(v, i) in f.syarat" :key="i">
                                <div class="flex items-center gap-2 rounded-xl bg-cream-100 pr-2">
                                    <input name="syarat[]" x-model="f.syarat[i]" maxlength="200" class="w-full border-0 bg-transparent px-4 py-2.5 text-sm focus:ring-0">
                                    <button type="button" @click="f.syarat.splice(i, 1)" aria-label="Hapus syarat"><x-ikon nama="silang" class="h-4 w-4"/></button>
                                </div>
                            </template>
                            <button type="button" @click="f.syarat.push('')" class="btn-garis btn-kecil">+ Tambah syarat</button>
                        </div>
                    </div>
                </template>

                <label class="mt-5 flex cursor-pointer items-center justify-between gap-3">
                    <span><span class="block text-sm font-semibold">Tampil di landing & form reservasi</span><span class="text-xs text-stone-400">Kalau dimatikan, paket tidak bisa dipilih pelanggan</span></span>
                    <span class="relative">
                        <input type="checkbox" name="is_active" value="1" x-model="f.is_active" class="peer sr-only">
                        <span class="block h-6 w-11 rounded-full bg-stone-200 transition peer-checked:bg-ink"></span>
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>

                <div class="mt-6 flex flex-wrap items-center gap-2">
                    <template x-if="f.id && f.hapus">
                        <button type="submit" :formaction="f.hapus" name="_method" value="DELETE" formnovalidate onclick="return confirm('Hapus paket ini? Paket yang sudah punya reservasi hanya dinonaktifkan.')" class="btn-garis">Hapus paket</button>
                    </template>
                    <button type="button" @click="f = null" class="btn-garis ml-auto">Batal</button>
                    <button class="btn-kuning">Simpan paket</button>
                </div>
            </form>
        </div>
    </template>
</div>
@endsection
