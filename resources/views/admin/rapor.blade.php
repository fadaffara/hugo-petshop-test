@extends('layouts.panel')
@use('App\Support\Format')
@section('judul', 'Health Report')

@php
    $lap = $r?->healthReport;
    $fotoLama = (array) ($lap?->foto_paths ?? []);
    $terkunci = $r && in_array($r->status, ['menunggu_pembayaran', 'menunggu_verifikasi', 'dibatalkan'], true);
@endphp

@section('konten')
<div x-data="{ pratinjau: {{ request('pratinjau') && $lap ? 'true' : 'false' }} }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Health Report</h1>
            <p class="mt-1 text-sm text-stone-500">Catatan pengamatan setelah layanan selesai, bukan diagnosis</p>
        </div>
        <form method="GET" class="relative">
            <x-ikon nama="cari" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400"/>
            <input name="q" value="{{ $cari }}" placeholder="Cari nama hewan / pemilik" class="input w-64 rounded-full py-2.5 pl-10">
        </form>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="mt-6 grid items-start gap-5 lg:grid-cols-[340px_1fr]">
        <aside class="kartu p-5">
            <h2 class="text-lg font-semibold">Perlu diisi · {{ $perlu->count() }}</h2>
            <ul class="mt-3 space-y-1">
                @forelse ($perlu as $x)
                    <li>
                        <a href="{{ route('admin.rapor.index', array_filter(['r' => $x->id, 'q' => $cari])) }}" @class(['flex items-center gap-3 rounded-2xl border px-3 py-3', 'border-ink' => $r?->id === $x->id, 'border-transparent hover:bg-cream' => $r?->id !== $x->id])>
                            <x-avatar-anabul :jenis="$x->jenis_hewan" :foto="$x->pet?->fotoUrl()" class="h-9 w-9"/>
                            <span class="min-w-0 flex-1"><span class="block text-sm font-semibold">{{ $x->nama_hewan }} · {{ ucfirst($x->jenis_hewan) }}</span><span class="block truncate text-xs text-stone-400">{{ $x->labelPaket() }} · {{ $x->tanggal->locale('id')->translatedFormat('j M') }}</span></span>
                            <span class="text-xs font-semibold">{{ $x->healthReport ? 'Draf' : 'Belum diisi' }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-stone-500">Tidak ada yang perlu diisi.</li>
                @endforelse
            </ul>
            <h2 class="mt-6 text-lg font-semibold">Terkirim</h2>
            <ul class="mt-3 space-y-1">
                @forelse ($terkirim as $x)
                    <li>
                        <a href="{{ route('admin.rapor.index', array_filter(['r' => $x->id, 'q' => $cari])) }}" @class(['flex items-center gap-3 rounded-2xl border px-3 py-3', 'border-ink' => $r?->id === $x->id, 'border-transparent hover:bg-cream' => $r?->id !== $x->id])>
                            <x-avatar-anabul :jenis="$x->jenis_hewan" :foto="$x->pet?->fotoUrl()" class="h-9 w-9"/>
                            <span class="min-w-0 flex-1"><span class="block text-sm font-semibold">{{ $x->nama_hewan }} · {{ ucfirst($x->jenis_hewan) }}</span><span class="block truncate text-xs text-stone-400">{{ $x->isPetHotel() ? 'Pet Hotel · ' . $x->jadwalSingkat() : $x->labelPaket() . ' · ' . $x->tanggal->locale('id')->translatedFormat('j M') }}</span></span>
                            <span class="text-xs text-stone-400">Terkirim</span>
                        </a>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-stone-500">Belum ada report terkirim.</li>
                @endforelse
            </ul>
        </aside>

        @if (! $r)
            <section class="kartu grid min-h-[300px] place-items-center p-10 text-center text-stone-500">Pilih reservasi di kiri untuk mengisi Health Report.</section>
        @elseif ($terkunci)
            <section class="kartu p-8 text-center">
                <p class="font-semibold">Reservasi {{ $r->nomor() }} berstatus {{ $r->labelStatus() }}.</p>
                <p class="mt-1 text-sm text-stone-500">Health Report hanya bisa diisi untuk reservasi yang sudah disetujui.</p>
                <a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="btn-garis mt-4">Lihat reservasi</a>
            </section>
        @else
            <form method="POST" action="{{ route('admin.rapor.simpan', $r) }}" enctype="multipart/form-data" class="kartu p-6"
                  x-data="{ lama: @js($fotoLama), baru: [], get total() { return this.lama.length + this.baru.length }, pilih(e) { this.baru = [...e.target.files].map(f => URL.createObjectURL(f)); } }">
                @csrf
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 class="text-lg font-semibold">Health Report Card · {{ $r->nama_hewan }} ({{ ucfirst($r->jenis_hewan) }})</h2>
                    <a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="text-xs font-semibold underline">Lihat reservasi {{ $r->nomor() }}</a>
                </div>
                <p class="mt-1 text-xs text-stone-400">{{ $r->labelLayanan() }} · {{ $r->jadwalSingkat() }} · {{ $r->nama_pemilik }}</p>

                <div class="mt-4 flex flex-wrap items-center gap-4 rounded-2xl bg-cream-100 p-4">
                    <x-avatar-anabul :jenis="$r->jenis_hewan" :foto="$r->pet?->fotoUrl()" class="h-12 w-12 bg-white"/>
                    <div class="flex-1">
                        <p class="font-semibold">{{ $r->nama_hewan }} · {{ ucfirst($r->jenis_hewan) }}{{ $r->jenis_kelamin ? ' · ' . ucfirst($r->jenis_kelamin) : '' }}</p>
                        <p class="text-xs text-stone-500">{{ $r->ras ?: 'Ras —' }} · {{ $r->umur ?: 'umur —' }} · dari profil hewan</p>
                    </div>
                    <label class="flex items-center gap-2 rounded-full border border-garis bg-white px-4 py-2 text-sm">
                        <x-ikon nama="timbangan" class="h-4 w-4"/>Berat
                        <input name="berat_saat_datang" value="{{ old('berat_saat_datang', str_replace('.', ',', (string) ($lap?->berat_saat_datang ?? (float) $r->berat_kg))) }}" inputmode="decimal" class="w-14 border-0 p-0 text-right font-semibold focus:ring-0"> kg
                    </label>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div><label class="label">Nama {{ $r->isPetHotel() ? 'penjaga' : 'groomer' }} <span class="text-rose-600">*</span></label><input name="nama_groomer" value="{{ old('nama_groomer', $lap?->nama_groomer) }}" class="input"></div>
                    <div><label class="label">Kondisi umum</label><input name="kondisi_umum" value="{{ old('kondisi_umum', $lap?->kondisi_umum ?? 'Sehat') }}" class="input" placeholder="Sehat, aktif"></div>
                </div>

                <div class="mt-5 flex items-center justify-between">
                    <p class="label-kecil">{{ $r->isPetHotel() ? 'Checklist penitipan' : 'Checklist layanan' }}</p>
                    <p class="text-xs text-stone-400">{{ $r->isPetHotel() ? 'Wajib untuk Pet Hotel' : 'Diambil dari isi ' . $r->labelPaket() }}</p>
                </div>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @foreach ($checklist as $c)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-garis px-4 py-3 has-[:checked]:bg-cream-100">
                            <input type="checkbox" name="checklist[]" value="{{ $c['item'] }}" @checked(in_array($c['item'], old('checklist', array_column(array_filter($checklist, fn ($x) => $x['ok']), 'item')), true)) class="h-5 w-5 rounded text-ink focus:ring-ink">
                            <span class="text-sm">{{ $c['item'] }}</span>
                        </label>
                    @endforeach
                </div>

                <p class="label-kecil mt-5">Catatan {{ $r->isPetHotel() ? 'penjaga' : 'groomer' }} <span class="text-rose-600">*</span></p>
                <textarea name="catatan_groomer" rows="3" class="input mt-2" placeholder="Contoh: kooperatif saat mandi, telinga kanan agak sensitif, sudah dibersihkan.">{{ old('catatan_groomer', $lap?->catatan_groomer) }}</textarea>

                <p class="label-kecil mt-5">Foto untuk rapor (1–4, yang pertama jadi foto kartu)</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($fotoLama as $path)
                        <label x-show="lama.includes(@js($path))" class="group relative h-24 w-24 overflow-hidden rounded-xl bg-hugo-soft/50">
                            <img src="{{ \App\Support\GambarUpload::url($path) }}" alt="" class="h-full w-full object-cover">
                            <input type="hidden" name="foto_lama[]" value="{{ $path }}" :disabled="!lama.includes(@js($path))">
                            <button type="button" @click="lama = lama.filter(p => p !== @js($path))" class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full bg-white/90" aria-label="Hapus foto"><x-ikon nama="silang" class="h-3.5 w-3.5"/></button>
                        </label>
                    @endforeach
                    <template x-for="u in baru" :key="u"><img :src="u" class="h-24 w-24 rounded-xl object-cover" alt=""></template>
                    <label x-show="total < 4" class="grid h-24 w-24 cursor-pointer place-items-center rounded-xl border border-dashed border-stone-300 text-xs font-semibold">
                        <span><x-ikon nama="tambah" class="mx-auto h-4 w-4"/>Foto</span>
                        <input type="file" name="foto[]" multiple accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pilih">
                    </label>
                </div>
                <p x-show="total > 4" class="galat">Maksimal 4 foto.</p>

                @if (! $r->is_lunas && $r->sisa_bayar > 0)
                    <label class="mt-5 flex items-start gap-3 rounded-2xl border border-hugo-tua/50 bg-hugo-soft/30 p-4 text-sm">
                        <input type="checkbox" name="konfirmasi_lunas" value="1" class="mt-0.5 h-5 w-5 rounded text-ink focus:ring-ink">
                        <span><b>Konfirmasi Pelunasan Sisa</b> {{ Format::rupiah($r->sisa_bayar) }}<span class="block text-xs text-stone-500">Centang bila sisa pembayaran sudah diterima di toko.</span></span>
                    </label>
                @else
                    <p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Pembayaran sudah lunas.</p>
                @endif

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <p class="mr-auto max-w-xs text-xs text-stone-500">Health Report Card dikirim ke dashboard pelanggan{{ $r->user_id ? ' dan email' : '' }}.</p>
                    <button name="aksi" value="draf" class="btn-garis">Simpan draf</button>
                    <button name="aksi" value="pratinjau" class="btn-hitam">Pratinjau card <x-ikon nama="mata" class="h-4 w-4"/></button>
                    <button name="aksi" value="kirim" class="btn-kuning">{{ $lap?->isSent() ? 'Perbarui card' : 'Kirim card' }}</button>
                </div>
            </form>
        @endif
    </div>

    {{-- Pratinjau --}}
    @if ($r && $lap)
        <div x-show="pratinjau" x-cloak class="fixed inset-0 z-[70] grid place-items-center overflow-y-auto bg-ink/50 p-4" @keydown.escape.window="pratinjau = false">
            <div class="w-full max-w-3xl" @click.outside="pratinjau = false">
                <div class="mb-3 flex justify-end gap-2">
                    <a href="{{ route('admin.rapor.pdf', $r) }}" class="btn-kuning">Unduh PDF <x-ikon nama="unduh" class="h-4 w-4"/></a>
                    <button type="button" @click="pratinjau = false" class="btn-garis bg-white">Tutup</button>
                </div>
                <x-kartu-laporan :r="$r" :laporan="$lap"/>
            </div>
        </div>
    @endif
</div>
@endsection
