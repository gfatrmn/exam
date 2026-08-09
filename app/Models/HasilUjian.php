<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HasilUjian extends Model
{
    use HasFactory;

    protected $table = 'hasil_ujians';

    protected $fillable = [
        'ujian_peserta_id',
        'jumlah_soal',
        'jumlah_dijawab',
        'jumlah_benar',
        'jumlah_salah',
        'jumlah_kosong',
        'total_bobot',
        'nilai',
        'status',
        'waktu_mulai',
        'waktu_selesai',
        'durasi_pengerjaan',
    ];

    /**
     * Relasi ke model UjianPeserta
     */
    public function ujianPeserta()
    {
        return $this->belongsTo(UjianPeserta::class, 'ujian_peserta_id');
    }
}
