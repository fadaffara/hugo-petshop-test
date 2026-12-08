@props(['action', 'pesan', 'judul' => 'Hapus data?', 'tombol' => 'Ya, hapus', 'label' => 'Hapus'])
<form method="POST" action="{{ $action }}" {{ $attributes }}
      @submit.prevent="$dispatch('minta-konfirmasi', { judul: @js($judul), pesan: @js($pesan), tombol: @js($tombol), bahaya: true, form: $el })">
    @csrf
    @method('DELETE')
    <x-admin.tombol varian="bahaya" kecil>{{ $label }}</x-admin.tombol>
</form>
