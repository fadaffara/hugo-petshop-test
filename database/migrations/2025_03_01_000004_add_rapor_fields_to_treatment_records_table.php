<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rapor perawatan: pengamatan terstruktur (bulu & kulit, telinga, mata, kuku, kutu/jamur, perilaku),
 * foto sebelum, foto tambahan, dan waktu rapor dikirim ke pelanggan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treatment_records', function (Blueprint $table) {
            $table->json('pengamatan')->nullable()->after('catatan_fisik_awal');
            $table->string('foto_sebelum')->nullable()->after('saran_perawatan_rumah');
            $table->json('foto_tambahan')->nullable()->after('foto_after');
            $table->timestamp('dikirim_at')->nullable()->after('foto_tambahan');
        });

        // Catatan dari reservasi yang sudah selesai dianggap sudah terkirim ke pelanggan
        DB::table('treatment_records')
            ->whereIn('reservation_id', DB::table('reservations')->where('status', 'completed')->select('id'))
            ->update(['dikirim_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('treatment_records', function (Blueprint $table) {
            $table->dropColumn(['pengamatan', 'foto_sebelum', 'foto_tambahan', 'dikirim_at']);
        });
    }
};
