@extends('layouts.admin')

@use('App\Support\Format')

@section('judul', 'Beranda')

@section('content')
    @php
        $kartu = 'rounded-2xl border border-stone-200 bg-white';
        $warnaStatus = ['menunggu_pembayaran' => 'bg-amber-400', 'menunggu_verifikasi' => 'bg-sky-500', 'confirmed' => 'bg-emerald-500', 'in_progress' => 'bg-violet-500', 'completed' => 'bg-zinc-900'];
    @endphp

    <div class="flex flex-col gap-1">
        <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Beranda</h1>
        <p class="text-sm text-zinc-500">Ringkasan hari ini dan hal-hal yang perlu Anda tindak lanjuti.</p>
    </div>

    @if ($libur)
        <p class="mt-5 rounded-2xl border border-dashed border-zinc-400 bg-white px-4 py-3 text-sm font-semibold text-zinc-700">Hari ini ditutup: {{ $libur }}. Grooming tidak menerima reservasi.</p>
    @endif

    {{-- ===== 4 kartu ringkasan ===== --}}
    <dl class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        @foreach ([
            ['Bukti DP perlu dicek', $kpi['bukti'], 'Menunggu verifikasi Anda', route('admin.reservasi.index', ['status' => 'menunggu_verifikasi']), $kpi['bukti'] > 0],
            ['Reservasi hari ini', $kpi['hari_ini'], 'Grooming & check-in Pet Hotel', route('admin.reservasi.index', ['tanggal' => today()->toDateString()]), false],
            ['Menunggu pembayaran', $kpi['belum_bayar'], 'Belum unggah bukti DP', route('admin.reservasi.index', ['status' => 'menunggu_pembayaran']), false],
            ['Sisa kuota hari ini', $kpi['kuota']['total'] > 0 ? $kpi['kuota']['sisa'] . '/' . $kpi['kuota']['total'] : 'Tutup', 'Slot grooming tersisa', route('admin.master.jadwal.index'), false],
        ] as [$judul, $angka, $ket, $url, $sorot])
            <div @class([$kartu, 'relative p-4 sm:p-5', 'ring-2 ring-amber-500' => $sorot])>
                <dt class="text-xs font-semibold text-zinc-500 sm:text-sm">{{ $judul }}</dt>
                <dd class="mt-2 font-display text-3xl font-extrabold tabular-nums text-zinc-900">{{ $angka }}</dd>
                <dd class="mt-1 text-xs text-zinc-500">{{ $ket }}</dd>
                <a href="{{ $url }}" class="absolute inset-0 rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900"><span class="sr-only">Buka {{ $judul }}</span></a>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        {{-- ===== Panel kiri: Jadwal hari ini ===== --}}
        <section class="{{ $kartu }} lg:col-span-3" aria-labelledby="h-jadwal">
            <div class="flex items-center justify-between gap-3 border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 id="h-jadwal" class="text-base font-bold text-zinc-900">Jadwal Hari Ini</h2>
                    <p class="text-xs text-zinc-500">{{ today()->locale('id')->translatedFormat('l, j F Y') }}</p>
                </div>
                <a href="{{ route('admin.master.jadwal.index') }}" class="text-sm font-semibold text-zinc-700 underline-offset-4 hover:underline">Lihat jadwal</a>
            </div>

            @if ($jadwal->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-zinc-500">Belum ada reservasi untuk hari ini.</p>
            @else
                <ol class="divide-y divide-stone-100">
                    @foreach ($jadwal as $j)
                        @php $r = $j['r']; @endphp
                        <li class="flex items-center gap-4 px-5 py-3.5">
                            <span class="w-16 shrink-0 text-sm font-bold tabular-nums text-zinc-900">{{ str_replace(':', '.', $j['jam']) }}</span>
                            <span class="h-10 w-1 shrink-0 rounded-full {{ $warnaStatus[$r->statusAdmin()] ?? 'bg-stone-300' }}" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-zinc-900">{{ $r->nama_hewan }} <span class="font-normal text-zinc-500">· {{ ucfirst($r->jenis_hewan) }}</span></p>
                                <p class="truncate text-xs text-zinc-500">{{ $r->service->nama_paket }} · {{ $r->nama_pemilik }}</p>
                            </div>
                            <x-admin.status-badge :r="$r" class="hidden sm:inline-flex" />
                            <a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="shrink-0 rounded-lg p-1.5 text-zinc-400 hover:bg-stone-100 hover:text-zinc-900" aria-label="Detail {{ $r->kode_booking }}">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- ===== Panel kanan: Perlu dicek ===== --}}
        <section class="{{ $kartu }} lg:col-span-2" aria-labelledby="h-cek">
            <div class="border-b border-stone-200 px-5 py-4">
                <h2 id="h-cek" class="text-base font-bold text-zinc-900">Perlu Dicek</h2>
                <p class="text-xs text-zinc-500">Bukti DP baru, pesanan belum bayar, dan rapor yang belum dikirim.</p>
            </div>

            @if ($buktiDp->isEmpty() && $belumBayar->isEmpty() && $raporBelum->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-zinc-500">Semua beres. Tidak ada yang perlu dicek.</p>
            @else
                <ul class="divide-y divide-stone-100">
                    @foreach ($buktiDp as $r)
                        <li class="flex items-start gap-3 px-5 py-3.5">
                            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-sky-100 text-sky-700" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-zinc-900">Bukti DP {{ $r->nama_hewan }} <span class="font-normal text-zinc-500">· {{ $r->nama_pemilik }}</span></p>
                                <p class="text-xs text-zinc-500">{{ Format::rupiah($r->nominal_dp) }} · diunggah {{ $r->bukti_dp_uploaded_at?->locale('id')->diffForHumans() }}</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.reservasi.konfirmasi-dp', $r) }}"
                                          @submit.prevent="$dispatch('minta-konfirmasi', { judul: 'Verifikasi DP {{ $r->kode_booking }}?', pesan: @js('Pastikan bukti transfer ' . Format::rupiah($r->nominal_dp) . ' sudah sesuai. Setelah diverifikasi, jadwal terkunci permanen.'), tombol: 'Ya, verifikasi', form: $el })">
                                        @csrf
                                        <x-ui.tombol kecil>Verifikasi</x-ui.tombol>
                                    </form>
                                    <x-ui.tombol kecil varian="garis" :href="route('admin.reservasi.index', ['detail' => $r->id])">Lihat bukti</x-ui.tombol>
                                </div>
                            </div>
                        </li>
                    @endforeach

                    @foreach ($belumBayar as $r)
                        @php $menit = (int) ceil($r->sisaDetikDp() / 60); @endphp
                        <li class="flex items-start gap-3 px-5 py-3.5">
                            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-amber-100 text-amber-700" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-zinc-900">{{ $r->nama_hewan }} belum bayar DP <span class="font-normal text-zinc-500">· {{ $r->nama_pemilik }}</span></p>
                                <p class="text-xs text-zinc-500">
                                    {{ $r->kode_booking }} ·
                                    @if ($menit > 0)
                                        <span class="font-semibold text-amber-700">sisa {{ $menit }} menit</span> (batas {{ $r->dp_expires_at->format('H.i') }})
                                    @else
                                        <span class="font-semibold text-rose-700">lewat batas bayar</span>
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="shrink-0 text-xs font-semibold text-zinc-700 underline-offset-4 hover:underline">Detail</a>
                        </li>
                    @endforeach

                    @foreach ($raporBelum as $r)
                        <li class="flex items-start gap-3 px-5 py-3.5">
                            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-violet-100 text-violet-700" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3.5h7l4 4V20a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1z"/><path d="M9 13h6M9 17h4"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-zinc-900">Rapor {{ $r->nama_hewan }} {{ $r->treatmentRecord ? 'belum dikirim' : 'belum diisi' }}</p>
                                <p class="text-xs text-zinc-500">{{ $r->service->nama_paket }} · {{ $r->status === 'completed' ? 'layanan selesai' : 'sedang dirawat' }}</p>
                                <x-ui.tombol kecil varian="gelap" class="mt-2" :href="route('admin.rapor.index', ['r' => $r->id])">Isi rapor</x-ui.tombol>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
