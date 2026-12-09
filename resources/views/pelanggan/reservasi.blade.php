@extends('layouts.panel')
@section('judul', 'Buat Reservasi')

@php
    $cfg = [
        'pets' => $pets->map->untukJs()->values(),
        'paket' => $paket,
        'awal' => ['layanan' => old('layanan_pilih', $awal['layanan']), 'pet' => (int) old('pet_id', $awal['pet'])],
        'jadwal' => $jadwal,
        'url' => [
            'slot' => route('dashboard.reservasi.slot', [], false),
            'kandang' => route('dashboard.reservasi.kandang', [], false),
            'pet' => route('dashboard.pets.store', [], false),
        ],
    ];
    $pilKelas = 'pil peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white';
    $syarat = [
        'pet_hotel' => ['Syarat penitipan', config('hugo.syarat_penitipan'), 'Saya sudah membaca dan menyetujui syarat penitipan di atas.'],
        'grooming' => ['Ketentuan layanan grooming', config('hugo.ketentuan_grooming'), 'Saya sudah membaca dan menyetujui ketentuan layanan grooming di atas.'],
    ];
@endphp

@section('konten')
<div x-data="reservasi(@js($cfg))" x-cloak>
    <h1 class="text-2xl font-semibold">Buat reservasi</h1>
    <p class="mt-1 text-sm text-stone-500">4 langkah singkat. Slot terkunci setelah DP diverifikasi admin.</p>

    {{-- Stepper --}}
    <ol class="mt-6 grid grid-cols-2 gap-2 md:grid-cols-4">
        @foreach (['Layanan & anabul', 'Paket & jadwal', 'Skrining awal', 'Bayar DP'] as $i => $nama)
            <li>
                <button type="button" @click="keLangkah({{ $i + 1 }})"
                        :class="langkah === {{ $i + 1 }} ? 'border-ink' : 'border-garis'"
                        class="flex w-full items-center gap-3 rounded-xl border bg-white px-4 py-3 text-left text-sm font-semibold"
                        x-show="{{ $i + 1 }} < 4 || !dpNol">
                    <span x-show="langkah > {{ $i + 1 }}" class="grid h-6 w-6 place-items-center rounded-full bg-hugo-tua/90 text-white"><x-ikon nama="centang" class="h-3.5 w-3.5" tebal="2.5"/></span>
                    <span x-show="langkah === {{ $i + 1 }}" class="grid h-6 w-6 place-items-center rounded-full bg-ink text-xs text-white">{{ $i + 1 }}</span>
                    <span x-show="langkah < {{ $i + 1 }}" class="grid h-6 w-6 place-items-center rounded-full border border-stone-300 text-xs text-stone-400">{{ $i + 1 }}</span>
                    <span :class="langkah < {{ $i + 1 }} && 'text-stone-400'">{{ $nama }}</span>
                </button>
            </li>
        @endforeach
    </ol>

    @if ($errors->any())
        <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
            <p class="font-semibold">Reservasi belum tersimpan:</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[1fr_340px]">
        <form x-ref="form" method="POST" action="{{ route('dashboard.reservasi.store') }}" enctype="multipart/form-data" class="kartu p-6" @submit="kirimMemuat = true">
            @csrf
            <input type="hidden" name="layanan_pilih" :value="layanan">
            <input type="hidden" name="service_id" :value="paketId">
            <input type="hidden" name="pet_id" :value="petId">
            <input type="hidden" name="tanggal" :value="layanan === 'grooming' ? tanggal : checkIn">
            <input type="hidden" name="jam" :value="layanan === 'grooming' ? jam : ''">
            <input type="hidden" name="tanggal_checkout" :value="layanan === 'pet_hotel' ? checkOut : ''">
            <input type="hidden" name="jam_checkout" :value="layanan === 'pet_hotel' ? jamCheckout : ''">
            <template x-for="(v, k) in skrining" :key="k"><input type="hidden" :name="k" :value="v"></template>
            <input type="hidden" name="catatan_pemilik" :value="catatan">
            <input type="hidden" name="setuju" :value="setuju ? 1 : 0">
            <input type="hidden" name="opsi_bayar" :value="opsiBayar">
            <input type="hidden" name="metode_bayar" :value="metode">

            {{-- ============ LANGKAH 1 ============ --}}
            <section x-show="langkah === 1">
                <p class="label-kecil">Pilih layanan</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <button type="button" @click="layanan = 'grooming'" :class="layanan === 'grooming' ? 'border-ink bg-cream-100' : 'border-garis'" class="flex items-start gap-4 rounded-2xl border p-5 text-left">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-hugo-soft"><x-ikon nama="gunting"/></span>
                        <span class="flex-1">
                            <span class="block text-lg font-semibold">Grooming</span>
                            <span class="block text-xs text-stone-500">Mandi & perawatan · ± 60–90 menit</span>
                            <span class="mt-2 block text-sm font-semibold" x-text="'Mulai ' + rupiah(mulaiGrooming)"></span>
                        </span>
                        <span :class="layanan === 'grooming' ? 'border-ink' : 'border-stone-300'" class="grid h-5 w-5 place-items-center rounded-full border-2"><span x-show="layanan === 'grooming'" class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                    </button>
                    <button type="button" @click="layanan = 'pet_hotel'" :class="layanan === 'pet_hotel' ? 'border-ink bg-cream-100' : 'border-garis'" class="flex items-start gap-4 rounded-2xl border p-5 text-left">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-hugo-soft"><x-ikon nama="rumah"/></span>
                        <span class="flex-1">
                            <span class="block text-lg font-semibold">Pet Hotel</span>
                            <span class="block text-xs text-stone-500">Menginap · dihitung per hari</span>
                            <span class="mt-2 block text-sm font-semibold" x-text="'Mulai ' + rupiah(mulaiHotel) + ' / hari'"></span>
                        </span>
                        <span :class="layanan === 'pet_hotel' ? 'border-ink' : 'border-stone-300'" class="grid h-5 w-5 place-items-center rounded-full border-2"><span x-show="layanan === 'pet_hotel'" class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                    </button>
                </div>

                <div class="mt-7 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="label-kecil">Pilih anabul</p>
                        <p class="mt-1 text-xs text-stone-500">Data ras, berat & catatan diambil dari Anabul Saya.</p>
                    </div>
                    <button type="button" @click.stop="modalPet = true" class="btn-hitam">Tambah anabul <x-ikon nama="tambah" class="h-4 w-4"/></button>
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="p in pets" :key="p.id">
                        <button type="button" @click="petId = p.id" :class="Number(petId) === p.id ? 'border-ink bg-cream-100' : 'border-garis'" class="rounded-2xl border p-4 text-left">
                            <span class="flex items-start gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-hugo-soft">
                                    <template x-if="p.foto"><img :src="p.foto" class="h-full w-full object-cover" alt=""></template>
                                    <template x-if="!p.foto"><x-ikon nama="cakar" class="h-5 w-5 text-hugo-tua"/></template>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold" x-text="p.nama"></span>
                                    <span class="block text-xs capitalize text-stone-400" x-text="p.jenis + ' · ' + p.kelamin"></span>
                                </span>
                                <span :class="Number(petId) === p.id ? 'border-ink' : 'border-stone-300'" class="grid h-5 w-5 place-items-center rounded-full border-2"><span x-show="Number(petId) === p.id" class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                            </span>
                            <span class="mt-3 grid grid-cols-2 gap-2 text-xs">
                                <span><span class="block text-stone-400">Ras</span><span class="font-semibold" x-text="p.ras || '—'"></span></span>
                                <span><span class="block text-stone-400">Berat</span><span class="font-semibold" x-text="String(p.berat_kg).replace('.', ',') + ' kg'"></span></span>
                            </span>
                        </button>
                    </template>
                    <p x-show="!pets.length" class="col-span-full rounded-2xl border border-dashed border-garis p-6 text-center text-sm text-stone-500">Belum ada anabul. Klik <b>Tambah anabul</b> dulu.</p>
                </div>
            </section>

            {{-- ============ LANGKAH 2 · GROOMING ============ --}}
            <section x-show="langkah === 2 && layanan === 'grooming'">
                <p class="label-kecil">Paket grooming</p>
                <p class="mt-1 text-xs text-stone-500">Paket ditampilkan sesuai jenis anabul (<span x-text="pet?.nama + ' · ' + (pet?.jenis || '')" class="capitalize"></span>).</p>
                <div class="mt-3 space-y-3">
                    <template x-for="p in daftarPaket" :key="p.id">
                        <button type="button" @click="paketId = p.id" :class="Number(paketId) === p.id ? 'border-ink bg-cream-100' : 'border-garis'" class="flex w-full items-start gap-4 rounded-2xl border p-5 text-left">
                            <span :class="Number(paketId) === p.id ? 'border-ink' : 'border-stone-300'" class="mt-1 grid h-5 w-5 shrink-0 place-items-center rounded-full border-2"><span x-show="Number(paketId) === p.id" class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                            <span class="flex-1">
                                <span class="block text-lg font-semibold" x-text="p.nama"></span>
                                <span class="block text-xs text-stone-500" x-text="p.isi.join(' · ')"></span>
                                <span class="mt-3 flex flex-wrap gap-6 text-sm">
                                    <span><span class="block text-xs text-stone-400">Harga</span><b x-text="rupiah(p.harga)"></b></span>
                                    <span><span class="block text-xs text-stone-400">DP</span><b x-text="p.dp_persen ? rupiah(dpDari(p)) + ' (' + p.dp_persen + '%)' : 'Tanpa DP'"></b></span>
                                    <span x-show="p.durasi"><span class="block text-xs text-stone-400">Durasi</span><b x-text="'± ' + p.durasi + ' menit'"></b></span>
                                </span>
                            </span>
                        </button>
                    </template>
                </div>

                <p class="label-kecil mt-7">Pilih tanggal</p>
                <p class="mt-1 text-xs text-stone-500">Buka setiap hari · {{ $jadwal['ringkas'] }}</p>
                <div class="mt-3 flex items-center gap-2">
                    <button type="button" @click="geser(-7)" :disabled="!bisaMundur" class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-garis disabled:opacity-30" aria-label="Minggu sebelumnya"><x-ikon nama="chevron-kiri" class="h-4 w-4"/></button>
                    <div class="grid flex-1 grid-cols-7 gap-2">
                        <template x-for="t in hariStrip" :key="t">
                            <button type="button" @click="pilihTanggal(t)" :class="tanggal === t ? 'border-ink bg-ink text-white' : 'border-garis bg-white'" class="rounded-xl border py-2.5 text-center">
                                <span class="block text-[11px] uppercase" :class="tanggal === t ? 'text-white/70' : 'text-stone-400'" x-text="info(t).hari"></span>
                                <span class="block text-lg font-semibold" x-text="info(t).tgl"></span>
                                <span class="block text-[11px]" :class="tanggal === t ? 'text-white/70' : 'text-stone-400'" x-text="info(t).bulan"></span>
                            </button>
                        </template>
                    </div>
                    <button type="button" @click="geser(7)" class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-garis" aria-label="Minggu berikutnya"><x-ikon nama="chevron-kanan" class="h-4 w-4"/></button>
                </div>

                <div x-show="tanggal" class="mt-6">
                    <p class="label-kecil">Pilih jam</p>
                    <p class="mt-1 text-xs text-stone-500">Istirahat {{ str_replace(':', '.', $jadwal['istirahat'][0] ?? '12:00') }}–{{ str_replace(':', '.', $jadwal['istirahat'][1] ?? '13:00') }} · reservasi terakhir <span x-text="tanggal && info(tanggal).minggu ? '{{ str_replace(':', '.', $jadwal['last_sunday']) }}' : '{{ str_replace(':', '.', $jadwal['last_weekday']) }}'"></span></p>
                    <p x-show="slotMemuat" class="mt-3 text-sm text-stone-500">Memuat jam…</p>
                    <p x-show="slotGalat" class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800" x-text="slotGalat"></p>
                    <p x-show="!slotMemuat && slotTutup" class="mt-3 rounded-xl bg-cream-100 px-4 py-3 text-sm" x-text="'Grooming tutup di tanggal ini' + (slotAlasan ? ' · ' + slotAlasan : '') + '.'"></p>
                    <div x-show="!slotMemuat && !slotTutup" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5 xl:grid-cols-7">
                        <template x-for="s in slot" :key="s.jam">
                            <button type="button" @click="s.tersedia && (jam = s.jam)" :disabled="!s.tersedia"
                                    :class="jam === s.jam ? 'border-ink bg-ink text-white' : (s.tersedia ? 'border-garis bg-white' : 'border-dashed border-garis bg-cream-100 text-stone-400')"
                                    class="rounded-xl border px-2 py-2.5 text-center">
                                <span class="block font-semibold" x-text="s.label"></span>
                                <span class="block text-[11px]" :class="jam === s.jam ? 'text-white/70' : 'text-stone-400'" x-text="s.tutup ? 'Tutup' : (s.lewat ? 'Lewat' : (s.sisa > 0 ? s.sisa + ' sisa' : 'Penuh'))"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </section>

            {{-- ============ LANGKAH 2 · PET HOTEL ============ --}}
            <section x-show="langkah === 2 && layanan === 'pet_hotel'">
                <p class="label-kecil">Harga per hari</p>
                <p class="mt-1 text-xs text-stone-500">Ukuran dipilih otomatis dari berat di Anabul Saya.</p>
                <div class="mt-3 flex flex-wrap items-center gap-4 rounded-2xl border border-ink bg-cream-100 p-5">
                    <span class="grid h-5 w-5 place-items-center rounded-full border-2 border-ink"><span class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                    <div class="flex-1">
                        <p class="text-lg font-semibold" x-text="labelUkuran"></p>
                        <p class="text-sm text-stone-500" x-text="rupiah(hargaSatuan) + ' / hari · DP ' + (dpPersenPaket ? rupiah(Math.floor((hargaSatuan * dpPersenPaket + 99) / 100)) + '/hari' : 'tidak ada')"></p>
                    </div>
                    <span class="flex items-center gap-1.5 rounded-full bg-hugo-soft px-3 py-1.5 text-xs font-semibold"><x-ikon nama="timbangan" class="h-4 w-4"/><span x-text="pet?.nama + ' · ' + String(pet?.berat_kg).replace('.', ',') + ' kg'"></span></span>
                </div>

                <p class="label-kecil mt-7">Pilih tanggal menginap</p>
                <p class="mt-1 text-xs text-stone-500">Klik tanggal check-in, lalu tanggal check-out. Angka kecil = sisa kandang per malam.</p>
                <div class="mt-3 flex items-center gap-2">
                    <button type="button" @click="geser(-11)" :disabled="!bisaMundur" class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-garis disabled:opacity-30" aria-label="Sebelumnya"><x-ikon nama="chevron-kiri" class="h-4 w-4"/></button>
                    <div class="grid flex-1 grid-cols-4 gap-2 sm:grid-cols-6 xl:grid-cols-[repeat(11,minmax(0,1fr))]">
                        <template x-for="t in hariStrip" :key="t">
                            <button type="button" @click="klikHariHotel(t)"
                                    :class="t === checkIn || t === checkOut ? 'border-ink bg-ink text-white' : (dalamRentang(t) ? 'border-hugo-muda bg-hugo-soft' : (infoMalam(t) && (infoMalam(t).tutup || infoMalam(t).sisa <= 0) ? 'border-dashed border-garis bg-cream-100 text-stone-400' : 'border-garis bg-white'))"
                                    class="rounded-xl border py-2 text-center">
                                <span class="block text-[10px] uppercase opacity-70" x-text="info(t).hari"></span>
                                <span class="block text-lg font-semibold" x-text="info(t).tgl"></span>
                                <span class="block text-[10px] opacity-80" x-text="t === checkOut ? 'Out' : (infoMalam(t) ? (infoMalam(t).tutup ? 'Tutup' : (infoMalam(t).sisa > 0 ? infoMalam(t).sisa + ' sisa' : 'Penuh')) : '…')"></span>
                            </button>
                        </template>
                    </div>
                    <button type="button" @click="geser(11)" class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-garis" aria-label="Berikutnya"><x-ikon nama="chevron-kanan" class="h-4 w-4"/></button>
                </div>
                <p x-show="malamGalat" class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800" x-text="malamGalat"></p>

                <div class="mt-5 grid items-stretch gap-3 sm:grid-cols-[1fr_auto_1fr_auto]">
                    <div class="rounded-2xl bg-cream-100 p-4">
                        <p class="label-kecil">Check-in</p>
                        <p class="mt-1 font-semibold" x-text="checkIn ? tanggalPendek(checkIn) : 'Pilih tanggal'"></p>
                        <p class="text-xs text-stone-500">Mulai {{ str_replace(':', '.', $jadwal['checkin']) }}</p>
                    </div>
                    <span class="hidden place-items-center sm:grid"><x-ikon nama="panah-kanan"/></span>
                    <div class="rounded-2xl bg-cream-100 p-4">
                        <p class="label-kecil">Check-out</p>
                        <p class="mt-1 font-semibold" x-text="checkOut ? tanggalPendek(checkOut) : 'Pilih tanggal'"></p>
                        <label class="mt-1 flex items-center gap-2 text-xs text-stone-500">Jam
                            <select x-model="jamCheckout" class="rounded-lg border-garis py-1 pl-2 pr-7 text-xs">
                                @foreach (['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'] as $j)
                                    <option value="{{ $j }}">{{ str_replace(':', '.', $j) }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <div class="grid min-w-[84px] place-items-center rounded-2xl bg-ink px-4 py-3 text-center text-white">
                        <span><span class="block text-2xl font-semibold" x-text="jumlahHari || 0"></span><span class="text-xs">hari</span></span>
                    </div>
                </div>
                <p class="mt-2 text-xs text-stone-500">Check-out paling lambat {{ str_replace(':', '.', $jadwal['checkout']) }}. Lewat jam itu dihitung <b>+1 hari</b>.</p>
            </section>

            {{-- ============ LANGKAH 3 ============ --}}
            <section x-show="langkah === 3">
                <p class="label-kecil">Skrining awal</p>
                <p class="mt-1 text-xs text-stone-500">Jawab sesuai kondisi <span x-text="pet?.nama"></span> saat ini. <span x-text="layanan === 'pet_hotel' ? 'Penjaga' : 'Groomer'"></span> tetap cek ulang saat anabul datang.</p>
                <div class="mt-4 max-w-md space-y-3">
                    @foreach (['kondisi_sehat' => 'Kondisi sehat', 'vaksin_valid' => 'Vaksin ≤ 1 tahun', 'ada_kutu' => 'Ada kutu / caplak', 'galak_agresif' => 'Galak / agresif'] as $k => $l)
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-garis px-4 py-3">
                            <span class="text-sm font-semibold">{{ $l }}</span>
                            <span class="flex gap-1.5">
                                <button type="button" @click="skrining.{{ $k }} = '1'" :class="skrining.{{ $k }} === '1' ? 'pil-aktif' : ''" class="pil px-4 py-1.5">Ya</button>
                                <button type="button" @click="skrining.{{ $k }} = '0'" :class="skrining.{{ $k }} === '0' ? 'pil-aktif' : ''" class="pil px-4 py-1.5">Tidak</button>
                            </span>
                        </div>
                    @endforeach
                </div>

                <div x-show="layanan === 'pet_hotel' && pet && pet.vaksin !== 'sudah_vaksin'" class="mt-4 flex gap-2 rounded-xl bg-hugo-soft px-4 py-3 text-xs text-amber-900">
                    <x-ikon nama="peringatan" class="h-4 w-4"/>
                    <span>Status vaksin <b x-text="pet?.vaksin === 'belum_vaksin' ? 'Belum vaksin' : 'Tidak tahu'"></b>. Reservasi tetap bisa dilanjutkan, tetapi ditandai <b>Perlu Pertimbangan Toko</b> dan admin akan menghubungimu.</span>
                </div>

                <label class="label mt-6" for="catatan">Catatan pemilik untuk <span x-text="layanan === 'pet_hotel' ? 'penjaga' : 'groomer'"></span> (opsional)</label>
                <input id="catatan" x-model="catatan" maxlength="500" class="input" placeholder="Contoh: makan 2x sehari, takut hair dryer">
                <p class="mt-1 text-xs text-stone-400">Otomatis terisi dari Anabul Saya. Perubahan di sini hanya untuk reservasi ini.</p>

                @foreach ($syarat as $kunci => [$judul, $isi, $setuju])
                    <div x-show="layanan === '{{ $kunci }}'" class="mt-6 rounded-2xl border border-hugo-tua/60 bg-cream-100 p-5">
                        <h3 class="text-lg font-semibold">{{ $judul }}</h3>
                        <ol class="mt-3 list-inside list-decimal space-y-1.5 text-sm text-stone-700">
                            @foreach ($isi as $baris)<li>{!! $baris !!}</li>@endforeach
                        </ol>
                        <label class="mt-4 flex items-start gap-3 text-sm font-semibold">
                            <input type="checkbox" x-model="setuju" class="mt-0.5 h-5 w-5 rounded border-stone-400 text-ink focus:ring-ink">
                            {{ $setuju }}
                        </label>
                        <p class="mt-2 text-xs text-stone-400">Wajib dicentang untuk lanjut ke pembayaran.</p>
                    </div>
                @endforeach
            </section>

            {{-- ============ LANGKAH 4 ============ --}}
            <section x-show="langkah === 4">
                <p class="label-kecil">Pilihan bayar</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <button type="button" @click="opsiBayar = 'dp'" :class="opsiBayar === 'dp' ? 'border-ink bg-cream-100' : 'border-garis'" class="rounded-2xl border p-4 text-left">
                        <span class="block font-semibold" x-text="'DP ' + dpPersenPaket + '%'"></span>
                        <span class="block text-xs text-stone-500" x-text="rupiah(Math.floor((total * dpPersenPaket + 99) / 100)) + ' sekarang, sisanya di toko'"></span>
                    </button>
                    <button type="button" @click="opsiBayar = 'lunas'" :class="opsiBayar === 'lunas' ? 'border-ink bg-cream-100' : 'border-garis'" class="rounded-2xl border p-4 text-left">
                        <span class="block font-semibold">Lunas 100%</span>
                        <span class="block text-xs text-stone-500" x-text="rupiah(total) + ' sekarang, tidak ada sisa'"></span>
                    </button>
                </div>

                <p class="label-kecil mt-6">Metode bayar</p>
                <p class="mt-1 text-xs text-stone-500">Nominal sesuai pilihan di atas.</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <button type="button" @click="metode = 'qris'" :class="metode === 'qris' ? 'border-ink bg-cream-100' : 'border-garis'" class="flex items-center gap-3 rounded-2xl border p-4 text-left">
                        <span :class="metode === 'qris' ? 'border-ink' : 'border-stone-300'" class="grid h-5 w-5 place-items-center rounded-full border-2"><span x-show="metode === 'qris'" class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-hugo-soft"><x-ikon nama="qr"/></span>
                        <span><span class="block font-semibold">QRIS</span><span class="block text-xs text-stone-400">GoPay, OVO, DANA, ShopeePay, m-banking</span></span>
                    </button>
                    <button type="button" @click="metode = 'transfer_bank'" :class="metode === 'transfer_bank' ? 'border-ink bg-cream-100' : 'border-garis'" class="flex items-center gap-3 rounded-2xl border p-4 text-left">
                        <span :class="metode === 'transfer_bank' ? 'border-ink' : 'border-stone-300'" class="grid h-5 w-5 place-items-center rounded-full border-2"><span x-show="metode === 'transfer_bank'" class="h-2.5 w-2.5 rounded-full bg-ink"></span></span>
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-hugo-soft"><x-ikon nama="bank"/></span>
                        <span><span class="block font-semibold">Transfer bank</span><span class="block text-xs text-stone-400">Transfer manual ke rekening Hugo Petshop</span></span>
                    </button>
                </div>

                @include('pelanggan._panel-bayar', ['bayar' => $bayar, 'nominalAlpine' => 'dibayar'])

                <div class="mt-5 flex gap-2 rounded-xl bg-hugo-soft px-4 py-3 text-xs font-medium text-amber-900">
                    <x-ikon nama="jam" class="h-4 w-4"/>
                    Bayar maksimal {{ $bayar['batas_jam'] }} jam setelah reservasi dibuat. Lewat batas, reservasi otomatis dibatalkan dan slot dilepas.
                </div>

                <p class="label-kecil mt-6">Upload bukti bayar</p>
                <label x-data="unggah(3)" @dragover.prevent="seret = true" @dragleave="seret = false" @drop.prevent="lepas($event)"
                       :class="seret ? 'border-ink bg-hugo-soft' : 'border-ink/60 bg-cream-100'"
                       class="mt-3 block cursor-pointer rounded-2xl border border-dashed p-6 text-center">
                    <input type="file" name="bukti" x-ref="berkas" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pilih">
                    <template x-if="!ada">
                        <span>
                            <x-ikon nama="unggah" class="mx-auto h-5 w-5"/>
                            <span class="mt-2 block text-sm font-semibold" x-text="'Klik atau seret screenshot bukti ' + (metode === 'qris' ? 'bayar QRIS' : 'transfer')"></span>
                            <span class="mt-1 block text-xs text-stone-400">JPG / PNG · maks 3 MB</span>
                        </span>
                    </template>
                    <template x-if="ada">
                        <span class="flex items-center gap-3 text-left">
                            <img :src="pratinjau" class="h-14 w-14 rounded-lg object-cover" alt="">
                            <span class="flex-1"><span class="block text-sm font-semibold" x-text="nama"></span><span class="text-xs text-stone-400" x-text="ukuranTeks + ' · siap dikirim'"></span></span>
                            <button type="button" @click.prevent="reset()" class="text-xs font-semibold underline">Ganti</button>
                        </span>
                    </template>
                    <p x-show="galat" class="galat" x-text="galat"></p>
                </label>
                <p class="mt-3 text-xs text-stone-400">Bisa juga upload nanti dari Riwayat. Status "Menunggu Pembayaran" sampai bukti diupload, lalu "Menunggu Verifikasi" sampai admin cek.</p>
            </section>

            {{-- Navigasi --}}
            <p x-show="galatLangkah" x-text="galatLangkah" class="mt-5 rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert"></p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button type="button" x-show="langkah > 1" @click="kembali()" class="btn-garis px-6 py-3 text-base">Kembali <x-ikon nama="panah-kiri" class="h-4 w-4"/></button>
                <template x-if="langkah < 4">
                    <div class="ml-auto flex items-center gap-3">
                        <span class="text-xs text-stone-400" x-text="'Langkah ' + langkah + ' dari ' + (dpNol ? 3 : 4)"></span>
                        <button type="button" @click="lanjut()" :disabled="kirimMemuat" class="btn-kuning px-6 py-3 text-base">
                            <span x-text="langkah === 3 && dpNol ? 'Kirim reservasi' : 'Lanjut'"></span> <x-ikon nama="panah-kanan" class="h-4 w-4"/>
                        </button>
                    </div>
                </template>
                <template x-if="langkah === 4">
                    <div class="flex flex-wrap gap-3">
                        <button type="button" @click="kirim(false)" :disabled="kirimMemuat" class="btn-garis px-6 py-3 text-base">Bayar nanti</button>
                        <button type="button" @click="kirim(true)" :disabled="kirimMemuat" class="btn-kuning px-6 py-3 text-base">Kirim bukti & selesai <x-ikon nama="centang" class="h-4 w-4"/></button>
                    </div>
                </template>
            </div>
        </form>

        {{-- Ringkasan live --}}
        <aside class="kartu p-5 lg:sticky lg:top-24">
            <p class="label-kecil">Ringkasan</p>
            <dl class="mt-3 space-y-2.5 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-stone-500">Layanan</dt><dd class="text-right font-semibold" x-text="layanan === 'pet_hotel' ? 'Pet Hotel' : 'Grooming'"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-stone-500">Anabul</dt><dd class="text-right font-semibold" x-text="pet ? pet.nama + (pet.ras ? ' · ' + pet.ras : '') : '—'"></dd></div>
                <div x-show="tarifDasar" class="flex justify-between gap-3"><dt class="text-stone-500">Tarif dasar</dt><dd class="text-right font-semibold" x-text="tarifDasar"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-stone-500">Paket</dt><dd class="text-right font-semibold" x-text="langkah > 1 ? labelPaket : '—'"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-stone-500" x-text="layanan === 'pet_hotel' ? 'Menginap' : 'Jadwal'"></dt><dd class="text-right font-semibold" x-text="ringkasJadwal"></dd></div>
            </dl>
            <dl class="mt-4 space-y-2.5 border-t border-garis pt-4 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-stone-500">Total</dt><dd class="font-semibold" x-text="total && langkah > 1 ? rupiah(total) : '—'"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-stone-500" x-text="opsiBayar === 'lunas' ? 'Dibayar sekarang (lunas)' : 'DP dibayar sekarang'"></dt><dd class="font-semibold" x-text="total && langkah > 1 ? rupiah(dibayar) : '—'"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-stone-500">Sisa bayar di toko</dt><dd class="font-semibold" x-text="total && langkah > 1 ? rupiah(sisa) : '—'"></dd></div>
            </dl>
            <p x-show="dpNol && langkah > 1" class="mt-4 rounded-xl bg-emerald-50 px-3 py-2 text-xs text-emerald-800">Paket ini tanpa DP: reservasi langsung disetujui setelah dikirim.</p>
        </aside>
    </div>

    {{-- Modal tambah anabul (AJAX, di luar form utama) --}}
    <div x-show="modalPet" x-cloak class="fixed inset-0 z-[60] grid place-items-center overflow-y-auto bg-ink/50 p-4" @keydown.escape.window="modalPet = false">
        <form @submit.prevent="simpanPet($event)" enctype="multipart/form-data" class="w-full max-w-xl rounded-3xl bg-white" @click.outside="modalPet = false">
            @csrf
            <div class="flex items-start justify-between p-6 pb-0">
                <div>
                    <h2 class="text-lg font-semibold">Tambah anabul</h2>
                    <p class="text-xs text-stone-500">Tersimpan ke Anabul Saya dan langsung terpilih di reservasi ini.</p>
                </div>
                <button type="button" @click="modalPet = false" aria-label="Tutup"><x-ikon nama="silang"/></button>
            </div>
            <div class="p-6">
                <p x-show="petGalat.umum" class="mb-3 rounded-xl bg-rose-50 px-4 py-2 text-sm text-rose-800" x-text="petGalat.umum?.[0]"></p>
                @include('pelanggan._form-anabul', ['pet' => null, 'galat' => 'petGalat'])
            </div>
            <div class="flex justify-end gap-2 border-t border-garis p-5">
                <button type="button" @click="modalPet = false" class="btn-garis">Batal</button>
                <button :disabled="petMemuat" class="btn-kuning">Simpan & pilih <x-ikon nama="centang" class="h-4 w-4"/></button>
            </div>
        </form>
    </div>
</div>
@endsection
