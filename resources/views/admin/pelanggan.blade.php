@extends('layouts.panel')
@use('App\Support\Format')
@section('judul', 'Pelanggan')

@section('konten')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Pelanggan</h1>
            <p class="mt-1 text-sm text-stone-500">Akun pelanggan dan anabul yang terdaftar.</p>
        </div>
        <form method="GET" class="relative">
            <x-ikon nama="cari" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400"/>
            <input name="q" value="{{ $cari }}" placeholder="Cari nama / email / no. HP" class="input w-64 rounded-full py-2.5 pl-10">
        </form>
    </div>

    <div class="mt-6 grid grid-cols-3 gap-4">
        @foreach ([['pelanggan', 'Total pelanggan'], ['hewan', 'Anabul terdaftar'], ['baru', 'Pelanggan baru bulan ini']] as [$k, $l])
            <div class="kartu p-5"><p class="text-2xl font-semibold">{{ $stat[$k] }}</p><p class="mt-1 text-xs text-stone-500">{{ $l }}</p></div>
        @endforeach
    </div>

    <div class="mt-5 grid items-start gap-5 {{ $pilih ? 'lg:grid-cols-[1fr_380px]' : '' }}">
        <div class="kartu overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="tabel-kepala"><tr>@foreach (['Pelanggan', 'No. HP', 'Anabul', 'Reservasi', 'Terakhir', ''] as $h)<th class="px-4 py-3 text-left">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($daftar as $u)
                        <tr @class(['hover:bg-cream/60', 'bg-hugo-soft/30' => $pilih?->id === $u->id])>
                            <td class="px-4 py-3"><span class="block font-semibold">{{ $u->name }}</span><span class="text-xs text-stone-400">{{ $u->email }}</span></td>
                            <td class="px-4 py-3">@if ($u->no_wa)<a href="https://wa.me/{{ $u->no_wa }}" target="_blank" rel="noopener" class="underline">{{ Format::nomorWaTampil($u->no_wa) }}</a>@else — @endif</td>
                            <td class="px-4 py-3">{{ $u->pets_count }}</td>
                            <td class="px-4 py-3">{{ $u->reservations_count }}</td>
                            <td class="px-4 py-3 text-stone-500">{{ $u->reservations_max_created_at ? \Carbon\Carbon::parse($u->reservations_max_created_at)->locale('id')->translatedFormat('j M Y') : '—' }}</td>
                            <td class="px-4 py-3"><a href="{{ route('admin.pelanggan.index', array_filter(['q' => $cari, 'u' => $u->id, 'page' => request('page')])) }}" class="inline-flex items-center gap-1 text-xs font-semibold">Detail <x-ikon nama="chevron-kanan" class="h-4 w-4"/></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-14 text-center text-stone-500">Belum ada pelanggan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($daftar->hasPages())
                <div class="flex items-center justify-between border-t border-garis px-4 py-3">
                    <p class="text-xs text-stone-500">Menampilkan {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }}</p>
                    <div class="flex gap-2">
                        <a href="{{ $daftar->previousPageUrl() ?? '#' }}" @class(['btn-garis btn-kecil', 'pointer-events-none opacity-40' => $daftar->onFirstPage()])>Sebelumnya</a>
                        <a href="{{ $daftar->nextPageUrl() ?? '#' }}" @class(['btn-garis btn-kecil', 'pointer-events-none opacity-40' => ! $daftar->hasMorePages()])>Berikutnya</a>
                    </div>
                </div>
            @endif
        </div>

        @if ($pilih)
            <aside class="kartu p-5">
                <div class="flex items-start justify-between gap-2">
                    <div><h2 class="text-lg font-semibold">{{ $pilih->name }}</h2><p class="text-xs text-stone-400">{{ $pilih->email }} · terdaftar {{ $pilih->created_at->locale('id')->translatedFormat('j M Y') }}</p></div>
                    <a href="{{ route('admin.pelanggan.index', array_filter(['q' => $cari])) }}" aria-label="Tutup"><x-ikon nama="silang"/></a>
                </div>
                @if ($pilih->no_wa)<a href="https://wa.me/{{ $pilih->no_wa }}" target="_blank" rel="noopener" class="btn-hitam mt-4 w-full">Chat WhatsApp <x-ikon nama="whatsapp" class="h-4 w-4"/></a>@endif
                <p class="label-kecil mt-5">Anabul</p>
                <ul class="mt-2 space-y-2">
                    @forelse ($pilih->pets as $p)
                        <li class="flex items-center gap-3 rounded-xl bg-cream-100 p-3">
                            <x-avatar-anabul :jenis="$p->jenis_hewan" :foto="$p->fotoUrl()" class="h-9 w-9 bg-white"/>
                            <span class="flex-1"><span class="block text-sm font-semibold">{{ $p->nama_hewan }}</span><span class="text-xs text-stone-500">{{ $p->labelJenis() }} · {{ $p->beratTeks() }} · {{ $p->labelVaksin() }}</span></span>
                            <span class="text-xs text-stone-400">{{ $p->report_count }} report</span>
                        </li>
                    @empty
                        <li class="text-sm text-stone-500">Belum ada anabul.</li>
                    @endforelse
                </ul>
                <p class="label-kecil mt-5">Reservasi terbaru</p>
                <ul class="mt-2 divide-y divide-garis">
                    @forelse ($reservasiPilih as $r)
                        <li><a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="flex items-center justify-between gap-2 py-2.5 text-sm hover:underline"><span>{{ $r->nomor() }} · {{ $r->nama_hewan }} · {{ $r->isPetHotel() ? 'Pet Hotel' : 'Grooming' }}</span><x-status :status="$r->status"/></a></li>
                    @empty
                        <li class="py-2 text-sm text-stone-500">Belum ada reservasi.</li>
                    @endforelse
                </ul>
            </aside>
        @endif
    </div>
@endsection
