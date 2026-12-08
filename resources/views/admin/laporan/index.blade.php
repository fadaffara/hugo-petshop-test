@extends('layouts.admin')

@use('App\Support\Format')
@use('App\Support\ReservasiView')

@section('judul', 'Laporan rekapitulasi')

@section('content')
    @php
        $t = $ringkasan['total'];
        $chip = 'rounded-full border border-stone-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2';
        $input = 'mt-1.5 block w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
        $preset = fn (array $rentang) => route('admin.laporan.index', array_filter(['dari_tanggal' => $rentang[0], 'sampai_tanggal' => $rentang[1], 'kategori' => $f['kategori']]));
        $namaKategori = ['grooming' => 'Grooming', 'penitipan' => 'Pet Hotel'];
        $statusLabel = ['confirmed' => 'Terkonfirmasi', 'in_progress' => 'Sedang dirawat', 'completed' => 'Selesai'];
    @endphp

    <x-admin.header judul="Laporan rekapitulasi" deskripsi="Rekap transaksi dan layanan per periode, berdasarkan tanggal jadwal layanan.">
        <x-slot:aksi>
            <x-admin.tombol varian="primer" :href="route('admin.laporan.pdf', $f)" target="_blank" rel="noopener">Cetak PDF Laporan Rekapitulasi</x-admin.tombol>
        </x-slot:aksi>
    </x-admin.header>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="mt-6 rounded-2xl border border-stone-200 bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <div>
                <label for="dari_tanggal" class="text-xs font-semibold text-zinc-500">Dari tanggal</label>
                <input id="dari_tanggal" type="date" name="dari_tanggal" value="{{ $f['dari_tanggal'] }}" class="{{ $input }}">
            </div>
            <div>
                <label for="sampai_tanggal" class="text-xs font-semibold text-zinc-500">Sampai tanggal</label>
                <input id="sampai_tanggal" type="date" name="sampai_tanggal" value="{{ $f['sampai_tanggal'] }}" class="{{ $input }}">
            </div>
            <div>
                <label for="kategori" class="text-xs font-semibold text-zinc-500">Kategori layanan</label>
                <select id="kategori" name="kategori" class="{{ $input }}">
                    <option value="" @selected(! $f['kategori'])>Semua</option>
                    <option value="grooming" @selected($f['kategori'] === 'grooming')>Grooming</option>
                    <option value="penitipan" @selected($f['kategori'] === 'penitipan')>Penitipan (Pet Hotel)</option>
                </select>
            </div>
            <div class="flex items-end">
                <x-admin.tombol varian="lagoon" class="w-full">Terapkan</x-admin.tombol>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-zinc-500">Cepat:</span>
            <a href="{{ $preset($bulanIni) }}" class="{{ $chip }}">Bulan ini</a>
            <a href="{{ $preset($bulanLalu) }}" class="{{ $chip }}">Bulan lalu</a>
            <a href="{{ $preset($tigaPuluhHari) }}" class="{{ $chip }}">30 hari terakhir</a>
        </div>
    </form>

    <p class="mt-5 text-sm text-zinc-500">
        Periode <span class="font-semibold text-zinc-900">{{ Format::tanggal($f['dari_tanggal']) }}</span> sampai
        <span class="font-semibold text-zinc-900">{{ Format::tanggal($f['sampai_tanggal']) }}</span>,
        <span class="font-semibold text-zinc-900">{{ $namaKategori[$f['kategori']] ?? 'semua layanan' }}</span>.
    </p>

    {{-- Kartu ringkasan --}}
    <div class="mt-4 grid gap-4 md:grid-cols-3">
        <section class="rounded-2xl border border-stone-200 bg-white p-5" aria-labelledby="k-selesai">
            <h2 id="k-selesai" class="text-sm font-semibold text-zinc-500">Total reservasi selesai</h2>
            <p class="mt-2 font-display text-4xl font-extrabold text-zinc-900">{{ number_format($t['selesai'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-zinc-500">dari {{ number_format($t['jumlah'], 0, ',', '.') }} transaksi dengan DP terkonfirmasi</p>
        </section>

        <section class="rounded-2xl bg-zinc-900 p-5 text-white" aria-labelledby="k-lunas">
            <h2 id="k-lunas" class="text-sm font-semibold text-white/80">Total pendapatan lunas</h2>
            <p class="mt-2 font-display text-4xl font-extrabold">{{ Format::rupiah($t['pendapatan']) }}</p>
            <p class="mt-1 text-xs text-white/80">Total biaya reservasi yang sudah ditandai lunas</p>
        </section>

        <section class="rounded-2xl bg-amber-50 p-5" aria-labelledby="k-dp">
            <h2 id="k-dp" class="text-sm font-semibold text-zinc-700">Total DP masuk yang belum lunas</h2>
            <p class="mt-2 font-display text-4xl font-extrabold text-zinc-900">{{ Format::rupiah($t['dp_belum']) }}</p>
            <p class="mt-1 text-xs text-zinc-700">Sisa tagihan yang belum diterima: {{ Format::rupiah($t['sisa_belum']) }}</p>
        </section>
    </div>

    @if ($t['jumlah'] === 0)
        <div class="mt-6 rounded-2xl border border-dashed border-stone-200 bg-white p-10 text-center">
            <p class="text-base font-bold text-zinc-900">Belum ada transaksi pada periode ini</p>
            <p class="mt-1 text-sm text-zinc-500">Transaksi dihitung sejak DP dikonfirmasi. Coba ubah rentang tanggal atau kategori.</p>
        </div>
    @else
        {{-- Ringkasan per kategori --}}
        <div class="mt-6 overflow-x-auto rounded-2xl border border-stone-200 bg-white">
            <table class="min-w-full text-sm">
                <caption class="sr-only">Ringkasan per kategori layanan</caption>
                <thead class="bg-stone-50/70 text-left text-xs font-semibold text-zinc-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right">Transaksi</th>
                        <th scope="col" class="px-4 py-3 text-right">Selesai</th>
                        <th scope="col" class="px-4 py-3 text-right">Pendapatan lunas</th>
                        <th scope="col" class="px-4 py-3 text-right">DP belum lunas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach (['grooming' => 'Grooming', 'penitipan' => 'Pet Hotel'] as $kunci => $nama)
                        @php $k = $ringkasan['per_kategori'][$kunci]; @endphp
                        <tr>
                            <th scope="row" class="px-4 py-3 text-left font-semibold">{{ $nama }}</th>
                            <td class="px-4 py-3 text-right">{{ $k['jumlah'] }}</td>
                            <td class="px-4 py-3 text-right">{{ $k['selesai'] }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ Format::rupiah($k['pendapatan']) }}</td>
                            <td class="px-4 py-3 text-right">{{ Format::rupiah($k['dp_belum']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Rincian transaksi --}}
        <h2 class="mt-8 font-display text-xl font-bold text-zinc-900">Rincian transaksi</h2>
        <div class="mt-3 overflow-x-auto rounded-2xl border border-stone-200 bg-white">
            <table class="min-w-full text-sm">
                <caption class="sr-only">Rincian transaksi per periode</caption>
                <thead class="bg-stone-50/70 text-left text-xs font-semibold text-zinc-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Jadwal</th>
                        <th scope="col" class="px-4 py-3">Booking</th>
                        <th scope="col" class="px-4 py-3">Pelanggan</th>
                        <th scope="col" class="px-4 py-3">Layanan</th>
                        <th scope="col" class="px-4 py-3 text-right">Total</th>
                        <th scope="col" class="px-4 py-3 text-right">DP</th>
                        <th scope="col" class="px-4 py-3 text-right">Sisa</th>
                        <th scope="col" class="px-4 py-3">Pembayaran</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($baris as $r)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-4 py-3">{{ ReservasiView::jadwal($r, true) }}</td>
                            <td class="px-4 py-3"><a href="{{ route('admin.reservasi.show', $r) }}" class="font-display font-bold text-zinc-900 hover:underline">{{ $r->kode_booking }}</a></td>
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $r->nama_pemilik }}</p>
                                <p class="text-xs text-zinc-500">{{ $r->nama_hewan }} ({{ $r->jenis_hewan }})</p>
                            </td>
                            <td class="px-4 py-3">
                                <p>{{ $r->service->nama_paket }}</p>
                                <p class="text-xs text-zinc-500">{{ $r->service->isGrooming() ? 'Grooming' : 'Pet Hotel' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">{{ Format::rupiah($r->total_biaya) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">{{ Format::rupiah($r->nominal_dp) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">{{ Format::rupiah($r->sisa_tagihan) }}</td>
                            <td class="px-4 py-3"><x-admin.lunas-badge :lunas="$r->is_paid" /></td>
                            <td class="px-4 py-3"><x-admin.status-badge :status="$r->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-stone-200 bg-stone-50/50 font-semibold">
                    <tr>
                        <th scope="row" colspan="4" class="px-4 py-3 text-left">Total periode (semua halaman)</th>
                        <td class="whitespace-nowrap px-4 py-3 text-right">{{ Format::rupiah($t['total_biaya']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">{{ Format::rupiah($t['dp_total']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">{{ Format::rupiah($t['sisa_total']) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-6">{{ $baris->links() }}</div>
    @endif

    <details class="mt-8 rounded-2xl border border-stone-200 bg-white p-5 text-sm">
        <summary class="cursor-pointer font-semibold text-zinc-900">Cara angka dihitung</summary>
        <ul class="mt-3 list-disc space-y-1.5 pl-5 text-zinc-600">
            <li>Periode memakai tanggal jadwal layanan (tanggal grooming, atau tanggal check-in untuk Pet Hotel).</li>
            <li>Yang dihitung hanya reservasi dengan DP terkonfirmasi: Terkonfirmasi, Sedang dirawat, dan Selesai. Pending DP dan Dibatalkan tidak dihitung.</li>
            <li>Total reservasi selesai: jumlah reservasi berstatus Selesai.</li>
            <li>Total pendapatan lunas: jumlah total biaya reservasi yang ditandai lunas.</li>
            <li>Total DP masuk yang belum lunas: jumlah DP reservasi yang belum ditandai lunas.</li>
        </ul>
    </details>
@endsection
