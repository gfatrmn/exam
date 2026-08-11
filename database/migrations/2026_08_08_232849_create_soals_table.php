<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('soals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_soal_id')->constrained('kategori_soals')->onDelete('cascade');
            $table->text('pertanyaan');
            $table->string('gambar')->nullable();
            $table->text('pembahasan')->nullable();
            $table->integer('bobot_nilai')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soals');
    }
};
