<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['grooming', 'pet_hotel', 'toko']);
            $table->string('judul', 120);
            $table->string('image_path')->nullable(); // kosong = placeholder SVG
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['kategori', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galleries');
    }
};
