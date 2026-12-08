<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_hewan', 80);
            $table->enum('jenis_hewan', ['kucing', 'anjing', 'lainnya']);
            $table->string('ras', 100)->nullable();
            $table->string('umur_berat', 100)->nullable();
            $table->enum('status_vaksin', ['sudah', 'belum', 'tidak_tahu'])->default('tidak_tahu');
            $table->text('catatan_kebiasaan')->nullable(); // contoh: takut suara hair dryer, suka menggigit saat kuku dipotong
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
