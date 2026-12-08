@use('App\Support\Toko')

<footer class="bg-lagoon pb-28 pt-14 text-white sm:pb-12">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 md:grid-cols-[1.1fr_0.9fr_1.2fr]">
        <div>
            <p class="font-display text-2xl font-extrabold">{{ Toko::nama() }}</p>
            <p class="mt-2 max-w-xs text-sm leading-relaxed text-white/80">
                Grooming dan Pet Hotel untuk kucing dan anjing, dengan catatan perawatan yang bisa Anda baca.
            </p>
        </div>

        <dl class="space-y-4 text-sm">
            <div>
                <dt class="font-semibold">Alamat</dt>
                <dd class="mt-0.5 text-white/80">{{ Toko::alamat() }}</dd>
            </div>
            <div>
                <dt class="font-semibold">Jam buka</dt>
                <dd class="mt-0.5 text-white/80">{{ Toko::jamBuka() }}</dd>
            </div>
            <div>
                <dt class="font-semibold">WhatsApp konsultasi</dt>
                <dd class="mt-0.5 text-white/80">{{ Toko::telepon() }}</dd>
            </div>
        </dl>

        <div>
            <p class="text-sm font-semibold">Temukan kami</p>
            <div class="mt-3">
                @include('landing.partials._tautan-resmi', ['varian' => 'ringkas'])
            </div>
        </div>
    </div>

    <div class="mx-auto mt-12 max-w-6xl border-t border-white/15 px-5 pt-6 text-xs text-white/70">
        <p>&copy; {{ date('Y') }} {{ Toko::nama() }}</p>
    </div>
</footer>
