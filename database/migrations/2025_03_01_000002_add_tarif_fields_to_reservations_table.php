<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Snapshot tarif di reservasi: berat anabul, kategori ukuran (anjing), dan harga satuan yang dipakai.
 * Harga satuan dibekukan saat reservasi dibuat, jadi perubahan harga paket tidak mengubah tagihan lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->decimal('berat_kg', 5, 2)->nullable()->after('umur_berat');
            $table->string('ukuran', 10)->nullable()->after('berat_kg'); // small | medium | large (khusus anjing)
            $table->unsignedInteger('harga_satuan')->nullable()->after('jumlah_malam'); // grooming: per layanan | Pet Hotel: per hari
        });

        // Reservasi lama: harga satuan = harga paket saat ini
        DB::table('reservations')->whereNull('harga_satuan')->update([
            'harga_satuan' => DB::raw('(SELECT services.harga FROM services WHERE services.id = reservations.service_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['berat_kg', 'ukuran', 'harga_satuan']);
        });
    }
};
