@extends('layouts.panel')
@use('App\Models\ScheduleSetting')
@section('judul', 'Jadwal & Kuota')

@php
    $hm = fn ($v) => ScheduleSetting::hm($v);
    $titik = fn ($v) => str_replace(':', '.', $hm($v));
    $akhir = $mulai->copy()->addDays(6);
    $judulMinggu = $mulai->month === $akhir->month
        ? $mulai->format('j') . ' – ' . $akhir->locale('id')->translatedFormat('j F Y')
        : $mulai->locale('id')->translatedFormat('j M') . ' – ' . $akhir->locale('id')->translatedFormat('j M Y');
    $modalAwal = $errors->has('tanggal') || $errors->has('layanan') ? 'tutup' : ($errors->any() ? 'kuota' : null);
@endphp

@section('konten')
<div x-data="{ modal: @js($modalAwal), sel: null, bukaSel(d) { this.sel = { ...d, kuotaBaru: d.kuota, tutupBaru: d.tutup }; } }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Jadwal & Kuota</h1>
            <p class="mt-1 text-sm text-stone-500">Atur slot per jam dan tutup tanggal libur</p>
        </div>
        <div class="flex gap-2">
            <button type="button" @click="modal = 'tutup'" class="btn-hitam">Tutup tanggal</button>
            <button type="button" @click="modal = '{{ $tab === 'pet_hotel' ? 'kapasitas' : 'kuota' }}'" class="btn-kuning">{{ $tab === 'pet_hotel' ? 'Atur Kapasitas' : 'Atur Kuota' }}</button>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <nav class="mt-6 inline-flex gap-1 rounded-full bg-stone-200/60 p-1" aria-label="Jenis jadwal">
        @foreach (['grooming' => ['Grooming', 'per jam'], 'pet_hotel' => ['Pet Hotel', 'per hari']] as $k => [$l, $s])
            <a href="{{ route('admin.jadwal.index', ['tab' => $k, 'minggu' => $mulai->toDateString()]) }}" @class(['flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold', 'bg-white shadow-sm' => $tab === $k, 'text-stone-600' => $tab !== $k])>
                {{ $l }} <span class="rounded-full bg-hugo-soft px-2 py-0.5 text-xs font-medium">{{ $s }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.jadwal.index', ['tab' => $tab, 'minggu' => $mulai->copy()->subWeek()->toDateString()]) }}" class="grid h-10 w-10 place-items-center rounded-full border border-ink" aria-label="Minggu sebelumnya"><x-ikon nama="chevron-kiri" class="h-4 w-4"/></a>
            <h2 class="text-lg font-semibold">{{ $judulMinggu }}</h2>
            <a href="{{ route('admin.jadwal.index', ['tab' => $tab, 'minggu' => $mulai->copy()->addWeek()->toDateString()]) }}" class="grid h-10 w-10 place-items-center rounded-full border border-ink" aria-label="Minggu berikutnya"><x-ikon nama="chevron-kanan" class="h-4 w-4"/></a>
            @unless ($mulai->isSameDay(today()->startOfWeek()))<a href="{{ route('admin.jadwal.index', ['tab' => $tab]) }}" class="text-sm font-semibold underline">Minggu ini</a>@endunless
        </div>
        <p class="text-xs text-stone-500">
            @if ($tab === 'grooming') Kuota default: {{ $set->kuota_grooming_per_jam }} hewan / jam · reservasi terakhir {{ $titik($set->last_slot_weekday) }} (Minggu {{ $titik($set->last_slot_sunday) }})
            @else Kapasitas default: {{ $set->kapasitas_kucing }} kandang kucing · {{ $set->kapasitas_anjing }} kandang anjing @endif
        </p>
    </div>

    <div class="kartu mt-4 overflow-x-auto">
        <table class="w-full min-w-[900px] text-sm">
            <thead class="tabel-kepala">
                <tr>
                    <th class="w-24 px-4 py-3 text-left">{{ $tab === 'grooming' ? 'Jam' : 'Kandang' }}</th>
                    @foreach ($hari as $d)
                        <th @class(['px-2 py-3 text-left', 'text-ink' => $d->isToday()])>{{ $d->locale('id')->translatedFormat('D j') }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-garis">
                @if ($tab === 'grooming')
                    @forelse ($jamSemua as $jam)
                        <tr>
                            <td class="px-4 py-2 font-semibold">{{ str_replace(':', '.', $jam) }}</td>
                            @foreach ($hari as $d)
                                @php
                                    $t = $d->toDateString();
                                    $s = $grooming[$t][$jam] ?? null;
                                    $daftar = $selGrooming[$t . ' ' . $jam] ?? [];
                                @endphp
                                <td class="px-1 py-1.5">
                                    @if (! $s)
                                        <div class="h-14 rounded-xl border border-dashed border-garis"></div>
                                    @else
                                        @php
                                            $penuh = ! $s['tutup'] && $s['sisa'] <= 0;
                                            $data = ['judul' => $d->locale('id')->translatedFormat('l, j M') . ' · ' . str_replace(':', '.', $jam), 'tanggal' => $t, 'layanan' => 'grooming', 'jam' => $jam, 'jenis' => null, 'kuota' => $s['kuota'], 'terisi' => $s['terisi'], 'tutup' => $s['tutup'], 'daftar' => $daftar, 'lewat' => $s['lewat']];
                                        @endphp
                                        <button type="button" @click.stop="bukaSel(@js($data))"
                                                @class(['block h-14 w-full rounded-xl px-3 text-left transition hover:ring-2 hover:ring-ink',
                                                    'bg-ink text-white' => $penuh,
                                                    'border border-dashed border-hugo-muda bg-hugo-soft/20 text-stone-400' => $s['tutup'],
                                                    'bg-cream-100' => ! $penuh && ! $s['tutup'],
                                                    'opacity-50' => $s['lewat']])>
                                            <span class="block text-sm font-semibold">{{ $s['tutup'] ? 'Tutup' : ($penuh ? 'Penuh' : $s['sisa'] . ' sisa') }}</span>
                                            <span class="block text-[11px] {{ $penuh ? 'text-white/70' : 'text-stone-400' }}">{{ $s['tutup'] ? ($grooming[$t]['_tutup'] ? ($grooming[$t]['_alasan'] ?: 'Libur') : 'Ditutup admin') : $s['terisi'] . ' / ' . $s['kuota'] . ' terisi' }}</span>
                                        </button>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-14 text-center text-stone-500">Tidak ada slot grooming di minggu ini. Cek jam buka di "Atur Kuota".</td></tr>
                    @endforelse
                @else
                    @foreach (['kucing' => 'Kucing', 'anjing' => 'Anjing'] as $jenis => $label)
                        <tr>
                            <td class="px-4 py-2 font-semibold">{{ $label }}</td>
                            @foreach ($hari as $d)
                                @php
                                    $t = $d->toDateString();
                                    $m = $petHotel[$jenis][$t];
                                    $penuh = ! $m['tutup'] && $m['sisa'] <= 0;
                                    $data = ['judul' => $d->locale('id')->translatedFormat('l, j M') . ' · Kandang ' . strtolower($label), 'tanggal' => $t, 'layanan' => 'pet_hotel', 'jam' => null, 'jenis' => $jenis, 'kuota' => $m['kapasitas'], 'terisi' => $m['terisi'], 'tutup' => $m['tutup'], 'daftar' => $selHotel[$t . ' ' . $jenis] ?? [], 'lewat' => $d->isPast() && ! $d->isToday()];
                                @endphp
                                <td class="px-1 py-1.5">
                                    <button type="button" @click.stop="bukaSel(@js($data))"
                                            @class(['block h-16 w-full rounded-xl px-3 text-left transition hover:ring-2 hover:ring-ink',
                                                'bg-ink text-white' => $penuh,
                                                'border border-dashed border-hugo-muda bg-hugo-soft/20 text-stone-400' => $m['tutup'],
                                                'bg-cream-100' => ! $penuh && ! $m['tutup']])>
                                        <span class="block text-sm font-semibold">{{ $m['tutup'] ? 'Tutup' : ($penuh ? 'Penuh' : $m['sisa'] . ' sisa') }}</span>
                                        <span class="block text-[11px] {{ $penuh ? 'text-white/70' : 'text-stone-400' }}">{{ $m['terisi'] }} / {{ $m['kapasitas'] }} terisi</span>
                                    </button>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-stone-500">
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-cream-100 ring-1 ring-garis"></span>Tersedia</span>
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-ink"></span>Penuh</span>
        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-dashed border-hugo-muda"></span>Tutup</span>
        <span>Klik {{ $tab === 'grooming' ? 'slot' : 'hari' }} untuk ubah kuota atau menutupnya. Reservasi yang sudah masuk tidak terhapus.</span>
    </div>

    @if ($penutupan->isNotEmpty())
        <section class="kartu mt-6 p-5">
            <h2 class="font-semibold">Tanggal yang ditutup</h2>
            <ul class="mt-3 divide-y divide-garis text-sm">
                @foreach ($penutupan as $c)
                    <li class="flex items-center gap-3 py-2.5">
                        <span class="flex-1"><b>{{ $c->tanggal->locale('id')->translatedFormat('l, j M Y') }}</b> · {{ ['grooming' => 'Grooming', 'pet_hotel' => 'Pet Hotel', 'both' => 'Grooming & Pet Hotel'][$c->layanan] }}{{ $c->alasan ? ' · ' . $c->alasan : '' }}</span>
                        <form method="POST" action="{{ route('admin.jadwal.buka', $c) }}">@csrf @method('DELETE')<button class="btn-garis btn-kecil">Buka lagi</button></form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Popover sel --}}
    <template x-if="sel">
        <div class="fixed inset-0 z-[70] grid place-items-center bg-ink/30 p-4" @keydown.escape.window="sel = null">
            <form method="POST" action="{{ route('admin.jadwal.sel') }}" class="w-full max-w-sm rounded-3xl border border-garis bg-white p-5 shadow-kartu" @click.outside="sel = null">
                @csrf
                <input type="hidden" name="tanggal" :value="sel.tanggal">
                <input type="hidden" name="layanan" :value="sel.layanan">
                <input type="hidden" name="jam" :value="sel.jam">
                <input type="hidden" name="jenis_hewan" :value="sel.jenis">
                <input type="hidden" name="kuota" :value="sel.kuotaBaru">
                <input type="hidden" name="tutup" :value="sel.tutupBaru ? 1 : 0">
                <div class="flex items-start justify-between">
                    <div><h3 class="text-lg font-semibold" x-text="sel.judul"></h3><p class="text-xs text-stone-400" x-text="sel.terisi + ' dari ' + sel.kuota + (sel.layanan === 'grooming' ? ' slot' : ' kandang') + ' terisi'"></p></div>
                    <button type="button" @click="sel = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <div><p class="text-sm font-semibold" x-text="sel.layanan === 'grooming' ? 'Kuota jam ini' : 'Kapasitas hari ini'"></p><p class="text-xs text-stone-400">Minimal sesuai yang sudah terisi</p></div>
                    <div class="flex items-center rounded-full border border-garis">
                        <button type="button" @click="sel.kuotaBaru = Math.max(sel.terisi, sel.kuotaBaru - 1)" class="grid h-10 w-10 place-items-center" aria-label="Kurangi"><x-ikon nama="kurang" class="h-4 w-4"/></button>
                        <span class="w-8 text-center font-semibold" x-text="sel.kuotaBaru"></span>
                        <button type="button" @click="sel.kuotaBaru++" class="grid h-10 w-10 place-items-center" aria-label="Tambah"><x-ikon nama="tambah" class="h-4 w-4"/></button>
                    </div>
                </div>
                <label class="mt-4 flex cursor-pointer items-center justify-between gap-3">
                    <span><span class="block text-sm font-semibold" x-text="sel.layanan === 'grooming' ? 'Tutup slot ini' : 'Tutup kandang hari ini'"></span><span class="text-xs text-stone-400">Pelanggan tidak bisa memilihnya</span></span>
                    <span class="relative">
                        <input type="checkbox" x-model="sel.tutupBaru" class="peer sr-only">
                        <span class="block h-6 w-11 rounded-full bg-stone-200 transition peer-checked:bg-hugo"></span>
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>
                <div class="mt-4 border-t border-garis pt-4">
                    <p class="label-kecil" x-text="sel.layanan === 'grooming' ? 'Reservasi di jam ini' : 'Tamu menginap'"></p>
                    <p x-show="!sel.daftar.length" class="mt-2 text-sm text-stone-400">Belum ada reservasi.</p>
                    <template x-for="x in sel.daftar" :key="x.nomor">
                        <a :href="x.url" class="mt-2 flex items-center justify-between gap-2 rounded-xl px-2 py-1.5 hover:bg-cream">
                            <span><span class="block text-sm font-semibold" x-text="x.hewan"></span><span class="text-xs text-stone-400" x-text="x.nomor + ' · ' + x.paket"></span></span>
                            <span class="badge" :class="{ 'bg-amber-100 text-amber-800': x.status === 'menunggu_pembayaran', 'bg-blue-100 text-blue-800': x.status === 'menunggu_verifikasi', 'bg-emerald-100 text-emerald-800': x.status === 'disetujui' }" x-text="x.label"></span>
                        </a>
                    </template>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="sel = null" class="btn-garis">Batal</button>
                    <button class="btn-kuning">Simpan</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Modal Atur Kuota --}}
    <div x-show="modal === 'kuota'" x-cloak class="fixed inset-0 z-[70] grid place-items-center overflow-y-auto bg-ink/50 p-4">
        <form method="POST" action="{{ route('admin.jadwal.kuota') }}" class="w-full max-w-2xl rounded-3xl bg-white p-6" @click.outside="modal = null">
            @csrf @method('PUT')
            <div class="flex items-start justify-between">
                <div><h3 class="text-lg font-semibold">Atur kuota grooming</h3><p class="text-sm text-stone-500">Berlaku untuk semua tanggal yang tidak diubah manual.</p></div>
                <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <div><label class="label">Kuota per jam (hewan)</label><input type="number" name="kuota_grooming_per_jam" min="1" max="50" value="{{ old('kuota_grooming_per_jam', $set->kuota_grooming_per_jam) }}" class="input"></div>
                <div><label class="label">Durasi slot</label>
                    <select name="durasi_slot_menit" class="input">@foreach ([30, 45, 60, 90, 120] as $m)<option value="{{ $m }}" @selected($set->durasi_slot_menit == $m)>{{ $m }} menit</option>@endforeach</select>
                </div>
            </div>
            <p class="label mt-5">Jam buka per hari</p>
            <div class="space-y-2">
                @foreach ([1, 2, 3, 4, 5, 6, 0] as $n)
                    @php $h = $set->jam_buka[(string) $n] ?? ['buka' => false, 'mulai' => '09:00', 'selesai' => '20:00']; @endphp
                    <div class="grid grid-cols-[110px_auto_1fr_1fr] items-center gap-3 rounded-xl bg-cream-100 px-3 py-2">
                        <span class="text-sm font-semibold">{{ ScheduleSetting::HARI[$n] }}</span>
                        <label class="flex items-center gap-1.5 text-xs"><input type="hidden" name="hari[{{ $n }}][buka]" value="0"><input type="checkbox" name="hari[{{ $n }}][buka]" value="1" @checked($h['buka']) class="rounded text-ink focus:ring-ink">Buka</label>
                        <input type="time" name="hari[{{ $n }}][mulai]" value="{{ $h['mulai'] }}" class="input py-1.5">
                        <input type="time" name="hari[{{ $n }}][selesai]" value="{{ $h['selesai'] }}" class="input py-1.5">
                    </div>
                @endforeach
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-4">
                <div><label class="label">Istirahat mulai</label><input type="time" name="istirahat_mulai" value="{{ $set->istirahat_mulai ? $hm($set->istirahat_mulai) : '' }}" class="input"></div>
                <div><label class="label">Istirahat selesai</label><input type="time" name="istirahat_selesai" value="{{ $set->istirahat_selesai ? $hm($set->istirahat_selesai) : '' }}" class="input"></div>
                <div><label class="label">Slot terakhir Sen–Sab</label><input type="time" name="last_slot_weekday" value="{{ $hm($set->last_slot_weekday) }}" class="input"></div>
                <div><label class="label">Slot terakhir Minggu</label><input type="time" name="last_slot_sunday" value="{{ $hm($set->last_slot_sunday) }}" class="input"></div>
            </div>
            <p class="mt-2 text-xs text-stone-400">Jam operasional: Senin–Sabtu 09.00–20.00 (slot terakhir 18.00), Minggu 09.00–17.00 (slot terakhir 15.00).</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                <button class="btn-kuning">Simpan kuota</button>
            </div>
        </form>
    </div>

    {{-- Modal Atur Kapasitas Pet Hotel --}}
    <div x-show="modal === 'kapasitas'" x-cloak class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
        <form method="POST" action="{{ route('admin.jadwal.kapasitas') }}" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null">
            @csrf @method('PUT')
            <div class="flex items-start justify-between">
                <div><h3 class="text-lg font-semibold">Atur kapasitas Pet Hotel</h3><p class="text-sm text-stone-500">Jumlah kandang per malam.</p></div>
                <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                <div><label class="label">Kandang kucing</label><input type="number" name="kapasitas_kucing" min="0" max="200" value="{{ $set->kapasitas_kucing }}" class="input"></div>
                <div><label class="label">Kandang anjing</label><input type="number" name="kapasitas_anjing" min="0" max="200" value="{{ $set->kapasitas_anjing }}" class="input"></div>
                <div><label class="label">Check-in mulai</label><input type="time" name="checkin_mulai" value="{{ $hm($set->checkin_mulai) }}" class="input"></div>
                <div><label class="label">Batas check-out</label><input type="time" name="checkout_batas" value="{{ $hm($set->checkout_batas) }}" class="input"></div>
            </div>
            <p class="mt-2 text-xs text-stone-400">Check-out lewat batas otomatis dihitung +1 hari.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                <button class="btn-kuning">Simpan</button>
            </div>
        </form>
    </div>

    {{-- Modal Tutup Tanggal --}}
    <div x-show="modal === 'tutup'" x-cloak class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
        <form method="POST" action="{{ route('admin.jadwal.tutup') }}" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null">
            @csrf
            <div class="flex items-start justify-between">
                <div><h3 class="text-lg font-semibold">Tutup tanggal</h3><p class="text-sm text-stone-500">Untuk libur atau acara. Reservasi yang sudah ada tidak terhapus.</p></div>
                <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
            </div>
            <label class="label mt-5">Tanggal</label>
            <input type="date" name="tanggal" min="{{ today()->toDateString() }}" value="{{ old('tanggal') }}" required class="input">
            <p class="label mt-4">Layanan</p>
            <div class="flex flex-wrap gap-2">
                @foreach (['both' => 'Grooming & Pet Hotel', 'grooming' => 'Grooming saja', 'pet_hotel' => 'Pet Hotel saja'] as $v => $l)
                    <label><input type="radio" name="layanan" value="{{ $v }}" @checked(old('layanan', 'both') === $v) class="peer sr-only"><span class="pil peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white">{{ $l }}</span></label>
                @endforeach
            </div>
            <label class="label mt-4">Alasan (opsional)</label>
            <input name="alasan" value="{{ old('alasan') }}" maxlength="150" class="input" placeholder="Contoh: Libur Idul Fitri">
            <p class="mt-2 text-xs text-stone-400">Pet Hotel: tanggal tutup hanya memblokir check-in baru di tanggal itu.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                <button class="btn-hitam">Tutup tanggal</button>
            </div>
        </form>
    </div>
</div>
@endsection
