<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengecualian jadwal per tanggal (halaman Jadwal & Kuota):
 *  - jam_slot NULL + tutup = 1   : seluruh tanggal ditutup (libur). Grooming tidak bisa dipesan,
 *                                  Pet Hotel tidak bisa check-in atau check-out di tanggal itu.
 *  - jam_slot terisi            : satu slot grooming pada tanggal itu ditutup (tutup = 1)
 *                                  dan/atau kuotanya diganti (kapasitas) khusus tanggal itu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_closures', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->time('jam_slot')->nullable();
            $table->boolean('tutup')->default(false);
            $table->unsignedSmallInteger('kapasitas')->nullable();
            $table->string('catatan', 150)->nullable();
            $table->timestamps();

            $table->index(['tanggal', 'jam_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_closures');
    }
};
