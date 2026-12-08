<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 5: pelanggan sekarang punya akun. Tabel users dipakai bersama oleh dua role:
 *  - admin    : pemilik/petugas toko, mengakses /admin/*
 *  - customer : pelanggan, mengakses /dashboard/*
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('no_wa', 20)->nullable()->after('email');
            $table->string('role', 20)->default('customer')->after('password');
            $table->index('role');
        });

        // Sebelum migration ini, satu-satunya akun di tabel users adalah akun admin (pelanggan belum punya akun).
        // Default 'customer' akan menjadikan mereka pelanggan dan mengunci admin dari panelnya sendiri,
        // jadi semua akun yang sudah ada dijadikan admin. Akun pelanggan baru dibuat lewat form registrasi.
        DB::table('users')->update(['role' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'no_wa']);
        });
    }
};
