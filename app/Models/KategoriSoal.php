<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriSoal extends Model
{
    use HasFactory;

    protected $table = 'kategori_soals';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'deskripsi',
        'target_peserta',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke Soal
     */
    public function soals(): HasMany
    {
        return $this->hasMany(Soal::class, 'kategori_soal_id');
    }
}
