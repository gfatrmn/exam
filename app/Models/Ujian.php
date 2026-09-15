<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ujian extends Model
{
    use HasFactory;

    protected $fillable = [
        'kategori_soal_id',
        'judul',
        'deskripsi',
        'durasi_menit',
        'jumlah_soal',
        'passing_grade',
        'waktu_mulai',
        'waktu_selesai',
        'is_random_soal',
        'is_random_opsi',
        'is_published',
        'tampilkan_nilai',
    ];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
        'is_random_soal' => 'boolean',
        'is_random_opsi' => 'boolean',
        'is_published' => 'boolean',
        'tampilkan_nilai' => 'boolean',
        'passing_grade' => 'float',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriSoal::class, 'kategori_soal_id');
    }

    public function ujianPesertas(): HasMany
    {
        return $this->hasMany(UjianPeserta::class, 'ujian_id');
    }
}
