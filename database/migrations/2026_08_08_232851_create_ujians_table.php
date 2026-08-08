<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ujians', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->integer('durasi_menit');
            $table->decimal('passing_grade', 5, 2)->default(70.00);
            $table->boolean('acak_soal')->default(true);
            $table->boolean('acak_pilihan')->default(true);
            $table->boolean('tampilkan_hasil')->default(true);
            $table->enum('status', ['draft', 'published', 'finished'])->default('draft');
            $table->timestamp('waktu_mulai')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujians');
    }
};
