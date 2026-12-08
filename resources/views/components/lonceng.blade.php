{{-- Dropdown notifikasi in-app (header Admin & Pelanggan) --}}
@php
    $user = auth()->user();
    $belum = $user->unreadNotifications()->count();
    $daftar = $user->notifications()->latest()->take(8)->get();
    $warna = ['sukses' => 'bg-emerald-500', 'peringatan' => 'bg-amber-500', 'bahaya' => 'bg-rose-600', 'info' => 'bg-blue-500'];
@endphp
<div x-data="{ buka: false, belum: {{ $belum }} }" class="relative" @keydown.escape.window="buka = false" @click.outside="buka = false">
    <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-label="Notifikasi"
            class="relative grid h-10 w-10 place-items-center rounded-full border border-garis bg-white text-ink transition hover:bg-cream-100">
        <x-ikon nama="lonceng" class="h-5 w-5"/>
        <span x-show="belum > 0" x-text="belum > 9 ? '9+' : belum"
              class="absolute -right-0.5 -top-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white ring-2 ring-white"></span>
    </button>

    <div x-show="buka" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-50 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-garis bg-white shadow-kartu">
        <div class="flex items-center justify-between border-b border-garis px-4 py-3">
            <p class="text-sm font-bold">Notifikasi</p>
            <form method="POST" action="{{ route('notifikasi.baca') }}" x-show="belum > 0"
                  @submit.prevent="fetch($el.action, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' }, credentials: 'same-origin' }).then(() => { belum = 0; $root.querySelectorAll('[data-baru]').forEach(e => e.removeAttribute('data-baru')) })">
                @csrf
                <button class="text-xs font-semibold text-stone-500 underline-offset-2 hover:text-ink hover:underline">Tandai semua dibaca</button>
            </form>
        </div>
        <ul class="max-h-96 divide-y divide-garis overflow-y-auto">
            @forelse ($daftar as $n)
                <li>
                    <a href="{{ route('notifikasi.buka', $n->id) }}" @if (! $n->read_at) data-baru @endif
                       class="group flex gap-3 px-4 py-3 hover:bg-cream data-[baru]:bg-hugo-soft/40">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $warna[$n->data['tipe'] ?? 'info'] ?? 'bg-blue-500' }}"></span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink">{{ $n->data['judul'] ?? 'Notifikasi' }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-stone-500">{{ $n->data['pesan'] ?? '' }}</span>
                            <span class="mt-1 block text-[11px] text-stone-400">{{ $n->created_at->locale('id')->diffForHumans() }}</span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-sm text-stone-500">Belum ada notifikasi.</li>
            @endforelse
        </ul>
    </div>
</div>
