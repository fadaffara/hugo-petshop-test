@extends('layouts.admin')
@section('judul', 'Edit paket')
@section('content')
    <x-admin.header judul="Edit paket" deskripsi="Perubahan harga hanya berlaku untuk reservasi berikutnya. Reservasi lama tetap memakai harga saat dipesan." />
    <div class="mt-6 max-w-2xl rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">
        @include('admin.master.layanan._form', ['aksi' => route('admin.master.layanan.update', $service), 'metode' => 'PUT', 'terpakai' => $terpakai])
    </div>
@endsection
