<?php

namespace App\Imports;

use App\Models\Peserta;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class PesertaImport implements ToModel, WithHeadingRow, WithValidation
{
    public function model(array $row)
    {
        // Generasi password acak 8 karakter jika tidak ditentukan di Excel
        $randomPassword = $row['password'] ?? Str::random(8);

        return new Peserta([
            'nomor_peserta'        => $row['nomor_peserta'],
            'nama_lengkap'         => $row['nama_lengkap'],
            'email'                => $row['email'],
            'password'             => Hash::make($randomPassword),
            'asal_instansi'        => $row['asal_instansi'] ?? null,
            'must_change_password' => true,
        ]);
    }

    public function rules(): array
    {
        return [
            '*.nomor_peserta' => 'required|unique:peserta,nomor_peserta',
            '*.nama_lengkap'  => 'required|string|max:255',
            '*.email'         => 'required|email|unique:peserta,email',
        ];
    }
}
