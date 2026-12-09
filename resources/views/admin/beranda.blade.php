@extends('layouts.panel')
@use('App\Support\Format')
@section('judul', 'Beranda Admin')

@section('konten')
    <h1 class="text-2xl font-semibold">Beranda</h1>
    <p class="mt-1 text-sm text-stone-500">Ringkasan reservasi dan pekerjaan hari ini.</p>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['bukti', 'Bukti DP perlu dicek', route('admin.reservasi.index', ['status' => 'menunggu_verifikasi'])],
            ['hari_ini', 'Reservasi hari ini', route('admin.reservasi.index', ['tanggal' => today()->toDateString()])],
            ['belum_bayar', 'Menunggu pembayaran', route('admin.reservasi.index', ['status' => 'menunggu_pembayaran'])],
            ['sisa', 'Sisa kuota grooming hari ini', route('admin.jadwal.index')],
        ] as $i => [$k, $l, $url])
            <a href="{{ $url }}" @class(['kartu p-5 transition hover:border-ink', 'border-2 !border-ink' => $i === 0])>
                <span @class(['block h-8 w-8 rounded-lg', 'bg-hugo' => $i === 0, 'bg-hugo-soft' => $i > 0])></span>
                <span class="mt-4 block text-2xl font-semibold">{{ $kpi[$k] }}</span>
                <span class="mt-1 block text-xs text-stone-600">{{ $l }}</span>
            </a>
        @endforeach
    </div>

    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[1fr_400px]">
        <section class="kartu p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold">Jadwal hari ini</h2>
                <p class="text-xs text-stone-500">Pet Hotel: kucing {{ $petHotelHariIni['kucing']['terisi'] }}/{{ $petHotelHariIni['kucing']['kapasitas'] }} · anjing {{ $petHotelHariIni['anjing']['terisi'] }}/{{ $petHotelHariIni['anjing']['kapasitas'] }} terisi</p>
            </div>
            <ul class="mt-3 divide-y divide-garis">
                @forelse ($hariIni as $r)
                    <li>
                        <a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="flex flex-wrap items-center gap-4 py-3.5 hover:bg-cream/60">
                            <span class="w-14 text-sm font-semibold">{{ $r->isPetHotel() ? 'Hotel' : $r->jamTeks() }}</span>
                            <x-avatar-anabul :jenis="$r->jenis_hewan" class="h-9 w-9"/>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold">{{ $r->nama_hewan }} · {{ ucfirst($r->jenis_hewan) }}
                                    @if ($r->isManual())<span class="badge badge-tanpa-titik ml-1 bg-stone-100 text-stone-600">{{ $r->labelSumber() }}</span>@endif
                                </span>
                                <span class="block text-xs text-stone-400">{{ $r->labelPaket() }}{{ $r->isPetHotel() ? ' · ' . $r->jumlah_hari . ' hari' : '' }} · {{ $r->nama_pemilik }} · {{ Format::nomorWaTampil($r->no_hp_pemilik ?? '') }}</span>
                                @if ($p = $r->peringatan())
                                    <span class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($p as [$label, $warna])<span @class(['badge badge-tanpa-titik', 'bg-rose-100 text-rose-800' => $warna === 'merah', 'bg-amber-100 text-amber-800' => $warna === 'kuning'])>{{ $label }}</span>@endforeach
                                    </span>
                                @endif
                            </span>
                            <x-status :status="$r->status"/>
                        </a>
                    </li>
                @empty
                    <li class="py-10 text-center text-sm text-stone-500">Belum ada jadwal hari ini.</li>
                @endforelse
            </ul>
        </section>

        <section class="kartu p-5">
            <h2 class="text-lg font-semibold">Perlu dicek</h2>
            <ul class="mt-3 divide-y divide-garis">
                @foreach ($buktiPerluCek as $r)
                    <li class="flex items-center gap-3 py-3.5">
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold">Bukti DP · {{ $r->nomor() }} {{ $r->nama_hewan }}</span>
                            <span class="block text-xs text-stone-400">{{ Format::rupiah($r->nominal_dp) }} · diupload {{ $r->bukti_uploaded_at?->locale('id')->diffForHumans() }}</span>
                        </span>
                        <a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="btn-hitam">Verifikasi</a>
                    </li>
                @endforeach
                @foreach ($belumBayar->take(5) as $r)
                    <li class="flex items-center gap-3 py-3.5">
                        <a href="{{ route('admin.reservasi.index', ['detail' => $r->id]) }}" class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold">{{ $r->nomor() }} belum bayar</span>
                            <span class="block text-xs text-stone-400">Batal otomatis dalam <span x-data="hitungMundur({{ $r->sisaDetikBayar() }})" x-text="teks"></span></span>
                        </a>
                        <x-status :status="$r->status"/>
                    </li>
                @endforeach
                @if ($reportBelum)
                    <li class="flex items-center gap-3 py-3.5">
                        <span class="flex-1"><span class="block text-sm font-semibold">Health Report belum diisi</span><span class="block text-xs text-stone-400">{{ $reportBelum }} layanan menunggu report</span></span>
                        <a href="{{ route('admin.rapor.index') }}" class="btn-garis">Isi report</a>
                    </li>
                @endif
                @if ($buktiPerluCek->isEmpty() && $belumBayar->isEmpty() && ! $reportBelum)
                    <li class="py-10 text-center text-sm text-stone-500">Semua beres. Tidak ada yang perlu dicek.</li>
                @endif
            </ul>
        </section>
    </div>
@endsection
