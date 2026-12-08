@extends('layouts.dashboard')

@section('judul', 'Buat Reservasi')

@section('content')
    @php
        $primer = 'inline-flex items-center justify-center rounded-xl bg-amber-500 px-6 py-3 text-sm font-semibold text-zinc-900 hover:bg-amber-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60';
        $sekunder = 'inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-6 py-2.5 text-sm font-semibold text-zinc-800 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2';
        $kolom = 'mt-1.5 block w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
        $galat = 'mt-1.5 text-sm font-medium text-rose-700';
        $pilih = 'border-zinc-900 bg-zinc-900 text-white';
        $biasa = 'border-stone-200 bg-white text-zinc-900 hover:border-zinc-400';
        $fokus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2';
    @endphp

    <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">Buat Reservasi</h1>
    <p class="mt-1 max-w-2xl text-sm leading-relaxed text-zinc-500">
        Pilih anabul, layanan, dan jadwal. Ketersediaan jam dan kandang dicek langsung. DP {{ $cfg['dpPersen'] }}% dibayar lewat QRIS setelah reservasi dibuat.
    </p>

    @if ($jumlahAnabul === 0)
        <div class="mt-8 max-w-2xl rounded-2xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <p class="font-display text-lg font-bold text-zinc-900">Tambahkan anabul lebih dulu</p>
            <p class="mx-auto mt-1 max-w-md text-sm leading-relaxed text-zinc-500">Reservasi memakai data dari profil anabul Anda, jadi data hewan tidak perlu diisi ulang setiap kali memesan.</p>
            <a href="{{ $urlTambahAnabul }}" class="{{ $primer }} mt-5">Tambah anabul</a>
        </div>
    @else
        <div x-data="reservasiBaru(@js($cfg))" class="mt-6 max-w-3xl">

            {{-- ===== Penunjuk langkah ===== --}}
            <ol class="grid grid-cols-4 gap-2" aria-label="Langkah reservasi">
                <template x-for="(nama, i) in langkah" :key="nama">
                    <li class="flex flex-col items-center gap-1.5 text-center" :aria-current="step === i + 1 ? 'step' : null">
                        <span class="grid h-9 w-9 place-items-center rounded-full text-sm font-bold transition"
                              :class="step === i + 1 ? 'bg-zinc-900 text-white' : (step > i + 1 ? 'bg-amber-500 text-zinc-900' : 'bg-white text-zinc-400 ring-1 ring-stone-300')">
                            <template x-if="step > i + 1">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                            </template>
                            <span x-show="step <= i + 1" x-text="i + 1"></span>
                        </span>
                        <span class="text-xs font-semibold" :class="step === i + 1 ? 'text-zinc-900' : 'text-zinc-500'" x-text="nama"></span>
                    </li>
                </template>
            </ol>

            <div x-ref="panel" class="mt-6 scroll-mt-20 rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">

                <p x-show="pesanUmum" x-cloak x-text="pesanUmum" role="alert"
                   class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800"></p>

                {{-- ===================== Langkah 1: Anabul ===================== --}}
                <section x-show="step === 1" x-cloak aria-labelledby="h-langkah-1">
                    <h2 id="h-langkah-1" class="font-display text-xl font-extrabold text-zinc-900">Siapa yang akan dirawat?</h2>
                    <p class="mt-1 text-sm text-zinc-500">Pilih salah satu anabul dari profil Anda.</p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2" role="group" aria-label="Pilih anabul">
                        <template x-for="p in cfg.pets" :key="p.id">
                            <button type="button" @click="form.pet_id = p.id; errors.pet_id = ''" :aria-pressed="form.pet_id === p.id"
                                    class="flex items-start gap-3 rounded-xl border-2 p-4 text-left transition {{ $fokus }}"
                                    :class="form.pet_id === p.id ? 'border-zinc-900 bg-cream' : 'border-stone-200 bg-white hover:border-zinc-400'">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 font-display text-lg font-extrabold text-amber-800"
                                      x-text="p.nama.charAt(0).toUpperCase()" aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="block truncate font-display text-base font-bold text-zinc-900" x-text="p.nama"></span>
                                    <span class="block text-sm text-zinc-600" x-text="p.jenis_label + (p.ras ? ' · ' + p.ras : '')"></span>
                                    <span class="block text-xs text-zinc-500" x-text="[p.berat_label, p.ukuran_label, p.vaksin].filter(Boolean).join(' · ')"></span>
                                </span>
                            </button>
                        </template>
                    </div>
                    <p x-show="errors.pet_id" x-cloak x-text="errors.pet_id" role="alert" class="{{ $galat }}"></p>

                    <a href="{{ $urlTambahAnabul }}" class="mt-4 inline-flex text-sm font-semibold text-zinc-700 underline-offset-4 hover:underline">+ Tambah anabul lain</a>
                </section>

                {{-- ===================== Langkah 2: Layanan dan jadwal ===================== --}}
                <section x-show="step === 2" x-cloak aria-labelledby="h-langkah-2">
                    <h2 id="h-langkah-2" class="font-display text-xl font-extrabold text-zinc-900">
                        Layanan untuk <span x-text="petDipilih ? petDipilih.nama : 'anabul Anda'"></span>
                    </h2>

                    {{-- Kategori --}}
                    <div class="mt-4 grid grid-cols-2 gap-3" role="group" aria-label="Kategori layanan">
                        <button type="button" @click="pilihKategori('grooming')" :aria-pressed="form.kategori === 'grooming'"
                                class="rounded-xl border-2 px-4 py-3 text-left transition {{ $fokus }}"
                                :class="form.kategori === 'grooming' ? '{{ $pilih }}' : '{{ $biasa }}'">
                            <span class="block text-sm font-bold">Grooming</span>
                            <span class="block text-xs opacity-75">1 tanggal + jam datang, selesai hari itu</span>
                        </button>
                        <button type="button" @click="pilihKategori('penitipan')" :aria-pressed="form.kategori === 'penitipan'"
                                class="rounded-xl border-2 px-4 py-3 text-left transition {{ $fokus }}"
                                :class="form.kategori === 'penitipan' ? '{{ $pilih }}' : '{{ $biasa }}'">
                            <span class="block text-sm font-bold">Pet Hotel</span>
                            <span class="block text-xs opacity-75">Check-in & check-out, dihitung per hari</span>
                        </button>
                    </div>
                    <p x-show="errors.kategori" x-cloak x-text="errors.kategori" role="alert" class="{{ $galat }}"></p>

                    <p x-show="vaksinDitolak" x-cloak class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        Pet Hotel mensyaratkan hewan sudah divaksin dalam 1 tahun terakhir, sedangkan profil <strong x-text="petDipilih && petDipilih.nama"></strong> tercatat belum vaksin.
                        <a href="{{ route('dashboard.pets.index') }}" class="font-semibold underline">Perbarui profil</a> bila sudah divaksin.
                    </p>

                    {{-- Paket --}}
                    <div x-show="form.kategori && !hotelTidakTersedia && !vaksinDitolak" x-cloak class="mt-6">
                        <h3 class="text-sm font-bold text-zinc-900">Pilih paket</h3>

                        <p x-show="layananTersedia.length === 0" x-cloak class="mt-2 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            Belum ada paket yang cocok untuk anabul ini. Hubungi admin lewat WhatsApp untuk konsultasi.
                        </p>

                        <div class="mt-2 grid gap-3" role="group" aria-label="Paket layanan">
                            <template x-for="s in layananTersedia" :key="s.id">
                                <button type="button" @click="form.service_id = s.id; errors.service_id = ''" :aria-pressed="form.service_id === s.id"
                                        class="rounded-xl border-2 p-4 text-left transition {{ $fokus }}"
                                        :class="form.service_id === s.id ? 'border-zinc-900 bg-cream' : 'border-stone-200 bg-white hover:border-zinc-400'">
                                    <span class="flex items-start justify-between gap-4">
                                        <span class="min-w-0">
                                            <span class="block font-display text-base font-bold text-zinc-900" x-text="s.nama_paket"></span>
                                            <span class="mt-0.5 block text-sm leading-relaxed text-zinc-600" x-text="s.deskripsi"></span>
                                            <span x-show="s.kategori === 'grooming' && s.durasi_menit" class="mt-1 block text-xs text-zinc-500" x-text="'Sekitar ' + s.durasi_menit + ' menit'"></span>
                                        </span>
                                        <span class="shrink-0 text-right">
                                            <span class="block whitespace-nowrap font-display text-lg font-extrabold text-zinc-900" x-text="rupiah(hargaPaket(s))"></span>
                                            <span x-show="s.kategori === 'penitipan'" class="block text-xs text-zinc-500">per hari</span>
                                        </span>
                                    </span>
                                    <span x-show="s.fasilitas && s.fasilitas.length" class="mt-3 flex flex-wrap gap-1.5">
                                        <template x-for="f in (s.fasilitas || [])" :key="f">
                                            <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-zinc-700" x-text="f"></span>
                                        </template>
                                    </span>
                                </button>
                            </template>
                        </div>
                        <p x-show="keteranganTarif" x-cloak class="mt-2 text-xs font-semibold text-amber-800" x-text="keteranganTarif"></p>
                        <p x-show="errors.service_id" x-cloak x-text="errors.service_id" role="alert" class="{{ $galat }}"></p>
                    </div>

                    <p x-show="hotelTidakTersedia" x-cloak class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Pet Hotel hanya untuk kucing dan anjing. Untuk anabul ini silakan pilih Grooming, atau kembali dan pilih anabul lain.
                    </p>

                    {{-- Jadwal grooming: 1 tanggal + slot jam kedatangan --}}
                    <div x-show="form.kategori === 'grooming' && !hotelTidakTersedia" x-cloak class="mt-6">
                        <label for="tgl-grooming" class="block text-sm font-bold text-zinc-900">Tanggal grooming</label>
                        <input id="tgl-grooming" type="date" x-model="form.tanggal_mulai" :min="cfg.today" :max="cfg.maxDate"
                               class="{{ $kolom }} sm:max-w-xs" :class="errors.tanggal_mulai ? 'border-rose-400' : 'border-stone-300'">
                        <p x-show="errors.tanggal_mulai" x-cloak x-text="errors.tanggal_mulai" role="alert" class="{{ $galat }}"></p>

                        <div x-show="form.tanggal_mulai" x-cloak class="mt-5" aria-live="polite">
                            <h3 class="text-sm font-bold text-zinc-900">Jam kedatangan</h3>
                            <div x-show="slotsLoading" class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-4" aria-hidden="true">
                                <template x-for="n in 4" :key="n"><div class="h-14 animate-pulse rounded-xl bg-stone-100 motion-reduce:animate-none"></div></template>
                            </div>
                            <p x-show="!slotsLoading && slotsMsg" x-cloak x-text="slotsMsg" class="mt-2 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900"></p>

                            <div x-show="!slotsLoading" class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-4" role="group" aria-label="Jam grooming">
                                <template x-for="sl in slots" :key="sl.jam_slot">
                                    <button type="button" :disabled="!sl.tersedia"
                                            @click="form.jam_slot = sl.jam_slot; errors.jam_slot = ''" :aria-pressed="form.jam_slot === sl.jam_slot"
                                            class="rounded-xl border-2 px-3 py-2 text-center text-sm font-bold transition {{ $fokus }}"
                                            :class="form.jam_slot === sl.jam_slot ? 'border-zinc-900 bg-zinc-900 text-white' : (sl.tersedia ? 'border-stone-200 bg-white text-zinc-900 hover:border-zinc-900' : 'cursor-not-allowed border-transparent bg-stone-100 text-zinc-400')">
                                        <span x-text="sl.jam_slot"></span>
                                        <span class="block text-[11px] font-medium" x-text="labelSlot(sl)"></span>
                                    </button>
                                </template>
                            </div>
                            <p x-show="errors.jam_slot" x-cloak x-text="errors.jam_slot" role="alert" class="{{ $galat }}"></p>
                        </div>
                    </div>

                    {{-- Jadwal Pet Hotel: check-in & check-out --}}
                    <div x-show="form.kategori === 'penitipan' && !hotelTidakTersedia && !vaksinDitolak" x-cloak class="mt-6">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="tgl-in" class="block text-sm font-bold text-zinc-900">Check-in</label>
                                <input id="tgl-in" type="date" x-model="form.tanggal_mulai" :min="cfg.today" :max="cfg.maxDate"
                                       class="{{ $kolom }}" :class="errors.tanggal_mulai ? 'border-rose-400' : 'border-stone-300'">
                                <p x-show="errors.tanggal_mulai" x-cloak x-text="errors.tanggal_mulai" role="alert" class="{{ $galat }}"></p>
                            </div>
                            <div>
                                <label for="tgl-out" class="block text-sm font-bold text-zinc-900">Check-out</label>
                                <input id="tgl-out" type="date" x-model="form.tanggal_selesai" :min="minCheckOut" :max="maxCheckOut" :disabled="!form.tanggal_mulai"
                                       class="{{ $kolom }} disabled:bg-stone-100" :class="errors.tanggal_selesai ? 'border-rose-400' : 'border-stone-300'">
                                <p x-show="errors.tanggal_selesai" x-cloak x-text="errors.tanggal_selesai" role="alert" class="{{ $galat }}"></p>
                            </div>
                        </div>

                        <p class="mt-2 text-xs text-zinc-500">Dihitung per hari, hari check-out tidak dihitung. Maksimal <span x-text="cfg.maxMalam"></span> hari per reservasi.</p>

                        {{-- Status kandang real-time + estimasi biaya --}}
                        <div class="mt-4" aria-live="polite">
                            <p x-show="statusKandang === 'loading'" x-cloak class="rounded-xl bg-stone-100 px-4 py-3 text-sm text-zinc-700">Memeriksa ketersediaan kandang...</p>
                            <div x-show="statusKandang === 'ok'" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                                <p class="font-semibold">
                                    Kandang tersedia untuk <span x-text="malam"></span> hari<span x-show="kandang && kandang.sisa > 0"> (sisa kuota terendah: <span x-text="kandang && kandang.sisa"></span> kandang)</span>.
                                </p>
                                <p class="mt-0.5" x-show="layananDipilih" x-text="rupiah(hargaSatuan) + ' × ' + malam + ' hari = ' + rupiah(total)"></p>
                            </div>
                            <p x-show="statusKandang === 'penuh'" x-cloak x-text="kandang && kandang.pesan" role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800"></p>
                        </div>
                        <p x-show="errors.kuota" x-cloak x-text="errors.kuota" role="alert" class="{{ $galat }}"></p>

                        {{-- Syarat penitipan: wajib dibaca dan disetujui --}}
                        <div class="mt-5 rounded-xl border-2 border-amber-300 bg-amber-50 p-4">
                            <p class="text-sm font-bold text-amber-900">Syarat penitipan</p>
                            <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm leading-relaxed text-amber-950">
                                <template x-for="syarat in cfg.syarat" :key="syarat"><li x-text="syarat"></li></template>
                            </ol>
                            <label class="mt-3 flex items-start gap-2.5 text-sm font-semibold text-zinc-900">
                                <input type="checkbox" x-model="form.setuju_syarat" @change="errors.setuju_syarat = ''" class="mt-0.5 h-4 w-4 rounded border-stone-400 text-zinc-900 focus:ring-amber-500">
                                Saya sudah membaca dan menyetujui syarat penitipan di atas.
                            </label>
                            <p x-show="errors.setuju_syarat" x-cloak x-text="errors.setuju_syarat" role="alert" class="{{ $galat }}"></p>
                        </div>
                    </div>
                </section>

                {{-- ===================== Langkah 3: Keluhan awal ===================== --}}
                <section x-show="step === 3" x-cloak aria-labelledby="h-langkah-3">
                    <h2 id="h-langkah-3" class="font-display text-xl font-extrabold text-zinc-900">Keluhan atau kondisi awal</h2>
                    <p class="mt-1 text-sm text-zinc-500">Opsional, tetapi membantu groomer atau petugas menyiapkan penanganan yang tepat.</p>

                    <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Pilih keluhan">
                        <template x-for="tag in tagPilihan" :key="tag">
                            <button type="button" @click="toggleTag(tag)" :aria-pressed="form.keluhan_tags.includes(tag)"
                                    class="rounded-full border px-4 py-1.5 text-sm font-semibold transition {{ $fokus }}"
                                    :class="form.keluhan_tags.includes(tag) ? 'border-zinc-900 bg-zinc-900 text-white' : 'border-stone-300 bg-white text-zinc-800 hover:border-zinc-900'"
                                    x-text="tag"></button>
                        </template>
                    </div>
                    <p x-show="errors.keluhan_tags" x-cloak x-text="errors.keluhan_tags" role="alert" class="{{ $galat }}"></p>

                    <div class="mt-5">
                        <label for="catatan" class="block text-sm font-bold text-zinc-900">Catatan tambahan <span class="font-normal text-zinc-500">(opsional)</span></label>
                        <textarea id="catatan" rows="4" maxlength="1000" x-model="form.catatan_keluhan"
                                  placeholder="Contoh: sejak kemarin sering menggaruk telinga kiri."
                                  class="{{ $kolom }}" :class="errors.catatan_keluhan ? 'border-rose-400' : 'border-stone-300'"></textarea>
                        <p class="mt-1 text-right text-xs text-zinc-500"><span x-text="form.catatan_keluhan.length"></span>/1000</p>
                        <p x-show="errors.catatan_keluhan" x-cloak x-text="errors.catatan_keluhan" role="alert" class="{{ $galat }}"></p>
                    </div>
                </section>

                {{-- ===================== Langkah 4: Ringkasan ===================== --}}
                <section x-show="step === 4" x-cloak aria-labelledby="h-langkah-4">
                    <h2 id="h-langkah-4" class="font-display text-xl font-extrabold text-zinc-900">Periksa ringkasan pesanan</h2>

                    <dl class="mt-4 divide-y divide-stone-200 text-sm">
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-zinc-500">Anabul</dt>
                            <dd class="text-right font-semibold" x-text="petDipilih ? petDipilih.nama + ' (' + [petDipilih.jenis_label, petDipilih.berat_label].filter(Boolean).join(', ') + ')' : '-'"></dd>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-zinc-500">Layanan</dt>
                            <dd class="text-right font-semibold" x-text="layananDipilih ? layananDipilih.nama_paket + (form.kategori === 'penitipan' ? ' (Pet Hotel)' : ' (Grooming)') : '-'"></dd>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-zinc-500">Jadwal</dt>
                            <dd class="text-right font-semibold" x-text="jadwalLabel"></dd>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-zinc-500">Keluhan</dt>
                            <dd class="text-right font-semibold" x-text="form.keluhan_tags.length ? form.keluhan_tags.join(', ') : 'Tidak ada'"></dd>
                        </div>
                        <div x-show="form.catatan_keluhan" x-cloak class="flex justify-between gap-4 py-3">
                            <dt class="text-zinc-500">Catatan</dt>
                            <dd class="max-w-[60%] whitespace-pre-line text-right font-semibold" x-text="form.catatan_keluhan"></dd>
                        </div>
                    </dl>

                    <div class="mt-4 rounded-xl bg-cream p-4 text-sm">
                        <div class="flex justify-between gap-4">
                            <span class="text-zinc-600" x-text="form.kategori === 'penitipan' ? 'Estimasi total (' + rupiah(hargaSatuan) + ' × ' + Math.max(malam, 1) + ' hari)' : 'Estimasi total biaya'"></span>
                            <span class="shrink-0 whitespace-nowrap font-semibold" x-text="rupiah(total)"></span>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between gap-4 border-t border-cream-200 pt-2">
                            <span class="font-bold text-zinc-900">DP <span x-text="cfg.dpPersen"></span>% dibayar sekarang (QRIS)</span>
                            <span class="shrink-0 whitespace-nowrap font-display text-2xl font-extrabold text-zinc-900" x-text="rupiah(dpBayar)"></span>
                        </div>
                        <div class="mt-2 flex justify-between gap-4 text-zinc-600">
                            <span>Sisa dilunasi di toko setelah layanan selesai</span>
                            <span class="shrink-0 whitespace-nowrap font-semibold" x-text="rupiah(sisaTagihan)"></span>
                        </div>
                    </div>

                    <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900">
                        Setelah reservasi dibuat, Anda punya waktu <strong><span x-text="cfg.dpBatasJam"></span> jam</strong> untuk membayar DP lewat QRIS dan mengunggah foto bukti transfer. Jika belum ada bukti, reservasi dibatalkan otomatis dan jadwal dilepas.
                    </p>
                </section>

                {{-- ===== Tombol navigasi ===== --}}
                <div class="mt-7 flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:justify-between">
                    <button type="button" x-show="step > 1" x-cloak @click="kembali()" :disabled="submitting" class="{{ $sekunder }}">Kembali</button>
                    <span x-show="step === 1" class="hidden sm:block"></span>

                    <button type="button" x-show="step < 4" @click="lanjut()" class="{{ $primer }}">Lanjut</button>
                    <button type="button" x-show="step === 4" x-cloak @click="kirim()" :disabled="submitting" class="{{ $primer }}">
                        <span x-show="!submitting">Buat reservasi dan bayar DP</span>
                        <span x-show="submitting" x-cloak>Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection
