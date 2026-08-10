<?php

namespace App\Imports;

use App\Models\Peserta;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class PesertaImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading
{
    public function model(array $row)
    {
        // Generasi nomor peserta otomatis jika kolom di Excel kosong
        $nomorPeserta = !empty($row['nomor_peserta'])
            ? trim($row['nomor_peserta'])
            : 'PKL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        $randomPassword = !empty($row['password']) ? $row['password'] : Str::random(8);

        return new Peserta([
            'nomor_peserta'        => $nomorPeserta,
            'nama_lengkap'         => strip_tags(trim($row['nama_lengkap'])),
            'email'                => strtolower(trim($row['email'])),
            'nomor_telepon'        => !empty($row['nomor_telepon']) ? trim($row['nomor_telepon']) : '-',
            'password'             => Hash::make($randomPassword),
            'asal_instansi'        => !empty($row['asal_instansi']) ? strip_tags(trim($row['asal_instansi'])) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            '*.nama_lengkap' => 'required|string|max:255',
            '*.email'        => 'required|email|unique:peserta,email',
        ];
    }

    // Batch insert 100 row per eksekusi query (Performa Tinggi)
    public function batchSize(): int
    {
        return 100;
    }

    // Membaca per-chunk 100 baris (Hemat Memori RAM)
    public function chunkSize(): int
    {
        return 100;
    }
}
