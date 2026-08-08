<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jawabans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_peserta_id')->constrained('ujian_pesertas')->onDelete('cascade');
            $table->foreignId('soal_id')->constrained('soals')->onDelete('cascade');
            $table->foreignId('pilihan_jawaban_id')->nullable()->constrained('pilihan_jawabans')->onDelete('cascade');
            $table->boolean('is_correct')->default(false);
            $table->decimal('bobot_diperoleh', 5, 2)->default(0.00);
            $table->boolean('is_bookmarked')->default(false);
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            // Mencegah duplicate answer untuk attempt yang sama
            $table->unique(['ujian_peserta_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawabans');
    }
};
