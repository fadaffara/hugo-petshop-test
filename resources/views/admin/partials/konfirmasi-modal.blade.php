{{-- Modal konfirmasi tunggal untuk semua aksi penting. Dipicu event "minta-konfirmasi". --}}
<div x-data="konfirmasiAksi" @minta-konfirmasi.window="buka($event.detail)" @keydown.escape.window="open && tutup()" x-cloak>
    <div x-show="open" x-transition.opacity.duration.150ms class="fixed inset-0 z-[60] bg-zinc-900/40" aria-hidden="true"></div>

    <div x-show="open" x-transition.opacity.duration.150ms role="alertdialog" aria-modal="true" aria-labelledby="judul-konfirmasi" aria-describedby="pesan-konfirmasi"
         class="fixed inset-0 z-[70] grid place-items-center p-4" @click.self="tutup()">
        <div class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6 shadow-xl">
            <h2 id="judul-konfirmasi" class="text-lg font-bold text-zinc-900" x-text="judul"></h2>
            <p id="pesan-konfirmasi" class="mt-2 text-sm leading-relaxed text-zinc-600" x-text="pesan"></p>

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" x-ref="batal" @click="tutup()"
                        class="rounded-xl border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-zinc-800 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2">
                    Batal
                </button>
                <button type="button" @click="ya()" x-text="tombol"
                        :class="bahaya ? 'bg-rose-600 text-white hover:bg-rose-700' : 'bg-amber-500 text-zinc-900 hover:bg-amber-400'"
                        class="rounded-xl px-5 py-2.5 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2"></button>
            </div>
        </div>
    </div>
</div>
