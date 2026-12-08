{{--
    Form profil anabul (dipakai create dan edit).
    Variabel: $pet (Pet|null), $aksi (URL), $metode ('POST'|'PUT'), $tombol (teks tombol),
              $kembali (null|'reservasi'), $serviceId (null|int), $batal (URL tombol batal)
--}}
@php
    $pet ??= null;
    $metode ??= 'POST';
    $kembali ??= null;
    $serviceId ??= null;

    $label = 'block text-sm font-semibold text-zinc-800';
    $kolom = 'mt-1.5 block w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
    $kartu = 'flex h-full flex-col justify-center rounded-xl border-2 border-stone-200 bg-white px-4 py-3 text-sm font-semibold text-zinc-800 transition hover:border-zinc-400 peer-checked:border-zinc-900 peer-checked:bg-zinc-900 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-amber-500 peer-focus-visible:ring-offset-2';
    $err = 'mt-1.5 text-sm font-medium text-rose-700';

    $jenisAwal = old('jenis_hewan', $pet?->jenis_hewan);
    $jenisAwal = in_array($jenisAwal, ['kucing', 'anjing'], true) ? $jenisAwal : '';
    $beratAwal = old('berat_kg', $pet?->berat_kg !== null ? rtrim(rtrim(number_format($pet->berat_kg, 2, '.', ''), '0'), '.') : '');
    $vaksinTerpilih = old('status_vaksin', $pet?->status_vaksin ?? 'tidak_tahu');
    $garis = fn (string $f) => $errors->has($f) ? 'border-rose-400' : 'border-stone-300';
@endphp

<form method="POST" action="{{ $aksi }}" class="space-y-6 rounded-2xl border border-stone-200 bg-white p-5 sm:p-7" novalidate
      x-data="{
          jenis: @js($jenisAwal),
          berat: @js((string) $beratAwal),
          get kg() { const n = parseFloat(String(this.berat).replace(',', '.')); return isNaN(n) ? 0 : n; },
          get ukuran() {
              if (this.jenis !== 'anjing' || this.kg <= 0) return '';
              if (this.kg < 4) return 'Small (< 4 kg) · Pet Hotel Rp 40.000 / hari';
              if (this.kg > 10) return 'Large (> 10 kg) · Pet Hotel Rp 80.000 / hari';
              return 'Medium (4–10 kg) · Pet Hotel Rp 60.000 / hari';
          },
      }">
    @csrf
    @if ($metode !== 'POST') @method($metode) @endif

    @if ($kembali)
        <input type="hidden" name="kembali" value="{{ $kembali }}">
        @if ($serviceId)<input type="hidden" name="service_id" value="{{ $serviceId }}">@endif
    @endif

    <div>
        <label for="nama_hewan" class="{{ $label }}">Nama anabul</label>
        <input id="nama_hewan" type="text" name="nama_hewan" value="{{ old('nama_hewan', $pet?->nama_hewan) }}" maxlength="80" required
               autocomplete="off" placeholder="Contoh: Mochi" class="{{ $kolom }} {{ $garis('nama_hewan') }}">
        <p class="mt-1.5 text-xs text-zinc-500">Boleh sama dengan nama anabul lain di akun Anda.</p>
        @error('nama_hewan')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </div>

    <fieldset>
        <legend class="{{ $label }}">Jenis hewan</legend>
        <div class="mt-2 grid grid-cols-2 gap-3">
            @foreach (\App\Models\Pet::JENIS as $kode => $nama)
                <label class="cursor-pointer">
                    <input type="radio" name="jenis_hewan" value="{{ $kode }}" x-model="jenis" class="peer sr-only" @checked($jenisAwal === $kode) required>
                    <span class="{{ $kartu }} text-center">{{ $nama }}</span>
                </label>
            @endforeach
        </div>
        @error('jenis_hewan')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </fieldset>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <label for="berat_kg" class="{{ $label }}">Berat badan (kg)</label>
            <div class="relative">
                <input id="berat_kg" type="text" name="berat_kg" x-model="berat" value="{{ $beratAwal }}" inputmode="decimal" required
                       placeholder="Contoh: 3.5" class="{{ $kolom }} {{ $garis('berat_kg') }} pr-12">
                <span class="pointer-events-none absolute inset-y-0 right-0 mt-1.5 grid place-items-center pr-4 text-sm font-semibold text-zinc-400">kg</span>
            </div>
            <p x-show="ukuran" x-cloak class="mt-1.5 inline-flex rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900" x-text="'Ukuran ' + ukuran"></p>
            <p x-show="jenis === 'anjing' && !ukuran" class="mt-1.5 text-xs text-zinc-500">Untuk anjing, berat menentukan tarif Pet Hotel: &lt; 4 kg Small, 4–10 kg Medium, &gt; 10 kg Large.</p>
            @error('berat_kg')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="umur" class="{{ $label }}">Umur <span class="font-normal text-zinc-500">(opsional)</span></label>
            <input id="umur" type="text" name="umur" value="{{ old('umur', $pet?->umur) }}" maxlength="50"
                   placeholder="Contoh: 2 tahun" class="{{ $kolom }} {{ $garis('umur') }}">
            @error('umur')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="ras" class="{{ $label }}">Ras <span class="font-normal text-zinc-500">(opsional)</span></label>
        <input id="ras" type="text" name="ras" value="{{ old('ras', $pet?->ras) }}" maxlength="100"
               placeholder="Contoh: Persia, Poodle, Domestik" class="{{ $kolom }} {{ $garis('ras') }}">
        @error('ras')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </div>

    <fieldset>
        <legend class="{{ $label }}">Status vaksin</legend>
        <div class="mt-2 grid gap-3 sm:grid-cols-3">
            @foreach (\App\Models\Pet::VAKSIN as $kode => $nama)
                <label class="cursor-pointer">
                    <input type="radio" name="status_vaksin" value="{{ $kode }}" class="peer sr-only" @checked($vaksinTerpilih === $kode) required>
                    <span class="{{ $kartu }}">{{ $nama }}</span>
                </label>
            @endforeach
        </div>
        <p class="mt-1.5 text-xs text-zinc-500">Pet Hotel mensyaratkan vaksin dalam 1 tahun terakhir.</p>
        @error('status_vaksin')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </fieldset>

    <div>
        <label for="catatan_kebiasaan" class="{{ $label }}">Catatan kebiasaan <span class="font-normal text-zinc-500">(opsional)</span></label>
        <textarea id="catatan_kebiasaan" name="catatan_kebiasaan" rows="4" maxlength="1000"
                  placeholder="Contoh: takut suara pengering, alergi makanan tertentu, suka menggigit saat kukunya dipotong."
                  class="{{ $kolom }} {{ $garis('catatan_kebiasaan') }}">{{ old('catatan_kebiasaan', $pet?->catatan_kebiasaan) }}</textarea>
        <p class="mt-1.5 text-xs text-zinc-500">Catatan ini membantu groomer dan petugas penitipan menangani anabul Anda dengan tepat.</p>
        @error('catatan_kebiasaan')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-6 sm:flex-row sm:justify-end">
        <x-ui.tombol varian="garis" :href="$batal">Batal</x-ui.tombol>
        <x-ui.tombol>{{ $tombol }}</x-ui.tombol>
    </div>
</form>
