<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilihanJawaban extends Model
{
    use HasFactory;

    protected $table = 'pilihan_jawabans';

    protected $fillable = [
        'soal_id',
        'teks_pilihan',
        'is_jawaban_benar',
    ];

    protected $casts = [
        'is_jawaban_benar' => 'boolean',
    ];

    /**
     * Relasi kembali ke Soal
     */
    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }
}
