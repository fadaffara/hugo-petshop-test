<?php

use App\Http\Controllers\Api\ApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API (GET saja, JSON)
|--------------------------------------------------------------------------
| Data publik: services, galleries, testimonials.
| Data pribadi (pets, reservations) memakai sesi login: pelanggan hanya melihat datanya sendiri,
| admin melihat semua. Tanpa login -> 401 JSON.
*/
Route::get('services', [ApiController::class, 'services']);
Route::get('galleries', [ApiController::class, 'galleries']);
Route::get('testimonials', [ApiController::class, 'testimonials']);

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('pets', [ApiController::class, 'pets']);
    Route::get('reservations', [ApiController::class, 'reservations']);
});
