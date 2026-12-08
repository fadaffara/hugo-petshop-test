<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tarif per ukuran (Pet Hotel anjing: Kecil < 4 kg, Sedang 4-10 kg, Besar > 10 kg)
 * dan daftar fasilitas yang sudah termasuk harga (ditampilkan di kartu paket dan form reservasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedInteger('harga_kecil')->nullable()->after('harga');
            $table->unsignedInteger('harga_sedang')->nullable()->after('harga_kecil');
            $table->unsignedInteger('harga_besar')->nullable()->after('harga_sedang');
            $table->json('fasilitas')->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['harga_kecil', 'harga_sedang', 'harga_besar', 'fasilitas']);
        });
    }
};
