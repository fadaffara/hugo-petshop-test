<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Testimoni gaya capture chat WhatsApp. percakapan = [{"dari":"pelanggan|hugo","teks":"..","jam":"09.42"}] */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pemilik', 60);
            $table->string('nama_hewan', 60);
            $table->enum('jenis_hewan', ['kucing', 'anjing']);
            $table->json('percakapan');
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
