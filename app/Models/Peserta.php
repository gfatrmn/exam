<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Peserta extends Authenticatable
{
    use Notifiable;

    protected $table = 'pesertas'; // atau 'peserta' sesuai nama tabel Anda

    protected $fillable = [
        'nama_lengkap',
        'nomor_peserta',
        'email',
        'password',
        'asal_instansi',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
