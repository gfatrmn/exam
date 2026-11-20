<?php

namespace Database\Seeders;

use App\Models\Peserta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PesertaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Password default universal untuk seluruh peserta seeder
        $defaultPassword = Hash::make('password123');

        $instansiList = [
            'POLINEMA Kota Kediri',
            'Universitas Brawijaya',
            'ITS Surabaya',
            'Universitas Airlangga',
            'UGM Yogyakarta',
            'SMKN 1 Kediri',
            'SMKN 2 Kediri',
            'Universitas Negeri Malang',
            'Institut Teknologi Bandung',
            'Universitas Indonesia',
            'PT Telkom Indonesia',
            'PT Bank Central Asia',
        ];

        $pesertaSampel = [
            [
                'nama' => 'Ghufrofi Fathurrahman',
                'email' => 'tes@gmail.com',
            ],
            ['nama' => 'Budi Pratama'],
            ['nama' => 'Citra Lestari'],
            ['nama' => 'Dewi Wijaya'],
            ['nama' => 'Eko Saputra'],
            ['nama' => 'Fajar Kusuma'],
            ['nama' => 'Gita Hidayat'],
            ['nama' => 'Hadi Nugroho'],
            ['nama' => 'Indah Utomo'],
            ['nama' => 'Joko Wibowo'],
        ];

        foreach ($pesertaSampel as $index => $item) {
            $nomorUrut = str_pad($index + 1, 3, '0', STR_PAD_LEFT);
            $nama = $item['nama'];
            $email = $item['email'] ?? "peserta{$nomorUrut}@pkl-exam.test";

            // Random instansi
            $instansi = $instansiList[array_rand($instansiList)];

            Peserta::updateOrCreate(
                [
                    'nomor_peserta' => "PKL-2026-{$nomorUrut}",
                ],
                [
                    'nama_lengkap' => $nama,
                    'email' => $email,
                    'nomor_telepon' => '0812'.rand(10000000, 99999999),
                    'asal_instansi' => $instansi,
                    'password' => $defaultPassword,
                    'plain_password' => 'password123',
                ]
            );
        }
    }
}
