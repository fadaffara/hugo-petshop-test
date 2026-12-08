<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Support\PesanValidasi;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Validasi untuk form kecil di dalam baris tabel: kegagalan tampil sebagai satu pesan galat di bagian atas halaman. */
trait ValidasiGalat
{
    protected function validasiGalat(Request $request, array $rules, array $attributes = []): array
    {
        $v = Validator::make($request->all(), $rules, PesanValidasi::id(), $attributes);

        if ($v->fails()) {
            throw new HttpResponseException(back()->withInput()->with('galat', $v->errors()->first()));
        }

        return $v->validated();
    }
}
