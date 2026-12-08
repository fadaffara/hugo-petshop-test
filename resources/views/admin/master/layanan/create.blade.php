@extends('layouts.admin')
@section('judul', 'Tambah paket')
@section('content')
    <x-admin.header judul="Tambah paket" deskripsi="Paket baru langsung muncul di halaman depan jika statusnya aktif." />
    <div class="mt-6 max-w-2xl rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">
        @include('admin.master.layanan._form', ['aksi' => route('admin.master.layanan.store'), 'metode' => 'POST'])
    </div>
@endsection
