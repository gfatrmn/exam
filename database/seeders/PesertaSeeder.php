<?php

namespace Database\Seeders;

use App\Models\Peserta;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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

        $namaSampel = [
            'tes', 'Budi Pratama', 'Citra Lestari', 'Dewi Wijaya', 'Eko Saputra',
            'Fajar Kusuma', 'Gita Hidayat', 'Hadi Nugroho', 'Indah Utomo', 'Joko Wibowo',
            'Kurnia Suryani', 'Lestari Firmansyah', 'Muhammad Ramadhan', 'Nurdin Setiawan', 'Oktavia Putri',
            'Putra Mahendra', 'Qori Syahputra', 'Rizky Permana', 'Siti Astuti', 'Tri Hardianto',
            'Utami Suharto', 'Vina Gunawan', 'Wahyu Yuliani', 'Xena Hasanah', 'Yusuf Arifin',
            'Zahra Kurniawan', 'Aditya Budiarto', 'Bagas Purnomo', 'Cahya Susanto', 'Dian Riyadi',
            'Elisa Wahyudi', 'Fikri Kristianto', 'Gilang Prasetyo', 'Hana Suwandi', 'Irfan Trianto',
            'Intan Azhari', 'Kevin Mulyadi', 'Lia Irawan', 'Maya Subagyo', 'Naufal Handoko',
            'Olga Laksana', 'Pratama Sanjaya', 'Rahmat Sudarsono', 'Sari Kurnia', 'Taufik Ananda',
            'Umar Setyawan', 'Vera Pradipta', 'Wilandari Wicaksono', 'Yulia Hermawan', 'Zainal Basuki'
        ];

        foreach ($namaSampel as $index => $nama) {
            $nomorUrut = str_pad($index + 1, 3, '0', STR_PAD_LEFT);
            $slugName = Str::slug($nama, '.');

            // Random instansi
            $instansi = $instansiList[array_rand($instansiList)];

            Peserta::updateOrCreate(
                [
                    'nomor_peserta' => "PKL-2026-{$nomorUrut}",
                ],
                [
                    'nama_lengkap'  => $nama,
                    'email'         => "peserta{$nomorUrut}@pkl-exam.test",
                    'nomor_telepon' => '0812' . rand(10000000, 99999999),
                    'asal_instansi' => $instansi,
                    'password'      => $defaultPassword,
                ]
            );
        }
    }
}
