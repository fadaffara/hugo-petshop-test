@extends('layouts.admin')

@use('App\Support\Format')
@use('App\Support\ReservasiView')

@section('judul', 'Rapor Perawatan')

@section('content')
    @php
        $kartu = 'rounded-2xl border border-stone-200 bg-white';
        $sub = 'text-[11px] font-bold uppercase tracking-wider text-zinc-400';
        $kolom = 'mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
        $err = 'mt-1.5 text-sm font-medium text-rose-700';
        $nilaiAmat = old('pengamatan', $t?->pengamatan ?? []);
        $centang = old('checklist_selesai', $t?->checklist_selesai ?? []);
    @endphp

    <x-admin.header judul="Rapor Perawatan" deskripsi="Isi hasil pengamatan, tindakan, catatan, dan foto. Kirim rapor untuk menyelesaikan layanan; rapor dan PDF Healthy Report Card langsung tampil di dashboard pelanggan." />

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)]">
        {{-- ===== Kolom kiri: perlu diisi ===== --}}
        <aside class="{{ $kartu }} self-start" aria-labelledby="h-antrean">
            <div class="border-b border-stone-200 px-4 py-3">
                <h2 id="h-antrean" class="text-sm font-bold text-zinc-900">Perlu diisi</h2>
                <p class="text-xs text-zinc-500">Sedang dirawat, atau selesai tetapi rapor belum dikirim.</p>
            </div>
            @if ($antrean->isEmpty())
                <p class="px-4 py-8 text-center text-sm text-zinc-500">Tidak ada rapor yang perlu diisi.</p>
            @else
                <ul class="max-h-[36rem] divide-y divide-stone-100 overflow-y-auto">
                    @foreach ($antrean as $a)
                        @php
                            $terkirim = (bool) $a->treatmentRecord?->dikirim_at;
                            $aktif = $r && $r->id === $a->id;
                        @endphp
                        <li>
                            <a href="{{ route('admin.rapor.index', ['r' => $a->id]) }}" @if ($aktif) aria-current="true" @endif
                               @class(['flex items-start gap-3 px-4 py-3 transition', 'bg-zinc-900 text-white' => $aktif, 'hover:bg-stone-50' => ! $aktif])>
                                <span @class(['grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm font-bold', 'bg-white/15' => $aktif, 'bg-amber-100 text-amber-800' => ! $aktif])>{{ mb_strtoupper(mb_substr($a->nama_hewan, 0, 1)) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ $a->nama_hewan }} <span @class(['font-normal', 'text-white/70' => $aktif, 'text-zinc-500' => ! $aktif])>· {{ ucfirst($a->jenis_hewan) }}</span></span>
                                    <span @class(['block truncate text-xs', 'text-white/70' => $aktif, 'text-zinc-500' => ! $aktif])>{{ $a->service->nama_paket }} · {{ $a->tanggal_mulai->locale('id')->translatedFormat('j M') }}</span>
                                </span>
                                @if ($terkirim)
                                    <x-ui.lencana warna="hijau" class="shrink-0">Terkirim</x-ui.lencana>
                                @elseif ($a->treatmentRecord)
                                    <x-ui.lencana warna="biru" class="shrink-0">Draf</x-ui.lencana>
                                @else
                                    <x-ui.lencana warna="kuning" class="shrink-0">Belum diisi</x-ui.lencana>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </aside>

        {{-- ===== Kolom kanan: form rapor ===== --}}
        <section aria-labelledby="h-form">
            @if (! $r)
                <div class="{{ $kartu }} px-6 py-14 text-center">
                    <p id="h-form" class="font-semibold text-zinc-900">Pilih hewan di kolom kiri</p>
                    <p class="mt-1 text-sm text-zinc-500">Layanan yang sudah dimulai (status Sedang Dirawat) otomatis masuk ke daftar.</p>
                </div>
            @elseif (! $bisaDiisi)
                <div class="{{ $kartu }} px-6 py-14 text-center">
                    <p id="h-form" class="font-semibold text-zinc-900">Rapor belum bisa diisi</p>
                    <p class="mt-1 text-sm text-zinc-500">Reservasi {{ $r->kode_booking }} berstatus {{ $r->status_label }}. Setujui DP dan mulai layanan dulu dari halaman Reservasi.</p>
                </div>
            @else
                {{-- Kepala: identitas hewan --}}
                <div class="{{ $kartu }} flex flex-wrap items-start justify-between gap-4 p-5">
                    <div>
                        <p class="font-mono text-xs font-semibold text-zinc-500">{{ $r->kode_booking }}</p>
                        <h2 id="h-form" class="mt-0.5 text-xl font-bold text-zinc-900">{{ $r->nama_hewan }} <span class="text-base font-normal text-zinc-500">· {{ $r->profil_hewan }}</span></h2>
                        <p class="text-sm text-zinc-600">{{ $r->service->nama_paket }} · {{ ReservasiView::jadwal($r, true) }} · {{ $r->nama_pemilik }}</p>
                        @if (! empty($r->keluhan_tags) || filled($r->catatan_groomer))
                            <p class="mt-2 text-xs text-zinc-600">
                                @if (! empty($r->keluhan_tags))<span class="font-semibold">Keluhan:</span> {{ implode(', ', $r->keluhan_tags) }}.@endif
                                @if (filled($r->catatan_groomer)) <span class="font-semibold">Kebiasaan:</span> {{ $r->catatan_groomer }}@endif
                            </p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-admin.status-badge :r="$r" />
                        @if ($t?->dikirim_at)
                            <x-ui.lencana warna="hijau">Terkirim {{ $t->dikirim_at->locale('id')->translatedFormat('j M, H.i') }}</x-ui.lencana>
                        @endif
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">Rapor belum tersimpan:</p>
                        <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.rapor.simpan', $r) }}" enctype="multipart/form-data" id="form-rapor" class="mt-4 space-y-4" novalidate>
                    @csrf

                    {{-- Pengamatan --}}
                    <div class="{{ $kartu }} p-5">
                        <h3 class="text-base font-bold text-zinc-900">Pengamatan</h3>
                        <p class="text-xs text-zinc-500">Pilih kondisi yang paling sesuai. Klik lagi untuk membatalkan pilihan.</p>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            @foreach ($pengamatan as $kunci => $def)
                                <fieldset x-data="{ v: @js((string) ($nilaiAmat[$kunci] ?? '')) }">
                                    <legend class="text-sm font-semibold text-zinc-800">{{ $def['label'] }}</legend>
                                    <input type="hidden" name="pengamatan[{{ $kunci }}]" :value="v">
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($def['opsi'] as $opsi)
                                            <button type="button" @click="v = (v === @js($opsi) ? '' : @js($opsi))" :aria-pressed="v === @js($opsi)"
                                                    :class="v === @js($opsi) ? 'border-zinc-900 bg-zinc-900 text-white' : 'border-stone-300 bg-white text-zinc-700 hover:border-zinc-900'"
                                                    class="rounded-full border px-3 py-1 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">{{ $opsi }}</button>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>
                        @error('pengamatan')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror

                        <label for="f-fisik" class="mt-4 block text-sm font-semibold text-zinc-800">Catatan pengamatan <span class="font-normal text-zinc-500">(opsional)</span></label>
                        <textarea id="f-fisik" name="catatan_fisik_awal" rows="2" maxlength="2000" placeholder="Contoh: bulu kusut di area leher, ada sedikit ketombe." class="{{ $kolom }}">{{ old('catatan_fisik_awal', $t?->catatan_fisik_awal) }}</textarea>
                    </div>

                    {{-- Checklist tindakan --}}
                    <div class="{{ $kartu }} p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-base font-bold text-zinc-900">Tindakan perawatan</h3>
                            <a href="{{ route('admin.master.checklist.index') }}" class="text-xs font-semibold text-zinc-600 underline-offset-4 hover:underline">Atur daftar</a>
                        </div>
                        @if (empty($opsiChecklist))
                            <p class="mt-2 text-sm text-zinc-500">Belum ada master checklist untuk {{ $r->service->isGrooming() ? 'grooming' : 'Pet Hotel' }}.</p>
                        @else
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                @foreach ($opsiChecklist as $i => $item)
                                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-stone-200 px-3 py-2 text-sm hover:bg-stone-50 has-[:checked]:border-zinc-900 has-[:checked]:bg-cream">
                                        <input type="checkbox" name="checklist_selesai[]" value="{{ $item }}" @checked(in_array($item, $centang, true))
                                               class="mt-0.5 h-4 w-4 rounded border-stone-400 text-zinc-900 focus:ring-amber-500">
                                        <span>{{ $item }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        @error('checklist_selesai')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                        <label for="f-tambahan" class="mt-4 block text-sm font-semibold text-zinc-800">Tindakan tambahan <span class="font-normal text-zinc-500">(opsional)</span></label>
                        <input id="f-tambahan" type="text" name="tindakan_tambahan" maxlength="2000" value="{{ old('tindakan_tambahan', $t?->tindakan_tambahan) }}" placeholder="Contoh: obat kutu tetes" class="{{ $kolom }}">
                    </div>

                    {{-- Catatan untuk pemilik & saran --}}
                    <div class="{{ $kartu }} p-5">
                        <h3 class="text-base font-bold text-zinc-900">Catatan untuk pemilik & saran perawatan di rumah</h3>
                        <label for="f-catatan" class="mt-3 block text-sm font-semibold text-zinc-800">Catatan untuk pemilik</label>
                        <textarea id="f-catatan" name="catatan_akhir_groomer" rows="3" maxlength="2000" placeholder="Contoh: Mochi tenang selama perawatan, kuku sudah dipotong rapi." class="{{ $kolom }}">{{ old('catatan_akhir_groomer', $t?->catatan_akhir_groomer) }}</textarea>
                        <label for="f-saran" class="mt-3 block text-sm font-semibold text-zinc-800">Saran perawatan di rumah</label>
                        <textarea id="f-saran" name="saran_perawatan_rumah" rows="3" maxlength="2000" placeholder="Contoh: sisir bulu 3x seminggu agar tidak kusut." class="{{ $kolom }}">{{ old('saran_perawatan_rumah', $t?->saran_perawatan_rumah) }}</textarea>
                        <p class="mt-1.5 text-xs text-zinc-500">Saran ini juga tampil di Smart Care Reminder pelanggan.</p>
                    </div>

                    {{-- Foto sebelum / sesudah / tambahan --}}
                    <div class="{{ $kartu }} p-5">
                        <h3 class="text-base font-bold text-zinc-900">Foto sebelum / sesudah</h3>
                        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach (['foto_sebelum' => ['Sebelum', $t?->foto_sebelum_url], 'foto_after' => ['Sesudah', $t?->foto_after_url]] as $nama => [$label, $awal])
                                <div x-data="fotoPerawatan(@js($awal))">
                                    <label class="group relative block aspect-square cursor-pointer overflow-hidden rounded-xl border-2 border-dashed border-stone-300 bg-cream hover:border-zinc-900 focus-within:ring-2 focus-within:ring-amber-500">
                                        <input type="file" name="{{ $nama }}" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pilih($event)">
                                        <img x-show="tampil" :src="preview" alt="Pratinjau foto {{ strtolower($label) }}" class="absolute inset-0 h-full w-full object-cover">
                                        <span x-show="!tampil" class="absolute inset-0 grid place-items-center text-sm font-semibold text-zinc-500">[ {{ $label }} ]</span>
                                        <span class="absolute bottom-0 inset-x-0 bg-zinc-900/70 px-2 py-1 text-center text-xs font-semibold text-white">{{ $label }}</span>
                                    </label>
                                    @if ($awal)
                                        <label class="mt-1.5 flex items-center gap-1.5 text-xs text-zinc-600">
                                            <input type="checkbox" name="hapus_{{ $nama }}" value="1" x-model="hapus" class="rounded border-stone-400 text-rose-600 focus:ring-rose-500"> Hapus foto
                                        </label>
                                    @endif
                                    @error($nama)<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                                </div>
                            @endforeach

                            <div x-data="fotoTambahan">
                                <label class="relative grid aspect-square cursor-pointer place-items-center rounded-xl border-2 border-dashed border-stone-300 bg-white text-center hover:border-zinc-900 focus-within:ring-2 focus-within:ring-amber-500">
                                    <input type="file" name="foto_tambahan[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pilih($event)">
                                    <span class="text-sm font-semibold text-zinc-600">+ Foto<span class="block text-[11px] font-normal text-zinc-400">maks. {{ \App\Models\TreatmentRecord::MAKS_FOTO_TAMBAHAN }}</span></span>
                                </label>
                                <div x-show="pratinjau.length" class="mt-1.5 grid grid-cols-4 gap-1">
                                    <template x-for="u in pratinjau" :key="u"><img :src="u" alt="" class="aspect-square w-full rounded object-cover"></template>
                                </div>
                                @error('foto_tambahan')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                                @error('foto_tambahan.*')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        @if ($t && $t->fotoTambahanDaftar())
                            <p class="mt-4 text-xs font-semibold text-zinc-600">Foto tambahan tersimpan (centang untuk menghapus)</p>
                            <div class="mt-1.5 grid grid-cols-4 gap-2 sm:grid-cols-6">
                                @foreach ($t->fotoTambahanDaftar() as $ft)
                                    <label class="relative block cursor-pointer overflow-hidden rounded-lg border border-stone-200 has-[:checked]:ring-2 has-[:checked]:ring-rose-500">
                                        <img src="{{ $ft['url'] }}" alt="Foto tambahan" class="aspect-square w-full object-cover">
                                        <input type="checkbox" name="hapus_tambahan[]" value="{{ $ft['path'] }}" class="absolute right-1 top-1 rounded border-stone-400 text-rose-600" aria-label="Hapus foto ini">
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </form>

                {{-- Pembayaran + aksi --}}
                <div class="{{ $kartu }} mt-4 flex flex-col gap-4 p-5 md:flex-row md:items-center md:justify-between">
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                        <div><p class="{{ $sub }}">Total</p><p class="font-semibold">{{ Format::rupiah($r->total_biaya) }}</p></div>
                        <div><p class="{{ $sub }}">DP dibayar</p><p class="font-semibold">{{ Format::rupiah($r->nominal_dp) }}</p></div>
                        <div><p class="{{ $sub }}">Sisa di toko</p><p class="font-semibold">{{ Format::rupiah($r->sisa_tagihan) }}</p></div>
                        <x-admin.lunas-badge :lunas="$r->is_paid" />
                        <form method="POST" action="{{ route('admin.reservasi.lunas', $r) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_paid" value="{{ $r->is_paid ? 0 : 1 }}">
                            <x-ui.tombol kecil varian="garis">{{ $r->is_paid ? 'Batalkan lunas' : 'Tandai Lunas' }}</x-ui.tombol>
                        </form>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if (! $alasanCetak)
                            <x-ui.tombol varian="garis" :href="route('admin.reservasi.report-card', $r)" target="_blank">Cetak PDF</x-ui.tombol>
                        @endif
                        <x-ui.tombol varian="garis" form="form-rapor" name="aksi" value="draf">Simpan draf</x-ui.tombol>
                        {{-- tombol HTML biasa: @js() tidak dikompilasi Blade di dalam atribut tag komponen <x-...> --}}
                        <button type="submit" form="form-rapor" name="aksi" value="kirim"
                                @click.prevent="$dispatch('minta-konfirmasi', { judul: @js('Kirim rapor ' . $r->nama_hewan . '?'), pesan: 'Layanan ditandai selesai dan rapor + PDF Healthy Report Card langsung muncul di dashboard pelanggan.', tombol: 'Ya, kirim rapor', form: document.getElementById('form-rapor'), submitter: $el })"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-zinc-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2">
                            {{ $t?->dikirim_at ? 'Kirim ulang rapor' : 'Kirim rapor' }}
                        </button>
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection
