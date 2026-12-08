@php
    $terpakai = $terpakai ?? 0;
    $terkunci = $terpakai > 0;
    $kolom = 'mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10';
    $label = 'block text-sm font-semibold text-zinc-800';
    $err = 'mt-1.5 text-sm font-medium text-rose-700';
    $fasilitasAwal = old('fasilitas', implode("\n", $service->daftarFasilitas()));
    $fasilitasAwal = is_array($fasilitasAwal) ? implode("\n", $fasilitasAwal) : $fasilitasAwal;
@endphp

<form method="POST" action="{{ $aksi }}" class="space-y-6"
      x-data="{ kategori: @js(old('kategori', $service->kategori)), jenis: @js(old('jenis_hewan', $service->jenis_hewan)) }"
      x-effect="if (kategori === 'penitipan' && jenis === 'semua') jenis = 'kucing'">
    @csrf
    @if ($metode === 'PUT') @method('PUT') @endif

    <div>
        <label for="f-kategori" class="{{ $label }}">Kategori layanan</label>
        @if ($terkunci)
            <input type="hidden" name="kategori" value="{{ $service->kategori }}">
            <select id="f-kategori" disabled class="{{ $kolom }} bg-stone-100 text-zinc-500">
                <option>{{ $service->kategori === 'grooming' ? 'Grooming' : 'Pet Hotel' }}</option>
            </select>
            <p class="mt-1.5 text-xs text-zinc-500">Kategori terkunci karena paket sudah dipakai {{ $terpakai }} reservasi.</p>
        @else
            <select id="f-kategori" name="kategori" x-model="kategori" class="{{ $kolom }}">
                <option value="grooming">Grooming (per layanan)</option>
                <option value="penitipan">Pet Hotel (per hari)</option>
            </select>
        @endif
        @error('kategori')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </div>

    <x-admin.input name="nama_paket" label="Nama paket" :value="$service->nama_paket" maxlength="100" placeholder="Contoh: Cukur Bulu Belum Mandi" />

    <x-admin.textarea name="deskripsi" label="Deskripsi" :value="$service->deskripsi" :wajib="false" :rows="3" maxlength="1000"
                      hint="Tampil di halaman depan dan form reservasi." />

    <div>
        <label for="f-jenis_hewan" class="{{ $label }}">Untuk jenis hewan</label>
        <select id="f-jenis_hewan" name="jenis_hewan" x-model="jenis" class="{{ $kolom }}">
            <option value="semua" :disabled="kategori === 'penitipan'">Kucing dan anjing</option>
            <option value="kucing">Kucing</option>
            <option value="anjing">Anjing</option>
        </select>
        <p x-show="kategori === 'penitipan'" class="mt-1.5 text-xs text-zinc-500">Pet Hotel dibuat terpisah untuk kucing dan anjing, karena kandang dihitung per jenis hewan.</p>
        @error('jenis_hewan')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="f-harga" class="{{ $label }}">
                <span x-text="kategori === 'penitipan' ? 'Harga utama per hari (Rp)' : 'Harga paket (Rp)'">Harga (Rp)</span>
            </label>
            <input id="f-harga" type="number" name="harga" min="0" max="100000000" step="500" inputmode="numeric" value="{{ old('harga', $service->harga) }}" class="{{ $kolom }}">
            <p x-show="kategori === 'penitipan' && jenis === 'anjing'" class="mt-1.5 text-xs text-zinc-500">Dipakai bila berat anjing belum diketahui. Biasanya sama dengan harga Kecil.</p>
            @error('harga')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
        </div>

        <div x-show="kategori === 'grooming'">
            <label for="f-durasi_menit" class="{{ $label }}">Durasi <span class="font-normal text-zinc-500">(menit, opsional)</span></label>
            <input id="f-durasi_menit" type="number" name="durasi_menit" min="5" max="600" step="5" inputmode="numeric" value="{{ old('durasi_menit', $service->durasi_menit) }}" class="{{ $kolom }}">
            @error('durasi_menit')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- Rincian harga per ukuran: Pet Hotel anjing --}}
    <fieldset x-show="kategori === 'penitipan' && jenis === 'anjing'" class="rounded-2xl border border-stone-200 bg-cream p-4">
        <legend class="px-1 text-sm font-bold text-zinc-900">Rincian harga per ukuran (per hari)</legend>
        <p class="text-xs text-zinc-500">Ditentukan dari berat badan anjing di profil anabul pelanggan.</p>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            @foreach (['harga_kecil' => 'Kecil · Small (< 4 kg)', 'harga_sedang' => 'Sedang · Medium (4–10 kg)', 'harga_besar' => 'Besar · Large (> 10 kg)'] as $nama => $teks)
                <div>
                    <label for="f-{{ $nama }}" class="block text-xs font-semibold text-zinc-700">{{ $teks }}</label>
                    <input id="f-{{ $nama }}" type="number" name="{{ $nama }}" min="0" max="100000000" step="500" inputmode="numeric" value="{{ old($nama, $service->{$nama}) }}" placeholder="Rp" class="{{ $kolom }}">
                    @error($nama)<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </fieldset>

    <div>
        <label for="f-fasilitas" class="{{ $label }}">Isi paket / sudah termasuk <span class="font-normal text-zinc-500">(opsional, satu per baris)</span></label>
        <textarea id="f-fasilitas" name="fasilitas" rows="4" class="{{ $kolom }}" placeholder="Tempat makan & minum&#10;Air minum&#10;Update video 1x sehari">{{ $fasilitasAwal }}</textarea>
        @error('fasilitas')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
        @error('fasilitas.*')<p class="{{ $err }}" role="alert">{{ $message }}</p>@enderror
    </div>

    <label class="flex cursor-pointer items-start gap-3 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active)) class="mt-0.5 rounded border-stone-400 text-zinc-900 focus:ring-amber-500">
        <span><span class="font-semibold">Aktif</span><span class="block text-xs text-zinc-500">Paket aktif tampil di halaman depan dan bisa dipilih pelanggan.</span></span>
    </label>

    <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:justify-end">
        <x-ui.tombol varian="garis" :href="route('admin.master.layanan.index')">Batal</x-ui.tombol>
        <x-ui.tombol>Simpan paket</x-ui.tombol>
    </div>
</form>
