<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianSoal extends Model
{
    use HasFactory;

    protected $fillable = [
        'ujian_peserta_id',
        'soal_id',
        'urutan_soal',
        'urutan_pilihan_ids',
    ];

    protected $casts = [
        'urutan_pilihan_ids' => 'array',
    ];

    public function ujianPeserta(): BelongsTo
    {
        return $this->belongsTo(UjianPeserta::class);
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class);
    }
}
