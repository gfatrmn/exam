<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    use HasFactory;

    protected $table = 'soals';

    protected $fillable = [
        'kategori_soal_id',
        'pertanyaan',
        'gambar',
        'pembahasan',
        'bobot_nilai',
    ];

    /**
     * Relasi ke KategoriSoal (Nama Relasi Utama)
     */
    public function kategoriSoal(): BelongsTo
    {
        return $this->belongsTo(KategoriSoal::class, 'kategori_soal_id');
    }

    /**
     * Alias Relasi ke KategoriSoal (Mencegah RelationNotFoundException [kategori])
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriSoal::class, 'kategori_soal_id');
    }

    /**
     * Relasi ke PilihanJawaban (HasMany)
     */
    public function pilihanJawabans(): HasMany
    {
        return $this->hasMany(PilihanJawaban::class, 'soal_id');
    }

    /**
     * Alias Relasi ke PilihanJawaban (Dua Pilihan Naming)
     */
    public function pilihan(): HasMany
    {
        return $this->hasMany(PilihanJawaban::class, 'soal_id');
    }
}
