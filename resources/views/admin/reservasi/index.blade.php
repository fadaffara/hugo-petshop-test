@extends('layouts.panel')
@use('App\Support\Format')
@use('App\Models\Reservation')
@section('judul', 'Reservasi')

@php
    $manualBuka = $errors->manual->any();
    $tutupDetail = route('admin.reservasi.index', request()->except('detail'));
    $pilKelas = 'pil peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white';
@endphp

@section('konten')
<div x-data="{ modal: null }">
    <div class="flex flex-wrap items-center gap-3">
        <div class="mr-auto">
            <h1 class="text-2xl font-semibold">Reservasi</h1>
            <p class="mt-1 text-sm text-stone-500">Klik baris untuk melihat detail dan verifikasi DP.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-2">
            @if ($filter['status'])<input type="hidden" name="status" value="{{ $filter['status'] }}">@endif
            <label class="relative">
                <span class="sr-only">Cari</span>
                <x-ikon nama="cari" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400"/>
                <input name="q" value="{{ $filter['q'] }}" placeholder="Cari nama / no. HP / no. reservasi" class="input w-64 rounded-full py-2.5 pl-10">
            </label>
            @foreach (['date_from' => 'Dari tanggal', 'date_to' => 'Sampai tanggal'] as $k => $l)
                <label class="flex items-center gap-2 rounded-full border border-garis bg-white py-0.5 pl-4 pr-1 text-xs font-semibold text-stone-500">
                    {{ $l }}
                    <input type="date" name="{{ $k }}" value="{{ $filter[$k] }}" onchange="this.form.submit()"
                           @if ($k === 'date_from' && $filter['date_to']) max="{{ $filter['date_to'] }}" @elseif ($k === 'date_to' && $filter['date_from']) min="{{ $filter['date_from'] }}" @endif
                           class="rounded-full border-0 bg-transparent py-2 pl-1 pr-3 text-sm font-normal text-ink focus:ring-0">
                </label>
            @endforeach
            <select name="sumber" onchange="this.form.submit()" class="input w-auto rounded-full py-2.5 pr-9" aria-label="Filter sumber">
                <option value="">Semua sumber</option>
                @foreach (Reservation::LABEL_SUMBER as $k => $l)
                    <option value="{{ $k }}" @selected($filter['sumber'] === $k)>{{ $l }}</option>
                @endforeach
            </select>
            @if (array_filter($filter))<a href="{{ route('admin.reservasi.index') }}" class="text-sm font-semibold underline">Reset</a>@endif
        </form>
        <button type="button" @click="modal = 'rekap'" class="btn-hitam">Rekap data <x-ikon nama="xls" class="h-4 w-4"/></button>
        <button type="button" @click="modal = 'manual'" class="btn-kuning">Tambah reservasi <x-ikon nama="tambah" class="h-4 w-4"/></button>
    </div>

    <nav class="mt-5 flex flex-wrap gap-2" aria-label="Filter status">
        <a href="{{ route('admin.reservasi.index', request()->except(['status', 'page', 'detail'])) }}" @class(['pil btn-kecil', 'pil-aktif' => ! $filter['status']])>Semua</a>
        @foreach (Reservation::LABEL_STATUS as $k => $l)
            <a href="{{ route('admin.reservasi.index', [...request()->except(['page', 'detail']), 'status' => $k]) }}" @class(['pil btn-kecil', 'pil-aktif' => $filter['status'] === $k])>{{ $l }}</a>
        @endforeach
    </nav>

    <div class="kartu mt-4 overflow-x-auto">
        <table class="w-full min-w-[960px] text-sm">
            <thead class="tabel-kepala">
                <tr>
                    @foreach (['No.', 'Pelanggan & hewan', 'Layanan', 'Jadwal', 'DP', 'Status', 'Batas bayar', ''] as $h)<th class="px-4 py-3 text-left">{{ $h }}</th>@endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-garis">
                @forelse ($daftar as $r)
                    @php $url = route('admin.reservasi.index', [...request()->except('detail'), 'detail' => $r->id]); @endphp
                    <tr class="cursor-pointer hover:bg-cream/60 {{ $detail?->id === $r->id ? 'bg-hugo-soft/30' : '' }}" onclick="window.location='{{ $url }}'">
                        <td class="px-4 py-3.5 font-semibold">{{ $r->nomor() }}<span @class(['badge badge-tanpa-titik mt-1 block w-fit', 'bg-hugo-soft text-ink' => $r->isManual(), 'bg-stone-100 text-stone-600' => ! $r->isManual()])>{{ $r->labelSumber() }}</span></td>
                        <td class="px-4 py-3.5">
                            <span class="flex items-center gap-3">
                                <x-avatar-anabul :jenis="$r->jenis_hewan" class="h-8 w-8"/>
                                <span>
                                    <span class="block font-semibold">{{ $r->nama_pemilik }}</span>
                                    <span class="block text-xs text-stone-400">{{ $r->nama_hewan }} · {{ ucfirst($r->jenis_hewan) }} · {{ Format::nomorWaTampil($r->no_hp_pemilik ?? '') }}</span>
                                    @foreach ($r->peringatan() as [$label, $warna])<span @class(['badge badge-tanpa-titik mr-1 mt-1', 'bg-rose-100 text-rose-800' => $warna === 'merah', 'bg-amber-100 text-amber-800' => $warna === 'kuning'])>{{ $label }}</span>@endforeach
                                </span>
                            </span>
                        </td>
                        <td class="px-4 py-3.5">{{ $r->isPetHotel() ? 'Pet Hotel · ' . $r->jumlah_hari . ' hari' : $r->labelPaket() }}</td>
                        <td class="px-4 py-3.5">{{ $r->isPetHotel() ? $r->tanggal->format('j') . '–' . $r->tanggal_checkout->locale('id')->translatedFormat('j M') : $r->tanggal->locale('id')->translatedFormat('j M') . ' · ' . $r->jamTeks() }}</td>
                        <td class="px-4 py-3.5">{{ $r->nominal_dp ? Format::rupiah($r->nominal_dp) : '—' }}</td>
                        <td class="px-4 py-3.5">
                            <x-status :status="$r->status"/>
                            @if ($r->buktiDitolak())
                                <span class="badge badge-tanpa-titik mt-1 block w-fit bg-rose-100 text-rose-800">Upload ulang bukti</span>
                                <span class="mt-0.5 block max-w-[180px] text-xs text-rose-700">Ditolak: {{ $r->alasan_tolak_bukti }}</span>
                            @endif
                            @if ($r->status_refund === 'perlu_refund_manual')<span class="mt-1 block text-xs font-semibold text-rose-700">Perlu Refund Manual</span>@endif
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($r->status === 'menunggu_pembayaran')
                                <b x-data="hitungMundur({{ $r->sisaDetikBayar() }})" x-text="teks + ' tersisa'"></b>
                            @elseif ($r->status === 'dibatalkan' && $r->dibatalkan_oleh === 'sistem')
                                <span class="text-stone-400">Kedaluwarsa</span>
                            @else
                                <span class="text-stone-400">–</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5"><a href="{{ $url }}" class="inline-flex items-center gap-1 text-xs font-semibold">Detail <x-ikon nama="chevron-kanan" class="h-4 w-4"/></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-14 text-center text-stone-500">Tidak ada reservasi yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-stone-500">Menampilkan {{ $daftar->firstItem() ?? 0 }}–{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }}</p>
        <div class="flex gap-2">
            <a href="{{ $daftar->previousPageUrl() ?? '#' }}" @class(['btn-garis', 'pointer-events-none opacity-40' => $daftar->onFirstPage()])>Sebelumnya</a>
            <a href="{{ $daftar->nextPageUrl() ?? '#' }}" @class(['btn-garis', 'pointer-events-none opacity-40' => ! $daftar->hasMorePages()])>Berikutnya</a>
        </div>
    </div>

    {{-- ================= DRAWER DETAIL ================= --}}
    @if ($detail)
        @php $r = $detail; $lap = $r->healthReport; @endphp
        <div class="fixed inset-0 z-50 flex justify-end bg-ink/40" @keydown.escape.window="if (!modal) window.location = @js($tutupDetail)">
            <a href="{{ $tutupDetail }}" class="flex-1" aria-label="Tutup detail"></a>
            <aside class="flex h-full w-full max-w-[540px] flex-col bg-white" role="dialog" aria-modal="true" aria-label="Detail reservasi {{ $r->nomor() }}">
                <div class="flex items-start justify-between gap-3 border-b border-garis px-6 py-5">
                    <div>
                        <h2 class="text-xl font-semibold">Reservasi {{ $r->nomor() }} <span @class(['badge badge-tanpa-titik ml-1', 'bg-hugo-soft text-ink' => $r->isManual(), 'bg-stone-100 text-stone-600' => ! $r->isManual()])>{{ $r->labelSumber() }}</span></h2>
                        <p class="text-xs text-stone-400">Dibuat {{ $r->created_at->locale('id')->translatedFormat('j M · H.i') }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="flex flex-col items-end gap-1"><x-status :status="$r->status"/>@if ($r->buktiDitolak())<span class="badge badge-tanpa-titik bg-rose-100 text-rose-800">Upload ulang bukti</span>@endif</span>
                        <a href="{{ $tutupDetail }}" class="grid h-9 w-9 place-items-center rounded-full border border-garis" aria-label="Tutup"><x-ikon nama="silang" class="h-4 w-4"/></a>
                    </div>
                </div>

                <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5 text-sm">
                    @if ($p = $r->peringatan())
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($p as [$label, $warna])<span @class(['badge', 'bg-rose-100 text-rose-800' => $warna === 'merah', 'bg-amber-100 text-amber-800' => $warna === 'kuning'])>{{ $label }}</span>@endforeach
                        </div>
                    @endif
                    @if ($r->buktiDitolak())
                        <div class="rounded-xl bg-rose-50 px-4 py-3 text-xs text-rose-800">
                            <p><b>Bukti ditolak {{ $r->ditolak_at->locale('id')->translatedFormat('j M, H.i') }}</b> · {{ $r->alasan_tolak_bukti }}. Menunggu pelanggan upload ulang bukti.</p>
                            @if ($r->catatan_tolak_bukti)<p class="mt-1">Catatan: {{ $r->catatan_tolak_bukti }}</p>@endif
                        </div>
                    @endif

                    <section>
                        <p class="label-kecil">Pelanggan</p>
                        <dl class="mt-2 grid grid-cols-[120px_1fr] gap-y-2">
                            <dt class="text-stone-400">Nama</dt><dd class="font-semibold">{{ $r->nama_pemilik }} ({{ $r->namaPendekPemilik() }})</dd>
                            <dt class="text-stone-400">Email</dt><dd class="font-semibold">{{ $r->email_pemilik ?: ($r->user?->email ?? '—') }}</dd>
                            <dt class="text-stone-400">No. HP</dt><dd class="font-semibold"><a href="https://wa.me/{{ Format::nomorWa($r->no_hp_pemilik ?? '') }}" target="_blank" rel="noopener" class="underline">{{ Format::nomorWaTampil($r->no_hp_pemilik ?? '') }}</a></dd>
                        </dl>
                    </section>

                    <section>
                        <p class="label-kecil">Hewan & layanan</p>
                        <dl class="mt-2 grid grid-cols-[120px_1fr] gap-y-2">
                            <dt class="text-stone-400">Hewan</dt><dd class="font-semibold">{{ $r->profilHewan() }}</dd>
                            <dt class="text-stone-400">Paket</dt><dd class="font-semibold">{{ $r->labelLayanan() }}</dd>
                            <dt class="text-stone-400">Jadwal</dt><dd class="font-semibold">{{ $r->jadwalLengkap() }}{{ $r->isPetHotel() ? ' · ' . $r->jumlah_hari . ' hari' : '' }}</dd>
                        </dl>
                    </section>

                    <section>
                        <p class="label-kecil">Skrining & catatan</p>
                        <dl class="mt-2 grid grid-cols-2 gap-x-6 gap-y-2">
                            @foreach (['kondisi_sehat' => 'Kondisi sehat', 'ada_kutu' => 'Kutu / caplak', 'vaksin_valid' => 'Vaksin (≤ 1 tahun)', 'galak_agresif' => 'Galak / agresif'] as $k => $l)
                                <div class="flex justify-between"><dt class="text-stone-400">{{ $l }}</dt><dd class="font-semibold">{{ $r->{$k} ? 'Ya' : 'Tidak' }}</dd></div>
                            @endforeach
                        </dl>
                        <p class="mt-2 text-xs text-stone-500">Catatan pelanggan: {{ $r->catatan_pemilik ?: '—' }}</p>
                    </section>

                    <section>
                        <p class="label-kecil">Pembayaran</p>
                        <dl class="mt-2 grid grid-cols-[120px_1fr] gap-y-2">
                            <dt class="text-stone-400">Estimasi total</dt><dd class="font-semibold">{{ Format::rupiah($r->total_biaya) }}</dd>
                            <dt class="text-stone-400">{{ $r->dibayarSekarangLabel() }}</dt><dd class="font-semibold">{{ $r->nominal_dp ? Format::rupiah($r->nominal_dp) : 'Tanpa DP' }}</dd>
                            <dt class="text-stone-400">Sisa</dt><dd class="font-semibold">{{ Format::rupiah($r->sisa_bayar) }} @if ($r->is_lunas)<span class="badge ml-1 bg-emerald-100 text-emerald-800">Lunas</span>@endif</dd>
                            <dt class="text-stone-400">Metode</dt><dd class="font-semibold">{{ Reservation::LABEL_METODE[$r->metode_bayar] ?? '—' }}{{ in_array($r->metode_bayar, ['transfer_bank', 'qris'], true) ? ' · ' . $rekening : '' }}</dd>
                            @if ($r->status === 'menunggu_pembayaran')
                                <dt class="text-stone-400">Batas bayar</dt><dd class="font-semibold">{{ $r->batas_bayar_at?->format('H.i') }} · <span x-data="hitungMundur({{ $r->sisaDetikBayar() }})" x-text="teks"></span></dd>
                            @endif
                            @if ($r->status_refund !== 'none' && $r->status_refund)
                                <dt class="text-stone-400">Refund</dt><dd class="font-semibold text-rose-700">{{ $r->status_refund === 'perlu_refund_manual' ? 'Perlu Refund Manual' : 'Refund selesai' }}</dd>
                            @endif
                        </dl>
                        @if ($r->bukti_path || $r->nama_pengirim)
                            <div class="mt-3 grid grid-cols-[130px_1fr] gap-4 rounded-2xl border border-garis p-3">
                                @if ($r->buktiUrl())
                                    <a href="{{ $r->buktiUrl() }}" target="_blank" rel="noopener" class="block aspect-[3/4] overflow-hidden rounded-xl bg-hugo-soft/50"><img src="{{ $r->buktiUrl() }}" alt="Bukti bayar" class="h-full w-full object-cover"></a>
                                @else
                                    <div class="grid aspect-[3/4] place-items-center rounded-xl bg-hugo-soft/50 text-xs text-stone-500">[ Tanpa foto ]</div>
                                @endif
                                <dl class="grid grid-cols-[100px_1fr] content-start gap-y-2 text-xs">
                                    <dt class="text-stone-400">Diupload</dt><dd class="font-semibold">{{ ($r->bukti_uploaded_at ?? $r->dp_dibayar_at)?->locale('id')->translatedFormat('j M · H.i') ?? '—' }}</dd>
                                    <dt class="text-stone-400">Nama pengirim</dt><dd class="font-semibold">{{ $r->nama_pengirim ?: '—' }}</dd>
                                    <dt class="text-stone-400">Bank pengirim</dt><dd class="font-semibold">{{ $r->bank_pengirim ?: '—' }}</dd>
                                    <dt class="text-stone-400">Nominal</dt><dd class="font-semibold">{{ Format::rupiah($r->nominal_dp) }}</dd>
                                </dl>
                            </div>
                        @endif
                    </section>

                    <section>
                        <p class="label-kecil">Riwayat status</p>
                        <ol class="mt-2 space-y-2">
                            @foreach ($r->perjalananStatus() as $l)
                                <li class="flex items-center gap-3">
                                    <span @class(['h-3 w-3 shrink-0 rounded-full border-2', 'border-ink bg-ink' => in_array($l['state'], ['done', 'current-done']), 'border-hugo-tua bg-hugo-tua' => $l['state'] === 'current', 'border-rose-700 bg-rose-700' => $l['state'] === 'danger', 'border-ink bg-white' => $l['state'] === 'todo'])></span>
                                    <span @class(['flex-1', 'text-stone-400' => $l['state'] === 'todo', 'text-rose-700' => $l['state'] === 'danger'])>{{ $l['judul'] }}</span>
                                    <span class="text-xs text-stone-400">{{ $l['ket'] ?? '–' }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                </div>

                {{-- Aksi --}}
                <div class="flex flex-wrap gap-2 border-t border-garis px-6 py-4">
                    @switch($r->status)
                        @case('menunggu_verifikasi')
                            <button type="button" @click="modal = 'tolak'" class="btn-garis flex-1 py-3">Tolak</button>
                            <form method="POST" action="{{ route('admin.reservasi.setujui', $r) }}" class="flex-1">@csrf<button class="btn-kuning w-full py-3">Setujui DP</button></form>
                            @break
                        @case('menunggu_pembayaran')
                            <button type="button" @click="modal = 'batal'" class="btn-garis flex-1 py-3">Batalkan</button>
                            <button type="button" @click="modal = 'tandai'" class="btn-kuning flex-1 py-3">Tandai sudah bayar</button>
                            @break
                        @case('disetujui')
                            <button type="button" @click="modal = 'batal'" class="btn-garis py-3">Batalkan</button>
                            @if (! $r->is_lunas && $r->sisa_bayar > 0)
                                <form method="POST" action="{{ route('admin.reservasi.lunas', $r) }}">@csrf<button class="btn-garis py-3">Konfirmasi pelunasan sisa</button></form>
                            @endif
                            <a href="{{ route('admin.rapor.index', ['r' => $r->id]) }}" class="btn-kuning flex-1 py-3">Tandai selesai & isi report</a>
                            @break
                        @case('selesai')
                            @if (! $r->is_lunas && $r->sisa_bayar > 0)
                                <form method="POST" action="{{ route('admin.reservasi.lunas', $r) }}">@csrf<button class="btn-garis py-3">Konfirmasi pelunasan sisa</button></form>
                            @endif
                            @if ($lap?->isSent())
                                <a href="{{ route('admin.rapor.pdf', $r) }}" class="btn-garis flex-1 py-3">Unduh PDF <x-ikon nama="unduh" class="h-4 w-4"/></a>
                                <a href="{{ route('admin.rapor.index', ['r' => $r->id, 'pratinjau' => 1]) }}" class="btn-kuning flex-1 py-3">Lihat Card</a>
                            @else
                                <a href="{{ route('admin.rapor.index', ['r' => $r->id]) }}" class="btn-kuning flex-1 py-3">Isi Health Report</a>
                            @endif
                            @break
                        @case('dibatalkan')
                            @if ($r->status_refund === 'perlu_refund_manual')
                                <form method="POST" action="{{ route('admin.reservasi.refund', $r) }}" class="flex-1">@csrf<button class="btn-kuning w-full py-3">Tandai refund selesai</button></form>
                            @else
                                <p class="text-xs text-stone-500">Reservasi dibatalkan{{ $r->alasan_batal ? ': ' . $r->alasan_batal : '.' }}</p>
                            @endif
                            @break
                    @endswitch
                </div>
            </aside>
        </div>

        {{-- Modal Tolak --}}
        <div x-show="modal === 'tolak'" x-cloak class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
            <form method="POST" action="{{ route('admin.reservasi.tolak', $r) }}" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null"
                  x-data="{ tindakan: 'tolak_bukti', alasan: 'Nominal tidak sesuai DP', catatan: @js('Nominal transfer tidak sesuai DP ' . Format::rupiah($r->nominal_dp) . '. Mohon upload ulang bukti transfer yang sesuai.') }">
                @csrf
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-rose-100 text-rose-700"><x-ikon nama="peringatan"/></span>
                    <div class="flex-1"><h3 class="text-lg font-semibold">Tolak pembayaran {{ $r->nomor() }}?</h3><p class="text-sm text-stone-500">Pilih tindakannya. Pelanggan akan mendapat notifikasi di dashboard dan email.</p></div>
                    <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
                </div>
                <div class="mt-5 space-y-3">
                    @foreach (['tolak_bukti' => ['ulang', 'Tolak bukti, minta upload ulang', 'Status kembali ke Menunggu Pembayaran. Pelanggan mengunggah bukti baru.'], 'batalkan' => ['larang', 'Batalkan reservasi', 'Status jadi Dibatalkan dan slot dibuka lagi untuk pelanggan lain.']] as $v => [$ik, $j, $k])
                        <label :class="tindakan === '{{ $v }}' ? 'border-ink bg-cream-100' : 'border-garis'" class="flex cursor-pointer gap-3 rounded-2xl border p-4">
                            <input type="radio" name="tindakan" value="{{ $v }}" x-model="tindakan" class="mt-1 text-ink focus:ring-ink">
                            <span><span class="flex items-center gap-2 font-semibold"><x-ikon :nama="$ik" class="h-4 w-4"/>{{ $j }}</span><span class="mt-1 block text-xs text-stone-500">{{ $k }}</span></span>
                        </label>
                    @endforeach
                </div>
                <p class="label mt-5">Alasan penolakan <span class="text-rose-600">*</span></p>
                <input type="hidden" name="alasan" :value="alasan">
                <div class="flex flex-wrap gap-2">
                    @foreach (['Nominal tidak sesuai DP', 'Bukti tidak terbaca', 'Rekening tujuan salah'] as $a)
                        <button type="button" @click="alasan = @js($a)" :class="alasan === @js($a) && 'pil-aktif'" class="pil btn-kecil">{{ $a }}</button>
                    @endforeach
                </div>
                <textarea name="catatan" x-model="catatan" required rows="3" class="input mt-3"></textarea>
                <p class="mt-1 text-xs text-stone-400">Wajib diisi. Alasan ini ikut dikirim ke pelanggan.@if ($r->dp_dibayar_at) DP yang sudah diverifikasi akan ditandai Perlu Refund Manual bila dibatalkan.@endif</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                    <button class="btn-kuning">Tolak & kirim</button>
                </div>
            </form>
        </div>

        {{-- Modal Batalkan --}}
        <div x-show="modal === 'batal'" x-cloak class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
            <form method="POST" action="{{ route('admin.reservasi.batalkan', $r) }}" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null" x-data="{ refund: 'kembali' }">
                @csrf
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-rose-100 text-rose-700"><x-ikon nama="larang"/></span>
                    <div class="flex-1"><h3 class="text-lg font-semibold">Batalkan reservasi {{ $r->nomor() }}?</h3><p class="text-sm text-stone-500">{{ $r->isPetHotel() ? 'Kandang' : 'Slot' }} langsung dibuka lagi untuk pelanggan lain.</p></div>
                    <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
                </div>
                @if ($r->dp_dibayar_at && $r->nominal_dp > 0)
                    <p class="label mt-5">DP {{ Format::rupiah($r->nominal_dp) }} sudah diterima</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label :class="refund === 'kembali' ? 'border-ink bg-cream-100' : 'border-garis'" class="cursor-pointer rounded-2xl border p-3 text-sm"><input type="radio" name="refund" value="kembali" x-model="refund" class="mr-2 text-ink">DP dikembalikan<span class="mt-1 block text-xs text-stone-500">Ditandai Perlu Refund Manual</span></label>
                        <label :class="refund === 'hangus' ? 'border-ink bg-cream-100' : 'border-garis'" class="cursor-pointer rounded-2xl border p-3 text-sm"><input type="radio" name="refund" value="hangus" x-model="refund" class="mr-2 text-ink">DP hangus<span class="mt-1 block text-xs text-stone-500">Sesuai ketentuan pembatalan</span></label>
                    </div>
                @else
                    <input type="hidden" name="refund" value="hangus">
                @endif
                <label class="label mt-5" for="catatan-batal">Alasan pembatalan <span class="text-rose-600">*</span></label>
                <textarea id="catatan-batal" name="catatan" required rows="3" class="input" placeholder="Contoh: pelanggan minta batal lewat telepon"></textarea>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="btn-garis">Kembali</button>
                    <button class="btn-merah">Batalkan reservasi</button>
                </div>
            </form>
        </div>

        {{-- Modal Tandai sudah bayar --}}
        <div x-show="modal === 'tandai'" x-cloak class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
            <form method="POST" action="{{ route('admin.reservasi.tandai-bayar', $r) }}" enctype="multipart/form-data" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null" x-data="{ metode: 'tunai' }">
                @csrf
                <div class="flex items-start justify-between gap-3">
                    <div><h3 class="text-lg font-semibold">Tandai DP {{ $r->nomor() }} sudah dibayar</h3><p class="text-sm text-stone-500">{{ Format::rupiah($r->nominal_dp) }} · status langsung Disetujui.</p></div>
                    <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
                </div>
                <div class="mt-5 flex gap-2">
                    <label><input type="radio" name="metode" value="tunai" x-model="metode" class="peer sr-only"><span class="{{ $pilKelas }}">Bayar tunai</span></label>
                    <label><input type="radio" name="metode" value="transfer" x-model="metode" class="peer sr-only"><span class="{{ $pilKelas }}">Sudah transfer</span></label>
                </div>
                <div x-show="metode === 'transfer'" class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div><label class="label">Nama pengirim</label><input name="nama_pengirim" class="input"></div>
                    <div><label class="label">Bank pengirim</label><input name="bank_pengirim" class="input"></div>
                    <div class="sm:col-span-2"><label class="label">Bukti (opsional)</label><input type="file" name="bukti" accept="image/*" class="input"></div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                    <button class="btn-kuning">Simpan & setujui</button>
                </div>
            </form>
        </div>
    @endif

    {{-- ================= MODAL REKAP ================= --}}
    <div x-show="modal === 'rekap'" x-cloak class="fixed inset-0 z-[70] grid place-items-center bg-ink/50 p-4">
        <div x-data="rekap(@js(['url' => ['hitung' => route('admin.rekap.hitung', [], false), 'pdf' => route('admin.rekap.pdf', [], false), 'xlsx' => route('admin.rekap.xlsx', [], false)]]))"
             x-init="$watch('modal', v => v === 'rekap' && hitung())" class="w-full max-w-lg rounded-3xl bg-white p-6" @click.outside="modal = null">
            <div class="flex items-start justify-between gap-3">
                <div><h3 class="text-lg font-semibold">Rekap data reservasi</h3><p class="text-sm text-stone-500">Unduh laporan untuk pembukuan.</p></div>
                <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
            </div>
            <p class="label mt-5">Rentang</p>
            <div class="flex flex-wrap gap-2">
                @foreach (['hari' => 'Hari ini', 'minggu' => 'Minggu ini', 'bulan' => 'Bulan ini'] as $k => $l)
                    <button type="button" @click="atur('{{ $k }}')" :class="rentang === '{{ $k }}' && 'pil-aktif'" class="pil btn-kecil">{{ $l }}</button>
                @endforeach
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div><label class="label">Dari</label><input type="date" x-model="dari" @change="rentang = 'kustom'" class="input"></div>
                <div><label class="label">Sampai</label><input type="date" x-model="sampai" @change="rentang = 'kustom'" class="input"></div>
            </div>
            <p class="label mt-4">Kategori</p>
            <div class="flex gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" x-model="grooming" class="rounded text-ink focus:ring-ink">Grooming</label>
                <label class="flex items-center gap-2"><input type="checkbox" x-model="petHotel" class="rounded text-ink focus:ring-ink">Pet Hotel</label>
            </div>
            <p class="mt-4 rounded-xl bg-cream-100 px-4 py-3 text-sm">
                <span x-show="memuat">Menghitung…</span>
                <span x-show="!memuat && jumlah !== null"><b x-text="jumlah"></b> reservasi akan diekspor.</span>
                <span x-show="!memuat && galat" class="text-rose-700" x-text="galat"></span>
            </p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="unduh('pdf')" :disabled="!valid" class="btn-garis">PDF <x-ikon nama="unduh" class="h-4 w-4"/></button>
                <button type="button" @click="unduh('xlsx')" :disabled="!valid" class="btn-kuning">Excel (.xlsx) <x-ikon nama="xls" class="h-4 w-4"/></button>
            </div>
        </div>
    </div>

    {{-- ================= MODAL TAMBAH RESERVASI MANUAL ================= --}}
    <div x-show="modal === 'manual'" x-cloak x-init="@if ($manualBuka) modal = 'manual' @endif" class="fixed inset-0 z-[70] flex justify-end bg-ink/40">
        <div class="flex-1" @click="modal = null"></div>
        <form method="POST" action="{{ route('admin.reservasi.store') }}" enctype="multipart/form-data" class="flex h-full w-full max-w-[640px] flex-col bg-white"
              x-data="reservasiManual(@js(['paket' => $paket, 'checkout' => $checkout, 'pelanggan' => $pelanggan, 'old' => (object) collect(old())->only(['tipe_pelanggan', 'user_id', 'pet_id', 'sumber', 'nama_pemilik', 'no_hp_pemilik', 'email_pemilik', 'nama_hewan', 'jenis_hewan', 'jenis_kelamin', 'berat_kg', 'ras', 'umur'])->all(), 'url' => ['slot' => route('admin.reservasi.slot', [], false), 'kandang' => route('admin.reservasi.kandang', [], false)]]))"
              x-effect="if (modal === 'manual' && !buka) buka = true">
            @csrf
            <div class="flex items-start justify-between border-b border-garis px-6 py-5">
                <div><h3 class="text-xl font-semibold">Tambah reservasi</h3><p class="text-xs text-stone-500">Untuk pelanggan yang datang langsung atau menelepon</p></div>
                <button type="button" @click="modal = null" aria-label="Tutup"><x-ikon nama="silang"/></button>
            </div>
            <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                @if ($errors->manual->any())
                    <div class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800"><ul class="list-inside list-disc">@foreach ($errors->manual->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                @endif

                <section>
                    <p class="label-kecil">Tipe pelanggan</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <label><input type="radio" name="tipe_pelanggan" value="walkin" x-model="tipe" class="peer sr-only"><span class="{{ $pilKelas }}"><x-ikon nama="toko" class="h-4 w-4"/>Tamu Walk-in (Tanpa Akun)</span></label>
                        <label><input type="radio" name="tipe_pelanggan" value="terdaftar" x-model="tipe" class="peer sr-only"><span class="{{ $pilKelas }}"><x-ikon nama="centang-bulat" class="h-4 w-4"/>Pelanggan Terdaftar</span></label>
                    </div>
                    <p class="mt-2 text-xs text-stone-500" x-show="tipe === 'walkin'">Data diisi manual. Tidak membuat akun baru.</p>
                    <div x-show="tipe === 'terdaftar'" x-cloak class="mt-3">
                        <input type="hidden" name="user_id" :value="tipe === 'terdaftar' ? (userId || '') : ''">
                        <template x-if="pelanggan">
                            <div class="flex items-center gap-3 rounded-2xl border border-ink bg-cream-100 px-4 py-3 text-sm">
                                <span class="flex-1"><b class="block" x-text="pelanggan.nama"></b><span class="text-xs text-stone-500" x-text="pelanggan.hp + ' · ' + pelanggan.pets.length + ' anabul terdaftar'"></span></span>
                                <button type="button" @click="userId = null; petId = null" class="text-xs font-semibold underline">Ganti</button>
                            </div>
                        </template>
                        <div x-show="!pelanggan">
                            <input type="search" x-model="cari" placeholder="Cari nama / no. HP pelanggan" aria-label="Cari pelanggan terdaftar" class="input">
                            <div class="mt-2 max-h-56 divide-y divide-garis overflow-y-auto rounded-2xl border border-garis">
                                <template x-for="u in hasilCari" :key="u.id">
                                    <button type="button" @click="pilihPelanggan(u)" class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-cream-100">
                                        <b x-text="u.nama"></b><span class="text-xs text-stone-500" x-text="u.hp"></span>
                                    </button>
                                </template>
                                <p x-show="!hasilCari.length" class="px-4 py-3 text-sm text-stone-500">Pelanggan tidak ditemukan.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section>
                    <p class="label-kecil">Sumber</p>
                    <div class="mt-2 flex gap-2">
                        <label><input type="radio" name="sumber" value="datang_langsung" x-model="sumber" class="peer sr-only"><span class="{{ $pilKelas }}"><x-ikon nama="toko" class="h-4 w-4"/>Datang Langsung</span></label>
                        <label><input type="radio" name="sumber" value="telepon" x-model="sumber" class="peer sr-only"><span class="{{ $pilKelas }}"><x-ikon nama="telepon" class="h-4 w-4"/>Telepon</span></label>
                    </div>
                </section>

                <section>
                    <p class="label-kecil">Pemilik</p>
                    <div class="mt-2 grid gap-3 sm:grid-cols-3">
                        <div><label class="label">Nama Pemilik</label><input name="nama_pemilik" x-model="nama" required class="input"></div>
                        <div><label class="label">No. HP</label><input name="no_hp_pemilik" x-model="hp" required inputmode="tel" placeholder="08xx-xxxx-xxxx" class="input"></div>
                        <div><label class="label">Email (opsional)</label><input type="email" name="email_pemilik" x-model="email" placeholder="Kirim report" class="input"></div>
                    </div>
                </section>

                <section>
                    <p class="label-kecil">Hewan</p>
                    <div x-show="tipe === 'terdaftar' && pelanggan" x-cloak class="mt-2">
                        <input type="hidden" name="pet_id" :value="tipe === 'terdaftar' ? (petId || '') : ''">
                        <p class="mb-1.5 text-xs text-stone-500">Pilih anabul milik pelanggan, atau isi anabul baru.</p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="p in (pelanggan?.pets || [])" :key="p.id">
                                <button type="button" @click="pilihPet(p)" :class="petId === p.id && 'pil-aktif'" class="pil btn-kecil" x-text="p.nama_hewan + ' · ' + (p.jenis_hewan === 'anjing' ? 'Anjing' : 'Kucing')"></button>
                            </template>
                            <button type="button" @click="pilihPet(null)" :class="!petId && 'pil-aktif'" class="pil btn-kecil">+ Anabul baru</button>
                        </div>
                    </div>
                    <div class="mt-2 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                        <div><label class="label">Nama hewan</label><input name="nama_hewan" x-model="namaHewan" :readonly="!!petId" required class="input read-only:bg-cream-100 read-only:text-stone-500"></div>
                        <div><label class="label">Berat (kg)</label><input name="berat_kg" x-model="berat" :readonly="!!petId" required inputmode="decimal" placeholder="3,8" class="input read-only:bg-cream-100 read-only:text-stone-500"></div>
                        <div class="flex items-end gap-2" :class="petId && 'pointer-events-none opacity-60'">
                            <label><input type="radio" name="jenis_hewan" value="anjing" x-model="jenis" class="peer sr-only"><span class="{{ $pilKelas }}">Anjing</span></label>
                            <label><input type="radio" name="jenis_hewan" value="kucing" x-model="jenis" class="peer sr-only"><span class="{{ $pilKelas }}">Kucing</span></label>
                        </div>
                        <div><label class="label">Ras</label><input name="ras" x-model="ras" :readonly="!!petId" class="input read-only:bg-cream-100 read-only:text-stone-500" placeholder="Domestik"></div>
                        <div><label class="label">Umur</label><input name="umur" x-model="umur" :readonly="!!petId" class="input read-only:bg-cream-100 read-only:text-stone-500" placeholder="2 tahun"></div>
                        <div class="flex items-end gap-2">
                            <label><input type="radio" name="jenis_kelamin" value="jantan" x-model="kelamin" class="peer sr-only"><span class="{{ $pilKelas }}">Jantan</span></label>
                            <label><input type="radio" name="jenis_kelamin" value="betina" x-model="kelamin" class="peer sr-only"><span class="{{ $pilKelas }}">Betina</span></label>
                        </div>
                    </div>
                </section>

                <section>
                    <p class="label-kecil">Skrining awal</p>
                    <p class="mt-1 text-xs text-stone-500">Tanyakan saat telepon. Semua poin wajib dipilih Ya atau Tidak.</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        @foreach (['kondisi_sehat' => 'Kondisi sehat', 'vaksin_valid' => 'Vaksin (≤ 1 tahun)', 'ada_kutu' => 'Kutu / caplak', 'galak_agresif' => 'Galak / agresif'] as $k => $l)
                            <div>
                                <p class="mb-1.5 text-sm font-semibold">{{ $l }}</p>
                                <div class="flex gap-2">
                                    <label><input type="radio" name="{{ $k }}" value="1" x-model="skr.{{ $k }}" class="peer sr-only"><span class="{{ $pilKelas }}">Ya</span></label>
                                    <label><input type="radio" name="{{ $k }}" value="0" x-model="skr.{{ $k }}" class="peer sr-only"><span class="{{ $pilKelas }}">Tidak</span></label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <label class="label mt-4">Catatan pemilik (opsional)</label>
                    <input name="catatan_pemilik" value="{{ old('catatan_pemilik') }}" class="input" placeholder="Takut hair dryer, kulit agak sensitif">
                </section>

                <section>
                    <p class="label-kecil">Layanan & jadwal</p>
                    <div class="mt-2 flex gap-2">
                        <button type="button" @click="layanan = 'grooming'" :class="layanan === 'grooming' && 'pil-aktif'" class="pil">Grooming</button>
                        <button type="button" @click="layanan = 'pet_hotel'" :class="layanan === 'pet_hotel' && 'pil-aktif'" class="pil">Pet Hotel</button>
                    </div>

                    <template x-if="layanan === 'grooming'">
                        <div class="mt-3 space-y-2">
                            <template x-for="p in daftarPaket" :key="p.id">
                                <label :class="Number(paketId) === p.id ? 'border-ink bg-cream-100' : 'border-garis'" class="flex cursor-pointer items-center gap-3 rounded-2xl border p-4">
                                    <input type="radio" name="service_id" :value="p.id" x-model="paketId" class="text-ink focus:ring-ink">
                                    <span><span class="block font-semibold" x-text="p.nama"></span><span class="text-xs text-stone-500" x-text="rupiah(p.harga) + ' · DP ' + rupiah(Math.floor((p.harga * p.dp_persen + 99) / 100))"></span></span>
                                </label>
                            </template>
                            <p x-show="!daftarPaket.length" class="text-sm text-stone-500">Belum ada paket grooming aktif untuk jenis ini.</p>
                            <div class="flex items-center gap-2 pt-2">
                                <input type="date" name="tanggal" x-model="tanggal" @change="muatSlot()" min="{{ today()->toDateString() }}" class="input w-auto rounded-full">
                                <span class="text-xs text-stone-500" x-show="slotMemuat">Memuat…</span>
                            </div>
                            <p x-show="slotGalat" class="text-sm text-rose-700" x-text="slotGalat"></p>
                            <input type="hidden" name="jam" :value="jam">
                            <div class="flex flex-wrap gap-2">
                                <template x-for="s in slot" :key="s.jam">
                                    <button type="button" @click="s.tersedia && (jam = s.jam)" :disabled="!s.tersedia"
                                            :class="jam === s.jam ? 'border-ink bg-ink text-white' : (s.tersedia ? 'border-garis' : 'border-dashed border-garis bg-hugo-soft/30 text-stone-400')"
                                            class="rounded-full border px-4 py-1.5 text-center text-sm">
                                        <b class="block" x-text="s.label"></b><span class="text-[11px]" x-text="s.tutup ? 'Tutup' : (s.lewat ? 'Lewat' : (s.sisa > 0 ? s.sisa + ' sisa' : 'Penuh'))"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="layanan === 'pet_hotel'">
                        <div class="mt-3 space-y-3">
                            <input type="hidden" name="service_id" :value="hotel?.id">
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                <template x-for="t in tarifHotel()" :key="t.u">
                                    <div :class="t.u === ukuranHewan ? 'border-ink bg-cream-100' : 'border-garis opacity-60'" class="rounded-2xl border p-3 text-xs">
                                        <b class="block text-sm" x-text="t.label"></b><span x-text="rupiah(t.harga) + '/hari'"></span>
                                    </div>
                                </template>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div><label class="label">Check-in</label><input type="date" name="tanggal" x-model="checkIn" @change="muatMalam()" min="{{ today()->toDateString() }}" class="input"></div>
                                <div><label class="label">Check-out</label><input type="date" name="tanggal_checkout" x-model="checkOut" @change="muatMalam()" class="input"></div>
                                <div><label class="label">Jam check-out</label>
                                    <select name="jam_checkout" x-model="jamCheckout" class="input">
                                        @foreach (['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'] as $j)<option value="{{ $j }}">{{ str_replace(':', '.', $j) }}</option>@endforeach
                                    </select>
                                </div>
                            </div>
                            <p class="text-xs text-stone-500"><b x-text="jumlahHari"></b> hari · estimasi <b x-text="rupiah(estimasi)"></b>. Check-out lewat 12.00 = +1 hari.</p>
                            <p x-show="malamGalat" class="text-sm text-rose-700" x-text="malamGalat"></p>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="m in malam" :key="m.tanggal">
                                    <span :class="m.sisa > 0 && !m.tutup ? 'bg-cream-100' : 'bg-rose-50 text-rose-700'" class="rounded-lg px-2 py-1 text-[11px]" x-text="info(m.tanggal).tgl + ' ' + info(m.tanggal).bulan + ': ' + (m.tutup ? 'tutup' : m.sisa + ' sisa')"></span>
                                </template>
                            </div>
                        </div>
                    </template>
                </section>

                <section>
                    <p class="label-kecil">Pembayaran DP</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-3">
                        @foreach (['tunai' => ['centang-bulat', 'Bayar tunai', 'Tunai. Langsung Disetujui, slot terkunci.'], 'transfer' => ['centang-bulat', 'Sudah transfer', 'Bukti dikirim via WA. Langsung Disetujui.'], 'belum' => ['jam', 'Belum bayar', 'Menunggu Pembayaran. Tandai lunas dari detail reservasi.']] as $v => [$ik, $j, $k])
                            <label :class="bayar === '{{ $v }}' ? 'border-ink bg-cream-100' : 'border-garis'" class="cursor-pointer rounded-2xl border p-3">
                                <span class="flex items-center gap-2 font-semibold"><input type="radio" name="pembayaran" value="{{ $v }}" x-model="bayar" class="text-ink focus:ring-ink"><x-ikon :nama="$ik" class="h-4 w-4"/>{{ $j }}</span>
                                <span class="mt-1 block text-xs text-stone-500">{{ $k }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="bayar === 'transfer'" class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div><label class="label">Nama pengirim</label><input name="nama_pengirim" class="input"></div>
                        <div><label class="label">Bank pengirim</label><input name="bank_pengirim" class="input"></div>
                        <div><label class="label">Bukti (opsional)</label><input type="file" name="bukti" accept="image/*" class="input py-2 text-xs"></div>
                    </div>
                </section>
            </div>
            <div class="flex items-center gap-3 border-t border-garis px-6 py-4">
                <p class="mr-auto text-xs text-stone-500">Tercatat sesuai sumber (Datang Langsung / Telepon) di laporan.</p>
                <button type="button" @click="modal = null" class="btn-garis">Batal</button>
                <button class="btn-kuning">Simpan reservasi</button>
            </div>
        </form>
    </div>
</div>
@endsection
