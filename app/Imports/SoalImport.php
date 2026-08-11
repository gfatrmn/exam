<?php

namespace App\Imports;

use App\Models\Soal;
use App\Models\PilihanJawaban;
use App\Models\KategoriSoal;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Row;

class SoalImport implements OnEachRow, WithHeadingRow, WithValidation
{
    /**
     * Memproses setiap baris file Excel dan menyimpan Soal beserta PilihanJawabannya
     */
    public function onRow(Row $row)
    {
        $data = $row->toArray();

        // Cari ID kategori berdasarkan kode kategori (misal: KTG-NOC)
        $kategori = KategoriSoal::where('kode_kategori', trim($data['kode_kategori']))->first();

        if (!$kategori) {
            return; // Lewati jika kode kategori tidak ditemukan
        }

        // 1. Simpan Data Utama Soal
        $soal = Soal::create([
            'kategori_soal_id' => $kategori->id,
            'pertanyaan'       => trim($data['pertanyaan']),
            'pembahasan'       => !empty($data['pembahasan']) ? trim($data['pembahasan']) : null,
            'bobot_nilai'      => !empty($data['bobot_nilai']) ? (int) $data['bobot_nilai'] : 1,
        ]);

        // 2. Kumpulkan Opsi Jawaban (opsi_a s/d opsi_e)
        $opsiKeys = ['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e'];
        $kunciInput = strtolower(trim($data['kunci_jawaban'])); // misal: 'a', 'b', 'c', dst.

        // Peta konversi huruf kunci ke indeks angka
        $hurufKeIndex = [
            'a' => 0,
            'b' => 1,
            'c' => 2,
            'd' => 3,
            'e' => 4,
        ];

        $kunciIndex = $hurufKeIndex[$kunciInput] ?? 0;

        foreach ($opsiKeys as $index => $key) {
            if (!empty($data[$key])) {
                PilihanJawaban::create([
                    'soal_id'          => $soal->id,
                    'teks_pilihan'     => trim($data[$key]),
                    'is_jawaban_benar' => ($index === $kunciIndex),
                ]);
            }
        }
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
