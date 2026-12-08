@extends('layouts.admin')

@use('App\Support\Format')
@use('App\Support\ReservasiView')

@section('judul', 'Reservasi')

@section('content')
    @php
        // URL halaman ini dengan filter yang sedang aktif, diganti sebagian
        $url = fn (array $ganti = []) => route('admin.reservasi.index', array_filter(array_merge($filter, ['detail' => null, 'page' => null], $ganti), fn ($v) => $v !== null && $v !== ''));
        $pill = 'inline-flex items-center gap-2 whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900';
        $th = 'px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-500';
    @endphp

    <x-admin.header judul="Reservasi" deskripsi="Periksa bukti DP QRIS, setujui, jadwal ulang, mulai layanan, atau batalkan reservasi pelanggan." />

    {{-- ===== Pencarian + tanggal ===== --}}
    <form method="GET" action="{{ route('admin.reservasi.index') }}" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
        @if ($filter['status'])<input type="hidden" name="status" value="{{ $filter['status'] }}">@endif
        <div class="flex-1">
            <label for="cari" class="sr-only">Cari nama atau no. reservasi</label>
            <div class="relative">
                <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/></svg>
                <input id="cari" type="search" name="q" value="{{ $filter['q'] }}" placeholder="Cari nama / no. reservasi"
                       class="block w-full rounded-xl border border-stone-300 bg-white py-2.5 pl-10 pr-3.5 text-sm placeholder:text-zinc-400 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10">
            </div>
        </div>
        <div>
            <label for="tgl" class="sr-only">Tanggal jadwal</label>
            <input id="tgl" type="date" name="tanggal" value="{{ $filter['tanggal'] }}"
                   class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 sm:w-44">
        </div>
        <div class="flex gap-2">
            <x-ui.tombol varian="gelap">Terapkan</x-ui.tombol>
            @if ($filter['q'] || $filter['tanggal'])
                <x-ui.tombol varian="garis" :href="route('admin.reservasi.index', array_filter(['status' => $filter['status']]))">Reset</x-ui.tombol>
            @endif
        </div>
    </form>

    {{-- ===== Tab status ===== --}}
    <nav class="-mx-4 mt-5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Filter status">
        <ul class="flex gap-2">
            <li>
                <a href="{{ $url(['status' => null]) }}" @if (! $filter['status']) aria-current="page" @endif
                   class="{{ $pill }} {{ ! $filter['status'] ? 'bg-zinc-900 text-white' : 'border border-stone-300 bg-white text-zinc-700 hover:bg-stone-50' }}">
                    Semua <span class="rounded-full px-1.5 text-xs {{ ! $filter['status'] ? 'bg-white/20' : 'bg-stone-100' }}">{{ $totalSemua }}</span>
                </a>
            </li>
            @foreach ($tab as $kode => $nama)
                @php $aktif = $filter['status'] === $kode; @endphp
                <li>
                    <a href="{{ $url(['status' => $kode]) }}" @if ($aktif) aria-current="page" @endif
                       class="{{ $pill }} {{ $aktif ? 'bg-zinc-900 text-white' : 'border border-stone-300 bg-white text-zinc-700 hover:bg-stone-50' }}">
                        {{ $nama }}
                        <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $aktif, 'bg-amber-500 text-zinc-900' => ! $aktif && $kode === 'menunggu_verifikasi' && $hitung[$kode] > 0, 'bg-stone-100' => ! $aktif && ! ($kode === 'menunggu_verifikasi' && $hitung[$kode] > 0)])>{{ $hitung[$kode] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- ===== Tabel ===== --}}
    <div class="mt-4 overflow-hidden rounded-2xl border border-stone-200 bg-white">
        @if ($reservasi->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="font-semibold text-zinc-900">Tidak ada reservasi</p>
                <p class="mt-1 text-sm text-zinc-500">Ubah filter, atau tunggu reservasi baru dari pelanggan.</p>
            </div>
        @else
            {{-- Desktop --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50">
                        <tr>
                            <th scope="col" class="{{ $th }}">No.</th>
                            <th scope="col" class="{{ $th }}">Pelanggan &amp; hewan</th>
                            <th scope="col" class="{{ $th }}">Layanan</th>
                            <th scope="col" class="{{ $th }}">Jadwal</th>
                            <th scope="col" class="{{ $th }}">DP</th>
                            <th scope="col" class="{{ $th }}">Status</th>
                            <th scope="col" class="{{ $th }}">Batas bayar</th>
                            <th scope="col" class="{{ $th }}"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($reservasi as $r)
                            <tr @class(['hover:bg-stone-50', 'bg-amber-50/60' => $detail && $detail->id === $r->id])>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-zinc-700">{{ $r->kode_booking }}</td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-zinc-900">{{ $r->nama_pemilik }}</p>
                                    <p class="text-xs text-zinc-500">{{ $r->nama_hewan }} · {{ $r->profil_hewan }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-zinc-900">{{ $r->service->nama_paket }}</p>
                                    <p class="text-xs text-zinc-500">{{ $r->service->isGrooming() ? 'Grooming' : 'Pet Hotel' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-zinc-700">{{ ReservasiView::jadwal($r, true) }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <p class="font-semibold text-zinc-900">{{ Format::rupiah($r->nominal_dp) }}</p>
                                    @if ($r->status === 'pending_dp')
                                        <p class="text-xs {{ $r->sudahUnggahBukti() ? 'font-semibold text-sky-700' : 'text-zinc-400' }}">{{ $r->sudahUnggahBukti() ? 'Bukti QRIS masuk' : 'Belum ada bukti' }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5"><x-admin.status-badge :r="$r" /></td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                    @if ($r->statusAdmin() === 'menunggu_pembayaran' && $r->dp_expires_at)
                                        @php $menit = (int) ceil($r->sisaDetikDp() / 60); @endphp
                                        <span class="font-semibold {{ $menit > 10 ? 'text-zinc-700' : 'text-rose-700' }}">{{ $r->dp_expires_at->format('H.i') }}</span>
                                        <span class="block text-zinc-500">{{ $menit > 0 ? 'sisa ' . $menit . ' menit' : 'lewat batas' }}</span>
                                    @else
                                        <span class="text-zinc-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('admin.reservasi.index', array_merge(request()->query(), ['detail' => $r->id])) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-zinc-800 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900">
                                        Detail
                                        <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Ponsel/tablet --}}
            <ul class="divide-y divide-stone-100 lg:hidden">
                @foreach ($reservasi as $r)
                    <li>
                        <a href="{{ route('admin.reservasi.index', array_merge(request()->query(), ['detail' => $r->id])) }}" class="flex items-start gap-3 px-4 py-4 hover:bg-stone-50">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-zinc-500">{{ $r->kode_booking }}</span>
                                    <x-admin.status-badge :r="$r" />
                                </div>
                                <p class="mt-1 font-semibold text-zinc-900">{{ $r->nama_pemilik }} <span class="font-normal text-zinc-500">· {{ $r->nama_hewan }}</span></p>
                                <p class="text-sm text-zinc-600">{{ $r->service->nama_paket }} · {{ ReservasiView::jadwal($r, true) }}</p>
                                <p class="mt-1 text-xs text-zinc-500">DP {{ Format::rupiah($r->nominal_dp) }}@if ($r->statusAdmin() === 'menunggu_pembayaran' && $r->dp_expires_at) · batas {{ $r->dp_expires_at->format('H.i') }}@endif</p>
                            </div>
                            <svg viewBox="0 0 24 24" class="mt-1 h-5 w-5 shrink-0 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="mt-5">{{ $reservasi->links() }}</div>
@endsection

@push('modals')
    @if ($detail)
        @include('admin.reservasi._panel', ['r' => $detail])
    @endif
    @include('admin.reservasi._modal-reschedule')
@endpush
