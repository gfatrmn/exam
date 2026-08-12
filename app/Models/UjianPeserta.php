<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UjianPeserta extends Model
{
    use HasFactory;

    protected $table = 'ujian_pesertas';

    protected $fillable = [
        'ujian_id',
        'peserta_id',
        'status',
        'started_at',
        'expired_at',
        'submitted_at',
        'last_activity_at',
        'ip_address',
        'user_agent',
        'session_token',
        'fullscreen_exit_count',
        'tab_switch_count',
        'window_blur_count',
    ];

    protected $casts = [
        'started_at'       => 'datetime',
        'expired_at'       => 'datetime',
        'submitted_at'     => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    /**
     * Relasi ke Ujian
     */
    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    /**
     * Relasi ke Peserta
     */
    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class, 'peserta_id');
    }

    /**
     * Relasi ke Paket Soal Teracak (UjianSoal)
     */
    public function ujianSoals(): HasMany
    {
        return $this->hasMany(UjianSoal::class, 'ujian_peserta_id');
    }

    /**
     * Relasi ke Jawaban Peserta
     */
    public function jawabans(): HasMany
    {
        return $this->hasMany(Jawaban::class, 'ujian_peserta_id');
    }

    /**
     * Alias Relasi Jawaban (Pencegahan Exception Relasi Unidentified)
     */
    public function jawabanDetails(): HasMany
    {
        return $this->jawabans();
    }

    /**
     * Relasi ke Hasil Ujian (Nilai Akhir)
     */
    public function hasilUjian(): HasOne
    {
        return $this->hasOne(HasilUjian::class, 'ujian_peserta_id');
    }
}
