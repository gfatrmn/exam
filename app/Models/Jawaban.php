<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jawaban extends Model
{
    use HasFactory;

    protected $table = 'jawabans';

    protected $fillable = [
        'ujian_peserta_id',
        'soal_id',
        'pilihan_jawaban_id',
        'is_correct',
        'bobot_diperoleh',
        'is_bookmarked',
        'answered_at',
    ];

    protected $casts = [
        'is_correct'    => 'boolean',
        'is_bookmarked' => 'boolean',
        'answered_at'   => 'datetime',
    ];

    public function ujianPeserta(): BelongsTo
    {
        return $this->belongsTo(UjianPeserta::class, 'ujian_peserta_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }

    public function pilihanJawaban(): BelongsTo
    {
        return $this->belongsTo(PilihanJawaban::class, 'pilihan_jawaban_id');
    }
}
