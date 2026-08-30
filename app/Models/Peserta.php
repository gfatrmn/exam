<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Peserta extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Nama tabel di database (bentuk tunggal sesuai skema MySQL).
     */
    protected $table = 'peserta';

    /**
     * Kolom yang dapat diisi secara mass-assignment.
     */
    protected $fillable = [
        'nomor_peserta',
        'nama_lengkap',
        'email',
        'nomor_telepon',
        'asal_instansi',
        'password',
        'plain_password',
    ];

    /**
     * Kolom yang disembunyikan saat serialisasi (JSON / Array).
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting tipe data otomatis.
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke UjianPeserta (Attempt Ujian Peserta)
     */
    public function ujianPesertas()
    {
        return $this->hasMany(UjianPeserta::class, 'peserta_id');
    }
}
