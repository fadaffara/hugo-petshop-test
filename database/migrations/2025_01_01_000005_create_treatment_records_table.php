<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_records', function (Blueprint $table) {
            $table->id();
            // unique() => satu reservasi hanya punya satu catatan perawatan (hasOne)
            $table->foreignId('reservation_id')->unique()->constrained('reservations')->cascadeOnDelete();
            $table->text('catatan_fisik_awal')->nullable();
            $table->json('checklist_selesai')->nullable(); // contoh: ["Mandi dengan shampo", "Potong kuku"]
            $table->text('tindakan_tambahan')->nullable();
            $table->text('catatan_akhir_groomer')->nullable();
            $table->text('saran_perawatan_rumah')->nullable();
            $table->string('foto_after')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_records');
    }
};
