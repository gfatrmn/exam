<?php

namespace App\Imports;

use App\Models\Soal;
use App\Models\KategoriSoal;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class SoalImport implements ToModel, WithHeadingRow, WithValidation
{
    /**
     * Mengonversi baris Excel menjadi Record Model Soal
     */
    public function model(array $row)
    {
        // Cari ID kategori berdasarkan kode kategori (misal: KTG-NOC)
        $kategori = KategoriSoal::where('kode_kategori', trim($row['kode_kategori']))->first();

        if (!$kategori) {
            return null; // Lewati jika kode kategori tidak ditemukan
        }

        return new Soal([
            'kategori_soal_id' => $kategori->id,
            'pertanyaan'       => trim($row['pertanyaan']),
            'opsi_a'           => trim($row['opsi_a']),
            'opsi_b'           => trim($row['opsi_b']),
            'opsi_c'           => trim($row['opsi_c']),
            'opsi_d'           => trim($row['opsi_d']),
            'opsi_e'           => !empty($row['opsi_e']) ? trim($row['opsi_e']) : null,
            'kunci_jawaban'    => strtolower(trim($row['kunci_jawaban'])),
            'pembahasan'       => !empty($row['pembahasan']) ? trim($row['pembahasan']) : null,
            'bobot_nilai'      => !empty($row['bobot_nilai']) ? (int) $row['bobot_nilai'] : 1,
        ]);
    }

    /**
     * Validasi tiap baris file Excel
     */
    public function rules(): array
    {
        return [
            '*.kode_kategori' => ['required', 'exists:kategori_soals,kode_kategori'],
            '*.pertanyaan'    => ['required', 'string'],
            '*.opsi_a'        => ['required'],
            '*.opsi_b'        => ['required'],
            '*.opsi_c'        => ['required'],
            '*.opsi_d'        => ['required'],
            '*.kunci_jawaban' => ['required', 'in:a,b,c,d,e,A,B,C,D,E'],
        ];
    }
}
