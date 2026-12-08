@extends('layouts.dashboard')

@use('App\Support\Format')
@use('App\Support\ReservasiView')
@use('App\Support\WhatsAppLink')

@section('judul', 'Pembayaran ' . $r->kode_booking)

@section('content')
    @php
        $tahap = $r->tahapPelanggan();
        $bisaUnggah = in_array($tahap, ['menunggu_dp', 'menunggu_verifikasi'], true);
        $primer = 'inline-flex items-center justify-center rounded-xl bg-amber-500 px-6 py-3 text-sm font-semibold text-zinc-900 hover:bg-amber-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60';
        $sekunder = 'inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-zinc-800 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2';
        $rek = $rekening ?? [];
    @endphp

    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 text-sm font-bold text-zinc-900 hover:underline">
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        Beranda
    </a>

    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Kode booking</p>
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">{{ $r->kode_booking }}</h1>
        </div>
        <x-dash.status :r="$r" class="self-start sm:self-auto" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-5">

        {{-- ===================== Kolom kiri: pembayaran ===================== --}}
        <div class="space-y-6 lg:col-span-3">

            @if ($tahap === 'menunggu_dp' && $r->sisaDetikDp() <= 0)
                {{-- Pembatalan otomatis dimatikan admin: batas lewat tetapi pesanan belum dibatalkan --}}
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5">
                    <p class="font-display text-lg font-extrabold text-rose-800">Batas waktu bayar DP sudah lewat</p>
                    <p class="mt-1 text-sm leading-relaxed text-rose-800">Segera bayar DP dan unggah bukti transfer. Admin dapat membatalkan reservasi ini kapan saja selama DP belum dibayar.</p>
                </div>
            @elseif ($tahap === 'menunggu_dp')
                {{-- Hitung mundur batas bayar DP --}}
                <div x-data="hitungMundur({{ $r->sisaDetikDp() }}, { muatUlang: true })" role="timer" aria-live="off"
                     class="rounded-2xl border border-amber-300 bg-amber-50 p-5">
                    <p class="text-sm font-semibold text-zinc-700">Selesaikan pembayaran DP dalam</p>
                    <p class="font-display text-5xl font-extrabold tabular-nums" :class="mendesak ? 'text-rose-700' : 'text-zinc-900'" x-text="teks">--:--</p>
                    <p class="mt-1 text-sm leading-relaxed text-zinc-700">
                        Sampai {{ $r->dp_expires_at->locale('id')->translatedFormat('H:i') }} WIB. Jika bukti transfer belum diunggah sampai batas ini, reservasi dibatalkan otomatis dan jadwal dilepas.
                    </p>
                </div>
            @elseif ($tahap === 'menunggu_verifikasi')
                <div class="rounded-2xl bg-sky-50 p-5">
                    <p class="font-display text-lg font-extrabold text-zinc-900">Bukti transfer sudah kami terima</p>
                    <p class="mt-1 text-sm leading-relaxed text-zinc-700">
                        Diunggah {{ $r->bukti_dp_uploaded_at?->locale('id')->translatedFormat('j F Y, H:i') }} WIB. Admin akan memeriksa bukti Anda, lalu status berubah menjadi Terkonfirmasi. Reservasi Anda tidak akan hangus selama menunggu pemeriksaan.
                    </p>
                </div>
            @elseif ($tahap === 'kedaluwarsa' || $tahap === 'dibatalkan')
                <div class="rounded-2xl bg-rose-50 p-5">
                    <p class="font-display text-lg font-extrabold text-rose-700">Reservasi ini dibatalkan</p>
                    <p class="mt-1 text-sm leading-relaxed text-rose-700">
                        @if ($tahap === 'kedaluwarsa')
                            Batas waktu pembayaran sudah lewat dan bukti transfer belum diunggah.
                        @else
                            Jadwal atau kandangnya sudah dilepas untuk pelanggan lain.
                        @endif
                        Anda bisa membuat reservasi baru kapan saja.
                    </p>
                    <a href="{{ route('dashboard.reservasi.create', array_filter(['pet_id' => $r->pet_id, 'service_id' => $r->service_id])) }}" class="{{ $sekunder }} mt-4">Buat reservasi baru</a>
                </div>
            @elseif ($tahap === 'terkonfirmasi')
                <div class="rounded-2xl bg-emerald-50 p-5">
                    <p class="font-display text-lg font-extrabold text-emerald-900">DP terkonfirmasi</p>
                    <p class="mt-1 text-sm leading-relaxed text-emerald-900">Jadwal Anda sudah dipastikan. Datang sesuai jadwal. Sisa tagihan dibayar di toko setelah perawatan selesai.</p>
                </div>
            @elseif ($tahap === 'dirawat')
                <div class="rounded-2xl bg-stone-100 p-5">
                    <p class="font-display text-lg font-extrabold text-zinc-900">{{ $r->nama_hewan }} sedang dirawat</p>
                    <p class="mt-1 text-sm leading-relaxed text-zinc-700">Healthy Report Card bisa diunduh di menu Riwayat setelah perawatan selesai.</p>
                </div>
            @elseif ($tahap === 'selesai')
                <div class="rounded-2xl bg-emerald-50 p-5">
                    <p class="font-display text-lg font-extrabold text-emerald-900">Perawatan selesai</p>
                    <p class="mt-1 text-sm leading-relaxed text-emerald-900">Hasil pemeriksaan dan Healthy Report Card ada di menu Riwayat.</p>
                    <a href="{{ route('dashboard.riwayat.index', ['hewan' => $r->nama_hewan]) }}" class="{{ $sekunder }} mt-4">Buka riwayat {{ $r->nama_hewan }}</a>
                </div>
            @endif

            @if ($bisaUnggah)
                {{-- ===== QRIS ===== --}}
                <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-7" aria-labelledby="h-qris">
                    <h2 id="h-qris" class="font-display text-xl font-extrabold text-zinc-900">1. Bayar DP lewat QRIS</h2>

                    <div class="mt-4 rounded-xl bg-stone-100 p-4 text-center">
                        <p class="text-sm text-zinc-500">Nominal DP ({{ $r->persenDp() }}% dari {{ Format::rupiah($r->total_biaya) }})</p>
                        <p class="font-display text-4xl font-extrabold text-rose-700">{{ Format::rupiah($r->nominal_dp) }}</p>
                        <button type="button"
                                x-data="{ ok: false, salin() { try { navigator.clipboard.writeText('{{ (int) $r->nominal_dp }}').then(() => { this.ok = true; setTimeout(() => { this.ok = false }, 2000) }) } catch (e) {} } }"
                                @click="salin()"
                                class="mt-2 text-xs font-bold text-zinc-900 underline underline-offset-2 hover:text-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900">
                            <span x-show="!ok">Salin nominal</span>
                            <span x-show="ok" x-cloak>Nominal disalin</span>
                        </button>
                        <p class="mt-2 text-xs text-zinc-500">Transfer sesuai nominal ini agar mudah dicocokkan admin.</p>
                    </div>

                    @if ($qris)
                        <div class="mt-5 text-center">
                            <img src="{{ $qris }}" alt="QR Code QRIS {{ config('hugo.nama') }}" width="320" height="320"
                                 class="mx-auto h-auto w-full max-w-xs rounded-2xl border border-stone-200 bg-white p-2">
                            <p class="mt-3 text-sm leading-relaxed text-zinc-500">Buka aplikasi m-banking atau e-wallet Anda, pilih Scan QR, lalu pindai kode di atas.</p>
                            <a href="{{ $qris }}" download class="mt-2 inline-flex text-sm font-bold text-zinc-900 underline underline-offset-2 hover:text-zinc-700">Simpan gambar QRIS</a>
                        </div>
                    @else
                        <div class="mt-5 rounded-xl border border-dashed border-stone-200 p-5 text-sm leading-relaxed text-zinc-600">
                            <p class="font-bold text-zinc-900">QR Code QRIS belum tersedia di sistem.</p>
                            <p class="mt-1">Silakan transfer ke rekening berikut, atau hubungi admin untuk meminta QRIS.</p>
                            @if (filled($rek['nomor'] ?? null))
                                <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                                    <dt class="text-zinc-500">Bank</dt><dd class="font-semibold">{{ $rek['bank'] ?? '-' }}</dd>
                                    <dt class="text-zinc-500">No. rekening</dt><dd class="font-semibold tabular-nums">{{ $rek['nomor'] }}</dd>
                                    <dt class="text-zinc-500">Atas nama</dt><dd class="font-semibold">{{ $rek['atas_nama'] ?? '-' }}</dd>
                                </dl>
                            @endif
                            <a href="{{ WhatsAppLink::konsultasi('pembayaran DP reservasi ' . $r->kode_booking . ' (QRIS belum tersedia)') }}" target="_blank" rel="noopener"
                               class="mt-3 inline-flex text-sm font-bold text-zinc-900 underline underline-offset-2">Hubungi admin lewat WhatsApp</a>
                        </div>
                    @endif
                </section>

                {{-- ===== Unggah bukti ===== --}}
                <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-7" aria-labelledby="h-bukti">
                    <h2 id="h-bukti" class="font-display text-xl font-extrabold text-zinc-900">
                        {{ $r->sudahUnggahBukti() ? 'Bukti transfer Anda' : '2. Unggah bukti transfer' }}
                    </h2>

                    @if ($r->sudahUnggahBukti() && $r->bukti_dp_url)
                        <a href="{{ $r->bukti_dp_url }}" target="_blank" rel="noopener" class="mt-4 block w-fit">
                            <img src="{{ $r->bukti_dp_url }}" alt="Bukti transfer DP {{ $r->kode_booking }}" loading="lazy"
                                 class="max-h-72 rounded-xl border border-stone-200 object-contain">
                            <span class="mt-1 block text-xs font-semibold text-zinc-900 underline underline-offset-2">Buka ukuran penuh</span>
                        </a>
                        <p class="mt-4 text-sm text-zinc-500">Salah foto? Anda bisa menggantinya selama admin belum memverifikasi.</p>
                    @else
                        <p class="mt-1 text-sm leading-relaxed text-zinc-500">Setelah membayar, unggah tangkapan layar atau foto struk. Pastikan nominal, tanggal, dan nama penerima terbaca jelas.</p>
                    @endif

                    <form method="POST" action="{{ route('dashboard.reservasi.bukti', $r) }}" enctype="multipart/form-data"
                          x-data="unggahBukti({ maksMb: 8 })" @submit="kirim($event)" class="mt-4" novalidate>
                        @csrf

                        <label for="bukti" class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-stone-200 bg-cream px-4 py-6 text-center transition hover:border-zinc-400 focus-within:ring-2 focus-within:ring-zinc-900">
                            <input id="bukti" type="file" name="bukti" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pilih($event)">
                            <svg viewBox="0 0 24 24" class="h-8 w-8 text-zinc-900" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V5m0 0L8 9m4-4 4 4M5 15v3.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V15"/></svg>
                            <span class="mt-2 text-sm font-bold text-zinc-900" x-text="nama || '{{ $r->sudahUnggahBukti() ? 'Pilih foto pengganti' : 'Pilih foto bukti transfer' }}'"></span>
                            <span class="mt-0.5 text-xs text-zinc-500">JPG, PNG, atau WebP. Maksimal 8 MB.</span>
                        </label>

                        <template x-if="preview">
                            <img :src="preview" alt="Pratinjau bukti transfer" class="mt-4 max-h-72 rounded-xl border border-stone-200 object-contain">
                        </template>

                        <p x-show="galat" x-cloak x-text="galat" role="alert" class="mt-2 text-sm font-medium text-rose-700"></p>
                        @error('bukti')
                            <p class="mt-2 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
                        @enderror

                        <button type="submit" :disabled="mengirim" class="{{ $primer }} mt-5 w-full sm:w-auto">
                            <span x-show="!mengirim">{{ $r->sudahUnggahBukti() ? 'Ganti bukti transfer' : 'Kirim bukti transfer' }}</span>
                            <span x-show="mengirim" x-cloak>Mengunggah...</span>
                        </button>
                    </form>
                </section>
            @endif
        </div>

        {{-- ===================== Kolom kanan: rincian pesanan ===================== --}}
        <aside class="lg:col-span-2">
            <div class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6 lg:sticky lg:top-6">
                <h2 class="font-display text-lg font-extrabold text-zinc-900">Rincian pesanan</h2>
                <dl class="mt-3 divide-y divide-stone-200 text-sm">
                    <div class="py-2.5">
                        <dt class="text-xs text-zinc-500">Anabul</dt>
                        <dd class="font-semibold">{{ $r->nama_hewan }} ({{ ucfirst($r->jenis_hewan) }})</dd>
                    </div>
                    <div class="py-2.5">
                        <dt class="text-xs text-zinc-500">Layanan</dt>
                        <dd class="font-semibold">{{ $r->service->nama_paket }} ({{ $r->service->isGrooming() ? 'Grooming' : 'Pet Hotel' }})</dd>
                    </div>
                    <div class="py-2.5">
                        <dt class="text-xs text-zinc-500">Jadwal</dt>
                        <dd class="font-semibold">{{ ReservasiView::jadwal($r) }}</dd>
                    </div>
                    @if (! empty($r->keluhan_tags) || filled($r->catatan_keluhan))
                        <div class="py-2.5">
                            <dt class="text-xs text-zinc-500">Keluhan awal</dt>
                            <dd class="font-semibold">
                                {{ implode(', ', $r->keluhan_tags ?? []) }}
                                @if (filled($r->catatan_keluhan))
                                    <span class="block whitespace-pre-line font-normal text-zinc-600">{{ $r->catatan_keluhan }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-zinc-500">Total biaya</dt>
                        <dd class="font-semibold">{{ Format::rupiah($r->total_biaya) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-zinc-500">DP {{ $r->persenDp() }}%</dt>
                        <dd class="font-semibold text-rose-700">{{ Format::rupiah($r->nominal_dp) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-zinc-500">Sisa tagihan</dt>
                        <dd class="font-semibold">{{ $r->is_paid ? 'Lunas' : Format::rupiah($r->sisa_tagihan) }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs leading-relaxed text-zinc-500">Sisa tagihan dibayar setelah perawatan selesai. Butuh bantuan? <a href="{{ WhatsAppLink::konsultasi('reservasi ' . $r->kode_booking) }}" target="_blank" rel="noopener" class="font-bold text-zinc-900 underline underline-offset-2">Hubungi admin</a>.</p>
            </div>
        </aside>
    </div>
@endsection
