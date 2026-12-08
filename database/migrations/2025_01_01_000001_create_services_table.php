<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['grooming', 'penitipan']);
            $table->string('nama_paket');
            $table->text('deskripsi')->nullable();
            $table->string('jenis_hewan', 20)->default('semua'); // kucing | anjing | semua
            $table->unsignedInteger('harga'); // grooming: per layanan | penitipan: per malam (Rupiah)
            $table->unsignedSmallInteger('durasi_menit')->nullable(); // hanya grooming
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['kategori', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
