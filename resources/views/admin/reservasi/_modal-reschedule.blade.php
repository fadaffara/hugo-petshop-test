@php
    // "__ID__" diganti id reservasi di sisi JS saat modal dibuka
    $cfgReschedule = [
        'urlUpdate' => route('admin.reservasi.reschedule', '__ID__', false),
        'urlSlot' => route('admin.reservasi.slot', '__ID__', false),
        'urlKandang' => route('admin.reservasi.kandang', '__ID__', false),
        'today' => today()->toDateString(),
        'maxMalam' => (int) config('hugo.booking.maks_malam'),
    ];
    $input = 'mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
    $label = 'block text-sm font-semibold text-zinc-800';
    $err = 'mt-1.5 text-sm font-medium text-rose-700';
@endphp

<div x-data="rescheduleModal(@js($cfgReschedule))" @buka-reschedule.window="buka($event.detail)" @keydown.escape.window="open && tutup()" x-cloak>
    <div x-show="open" x-transition.opacity.duration.150ms class="fixed inset-0 z-40 bg-zinc-900/40" aria-hidden="true"></div>

    <div x-show="open" x-transition.opacity.duration.150ms role="dialog" aria-modal="true" aria-labelledby="judul-reschedule"
         class="fixed inset-0 z-50 grid place-items-center overflow-y-auto p-4" @click.self="tutup()">
        <div class="w-full max-w-lg rounded-2xl border border-stone-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="judul-reschedule" class="text-lg font-bold text-zinc-900">Ubah jadwal</h2>
                    <p class="mt-1 text-sm text-zinc-500">
                        <span class="font-semibold" x-text="r && r.kode"></span>, <span x-text="r && r.hewan"></span>.
                        Jadwal saat ini: <span class="font-semibold" x-text="r && r.label"></span>
                    </p>
                </div>
                <button type="button" @click="tutup()" aria-label="Tutup" class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-zinc-500 hover:bg-stone-100">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <div class="mt-6 space-y-5">
                {{-- Grooming: tanggal + jam --}}
                <div x-show="r && r.kategori === 'grooming'" class="space-y-5">
                    <div>
                        <label for="rs-tanggal" class="{{ $label }}">Tanggal baru</label>
                        <input id="rs-tanggal" type="date" x-model="form.tanggal_mulai" :min="cfg.today" @input="errors.tanggal_mulai = ''" class="{{ $input }}">
                        <p x-show="errors.tanggal_mulai" x-text="errors.tanggal_mulai" class="{{ $err }}" role="alert"></p>
                    </div>

                    <div x-show="form.tanggal_mulai">
                        <p class="{{ $label }}">Jam tersedia</p>
                        <div x-show="slotsLoading" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4" aria-hidden="true">
                            <template x-for="n in 6" :key="n"><div class="h-14 animate-pulse rounded-xl bg-stone-100 motion-reduce:animate-none"></div></template>
                        </div>
                        <div x-show="!slotsLoading && slots.length" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4" role="group" aria-label="Pilihan jam">
                            <template x-for="s in slots" :key="s.jam_slot">
                                <button type="button" :disabled="!s.tersedia" @click="form.jam_slot = s.jam_slot; errors.jam_slot = ''" :aria-pressed="form.jam_slot === s.jam_slot"
                                        class="rounded-xl border-2 px-3 py-2.5 text-center transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2"
                                        :class="!s.tersedia ? 'cursor-not-allowed border-transparent bg-stone-100 text-zinc-400' : (form.jam_slot === s.jam_slot ? 'border-zinc-900 bg-zinc-900 text-white' : 'border-stone-200 bg-white hover:border-zinc-900')">
                                    <span class="block text-base font-bold" x-text="s.jam_slot"></span>
                                    <span class="block text-xs" x-text="s.tersedia ? 'Sisa ' + s.sisa : (s.sisa < 1 ? 'Penuh' : 'Lewat')"></span>
                                </button>
                            </template>
                        </div>
                        <p x-show="!slotsLoading && slotsMsg" x-text="slotsMsg" class="mt-3 rounded-xl bg-stone-100 p-3 text-sm text-zinc-600" role="status"></p>
                        <p x-show="errors.jam_slot" x-text="errors.jam_slot" class="{{ $err }}" role="alert"></p>
                    </div>
                </div>

                {{-- Pet Hotel: check-in + check-out --}}
                <div x-show="r && r.kategori === 'penitipan'" class="space-y-5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="rs-in" class="{{ $label }}">Check-in baru</label>
                            <input id="rs-in" type="date" x-model="form.tanggal_mulai" :min="cfg.today" @input="errors.tanggal_mulai = ''; errors.kuota = ''" class="{{ $input }}">
                            <p x-show="errors.tanggal_mulai" x-text="errors.tanggal_mulai" class="{{ $err }}" role="alert"></p>
                        </div>
                        <div>
                            <label for="rs-out" class="{{ $label }}">Check-out baru</label>
                            <input id="rs-out" type="date" x-model="form.tanggal_selesai" :min="minCheckOut" :max="maxCheckOut" :disabled="!form.tanggal_mulai"
                                   @input="errors.tanggal_selesai = ''; errors.kuota = ''" class="{{ $input }} disabled:bg-stone-100">
                            <p x-show="errors.tanggal_selesai" x-text="errors.tanggal_selesai" class="{{ $err }}" role="alert"></p>
                        </div>
                    </div>

                    <div role="status" aria-live="polite" class="rounded-2xl p-4 text-sm font-medium"
                         :class="{ 'bg-stone-100 text-zinc-600': statusKandang === 'idle' || statusKandang === 'loading', 'bg-emerald-50 text-emerald-800': statusKandang === 'ok', 'bg-rose-50 text-rose-700': statusKandang === 'penuh' }">
                        <span x-show="statusKandang === 'idle'">Pilih check-in dan check-out. Hari check-out tidak dihitung.</span>
                        <span x-show="statusKandang === 'loading'">Memeriksa ketersediaan kandang…</span>
                        <span x-show="statusKandang === 'ok'" x-text="'Kandang tersedia untuk ' + malam + ' hari. Total biaya akan dihitung ulang, DP tetap.'"></span>
                        <span x-show="statusKandang === 'penuh'" x-text="kandang && kandang.pesan"></span>
                    </div>
                    <p x-show="errors.kuota" x-text="errors.kuota" class="{{ $err }}" role="alert"></p>
                </div>

                <p x-show="pesanUmum" x-text="pesanUmum" role="alert" class="rounded-xl bg-rose-50 p-3 text-sm font-medium text-rose-700"></p>
            </div>

            <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" @click="tutup()" :disabled="saving"
                        class="rounded-xl border border-stone-300 px-5 py-2.5 text-sm font-semibold text-zinc-800 hover:bg-stone-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2">
                    Batal
                </button>
                <button type="button" @click="simpan()" :disabled="saving"
                        class="rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-semibold text-zinc-900 hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2">
                    <span x-show="!saving">Simpan jadwal baru</span><span x-show="saving">Menyimpan…</span>
                </button>
            </div>
        </div>
    </div>
</div>
