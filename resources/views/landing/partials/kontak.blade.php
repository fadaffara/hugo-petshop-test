@use('App\Support\Toko')

<section id="kontak" class="scroll-mt-20 bg-bubble-50 py-20">
    <div class="mx-auto max-w-6xl px-5">
        <h2 class="font-display text-3xl font-extrabold tracking-tight text-lagoon sm:text-4xl">Kontak & lokasi</h2>
        <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink/75">Datang langsung, belanja online, atau konsultasi lewat WhatsApp. Reservasi dan pembayaran DP dilakukan di akun Anda.</p>

        <div class="mt-10 grid gap-8 lg:grid-cols-2">
            <div class="flex flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-lagoon/10">
                <iframe src="{{ Toko::tautan('maps_embed') }}" title="Peta lokasi {{ Toko::nama() }}" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" class="h-72 w-full border-0 bg-bubble sm:h-80"></iframe>
                <div class="flex flex-1 flex-col gap-4 p-6 sm:flex-row sm:items-end sm:justify-between">
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="font-semibold text-ink">Alamat</dt>
                            <dd class="mt-0.5 text-ink/75">{{ Toko::alamat() }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-ink">Jam buka</dt>
                            <dd class="mt-0.5 text-ink/75">{{ Toko::jamBuka() }}</dd>
                        </div>
                    </dl>
                    <a href="{{ Toko::tautan('maps') }}" target="_blank" rel="noopener"
                       class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-lagoon px-5 py-2.5 text-sm font-bold text-white hover:bg-lagoon-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lagoon focus-visible:ring-offset-2">
                        Buka di Google Maps
                    </a>
                </div>
            </div>

            <div>
                @include('landing.partials._tautan-resmi', ['varian' => 'kartu'])
            </div>
        </div>
    </div>
</section>
