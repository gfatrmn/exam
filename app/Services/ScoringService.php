<?php

namespace App\Services;

use App\Models\HasilUjian;
use App\Models\Jawaban;
use App\Models\PilihanJawaban;
use App\Models\Soal;
use App\Models\UjianPeserta;
use Illuminate\Support\Facades\DB;

class ScoringService
{
    /**
     * Auto-Save Jawaban Peserta
     */
    public function saveAnswer(UjianPeserta $attempt, int $soalId, int $pilihanJawabanId): Jawaban
    {
        $pilihan = PilihanJawaban::where('id', $pilihanJawabanId)
            ->where('soal_id', $soalId)
            ->firstOrFail();

        $soal = Soal::findOrFail($soalId);

        $isCorrect = (bool) $pilihan->is_jawaban_benar;
        $bobotDiperoleh = $isCorrect ? ((float) ($soal->bobot_nilai ?? 1.00)) : 0.00;

        $jawaban = Jawaban::updateOrCreate(
            [
                'ujian_peserta_id' => $attempt->id,
                'soal_id'          => $soalId,
            ],
            [
                'pilihan_jawaban_id' => $pilihanJawabanId,
                'is_correct'         => $isCorrect,
                'bobot_diperoleh'    => $bobotDiperoleh,
                'answered_at'        => now(),
            ]
        );

        $attempt->update(['last_activity_at' => now()]);

        return $jawaban;
    }

    /**
     * Toggle Bookmark (Ragu-Ragu)
     */
    public function toggleBookmark(UjianPeserta $attempt, int $soalId): bool
    {
        $jawaban = Jawaban::firstOrCreate(
            [
                'ujian_peserta_id' => $attempt->id,
                'soal_id'          => $soalId,
            ],
            [
                'is_bookmarked' => false,
            ]
        );

        $newBookmarkState = !$jawaban->is_bookmarked;
        $jawaban->update(['is_bookmarked' => $newBookmarkState]);

        return $newBookmarkState;
    }

    /**
     * Submit & Finalisasi Nilai Ujian (Dengan Database Transaction & Lock)
     */
    public function submitExam(UjianPeserta $attempt): HasilUjian
    {
        return DB::transaction(function () use ($attempt) {
            // Lock record attempt untuk mencegah double submit
            $attempt = UjianPeserta::where('id', $attempt->id)->lockForUpdate()->first();

            if ($attempt->status === 'submitted') {
                return HasilUjian::where('ujian_peserta_id', $attempt->id)->firstOrFail();
            }

            $now = now();
            $attempt->status = 'submitted';
            $attempt->submitted_at = $now;
            $attempt->save();

            // Total Soal yang Dialokasikan
            $totalSoal = DB::table('ujian_soals')->where('ujian_peserta_id', $attempt->id)->count();

            // Hitung statistik jawaban dari tabel jawabans
            $statsJawaban = DB::table('jawabans')
                ->where('ujian_peserta_id', $attempt->id)
                ->selectRaw("
                    COUNT(pilihan_jawaban_id) as jumlah_dijawab,
                    SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as jumlah_benar,
                    SUM(CASE WHEN is_correct = 0 AND pilihan_jawaban_id IS NOT NULL THEN 1 ELSE 0 END) as jumlah_salah,
                    SUM(bobot_diperoleh) as total_bobot
                ")
                ->first();

            $jumlahDijawab = $statsJawaban->jumlah_dijawab ?? 0;
            $jumlahBenar   = $statsJawaban->jumlah_benar ?? 0;
            $jumlahSalah   = $statsJawaban->jumlah_salah ?? 0;
            $jumlahKosong  = max(0, $totalSoal - $jumlahDijawab);
            $totalBobot    = $statsJawaban->total_bobot ?? 0;

            // Maksimal Bobot Seluruh Soal Ujian
            $maxBobot = DB::table('ujian_soals')
                ->join('soals', 'ujian_soals.soal_id', '=', 'soals.id')
                ->where('ujian_soals.ujian_peserta_id', $attempt->id)
                ->sum('soals.bobot_nilai');

            if ($maxBobot <= 0) {
                $maxBobot = $totalSoal > 0 ? $totalSoal : 1;
            }

            // Hitung Nilai Akhir (Skala 0 - 100)
            $nilaiAkhir = round(($totalBobot / $maxBobot) * 100, 2);
            $passingGrade = $attempt->ujian->passing_grade ?? 70.00;
            $statusLulus  = $nilaiAkhir >= $passingGrade ? 'lulus' : 'tidak_lulus';
            $durasiDetik  = $now->diffInSeconds($attempt->started_at ?? $now);

            // Simpan Hasil Akhir ke Tabel hasil_ujians
            return HasilUjian::updateOrCreate(
                ['ujian_peserta_id' => $attempt->id],
                [
                    'jumlah_soal'       => $totalSoal,
                    'jumlah_dijawab'    => $jumlahDijawab,
                    'jumlah_benar'      => $jumlahBenar,
                    'jumlah_salah'      => $jumlahSalah,
                    'jumlah_kosong'     => $jumlahKosong,
                    'total_bobot'       => $totalBobot,
                    'nilai'             => $nilaiAkhir,
                    'status'            => $statusLulus,
                    'waktu_mulai'       => $attempt->started_at ?? $now,
                    'waktu_selesai'     => $now,
                    'durasi_pengerjaan' => $durasiDetik,
                ]
            );
        });
    }
}
