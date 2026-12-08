<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_settings', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe', ['slot_grooming', 'kuota_kandang']);
            $table->time('jam_slot')->nullable();          // diisi untuk slot_grooming
            $table->string('jenis_hewan', 20)->nullable(); // diisi untuk kuota_kandang (kucing / anjing)
            $table->unsignedSmallInteger('kapasitas')->default(1);
            $table->timestamps();

            $table->index(['tipe', 'jam_slot']);
            $table->index(['tipe', 'jenis_hewan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_settings');
    }
};
