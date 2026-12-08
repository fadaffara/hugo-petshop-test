<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 20)->unique();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();

            // Data pemilik & hewan
            $table->string('nama_pemilik');
            $table->string('no_wa', 20);
            $table->string('nama_hewan');
            $table->string('jenis_hewan', 20); // kucing | anjing
            $table->string('ras')->nullable();
            $table->string('umur_berat', 100)->nullable();
            $table->json('keluhan_tags')->nullable(); // contoh: ["kutu","jamur","bulu kusut"]
            $table->text('catatan_keluhan')->nullable();
            $table->string('status_vaksin', 30)->default('tidak_tahu'); // lengkap | belum_lengkap | belum_vaksin | tidak_tahu
            $table->text('catatan_groomer')->nullable(); // pesan khusus dari pelanggan untuk groomer/petugas

            // Jadwal
            // Grooming  : tanggal_mulai + jam_slot
            // Penitipan : tanggal_mulai (check-in) + tanggal_selesai (check-out), dihitung per malam
            $table->date('tanggal_mulai');
            $table->time('jam_slot')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->unsignedSmallInteger('jumlah_malam')->default(1);

            // Pembayaran manual
            $table->unsignedInteger('total_biaya')->default(0);
            $table->unsignedInteger('nominal_dp')->default(50000);
            $table->unsignedInteger('sisa_tagihan')->default(0);
            $table->boolean('is_paid')->default(false); // pelunasan sisa tagihan

            $table->enum('status', ['pending_dp', 'confirmed', 'in_progress', 'completed', 'cancelled'])
                ->default('pending_dp');
            $table->timestamp('dp_expires_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'dp_expires_at']);
            $table->index(['tanggal_mulai', 'jam_slot']);
            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
