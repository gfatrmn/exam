<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hasil_ujians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_peserta_id')->unique()->constrained('ujian_pesertas')->onDelete('cascade');
            $table->integer('jumlah_soal');
            $table->integer('jumlah_dijawab');
            $table->integer('jumlah_benar');
            $table->integer('jumlah_salah');
            $table->integer('jumlah_kosong');
            $table->decimal('total_bobot', 8, 2);
            $table->decimal('nilai', 5, 2);
            $table->enum('status', ['lulus', 'tidak_lulus']);
            $table->timestamp('waktu_mulai');
            $table->timestamp('waktu_selesai');
            $table->integer('durasi_pengerjaan'); // Dalam hitungan detik
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_ujians');
    }
};
