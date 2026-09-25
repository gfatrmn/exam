<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_soal_id')->constrained('kategori_soals')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->integer('durasi_menit'); // Durasi pengerjaan dalam menit
            $table->integer('jumlah_soal');  // Jumlah soal yang di-sampling/diambil dari bank soal
            $table->decimal('passing_grade', 5, 2)->default(70.00);
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai');
            $table->boolean('is_random_soal')->default(true);
            $table->boolean('is_random_opsi')->default(true);
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            // Indexing untuk performa query pencarian jadwal ujian aktif
            $table->index(['is_published', 'waktu_mulai', 'waktu_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujians');
    }
};
