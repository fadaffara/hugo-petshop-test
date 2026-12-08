<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reservasi kini dimiliki akun pelanggan, lengkap dengan bukti transfer DP.
 *
 * Kolom nama_pemilik, no_wa, nama_hewan, dst. tetap ada sebagai SALINAN data saat reservasi dibuat
 * (dipakai dashboard admin, PDF, dan laporan). Jadi laporan lama tidak berubah bila pelanggan
 * kemudian mengganti nama hewan atau menghapus profil anabulnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('kode_booking')->constrained('users')->nullOnDelete();
            $table->foreignId('pet_id')->nullable()->after('user_id')->constrained('pets')->nullOnDelete();

            $table->string('bukti_dp_path')->nullable()->after('dp_expires_at');
            $table->timestamp('bukti_dp_uploaded_at')->nullable()->after('bukti_dp_path');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['pet_id']);
            $table->dropColumn(['user_id', 'pet_id', 'bukti_dp_path', 'bukti_dp_uploaded_at']);
        });
    }
};
