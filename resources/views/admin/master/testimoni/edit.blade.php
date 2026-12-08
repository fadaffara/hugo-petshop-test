@extends('layouts.admin')
@section('judul', 'Edit testimoni')
@section('content')
    <x-admin.header judul="Edit atau balas testimoni" deskripsi="Perbarui ulasan, tulis balasan admin, atau ganti foto." />
    <div class="mt-6 max-w-2xl rounded-2xl border border-stone-200 bg-white p-5 sm:p-7">
        @include('admin.master.testimoni._form', ['aksi' => route('admin.master.testimoni.update', $testimoni), 'metode' => 'PUT'])
    </div>
@endsection
