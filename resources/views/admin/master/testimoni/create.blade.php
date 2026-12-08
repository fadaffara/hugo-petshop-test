@extends('layouts.admin')
@section('judul', 'Tambah testimoni')
@section('content')
    <x-admin.header judul="Tambah testimoni" deskripsi="Masukkan ulasan pelanggan beserta balasan Anda." />
    <div class="mt-6 max-w-2xl rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">
        @include('admin.master.testimoni._form', ['aksi' => route('admin.master.testimoni.store'), 'metode' => 'POST'])
    </div>
@endsection
