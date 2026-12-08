@extends('layouts.admin')

@use('App\Support\ReservasiView')

@section('judul', 'Pelanggan')

@section('content')
    @php
        $kartu = 'rounded-2xl border border-stone-200 bg-white';
        $th = 'px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-500';
        $sub = 'text-[11px] font-bold uppercase tracking-wider text-zinc-400';
    @endphp

    <x-admin.header judul="Pelanggan" deskripsi="Akun pelanggan yang terdaftar, anabul mereka, dan riwayat reservasinya." />

    <dl class="mt-6 grid grid-cols-3 gap-3 lg:gap-4">
        @foreach ([['Total pelanggan', $ringkas['total']], ['Hewan terdaftar', $ringkas['hewan']], ['Pelanggan baru bulan ini', $ringkas['baru']]] as [$label, $angka])
            <div class="{{ $kartu }} p-4 sm:p-5">
                <dt class="text-xs font-semibold text-zinc-500 sm:text-sm">{{ $label }}</dt>
                <dd class="mt-2 font-display text-2xl font-extrabold tabular-nums text-zinc-900 sm:text-3xl">{{ $angka }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        {{-- ===== Tabel pelanggan ===== --}}
        <section class="{{ $kartu }} overflow-hidden" aria-labelledby="h-daftar">
            <form method="GET" action="{{ route('admin.pelanggan.index') }}" class="flex gap-2 border-b border-stone-200 p-4">
                <h2 id="h-daftar" class="sr-only">Daftar pelanggan</h2>
                <label for="cari" class="sr-only">Cari pelanggan</label>
                <input id="cari" type="search" name="q" value="{{ $q }}" placeholder="Cari nama, email, atau no. HP"
                       class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm placeholder:text-zinc-400 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10">
                <x-ui.tombol varian="gelap" kecil>Cari</x-ui.tombol>
            </form>

            @if ($pelanggan->isEmpty())
                <p class="px-6 py-12 text-center text-sm text-zinc-500">{{ $q !== '' ? 'Tidak ada pelanggan yang cocok.' : 'Belum ada pelanggan terdaftar.' }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50">
                            <tr>
                                <th scope="col" class="{{ $th }}">Pelanggan &amp; email</th>
                                <th scope="col" class="{{ $th }} text-center">Hewan</th>
                                <th scope="col" class="{{ $th }} text-center">Reservasi</th>
                                <th scope="col" class="{{ $th }}">Kunjungan terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($pelanggan as $u)
                                @php $aktif = $dipilih && $dipilih->id === $u->id; @endphp
                                <tr @class(['cursor-pointer', 'bg-amber-50' => $aktif, 'hover:bg-stone-50' => ! $aktif])>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('admin.pelanggan.index', array_filter(['q' => $q, 'u' => $u->id, 'page' => request('page')])) }}" class="flex items-center gap-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-zinc-900 text-sm font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                            <span class="min-w-0">
                                                <span class="block truncate font-semibold text-zinc-900">{{ $u->name }}</span>
                                                <span class="block truncate text-xs text-zinc-500">{{ $u->email }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-center font-semibold tabular-nums">{{ $u->pets_count }}</td>
                                    <td class="px-4 py-3 text-center font-semibold tabular-nums">{{ $u->reservations_count }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-zinc-600">{{ $u->kunjungan_terakhir ? \Carbon\Carbon::parse($u->kunjungan_terakhir)->locale('id')->translatedFormat('j M Y') : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-stone-200 px-4 py-3">{{ $pelanggan->links() }}</div>
            @endif
        </section>

        {{-- ===== Panel detail ===== --}}
        <aside class="{{ $kartu }} self-start" aria-labelledby="h-detail">
            @if (! $dipilih)
                <p class="px-6 py-12 text-center text-sm text-zinc-500">Pilih pelanggan untuk melihat detail.</p>
            @else
                <div class="flex items-center gap-3 border-b border-stone-200 p-5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-zinc-900 text-lg font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($dipilih->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <h2 id="h-detail" class="truncate text-lg font-bold text-zinc-900">{{ $dipilih->name }}</h2>
                        <p class="text-xs text-zinc-500">Pelanggan sejak {{ $dipilih->created_at?->locale('id')->translatedFormat('j F Y') }}</p>
                    </div>
                </div>

                <dl class="space-y-3 border-b border-stone-200 p-5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Email</dt><dd class="truncate font-semibold">{{ $dipilih->email }}</dd></div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-zinc-500">No. HP</dt>
                        <dd class="font-semibold">
                            @if ($dipilih->no_wa)
                                <a href="https://wa.me/{{ $dipilih->no_wa }}" target="_blank" rel="noopener" class="text-emerald-700 hover:underline">+{{ $dipilih->no_wa }}</a>
                            @else - @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Tanggal bergabung</dt><dd class="font-semibold">{{ $dipilih->created_at?->locale('id')->translatedFormat('j M Y') ?? '-' }}</dd></div>
                </dl>

                <div class="border-b border-stone-200 p-5">
                    <p class="{{ $sub }}">Hewan ({{ $dipilih->pets->count() }})</p>
                    @forelse ($dipilih->pets as $p)
                        @php $raporTerakhir = $dipilih->reservations->first(fn ($x) => $x->pet_id === $p->id && $x->treatmentRecord); @endphp
                        <div class="mt-2 flex items-center gap-3 rounded-xl bg-cream px-3 py-2.5">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-zinc-900">{{ $p->nama_hewan }}</p>
                                <p class="truncate text-xs text-zinc-500">{{ $p->jenis_label }}{{ $p->ras ? ' · ' . $p->ras : '' }} · {{ $p->berat_label ?? 'berat -' }}{{ $p->ukuran_label ? ' · ' . \Illuminate\Support\Str::before($p->ukuran_label, ' (') : '' }}</p>
                            </div>
                            @if ($raporTerakhir)
                                <x-ui.tombol kecil varian="garis" :href="route('admin.rapor.index', ['r' => $raporTerakhir->id])">Rapor</x-ui.tombol>
                            @else
                                <span class="text-xs text-zinc-400">Belum ada rapor</span>
                            @endif
                        </div>
                    @empty
                        <p class="mt-2 text-sm text-zinc-500">Belum ada profil anabul.</p>
                    @endforelse
                </div>

                <div class="p-5">
                    <p class="{{ $sub }}">Reservasi terakhir</p>
                    @forelse ($dipilih->reservations->take(5) as $res)
                        <a href="{{ route('admin.reservasi.index', ['detail' => $res->id]) }}" class="mt-2 flex items-start justify-between gap-3 rounded-xl px-2 py-2 hover:bg-stone-50">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-zinc-900">{{ $res->nama_hewan }} · {{ $res->service->nama_paket }}</span>
                                <span class="block text-xs text-zinc-500">{{ ReservasiView::jadwal($res, true) }}</span>
                            </span>
                            <x-admin.status-badge :r="$res" class="shrink-0" />
                        </a>
                    @empty
                        <p class="mt-2 text-sm text-zinc-500">Belum pernah reservasi.</p>
                    @endforelse
                </div>
            @endif
        </aside>
    </div>
@endsection
