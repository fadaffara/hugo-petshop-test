<?php

namespace App\Http\Controllers\Dashboard\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Pelanggan hanya boleh membuka data miliknya. Model lain tampil sebagai 404 (bukan 403)
 * supaya orang lain tidak bisa menebak id reservasi atau anabul yang ada.
 */
trait MilikPelanggan
{
    /** @param  Model  $model  Reservation atau Pet (punya kolom user_id) */
    protected function pastikanMilikku(Model $model): void
    {
        abort_unless((int) $model->user_id === (int) auth()->id(), 404);
    }
}
