@extends('layouts.dashboard')

@use('App\Support\Format')
@use('App\Support\ReservasiView')
@use('App\Support\ReportCard')

@section('judul', 'Riwayat Perawatan')

@section('content')
    @php
        $sekunder = 'inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-5 py-2 text-sm font-semibold text-zinc-800 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2';
        $primer = 'inline-flex items-center justify-center rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-semibold text-zinc-900 hover:bg-amber-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2';
        $judulBagian = 'text-xs font-bold uppercase tracking-wide text-zinc-500';
    @endphp

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Riwayat perawatan</h1>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-zinc-500">Semua reservasi Anda. Untuk layanan yang sudah selesai, lihat hasil pemeriksaan dan unduh Healthy Report Card.</p>
        </div>

        @if ($namaHewan->count() > 0)
            <form method="GET" action="{{ route('dashboard.riwayat.index') }}" x-data class="flex items-end gap-2">
                <div>
                    <label for="filter-hewan" class="block text-xs font-bold text-zinc-500">Filter anabul</label>
                    <select id="filter-hewan" name="hewan" @change="$el.form.submit()"
                            class="mt-1 block w-full min-w-[11rem] rounded-xl border border-stone-200 bg-white py-2.5 pl-3 pr-9 text-sm font-semibold text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/30">
                        <option value="">Semua anabul</option>
                        @foreach ($namaHewan as $nama)
                            <option value="{{ $nama }}" @selected($hewan === $nama)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <noscript><button type="submit" class="{{ $sekunder }}">Terapkan</button></noscript>
            </form>
        @endif
    </div>

    @if ($riwayat->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-stone-200 bg-white p-10 text-center">
            <p class="font-display text-lg font-bold text-zinc-900">
                {{ $hewan ? "Belum ada riwayat untuk {$hewan}" : 'Belum ada riwayat perawatan' }}
            </p>
            <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-zinc-500">Reservasi yang Anda buat akan tercatat di sini, lengkap dengan hasil perawatannya setelah selesai.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                @if ($hewan)
                    <a href="{{ route('dashboard.riwayat.index') }}" class="{{ $sekunder }}">Lihat semua anabul</a>
                @endif
                <a href="{{ route('dashboard.reservasi.create') }}" class="{{ $primer }}">Buat reservasi</a>
            </div>
        </div>
    @else
        <ul class="mt-6 space-y-4">
            @foreach ($riwayat as $r)
                @php
                    $selesai = $r->status === \App\Models\Reservation::STATUS_COMPLETED;
                    $t = $r->treatmentRecord;
                    $adaHasil = $selesai && $t;
                    $pdfSiap = $selesai && ReportCard::siap($r);
                    $foto = $adaHasil ? $t->foto_after_url : null;
                @endphp
                <li class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display text-lg font-extrabold text-zinc-900">{{ $r->nama_hewan }}</h2>
                                <x-dash.status :r="$r" />
                            </div>
                            <p class="mt-0.5 text-sm text-zinc-500">
                                {{ $r->service->nama_paket }} ({{ $r->service->isGrooming() ? 'Grooming' : 'Pet Hotel' }}) &middot; {{ $r->kode_booking }}
                            </p>
                            <p class="mt-1 text-sm font-semibold">{{ ReservasiView::jadwal($r) }}</p>
                        </div>
                        <div class="sm:text-right">
                            <p class="text-xs text-zinc-500">Total biaya</p>
                            <p class="font-display text-lg font-extrabold text-zinc-900">{{ Format::rupiah($r->total_biaya) }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @if ($pdfSiap)
                            <a href="{{ route('dashboard.riwayat.pdf', ['reservation' => $r, 'unduh' => 1]) }}" class="{{ $primer }}">Unduh PDF Healthy Report Card</a>
                        @endif
                        @unless ($selesai || $r->status === \App\Models\Reservation::STATUS_CANCELLED)
                            <a href="{{ route('dashboard.reservasi.show', $r) }}" class="{{ $sekunder }}">
                                {{ $r->tahapPelanggan() === 'menunggu_dp' ? 'Bayar DP' : 'Lihat detail' }}
                            </a>
                        @endunless
                    </div>

                    @if ($selesai)
                        <details class="group mt-4 border-t border-stone-200 pt-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-lg text-sm font-bold text-zinc-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900">
                                Lihat hasil perawatan
                                <svg viewBox="0 0 24 24" class="h-5 w-5 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </summary>

                            @if (! $adaHasil)
                                <p class="mt-3 text-sm text-zinc-500">Catatan perawatan belum tersedia untuk reservasi ini.</p>
                            @else
                                <div class="mt-4 grid gap-5 md:grid-cols-2">
                                    <div class="space-y-5">
                                        <div>
                                            <h3 class="{{ $judulBagian }}">Pengamatan fisik</h3>
                                            @if ($t->pengamatanBerlabel())
                                                <dl class="mt-1.5 grid grid-cols-2 gap-2 text-sm">
                                                    @foreach ($t->pengamatanBerlabel() as $amat)
                                                        <div class="rounded-lg bg-cream px-3 py-2">
                                                            <dt class="text-xs text-zinc-500">{{ $amat['label'] }}</dt>
                                                            <dd class="font-semibold">{{ $amat['nilai'] }}</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            @endif
                                            @if (filled($t->catatan_fisik_awal))
                                                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed">{{ $t->catatan_fisik_awal }}</p>
                                            @elseif (! $t->pengamatanBerlabel())
                                                <p class="mt-1 text-sm text-zinc-500">-</p>
                                            @endif
                                        </div>

                                        <div>
                                            <h3 class="{{ $judulBagian }}">Tindakan yang dilakukan</h3>
                                            @if (! empty($t->checklist_selesai))
                                                <ul class="mt-1 space-y-1">
                                                    @foreach ($t->checklist_selesai as $tindakan)
                                                        <li class="flex items-start gap-2 text-sm">
                                                            <svg viewBox="0 0 24 24" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                                                            <span>{{ $tindakan }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            @if (filled($t->tindakan_tambahan))
                                                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed"><span class="font-semibold">Tambahan:</span> {{ $t->tindakan_tambahan }}</p>
                                            @endif
                                            @if (empty($t->checklist_selesai) && blank($t->tindakan_tambahan))
                                                <p class="mt-1 text-sm text-zinc-500">-</p>
                                            @endif
                                        </div>

                                        @if (filled($t->catatan_akhir_groomer))
                                            <div>
                                                <h3 class="{{ $judulBagian }}">Catatan akhir groomer</h3>
                                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed">{{ $t->catatan_akhir_groomer }}</p>
                                            </div>
                                        @endif

                                        @if (filled($t->saran_perawatan_rumah))
                                            <div class="rounded-xl bg-amber-50 p-3">
                                                <h3 class="text-xs font-bold uppercase tracking-wide text-zinc-700">Saran perawatan di rumah</h3>
                                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed">{{ $t->saran_perawatan_rumah }}</p>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="space-y-5">
                                        @if ($t->foto_sebelum_url || $foto || $t->fotoTambahanDaftar())
                                            <div>
                                                <h3 class="{{ $judulBagian }}">Foto sebelum & sesudah</h3>
                                                <div class="mt-1.5 grid grid-cols-2 gap-2">
                                                    @foreach ([['Sebelum', $t->foto_sebelum_url], ['Sesudah', $foto]] as [$labelFoto, $urlFoto])
                                                        <figure class="overflow-hidden rounded-xl border border-stone-200 bg-cream">
                                                            @if ($urlFoto)
                                                                <a href="{{ $urlFoto }}" target="_blank" rel="noopener">
                                                                    <img src="{{ $urlFoto }}" alt="Foto {{ $r->nama_hewan }} {{ strtolower($labelFoto) }} perawatan" loading="lazy" class="aspect-square w-full object-cover">
                                                                </a>
                                                            @else
                                                                <div class="grid aspect-square place-items-center text-xs text-zinc-400">Tidak ada foto</div>
                                                            @endif
                                                            <figcaption class="px-2 py-1 text-center text-xs font-semibold text-zinc-600">{{ $labelFoto }}</figcaption>
                                                        </figure>
                                                    @endforeach
                                                </div>
                                                @if ($t->fotoTambahanDaftar())
                                                    <div class="mt-2 grid grid-cols-4 gap-2">
                                                        @foreach ($t->fotoTambahanDaftar() as $ft)
                                                            <a href="{{ $ft['url'] }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-stone-200">
                                                                <img src="{{ $ft['url'] }}" alt="Foto tambahan {{ $r->nama_hewan }}" loading="lazy" class="aspect-square w-full object-cover">
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        <div>
                                            <h3 class="{{ $judulBagian }}">Status pembayaran</h3>
                                            <dl class="mt-1 space-y-1 text-sm">
                                                <div class="flex justify-between gap-3"><dt class="text-zinc-500">Total biaya</dt><dd class="font-semibold">{{ Format::rupiah($r->total_biaya) }}</dd></div>
                                                <div class="flex justify-between gap-3"><dt class="text-zinc-500">DP dibayar</dt><dd class="font-semibold">{{ Format::rupiah($r->nominal_dp) }}</dd></div>
                                                <div class="flex justify-between gap-3">
                                                    <dt class="text-zinc-500">Sisa tagihan</dt>
                                                    <dd class="font-semibold">
                                                        @if ($r->is_paid)
                                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">Lunas</span>
                                                        @else
                                                            {{ Format::rupiah($r->sisa_tagihan) }}
                                                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-zinc-700">Belum lunas</span>
                                                        @endif
                                                    </dd>
                                                </div>
                                            </dl>
                                        </div>

                                        @unless ($pdfSiap)
                                            <p class="rounded-xl bg-stone-100 px-3 py-2 text-xs text-zinc-700">Healthy Report Card belum bisa diunduh karena laporan perawatannya belum lengkap. Silakan hubungi admin.</p>
                                        @endunless
                                    </div>
                                </div>
                            @endif
                        </details>
                    @elseif ($r->status === \App\Models\Reservation::STATUS_IN_PROGRESS)
                        <p class="mt-4 border-t border-stone-200 pt-4 text-sm text-zinc-500">{{ $r->nama_hewan }} sedang ditangani. Hasil perawatan tampil di sini setelah selesai.</p>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $riwayat->links() }}</div>
    @endif
@endsection
