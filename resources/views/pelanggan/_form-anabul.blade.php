{{-- Isian anabul. $pet (opsional) untuk edit, $galat (string Alpine) untuk modal AJAX. --}}
@php
    $p = $pet ?? null;
    $nilai = fn ($k, $d = null) => old($k, $p?->{$k} ?? $d);
    $pilKelas = 'pil peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-hugo';
@endphp
<div class="flex gap-4">
    <label x-data="unggah(3)" class="relative grid h-[88px] w-[88px] shrink-0 cursor-pointer place-items-center overflow-hidden rounded-full border border-dashed border-ink bg-cream-100 text-center text-[11px] text-stone-600">
        <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="sr-only" x-ref="berkas" @change="pilih">
        <img x-show="pratinjau" :src="pratinjau" class="absolute inset-0 h-full w-full object-cover" alt="">
        @if ($p?->fotoUrl())
            <img x-show="!pratinjau" src="{{ $p->fotoUrl() }}" class="absolute inset-0 h-full w-full object-cover" alt="">
        @else
            <span x-show="!pratinjau"><x-ikon nama="tambah" class="mx-auto h-5 w-5"/>Foto (opsional)</span>
        @endif
    </label>
    <div class="flex-1">
        <label class="label" for="nama_hewan{{ $p?->id }}">Nama anabul</label>
        <input id="nama_hewan{{ $p?->id }}" name="nama_hewan" value="{{ $nilai('nama_hewan') }}" required maxlength="80" placeholder="Contoh: Momo" class="input">
        @isset($galat)<p class="galat" x-show="{{ $galat }}.nama_hewan" x-text="{{ $galat }}.nama_hewan?.[0]"></p>@endisset
    </div>
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <fieldset>
        <legend class="mb-1.5 text-xs text-stone-500">Jenis</legend>
        <div class="flex gap-2">
            @foreach (['anjing' => 'Anjing', 'kucing' => 'Kucing'] as $v => $l)
                <label><input type="radio" name="jenis_hewan" value="{{ $v }}" class="peer sr-only" @checked($nilai('jenis_hewan', 'kucing') === $v)><span class="{{ $pilKelas }}">{{ $l }}</span></label>
            @endforeach
        </div>
    </fieldset>
    <fieldset>
        <legend class="mb-1.5 text-xs text-stone-500">Jenis kelamin</legend>
        <div class="flex gap-2">
            @foreach (['jantan' => 'Jantan', 'betina' => 'Betina'] as $v => $l)
                <label><input type="radio" name="jenis_kelamin" value="{{ $v }}" class="peer sr-only" @checked($nilai('jenis_kelamin', 'jantan') === $v)><span class="{{ $pilKelas }}">{{ $l }}</span></label>
            @endforeach
        </div>
    </fieldset>
</div>

<div class="mt-4 grid gap-3 sm:grid-cols-3">
    <div>
        <label class="label">Ras / breed</label>
        <input name="ras" value="{{ $nilai('ras') }}" maxlength="100" placeholder="Contoh: Persia" class="input">
    </div>
    <div>
        <label class="label">Umur</label>
        <input name="umur" value="{{ $nilai('umur') }}" maxlength="50" placeholder="Contoh: 2 tahun" class="input">
    </div>
    <div>
        <label class="label">Berat (kg)</label>
        <input name="berat_kg" value="{{ $nilai('berat_kg') }}" required inputmode="decimal" placeholder="Contoh: 3,8" class="input">
        @isset($galat)<p class="galat" x-show="{{ $galat }}.berat_kg" x-text="{{ $galat }}.berat_kg?.[0]"></p>@endisset
    </div>
</div>

<fieldset class="mt-4">
    <legend class="mb-1.5 text-sm font-semibold">Status vaksin</legend>
    <div class="flex flex-wrap gap-2">
        @foreach (\App\Models\Pet::VAKSIN as $v => $l)
            <label><input type="radio" name="status_vaksin" value="{{ $v }}" class="peer sr-only" @checked($nilai('status_vaksin', 'sudah_vaksin') === $v)><span class="{{ $pilKelas }}">{{ $l }}</span></label>
        @endforeach
    </div>
</fieldset>

<div class="mt-4">
    <label class="label">Catatan pemilik (opsional)</label>
    <input name="catatan" value="{{ $nilai('catatan') }}" maxlength="500" placeholder="Contoh: alergi sampo, takut suara keras" class="input">
</div>

<p class="mt-4 flex gap-2 rounded-xl bg-cream-100 px-4 py-3 text-xs text-stone-600">
    <x-ikon nama="info" class="h-4 w-4"/>
    Berat menentukan ukuran & harga Pet Hotel anjing (Small &lt; 4 kg · Medium 4–10 kg · Large &gt; 10 kg). Belum vaksin / tidak tahu tetap bisa reservasi Pet Hotel, dengan catatan perlu pertimbangan toko.
</p>
