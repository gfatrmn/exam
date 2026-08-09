<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('peserta', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_peserta', 50)->unique();
            $table->string('nama_lengkap');
            $table->string('email')->unique();
            $table->string('nomor_telepon', 20);
            $table->string('asal_instansi')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();

            // Indexing komposit untuk optimalisasi pencarian data (Search Performance)
            $table->index(['nama_lengkap', 'asal_instansi']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('peserta');
    }
};
