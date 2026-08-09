<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ujian extends Model
{
    protected $table = 'ujians';

    protected $fillable = [
        'judul',
        'deskripsi',
        'durasi_menit',
        'passing_grade',
        'acak_soal',
        'acak_pilihan',
        'tampilkan_hasil',
        'status',
        'waktu_mulai',
        'waktu_selesai',
    ];

    protected $casts = [
        'acak_soal' => 'boolean',
        'acak_pilihan' => 'boolean',
        'tampilkan_hasil' => 'boolean',
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
        'passing_grade' => 'decimal:2',
    ];

    // --- TAMBAHKAN RELASI INI ---
    public function ujianPesertas()
    {
        return $this->hasMany(UjianPeserta::class, 'ujian_id');
    }

    public function soals()
    {
        return $this->belongsToMany(Soal::class, 'ujian_soals', 'ujian_id', 'soal_id')
                    ->withPivot('urutan')
                    ->withTimestamps();
    }
}
