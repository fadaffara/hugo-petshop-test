<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penutupan & override jadwal:
 *  - tutup tanggal      : layanan grooming/pet_hotel/both, jam & jenis_hewan null, tutup = true
 *  - sel grooming       : layanan grooming, jam diisi  -> tutup dan/atau kuota khusus
 *  - sel pet hotel      : layanan pet_hotel, jenis_hewan diisi -> tutup dan/atau kuota khusus
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_closures', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('layanan', ['grooming', 'pet_hotel', 'both']);
            $table->time('jam')->nullable();
            $table->enum('jenis_hewan', ['kucing', 'anjing'])->nullable();
            $table->boolean('tutup')->default(false);
            $table->unsignedSmallInteger('kuota')->nullable();
            $table->string('alasan', 150)->nullable();
            $table->timestamps();

            $table->index(['tanggal', 'layanan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_closures');
    }
};
