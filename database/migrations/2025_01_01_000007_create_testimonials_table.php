<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Testimoni bergaya ulasan Google: reviewer, anabul, layanan, rating bintang, isi ulasan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pemilik', 60);
            $table->string('nama_hewan', 60);
            $table->enum('jenis_hewan', ['kucing', 'anjing']);
            $table->enum('layanan', ['grooming', 'pet_hotel']);
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('ulasan');
            $table->string('foto_path')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
