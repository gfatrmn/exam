<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian_pesertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujians')->onDelete('cascade');
            $table->foreignId('peserta_id')->constrained('peserta')->onDelete('cascade');

            // Status Attempt (Section 7.1 PRD)
            $table->enum('status', ['assigned', 'in_progress', 'submitted', 'expired', 'cancelled'])->default('assigned');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('session_token')->nullable();

            // Ringkasan Pelanggaran Anti-Curang
            $table->integer('fullscreen_exit_count')->default(0);
            $table->integer('tab_switch_count')->default(0);
            $table->integer('window_blur_count')->default(0);

            $table->timestamps();

            $table->index(['ujian_id', 'peserta_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_pesertas');
    }
};
