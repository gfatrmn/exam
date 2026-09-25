<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian_soals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_peserta_id')->constrained('ujian_pesertas')->onDelete('cascade');
            $table->foreignId('soal_id')->constrained('soals')->onDelete('cascade');
            $table->integer('urutan_soal')->default(1);
            $table->json('urutan_pilihan_ids')->nullable(); // Menyimpan acakan [ID_pilihan_1, ID_pilihan_2, ...]
            $table->timestamps();

            $table->unique(['ujian_peserta_id', 'soal_id']);
            $table->unique(['ujian_peserta_id', 'urutan_soal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_soals');
    }
};
