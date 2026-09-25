<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_soals', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kategori')->unique(); // Misal: KTG-NOC, KTG-TKN
            $table->string('nama_kategori'); // Misal: Ujian NOC, Ujian Teknisi
            $table->text('deskripsi')->nullable();
            $table->enum('target_peserta', ['NOC', 'Teknisi', 'Umum'])->default('Umum');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_soals');
    }
};
