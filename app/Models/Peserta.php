<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Peserta extends Authenticatable
{
    use Notifiable;

    // Tambahkan baris ini untuk menimpa penamaan otomatis Laravel
    protected $table = 'peserta';

    protected $fillable = [
        'nomor_peserta',
        'nama_lengkap',
        'email',
        'password',
        'asal_instansi',
        'must_change_password',
        'nomor_telepon'
    ];

    // ... sisa kode model
}
