@extends('layouts.panel')
@use('App\Support\Format')
@use('App\Support\Toko')
@section('judul', 'Reservasi ' . $r->nomor())

@php
    $titik = [
        'done' => 'bg-ink border-ink', 'current' => 'bg-hugo-tua border-hugo-tua', 'current-done' => 'bg-hugo-tua border-hugo-tua',
        'danger' => 'bg-rose-700 border-rose-700', 'todo' => 'bg-white border-ink',
    ];
    $dpTeks = match (true) {
        $r->nominal_dp <= 0 => 'Tanpa DP',
        $r->buktiDitolak() => Format::rupiah($r->nominal_dp) . ' · ditolak',
        $r->status === 'menunggu_pembayaran' => Format::rupiah($r->nominal_dp) . ' · belum dibayar',
        $r->status === 'menunggu_verifikasi' => Format::rupiah($r->nominal_dp) . ' · dicek admin',
        $r->status === 'dibatalkan' && $r->dp_dibayar_at => Format::rupiah($r->nominal_dp) . ' · ' . ($r->status_refund === 'selesai_refund' ? 'sudah direfund' : ($r->status_refund === 'perlu_refund_manual' ? 'diproses refund' : 'hangus')),
        $r->status === 'dibatalkan' => Format::rupiah($r->nominal_dp) . ' · tidak dibayar',
        default => Format::rupiah($r->nominal_dp) . ' · lunas',
    };
    $waPesan = "Halo Hugo Petshop, saya mau tanya reservasi {$r->nomor()} ({$r->nama_hewan}).";
    $ubahOpsi = $r->bisaUbahOpsiBayar();
    $opsiBayar = $ubahOpsi ? [
        'dp' => ['DP ' . $r->persenDpOpsi() . '%', \App\Support\Tarif::dp((int) $r->total_biaya, $r->persenDpOpsi())],
        'lunas' => ['Lunas 100%', (int) $r->total_biaya],
    ] : [];
@endphp

@section('konten')
    <a href="{{ route('dashboard.riwayat.index') }}" class="btn-garis">Kembali ke Riwayat <x-ikon nama="panah-kiri" class="h-4 w-4"/></a>

    <div class="mt-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="label-kecil">Reservasi {{ $r->nomor() }}</p>
            <h1 class="mt-1 text-2xl font-semibold">{{ $r->labelLayanan() }}</h1>
        </div>
        <x-status :status="$r->status"/>
    </div>

    {{-- Banner status --}}
    @if ($r->buktiDitolak())
        <div class="mt-5 flex gap-3 rounded-2xl bg-rose-100 px-5 py-4 text-rose-800" role="alert">
            <x-ikon nama="peringatan" class="h-6 w-6"/>
            <div>
                <p class="text-lg font-semibold">Bukti bayar ditolak, silakan upload ulang</p>
                <p class="mt-1 text-sm">Alasan dari admin: "{{ $r->alasan_tolak_bukti }}{{ $r->catatan_tolak_bukti ? '. ' . $r->catatan_tolak_bukti : '' }}"</p>
                <p class="mt-1 text-sm">Reservasi belum batal. Upload bukti baru sebelum {{ $r->batas_bayar_at?->locale('id')->translatedFormat('l, j M Y \p\u\k\u\l H.i') }} supaya slot tetap aman.</p>
            </div>
        </div>
    @elseif ($r->status === 'menunggu_pembayaran')
        <div class="mt-5 flex flex-wrap items-center gap-3 rounded-2xl bg-hugo-soft px-5 py-4 text-amber-900">
            <x-ikon nama="jam" class="h-6 w-6"/>
            <div class="flex-1">
                <p class="text-lg font-semibold">Menunggu pembayaran {{ $r->opsi_bayar === 'lunas' ? 'lunas' : 'DP' }} {{ Format::rupiah($r->nominal_dp) }}</p>
                <p class="mt-1 text-sm">Bayar & upload bukti sebelum {{ $r->batas_bayar_at?->locale('id')->translatedFormat('j M Y, H.i') }}. Lewat batas, reservasi otomatis dibatalkan dan slot dilepas.</p>
            </div>
            <span x-data="hitungMundur({{ $r->sisaDetikBayar() }})" class="rounded-full bg-white px-4 py-2 text-lg font-semibold tabular-nums" x-text="teks"></span>
        </div>
    @elseif ($r->status === 'menunggu_verifikasi')
        <div class="mt-5 flex gap-3 rounded-2xl bg-blue-50 px-5 py-4 text-blue-900">
            <x-ikon nama="jam" class="h-6 w-6"/>
            <div>
                <p class="text-lg font-semibold">Bukti bayar sedang dicek admin</p>
                <p class="mt-1 text-sm">Biasanya kurang dari 1 jam di jam operasional. Kamu akan dapat notifikasi saat disetujui.</p>
            </div>
        </div>
    @elseif ($r->status === 'disetujui')
        <div class="mt-5 flex gap-3 rounded-2xl bg-emerald-50 px-5 py-4 text-emerald-900">
            <x-ikon nama="centang-bulat" class="h-6 w-6"/>
            <div>
                <p class="text-lg font-semibold">Reservasi disetujui, {{ $r->isPetHotel() ? 'kandang' : 'slot' }} sudah terkunci</p>
                <p class="mt-1 text-sm">{{ $r->isPetHotel() ? 'Check-in mulai 09.00. Bawa makanan favorit & perlengkapan anabul ya.' : 'Datang 10 menit sebelum jadwal ya.' }} {{ $r->is_lunas ? 'Pembayaran sudah lunas.' : 'Sisa ' . Format::rupiah($r->sisa_bayar) . ' dibayar di toko.' }}</p>
            </div>
        </div>
    @elseif ($r->status === 'selesai')
        <div class="mt-5 flex gap-3 rounded-2xl bg-ink px-5 py-4 text-white">
            <x-ikon nama="centang-bulat" class="h-6 w-6"/>
            <div>
                <p class="text-lg font-semibold">Layanan selesai{{ $laporan ? ', Health Report sudah tersedia' : '' }}</p>
                <p class="mt-1 text-sm text-white/80">Terima kasih sudah {{ $r->isPetHotel() ? 'menitipkan' : 'grooming' }} di Hugo.{{ $laporan ? ' Lihat hasil pemeriksaan dan foto ' . $r->nama_hewan . ' di bawah.' : ' Health Report sedang disiapkan.' }}</p>
            </div>
        </div>
    @elseif ($r->status === 'dibatalkan')
        <div class="mt-5 flex gap-3 rounded-2xl bg-rose-100 px-5 py-4 text-rose-800">
            <x-ikon nama="larang" class="h-6 w-6"/>
            <div>
                <p class="text-lg font-semibold">{{ $r->dibatalkan_oleh === 'sistem' ? 'Reservasi dibatalkan otomatis' : 'Reservasi dibatalkan' }}</p>
                <p class="mt-1 text-sm">
                    {{ $r->dibatalkan_oleh === 'sistem' ? 'Pembayaran tidak diterima sampai batas waktu, slot sudah dilepas.' : ($r->alasan_batal ?: 'Dibatalkan oleh admin.') }}
                    @if ($r->status_refund === 'perlu_refund_manual') DP akan dikembalikan manual oleh admin. @elseif ($r->status_refund === 'selesai_refund') DP sudah dikembalikan. @endif
                </p>
            </div>
        </div>
    @endif

    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[1fr_340px]">
        <div class="space-y-5">
            {{-- Upload / ganti bukti --}}
            @if ($r->bisaUploadBukti())
                <section class="kartu p-5" x-data="{ metode: @js($r->metode_bayar === 'transfer_bank' ? 'transfer_bank' : 'qris'), opsi: @js($r->opsi_bayar), nominalOpsi: @js(collect($opsiBayar)->map(fn ($o) => $o[1])) }">
                    <h2 class="text-lg font-semibold">{{ $r->buktiDitolak() ? 'Upload ulang bukti' : ($r->bukti_path ? 'Ganti bukti bayar' : 'Bayar & upload bukti') }}</h2>
                    @if ($ubahOpsi)
                        <p class="label-kecil mt-4">Opsi pembayaran</p>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2" role="radiogroup" aria-label="Opsi pembayaran">
                            @foreach ($opsiBayar as $k => [$label, $nominal])
                                <button type="button" role="radio" @click="opsi = '{{ $k }}'" :aria-checked="opsi === '{{ $k }}'"
                                        :class="opsi === '{{ $k }}' ? 'border-ink bg-cream-100' : 'border-garis bg-white'"
                                        class="flex items-center gap-3 rounded-2xl border px-4 py-3 text-left text-sm">
                                    <span :class="opsi === '{{ $k }}' ? 'border-ink' : 'border-stone-300'" class="grid h-5 w-5 shrink-0 place-items-center rounded-full border-2"><span x-show="opsi === '{{ $k }}'" class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                                    <span><span class="block font-semibold">{{ $label }} ({{ Format::rupiah($nominal) }})</span><span class="block text-xs text-stone-500">{{ $k === 'lunas' ? 'Tidak ada sisa di toko' : 'Sisa ' . Format::rupiah($r->total_biaya - $nominal) . ' dibayar di toko' }}</span></span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    @if ($r->bukti_path)
                        <div class="mt-3 flex items-center gap-3 rounded-xl border border-garis p-3">
                            <a href="{{ $r->buktiUrl() }}" target="_blank" rel="noopener" class="block h-12 w-12 overflow-hidden rounded-lg bg-hugo-soft/50"><img src="{{ $r->buktiUrl() }}" alt="Bukti bayar" class="h-full w-full object-cover"></a>
                            <div class="flex-1">
                                <p class="text-sm font-semibold">Bukti {{ $r->nomor() }}</p>
                                <p class="text-xs text-stone-400">{{ \App\Models\Reservation::LABEL_METODE[$r->metode_bayar] ?? '' }} · dikirim {{ $r->bukti_uploaded_at?->locale('id')->translatedFormat('j M, H.i') }}</p>
                            </div>
                            <span @class(['badge badge-tanpa-titik', 'bg-rose-100 text-rose-800' => $r->buktiDitolak(), 'bg-blue-100 text-blue-800' => ! $r->buktiDitolak()])>{{ $r->buktiDitolak() ? 'Ditolak' : 'Dicek admin' }}</span>
                        </div>
                    @endif

                    @unless ($r->bukti_path)
                        <div class="mt-4 flex gap-2">
                            <button type="button" @click="metode = 'qris'" :class="metode === 'qris' && 'pil-aktif'" class="pil">QRIS</button>
                            <button type="button" @click="metode = 'transfer_bank'" :class="metode === 'transfer_bank' && 'pil-aktif'" class="pil">Transfer bank</button>
                        </div>
                        @include('pelanggan._panel-bayar', $ubahOpsi ? ['bayar' => $bayar, 'nominalAlpine' => 'nominalOpsi[opsi]'] : ['bayar' => $bayar, 'nominal' => $r->nominal_dp])
                    @endunless

                    <form method="POST" action="{{ route('dashboard.riwayat.bukti', $r) }}" enctype="multipart/form-data" class="mt-4">
                        @csrf
                        <input type="hidden" name="metode_bayar" :value="metode">
                        @if ($ubahOpsi)<input type="hidden" name="opsi_bayar" :value="opsi">@endif
                        @if ($r->bukti_path)
                            <div class="mb-3 flex gap-2">
                                <button type="button" @click="metode = 'qris'" :class="metode === 'qris' && 'pil-aktif'" class="pil btn-kecil">QRIS</button>
                                <button type="button" @click="metode = 'transfer_bank'" :class="metode === 'transfer_bank' && 'pil-aktif'" class="pil btn-kecil">Transfer bank</button>
                            </div>
                        @endif
                        <label x-data="unggah(3)" @dragover.prevent="seret = true" @dragleave="seret = false" @drop.prevent="lepas($event)"
                               :class="seret ? 'border-ink bg-hugo-soft' : 'border-ink/60 bg-cream-100'" class="block cursor-pointer rounded-2xl border border-dashed p-6 text-center">
                            <input type="file" name="bukti" required x-ref="berkas" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pilih">
                            <template x-if="!ada">
                                <span><x-ikon nama="unggah" class="mx-auto h-5 w-5"/><span class="mt-2 block text-sm font-semibold">Upload bukti bayar{{ $r->bukti_path ? ' yang baru' : '' }}</span><span class="mt-1 block text-xs text-stone-400">JPG / PNG · maks 3 MB</span></span>
                            </template>
                            <template x-if="ada">
                                <span class="flex items-center gap-3 text-left"><img :src="pratinjau" class="h-14 w-14 rounded-lg object-cover" alt=""><span class="flex-1"><span class="block text-sm font-semibold" x-text="nama"></span><span class="text-xs text-stone-400" x-text="ukuranTeks"></span></span></span>
                            </template>
                            <p x-show="galat" class="galat" x-text="galat"></p>
                        </label>
                        @error('bukti')<p class="galat">{{ $message }}</p>@enderror
                        <button class="btn-kuning mt-4 px-6 py-3 text-base">{{ $r->bukti_path ? 'Kirim bukti baru' : 'Kirim bukti' }} <x-ikon nama="centang" class="h-4 w-4"/></button>
                    </form>
                </section>
            @endif

            @if ($laporan)
                <x-kartu-laporan :r="$r" :laporan="$laporan" :pdf="route('dashboard.riwayat.pdf', $r)"/>
            @endif

            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Detail reservasi</h2>
                <dl class="mt-4 grid grid-cols-2 gap-5 text-sm">
                    <div><dt class="text-xs text-stone-400">Anabul</dt><dd class="font-semibold">{{ $r->labelHewan() }}</dd></div>
                    <div><dt class="text-xs text-stone-400">Layanan</dt><dd class="font-semibold">{{ $r->labelLayanan() }}</dd></div>
                    @if ($r->isPetHotel())
                        <div><dt class="text-xs text-stone-400">Check-in</dt><dd class="font-semibold">{{ Format::tanggal($r->tanggal) }}</dd></div>
                        <div><dt class="text-xs text-stone-400">Check-out</dt><dd class="font-semibold">{{ Format::tanggal($r->tanggal_checkout) }}, {{ $r->jamCheckoutTeks() }} · {{ $r->jumlah_hari }} hari</dd></div>
                    @else
                        <div><dt class="text-xs text-stone-400">Jadwal</dt><dd class="font-semibold">{{ Format::tanggal($r->tanggal) }}</dd></div>
                        <div><dt class="text-xs text-stone-400">Jam</dt><dd class="font-semibold">{{ $r->jamTeks() }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Skrining awal</h2>
                <dl class="mt-4 grid grid-cols-2 gap-5 text-sm">
                    @foreach (['kondisi_sehat' => 'Kondisi sehat', 'vaksin_valid' => 'Vaksin ≤ 1 tahun', 'ada_kutu' => 'Kutu / caplak', 'galak_agresif' => 'Galak / agresif'] as $k => $l)
                        <div><dt class="text-xs text-stone-400">{{ $l }}</dt><dd class="font-semibold">{{ $r->{$k} ? 'Ya' : 'Tidak' }}</dd></div>
                    @endforeach
                </dl>
                @if ($r->perlu_pertimbangan)
                    <p class="mt-4 rounded-xl bg-hugo-soft px-4 py-3 text-xs text-amber-900">Status vaksin belum lengkap — ditandai <b>Perlu Pertimbangan Toko</b>. Admin mungkin menghubungimu sebelum check-in.</p>
                @endif
                <div class="mt-4 rounded-xl bg-cream-100 px-4 py-3">
                    <p class="text-xs text-stone-400">Catatan pemilik</p>
                    <p class="mt-1 text-sm">{{ $r->catatan_pemilik ?: '—' }}</p>
                </div>
            </section>

            @if (in_array($r->status, ['selesai', 'dibatalkan'], true))
                <a href="{{ route('dashboard.reservasi.create', ['layanan' => $r->isPetHotel() ? 'pet_hotel' : 'grooming', 'pet' => $r->pet_id]) }}" class="btn-kuning px-6 py-3 text-base">Pesan lagi untuk {{ $r->nama_hewan }} <x-ikon nama="kalender-tambah"/></a>
            @endif
        </div>

        <div class="space-y-5">
            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Perjalanan status</h2>
                <ol class="mt-4">
                    @foreach ($r->perjalananStatus() as $i => $l)
                        <li class="relative flex gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)<span class="absolute left-[6px] top-4 h-full w-0.5 {{ $l['state'] === 'todo' ? 'bg-garis' : 'bg-ink' }}"></span>@endunless
                            <span class="relative mt-1 h-3.5 w-3.5 shrink-0 rounded-full border-2 {{ $titik[$l['state']] }}"></span>
                            <span>
                                <span @class(['block text-sm font-semibold', 'text-rose-700' => $l['state'] === 'danger', 'text-stone-400 font-normal' => $l['state'] === 'todo'])>{{ $l['judul'] }}</span>
                                @if ($l['ket'])<span class="block text-xs text-stone-400">{{ $l['ket'] }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="kartu p-5">
                <h2 class="text-lg font-semibold">Pembayaran</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-stone-500">Total</dt><dd class="font-semibold">{{ Format::rupiah($r->total_biaya) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-stone-500">{{ $r->opsi_bayar === 'lunas' ? 'Bayar lunas' : 'DP ' . $r->dp_persen . '%' }}</dt><dd class="text-right font-semibold">{{ $dpTeks }}</dd></div>
                    @if ($r->sisa_bayar > 0 && $r->status !== 'dibatalkan')
                        <div class="flex justify-between gap-3"><dt class="text-stone-500">{{ $r->is_lunas ? 'Pelunasan di toko' : 'Sisa bayar di toko' }}</dt><dd class="font-semibold">{{ Format::rupiah($r->sisa_bayar) }}{{ $r->is_lunas ? ' · lunas' : '' }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="kartu p-5">
                <h2 class="font-semibold">Butuh bantuan?</h2>
                <p class="mt-2 text-xs text-stone-600">{{ $r->buktiDitolak() ? 'Merasa sudah bayar sesuai? Kirim pesan ke Hugo dengan bukti mutasi.' : ($laporan ? 'Ada pertanyaan soal hasil Health Report? Tanya groomer lewat WhatsApp.' : 'Ada pertanyaan soal reservasi ini? Chat admin Hugo.') }}</p>
                <a href="{{ Toko::wa($waPesan) }}" target="_blank" rel="noopener" class="btn-hitam mt-4 w-full">Hubungi via WhatsApp <x-ikon nama="whatsapp" class="h-4 w-4"/></a>
            </section>
        </div>
    </div>
@endsection
