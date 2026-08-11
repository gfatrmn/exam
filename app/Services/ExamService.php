<?php

namespace App\Services;

use App\Models\Peserta;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\UjianSoal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamService
{
    /**
     * Memulai atau melanjutkan attempt pengerjaan ujian peserta.
     * Mengatur timer server, session lock token, dan mengacak soal & pilihan per attempt.
     */
    public function startExam(Peserta $peserta, Ujian $ujian, string $ipAddress, ?string $userAgent): UjianPeserta
    {
        return DB::transaction(function () use ($peserta, $ujian, $ipAddress, $userAgent) {
            // Locking Record untuk mencegah Race Condition / Multiple Tab Entry
            $attempt = UjianPeserta::where('ujian_id', $ujian->id)
                ->where('peserta_id', $peserta->id)
                ->whereIn('status', ['assigned', 'in_progress'])
                ->lockForUpdate()
                ->first();

            if (!$attempt || $attempt->status === 'assigned') {
                $startedAt = now();
                $expiredAt = $startedAt->copy()->addMinutes($ujian->durasi_menit);

                if (!$attempt) {
                    $attempt = new UjianPeserta();
                    $attempt->ujian_id = $ujian->id;
                    $attempt->peserta_id = $peserta->id;
                }

                $attempt->status = 'in_progress';
                $attempt->started_at = $startedAt;
                $attempt->expired_at = $expiredAt;
                $attempt->last_activity_at = $startedAt;
            }

            // Session Lock & Device Fingerprinting
            $attempt->ip_address = $ipAddress;
            $attempt->user_agent = $userAgent;
            $attempt->session_token = Str::random(40);
            $attempt->save();

            // Generate Susunan Soal Teracak jika belum ada
            $hasQuestions = UjianSoal::where('ujian_peserta_id', $attempt->id)->exists();
            if (!$hasQuestions) {
                $this->generateExamQuestions($attempt, $ujian);
            }

            return $attempt;
        });
    }

    /**
     * Mengacak dan menyimpan ID Soal beserta ID Pilihan Jawabannya
     */
    private function generateExamQuestions(UjianPeserta $attempt, Ujian $ujian): void
    {
        $query = Soal::where('kategori_soal_id', $ujian->kategori_soal_id);

        if ($ujian->is_random_soal) {
            $query->inRandomOrder();
        }

        $soalIds = $query->take($ujian->jumlah_soal)->pluck('id')->values();

        if ($ujian->is_random_soal) {
            $shuffledSoalIds = $soalIds->shuffle()->values();
        } else {
            $shuffledSoalIds = $soalIds;
        }

        // Fetch Soal beserta ID Pilihan Jawabannya (Optimized Eager Loading)
        $soals = Soal::with('pilihanJawabans:id,soal_id')
            ->whereIn('id', $shuffledSoalIds)
            ->get()
            ->keyBy('id');

        $insertBatch = [];
        $now = now();

        foreach ($shuffledSoalIds as $index => $soalId) {
            $soal = $soals->get($soalId);
            if (!$soal) continue;

            $pilihanIds = $soal->pilihanJawabans->pluck('id');

            if ($ujian->is_random_opsi) {
                $pilihanIdsArray = $pilihanIds->shuffle()->values()->toArray();
            } else {
                $pilihanIdsArray = $pilihanIds->values()->toArray();
            }

            $insertBatch[] = [
                'ujian_peserta_id'   => $attempt->id,
                'soal_id'            => $soalId,
                'urutan_soal'        => $index + 1,
                'urutan_pilihan_ids' => json_encode($pilihanIdsArray),
                'created_at'         => $now,
                'updated_at'         => $now,
            ];
        }

        if (!empty($insertBatch)) {
            UjianSoal::insert($insertBatch);
        }
    }
}
