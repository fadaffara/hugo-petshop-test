<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Healthy Report Card. Sengaja TANPA suhu tubuh. foto_paths: 1-4 foto, foto pertama = sampul kartu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained('reservations')->cascadeOnDelete();
            $table->string('nama_groomer', 100)->nullable();
            $table->decimal('berat_saat_datang', 5, 2)->nullable();
            $table->string('kondisi_umum', 100)->nullable();
            $table->json('checklist_hasil')->nullable(); // [{"item":"Mandi","ok":true}]
            $table->text('catatan_groomer')->nullable();
            $table->json('foto_paths')->nullable();
            $table->enum('status', ['draft', 'sent'])->default('draft');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_reports');
    }
};
