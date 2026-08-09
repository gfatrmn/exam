<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Soal extends Model
{
    use HasFactory;

    protected $fillable = [
        'kategori_soal_id',
        'pertanyaan',
        'gambar',
        'opsi_a',
        'opsi_b',
        'opsi_c',
        'opsi_d',
        'opsi_e',
        'kunci_jawaban',
        'pembahasan',
        'bobot_nilai',
    ];

    /**
     * Relasi ke Kategori Soal
     */
    public function kategori(): BelongsTo
    {
        return $table->belongsTo(KategoriSoal::class, 'kategori_soal_id');
    }
}
