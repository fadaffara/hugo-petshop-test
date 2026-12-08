@use('App\Support\Toko')
@php
    $nav = 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500';
    // [nama, route, pola aktif, ikon SVG, lencana]
    $grup = [
        null => [
            ['Beranda', 'admin.dashboard', 'admin.dashboard', '<path d="M3.5 11 12 4l8.5 7M6 9.5V20h4.5v-5.5h3V20H18V9.5"/>', null],
            ['Reservasi', 'admin.reservasi.index', 'admin.reservasi.*', '<rect x="4" y="4" width="16" height="17" rx="2.5"/><path d="M8 2.5v3M16 2.5v3M8 10h8M8 14h8M8 18h5"/>', $notif ?? 0],
            ['Jadwal & Kuota', 'admin.master.jadwal.index', 'admin.master.jadwal.*', '<rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M8 14h2M12 14h2M16 14h.5M8 17h2M12 17h2"/>', null],
            ['Rapor Perawatan', 'admin.rapor.index', 'admin.rapor.*', '<path d="M7 3.5h7l4 4V20a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1z"/><path d="M14 3.5V8h4M9 13l2 2 4-4"/>', null],
            ['Pelanggan', 'admin.pelanggan.index', 'admin.pelanggan.*', '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20c.6-3.4 3.2-5.5 6.5-5.5s5.9 2.1 6.5 5.5"/><path d="M16 5a3.5 3.5 0 0 1 0 7M18 14.8c1.9.6 3.1 2.4 3.5 5.2"/>', null],
            ['Laporan Rekapitulasi', 'admin.laporan.index', 'admin.laporan.*', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', null],
        ],
        'Konten' => [
            ['Galeri Fasilitas', 'admin.master.galeri.index', ['admin.master.galeri.*', 'admin.master.testimoni.*'], '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><circle cx="9" cy="10" r="2"/><path d="m20.5 16-5-5-8.5 8.5"/>', null],
            ['Paket & Harga', 'admin.master.layanan.index', ['admin.master.layanan.*', 'admin.master.checklist.*'], '<path d="M3.5 12.5V5a1.5 1.5 0 0 1 1.5-1.5h7.5l8 8a1.5 1.5 0 0 1 0 2.1l-6.4 6.4a1.5 1.5 0 0 1-2.1 0z"/><circle cx="8" cy="8" r="1.5"/>', null],
        ],
        'Lainnya' => [
            ['Pengaturan', 'admin.pengaturan.index', 'admin.pengaturan.*', '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>', null],
        ],
    ];
    $admin = auth()->user();
@endphp

<aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'" aria-label="Menu admin"
       class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-stone-200 bg-white transition-transform duration-200 motion-reduce:transition-none lg:translate-x-0">

    <div class="flex h-16 shrink-0 items-center justify-between px-5">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 font-display text-lg font-extrabold tracking-tight text-zinc-900">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-500 text-zinc-900">
                <svg viewBox="0 0 32 32" class="h-5 w-5" fill="currentColor" aria-hidden="true">
                    <ellipse cx="7" cy="14" rx="3" ry="4"/><ellipse cx="13" cy="8" rx="3" ry="4.5"/>
                    <ellipse cx="20" cy="8" rx="3" ry="4.5"/><ellipse cx="26" cy="14" rx="3" ry="4"/>
                    <path d="M16 15c-4.5 0-9 4.2-9 8.2 0 2.6 2 3.8 4.3 3.8 1.6 0 2.9-.8 4.7-.8s3.1.8 4.7.8c2.3 0 4.3-1.2 4.3-3.8C25 19.2 20.5 15 16 15z"/>
                </svg>
            </span>
            <span class="leading-tight">{{ Toko::nama() }}<span class="block text-xs font-semibold text-zinc-500">Admin</span></span>
        </a>
        <button type="button" @click="sidebar = false" aria-label="Tutup menu" class="grid h-9 w-9 place-items-center rounded-xl text-zinc-600 hover:bg-stone-100 lg:hidden">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
        @foreach ($grup as $judulGrup => $menu)
            <div>
                @if ($judulGrup)
                    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-zinc-400">{{ $judulGrup }}</p>
                @endif
                <ul class="space-y-1">
                    @foreach ($menu as [$nama, $rute, $pola, $ikon, $lencana])
                        @php $aktif = request()->routeIs(...(array) $pola); @endphp
                        <li>
                            <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif
                               class="{{ $nav }} {{ $aktif ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-stone-100 hover:text-zinc-900' }}">
                                <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon !!}</svg>
                                <span class="flex-1">{{ $nama }}</span>
                                @if ($lencana)
                                    <span class="rounded-full bg-amber-500 px-2 py-0.5 text-[11px] font-bold text-zinc-900" title="Bukti DP perlu diverifikasi">{{ $lencana }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Profil admin aktif + Keluar --}}
    <div class="shrink-0 border-t border-stone-200 p-3">
        <div class="flex items-center gap-3 rounded-xl bg-cream p-2.5">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-zinc-900 text-sm font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-zinc-900">{{ $admin->name }}</p>
                <p class="truncate text-xs text-zinc-500" title="{{ $admin->email }}">{{ $admin->email }}</p>
            </div>
        </div>
        <div class="mt-2 flex gap-2">
            <a href="{{ route('landing') }}" target="_blank" rel="noopener" class="flex-1 rounded-lg border border-stone-300 px-3 py-1.5 text-center text-xs font-semibold text-zinc-700 hover:bg-stone-50">Situs publik</a>
            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-zinc-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-900 focus-visible:ring-offset-2">Keluar</button>
            </form>
        </div>
    </div>
</aside>
