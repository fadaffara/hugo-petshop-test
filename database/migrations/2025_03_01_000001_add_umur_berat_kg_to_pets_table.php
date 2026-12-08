<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profil anabul: umur dan berat dipisah. berat_kg menentukan tarif Pet Hotel anjing
 * (Small < 4 kg, Medium 4-10 kg, Large > 10 kg).
 *
 * Kolom lama umur_berat dibiarkan (tidak dipakai lagi) supaya data lama tidak hilang.
 * Isinya dicoba dipecah: "2 tahun, 4 kg" => umur "2 tahun", berat_kg 4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->string('umur', 50)->nullable()->after('ras');
            $table->decimal('berat_kg', 5, 2)->nullable()->after('umur');
        });

        DB::table('pets')->whereNotNull('umur_berat')->orderBy('id')->each(function ($pet) {
            $teks = (string) $pet->umur_berat;
            $berat = null;

            if (preg_match('/(\d+(?:[.,]\d+)?)\s*kg/i', $teks, $m)) {
                $berat = (float) str_replace(',', '.', $m[1]);
                $teks = trim(str_replace($m[0], '', $teks), " ,;-");
            }

            DB::table('pets')->where('id', $pet->id)->update([
                'umur' => $teks !== '' ? mb_substr($teks, 0, 50) : null,
                'berat_kg' => $berat,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['umur', 'berat_kg']);
        });
    }
};
