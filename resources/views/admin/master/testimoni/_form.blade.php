@use('App\Support\GambarUpload')

<form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="space-y-6" x-data="fotoPerawatan(@js(GambarUpload::url($testimoni->foto_path)))">
    @csrf
    @if ($metode === 'PUT') @method('PUT') @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <x-admin.input name="nama_pemilik" label="Nama pemilik" :value="$testimoni->nama_pemilik" maxlength="100" />
        <x-admin.input name="nama_hewan" label="Nama hewan" :value="$testimoni->nama_hewan" maxlength="80" />
    </div>

    <x-admin.select name="jenis_hewan" label="Jenis hewan" :options="['kucing' => 'Kucing', 'anjing' => 'Anjing']" :value="$testimoni->jenis_hewan" />

    <x-admin.textarea name="pesan_pelanggan" label="Ulasan pelanggan" :value="$testimoni->pesan_pelanggan" :rows="4" maxlength="1000" />
    <x-admin.textarea name="balasan_admin" label="Balasan admin" :value="$testimoni->balasan_admin" :wajib="false" :rows="3" maxlength="1000"
                      hint="Tampil di bawah ulasan di halaman depan." />

    <div>
        <label for="f-foto" class="block text-sm font-semibold text-zinc-900">Foto <span class="font-normal text-zinc-500">(opsional, JPG, PNG, WebP, maks. 5 MB)</span></label>
        <div class="mt-2 flex flex-wrap items-start gap-4">
            <div class="grid h-28 w-28 shrink-0 place-items-center overflow-hidden rounded-2xl bg-stone-50 text-xs text-zinc-500">
                <img x-show="tampil" :src="preview" alt="Pratinjau foto testimoni" class="h-full w-full object-cover">
                <span x-show="!tampil">Belum ada foto</span>
            </div>
            <div class="min-w-0 flex-1 space-y-3">
                <input id="f-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" @change="pilih($event)"
                       class="block w-full text-sm text-zinc-900 file:mr-3 file:rounded-full file:border-0 file:bg-zinc-900 file:px-4 file:py-2 file:text-sm file:font-bold file:text-white hover:file:bg-zinc-900-700">
                @if ($testimoni->foto_path)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="hapus_foto" value="1" x-model="hapus" class="rounded border-stone-400 text-rose-600 focus:ring-rose-500">
                        Hapus foto yang tersimpan
                    </label>
                @endif
            </div>
        </div>
        @error('foto')<p class="mt-1.5 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:justify-end">
        <x-admin.tombol varian="sekunder" :href="route('admin.master.testimoni.index')">Batal</x-admin.tombol>
        <x-admin.tombol varian="primer">Simpan testimoni</x-admin.tombol>
    </div>
</form>
