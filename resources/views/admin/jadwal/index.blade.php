@extends('layouts.admin')

@section('judul', 'Jadwal & Kuota')

@section('content')
    @php
        $sabtu = $hari->last();
        $rentang = $senin->month === $sabtu->month
            ? $senin->format('j') . ' – ' . $sabtu->locale('id')->translatedFormat('j F Y')
            : $senin->locale('id')->translatedFormat('j M') . ' – ' . $sabtu->locale('id')->translatedFormat('j M Y');
        $kolom = 'mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
        $warnaStatus = ['menunggu_pembayaran' => 'kuning', 'menunggu_verifikasi' => 'biru', 'confirmed' => 'hijau', 'in_progress' => 'ungu', 'completed' => 'hitam'];
    @endphp

    <div x-data="{ modal: null }" @keydown.escape.window="modal = null">
        <x-admin.header judul="Jadwal & Kuota" deskripsi="Kuota grooming per jam dan kandang Pet Hotel. Klik sel untuk mengubah kuota jam itu, menutup slot, atau melihat reservasinya.">
            <x-slot:aksi>
                <x-ui.tombol varian="garis" type="button" @click="modal = 'tutup'">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M9.5 13.5l5 5M14.5 13.5l-5 5"/></svg>
                    Tutup tanggal
                </x-ui.tombol>
                <x-ui.tombol varian="gelap" type="button" @click="modal = 'kuota'">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>
                    Atur kuota
                </x-ui.tombol>
            </x-slot:aksi>
        </x-admin.header>

        {{-- ===== Navigasi minggu ===== --}}
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.master.jadwal.index', ['minggu' => $mingguLalu]) }}" class="grid h-9 w-9 place-items-center rounded-xl border border-stone-300 bg-white hover:bg-stone-50" aria-label="Minggu sebelumnya">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
                </a>
                <p class="min-w-[12rem] text-center text-base font-bold text-zinc-900">{{ $rentang }}</p>
                <a href="{{ route('admin.master.jadwal.index', ['minggu' => $mingguDepan]) }}" class="grid h-9 w-9 place-items-center rounded-xl border border-stone-300 bg-white hover:bg-stone-50" aria-label="Minggu berikutnya">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
                @if ($senin->toDateString() !== $mingguIni)
                    <a href="{{ route('admin.master.jadwal.index') }}" class="ml-1 text-sm font-semibold text-zinc-700 underline-offset-4 hover:underline">Minggu ini</a>
                @endif
            </div>
            <ul class="flex flex-wrap items-center gap-3 text-xs text-zinc-600" aria-label="Keterangan warna">
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-stone-300 bg-white"></span> Tersedia</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-zinc-900"></span> Penuh</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-dashed border-zinc-500"></span> Tutup</li>
            </ul>
        </div>

        {{-- ===== Matriks Jam x Hari ===== --}}
        <div x-data="popoverSlot" @keydown.escape.window="open && tutupPopover()" class="mt-4">
            <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white">
                @if ($slot->isEmpty())
                    <p class="px-6 py-12 text-center text-sm text-zinc-500">Belum ada slot jam grooming. Tambahkan lewat tombol <strong>Atur kuota</strong>.</p>
                @else
                    <table class="w-full min-w-[760px] border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr>
                                <th scope="col" class="sticky left-0 z-10 w-20 border-b border-stone-200 bg-white px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-500">Jam</th>
                                @foreach ($hari as $h)
                                    @php $hariIni = $h->isToday(); @endphp
                                    <th scope="col" class="border-b border-stone-200 px-2 py-3 text-center">
                                        <span class="block text-[11px] font-bold uppercase tracking-wider {{ $hariIni ? 'text-amber-600' : 'text-zinc-500' }}">{{ $h->locale('id')->translatedFormat('D') }}</span>
                                        <span class="mt-0.5 inline-grid h-7 w-7 place-items-center rounded-full text-sm font-bold {{ $hariIni ? 'bg-amber-500 text-zinc-900' : 'text-zinc-900' }}">{{ $h->format('j') }}</span>
                                        @if ($libur[$h->toDateString()])
                                            <span class="mt-0.5 block text-[10px] font-semibold text-rose-700">Libur</span>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matriks as $jam => $baris)
                                <tr>
                                    <th scope="row" class="sticky left-0 z-10 border-b border-stone-100 bg-white px-3 py-2 text-left text-sm font-bold tabular-nums text-zinc-900">{{ str_replace(':', '.', $jam) }}</th>
                                    @foreach ($baris as $tgl => $sel)
                                        @php
                                            $tutup = $sel['tutup'];
                                            $penuh = ! $tutup && $sel['kapasitas'] > 0 && $sel['terpakai'] >= $sel['kapasitas'];
                                            $sisa = max(0, $sel['kapasitas'] - $sel['terpakai']);
                                            $khusus = ! $tutup && $sel['kapasitas'] !== $sel['kapasitas_default'];
                                        @endphp
                                        <td class="border-b border-stone-100 p-1.5">
                                            <button type="button" @click="buka($el, @js($sel))"
                                                    aria-label="{{ $sel['label'] }}: {{ $tutup ? 'tutup' : ($penuh ? 'penuh' : $sisa . ' sisa') }}, {{ $sel['terpakai'] }} dari {{ $sel['kapasitas'] }} terisi"
                                                    @class([
                                                        'block h-full min-h-[3.5rem] w-full rounded-xl px-2.5 py-2 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500',
                                                        'border border-dashed border-zinc-400 bg-cream text-zinc-500 hover:border-zinc-700' => $tutup,
                                                        'bg-zinc-900 text-white hover:bg-zinc-700' => $penuh,
                                                        'border border-stone-200 bg-white text-zinc-900 hover:border-zinc-900' => ! $tutup && ! $penuh,
                                                        'opacity-50' => $sel['lewat'],
                                                    ])>
                                                @if ($tutup)
                                                    <span class="block text-xs font-bold">Tutup</span>
                                                    <span class="block text-[11px]">{{ $sel['libur'] ? 'Tanggal libur' : 'Ditutup admin' }}</span>
                                                @elseif ($penuh)
                                                    <span class="block text-xs font-bold">Penuh</span>
                                                    <span class="block text-[11px] text-white/70">{{ $sel['terpakai'] }}/{{ $sel['kapasitas'] }} terisi</span>
                                                @else
                                                    <span class="block text-sm font-bold">{{ $sisa }} sisa</span>
                                                    <span class="block text-[11px] text-zinc-500">({{ $sel['terpakai'] }}/{{ $sel['kapasitas'] }} terisi){{ $khusus ? ' ·' : '' }}@if ($khusus)<span class="font-semibold text-amber-700"> khusus</span>@endif</span>
                                                @endif
                                            </button>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach

                            {{-- Okupansi kandang Pet Hotel per malam --}}
                            <tr>
                                <th scope="row" class="sticky left-0 z-10 bg-stone-50 px-3 py-2.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-500">Pet Hotel</th>
                                @foreach ($hari as $h)
                                    @php $tgl = $h->toDateString(); @endphp
                                    <td class="bg-stone-50 px-2 py-2.5 text-[11px] leading-relaxed text-zinc-600">
                                        @foreach (['kucing' => 'Kucing', 'anjing' => 'Anjing'] as $jenis => $nama)
                                            @php $k = $kandang[$jenis][$tgl] ?? null; @endphp
                                            <span class="block {{ $k && $k['kapasitas'] > 0 && $k['sisa'] === 0 ? 'font-bold text-rose-700' : '' }}">
                                                {{ $nama }} {{ $k ? $k['terpakai'] . '/' . $k['kapasitas'] : '-' }}
                                            </span>
                                        @endforeach
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                @endif
            </div>

            {{-- ===== Popover Ubah Slot (satu instance, posisinya mengikuti sel yang diklik) ===== --}}
            <div x-show="open" x-cloak class="fixed inset-0 z-40" @click="tutupPopover()" aria-hidden="true"></div>
            <div x-show="open" x-cloak x-ref="kotak" :style="gaya" role="dialog" aria-modal="true" aria-labelledby="judul-popover"
                 class="fixed z-50 rounded-2xl border border-stone-200 bg-white p-4 shadow-xl">
                <template x-if="sel">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p id="judul-popover" class="text-sm font-bold text-zinc-900">Ubah slot</p>
                                <p class="text-xs text-zinc-500" x-text="sel.label"></p>
                            </div>
                            <button type="button" @click="tutupPopover()" class="grid h-7 w-7 place-items-center rounded-lg text-zinc-500 hover:bg-stone-100" aria-label="Tutup">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                            </button>
                        </div>

                        <p x-show="sel.libur" class="mt-3 rounded-lg border border-dashed border-zinc-400 px-3 py-2 text-xs text-zinc-600">Seluruh tanggal ini ditutup. Buka tanggalnya dulu lewat daftar tanggal tutup.</p>
                        <p x-show="sel.lewat && !sel.libur" class="mt-3 rounded-lg bg-stone-100 px-3 py-2 text-xs text-zinc-600">Tanggal sudah lewat, slot tidak bisa diubah.</p>

                        <form x-show="!sel.libur && !sel.lewat" method="POST" action="{{ route('admin.master.jadwal.slot') }}" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="tanggal" :value="sel.tanggal">
                            <input type="hidden" name="jam" :value="sel.jam">
                            <input type="hidden" name="kapasitas" :value="kuota">
                            <input type="hidden" name="tutup" :value="tutup ? 1 : 0">

                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-semibold text-zinc-800">Kuota jam ini</span>
                                <div class="flex items-center gap-1.5" role="group" aria-label="Kuota jam ini">
                                    <button type="button" x-ref="kurang" @click="kurang()" :disabled="tutup || kuota <= 0" class="grid h-8 w-8 place-items-center rounded-lg border border-stone-300 text-lg font-bold hover:bg-stone-50 disabled:opacity-40" aria-label="Kurangi kuota">−</button>
                                    <span class="w-8 text-center text-base font-bold tabular-nums" x-text="kuota" aria-live="polite"></span>
                                    <button type="button" @click="tambah()" :disabled="tutup" class="grid h-8 w-8 place-items-center rounded-lg border border-stone-300 text-lg font-bold hover:bg-stone-50 disabled:opacity-40" aria-label="Tambah kuota">+</button>
                                </div>
                            </div>
                            <p class="text-xs text-zinc-500">Default <span x-text="sel.kapasitas_default"></span> per jam · terisi <span x-text="sel.terpakai"></span></p>
                            <p x-show="diBawahTerisi" class="text-xs font-semibold text-rose-700">Kuota tidak boleh di bawah jumlah yang sudah terisi.</p>

                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-cream px-3 py-2.5">
                                <span class="text-sm font-semibold text-zinc-800">Tutup slot ini</span>
                                <span class="relative inline-flex">
                                    <input type="checkbox" x-model="tutup" class="peer sr-only">
                                    <span class="h-6 w-11 rounded-full bg-stone-300 transition peer-checked:bg-zinc-900 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500"></span>
                                    <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                                </span>
                            </label>

                            <button type="submit" :disabled="diBawahTerisi" class="w-full rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-zinc-900 hover:bg-amber-400 disabled:opacity-50">Simpan</button>
                        </form>

                        <div class="mt-4 border-t border-stone-200 pt-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Reservasi aktif (<span x-text="sel.reservasi.length"></span>)</p>
                            <p x-show="!sel.reservasi.length" class="mt-1.5 text-xs text-zinc-500">Belum ada reservasi di jam ini.</p>
                            <ul class="mt-1.5 max-h-40 space-y-1.5 overflow-y-auto">
                                <template x-for="r in sel.reservasi" :key="r.kode">
                                    <li>
                                        <a :href="r.url" class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-xs hover:bg-stone-50">
                                            <span class="min-w-0">
                                                <span class="block truncate font-semibold text-zinc-900" x-text="r.hewan + ' · ' + r.pemilik"></span>
                                                <span class="block font-mono text-[10px] text-zinc-500" x-text="r.kode"></span>
                                            </span>
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                  :class="{ 'bg-amber-100 text-amber-800': r.status === 'menunggu_pembayaran', 'bg-sky-100 text-sky-800': r.status === 'menunggu_verifikasi', 'bg-emerald-100 text-emerald-800': r.status === 'confirmed', 'bg-violet-100 text-violet-800': r.status === 'in_progress', 'bg-zinc-900 text-white': r.status === 'completed' }"
                                                  x-text="({ menunggu_pembayaran: 'Menunggu Pembayaran', menunggu_verifikasi: 'Menunggu Verifikasi', confirmed: 'Disetujui', in_progress: 'Sedang Dirawat', completed: 'Selesai' })[r.status] || r.status"></span>
                                        </a>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ===== Tanggal yang ditutup ===== --}}
        <section class="mt-6 rounded-2xl border border-stone-200 bg-white p-5" aria-labelledby="h-tutup">
            <h2 id="h-tutup" class="text-base font-bold text-zinc-900">Tanggal tutup mendatang</h2>
            @if ($tanggalTutup->isEmpty())
                <p class="mt-1 text-sm text-zinc-500">Tidak ada tanggal yang ditutup.</p>
            @else
                <ul class="mt-3 divide-y divide-stone-100">
                    @foreach ($tanggalTutup as $c)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <div>
                                <p class="text-sm font-semibold text-zinc-900">{{ $c->tanggal->locale('id')->translatedFormat('l, j F Y') }}</p>
                                <p class="text-xs text-zinc-500">{{ $c->catatan ?: 'Ditutup admin' }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.master.jadwal.buka', $c->tanggal->toDateString()) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.tombol kecil varian="garis">Buka kembali</x-ui.tombol>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- ===== Modal: Tutup tanggal ===== --}}
        <div x-show="modal === 'tutup'" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-zinc-900/40 p-4" @click.self="modal = null" role="dialog" aria-modal="true" aria-labelledby="judul-tutup">
            <form method="POST" action="{{ route('admin.master.jadwal.tutup') }}" class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6 shadow-xl">
                @csrf
                <h2 id="judul-tutup" class="text-lg font-bold text-zinc-900">Tutup tanggal</h2>
                <p class="mt-1 text-sm text-zinc-500">Tanggal yang ditutup tidak bisa dipesan untuk grooming, dan Pet Hotel tidak bisa check-in atau check-out di tanggal itu.</p>
                <label for="tt-tanggal" class="mt-4 block text-sm font-semibold text-zinc-800">Tanggal</label>
                <input id="tt-tanggal" type="date" name="tanggal" min="{{ today()->toDateString() }}" required class="{{ $kolom }}">
                <label for="tt-catatan" class="mt-3 block text-sm font-semibold text-zinc-800">Keterangan <span class="font-normal text-zinc-500">(opsional)</span></label>
                <input id="tt-catatan" type="text" name="catatan" maxlength="150" placeholder="Contoh: Libur Hari Raya" class="{{ $kolom }}">
                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.tombol varian="garis" type="button" @click="modal = null">Batal</x-ui.tombol>
                    <x-ui.tombol varian="gelap">Tutup tanggal</x-ui.tombol>
                </div>
            </form>
        </div>

        {{-- ===== Modal: Atur kuota ===== --}}
        <div x-show="modal === 'kuota'" x-cloak class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-zinc-900/40 p-4" @click.self="modal = null" role="dialog" aria-modal="true" aria-labelledby="judul-kuota">
            <div class="w-full max-w-lg rounded-2xl border border-stone-200 bg-white p-6 shadow-xl">
                <h2 id="judul-kuota" class="text-lg font-bold text-zinc-900">Atur kuota default</h2>
                <p class="mt-1 text-sm text-zinc-500">Berlaku untuk semua tanggal, kecuali sel yang diubah khusus lewat popover.</p>

                <form method="POST" action="{{ route('admin.master.jadwal.kuota') }}" id="form-kuota" class="mt-4 space-y-5">
                    @csrf
                    @method('PUT')
                    <div>
                        <p class="text-sm font-bold text-zinc-900">Grooming per jam</p>
                        <ul class="mt-2 divide-y divide-stone-100 rounded-xl border border-stone-200">
                            @forelse ($kuotaDefault['slot'] as $s)
                                <li class="flex items-center gap-3 px-3 py-2">
                                    <span class="w-14 text-sm font-bold tabular-nums">{{ str_replace(':', '.', $s['jam']) }}</span>
                                    <label class="sr-only" for="kuota-{{ $s['id'] }}">Kuota jam {{ $s['jam'] }}</label>
                                    <input id="kuota-{{ $s['id'] }}" type="number" name="slot[{{ $s['id'] }}]" value="{{ $s['kapasitas'] }}" min="{{ max(1, $s['puncak']) }}" max="50" required
                                           class="w-20 rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10">
                                    <span class="flex-1 text-xs text-zinc-500">hewan/jam{{ $s['puncak'] > 0 ? ' · min. ' . $s['puncak'] . ' (sudah terisi)' : '' }}</span>
                                    <button type="submit" form="hapus-jam-{{ $s['id'] }}" class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50" @disabled($s['puncak'] > 0)
                                            title="{{ $s['puncak'] > 0 ? 'Masih dipakai reservasi aktif' : 'Hapus jam ini' }}">Hapus</button>
                                </li>
                            @empty
                                <li class="px-3 py-2 text-sm text-zinc-500">Belum ada slot jam.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-zinc-900">Kandang Pet Hotel</p>
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            @foreach (['kucing' => 'Kucing', 'anjing' => 'Anjing'] as $jenis => $nama)
                                @php $k = $kuotaDefault['kandang'][$jenis]; @endphp
                                <div>
                                    <label for="kandang-{{ $jenis }}" class="block text-sm font-semibold text-zinc-800">Kandang {{ $nama }}</label>
                                    <input id="kandang-{{ $jenis }}" type="number" name="kandang[{{ $jenis }}]" value="{{ $k['kapasitas'] }}" min="{{ $k['puncak'] }}" max="200" required class="{{ $kolom }}">
                                    @if ($k['puncak'] > 0)<p class="mt-1 text-xs text-zinc-500">Min. {{ $k['puncak'] }} (sudah terisi)</p>@endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </form>

                @foreach ($kuotaDefault['slot'] as $s)
                    <form method="POST" action="{{ route('admin.master.jadwal.jam.destroy', $s['id']) }}" id="hapus-jam-{{ $s['id'] }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach

                {{-- Tambah jam baru --}}
                <form method="POST" action="{{ route('admin.master.jadwal.jam.store') }}" class="mt-5 flex flex-wrap items-end gap-2 rounded-xl bg-cream p-3">
                    @csrf
                    <div>
                        <label for="jam-baru" class="block text-xs font-semibold text-zinc-700">Tambah jam</label>
                        <input id="jam-baru" type="time" name="jam_slot" required step="1800" class="mt-1 rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="kap-baru" class="block text-xs font-semibold text-zinc-700">Kuota</label>
                        <input id="kap-baru" type="number" name="kapasitas" value="2" min="1" max="50" required class="mt-1 w-20 rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm">
                    </div>
                    <x-ui.tombol kecil varian="garis">Tambah</x-ui.tombol>
                </form>

                <div class="mt-6 flex justify-end gap-2">
                    <x-ui.tombol varian="garis" type="button" @click="modal = null">Batal</x-ui.tombol>
                    <x-ui.tombol form="form-kuota">Simpan kuota</x-ui.tombol>
                </div>
            </div>
        </div>
    </div>
@endsection
