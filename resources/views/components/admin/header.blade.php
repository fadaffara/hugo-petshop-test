@props(['judul', 'deskripsi' => null])
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="font-display text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">{{ $judul }}</h1>
        @if ($deskripsi)
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-zinc-500">{{ $deskripsi }}</p>
        @endif
    </div>
    @isset($aksi)
        <div class="flex shrink-0 flex-wrap gap-2">{{ $aksi }}</div>
    @endisset
</div>
