<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    /**
     * Halaman Utama Dashboard Monitoring
     */
    public function index(Request $request): View
    {
        $ujians = Ujian::select('id', 'judul')->latest('id')->get();
        $selectedUjianId = $request->input('ujian_id', $ujians->first()->id ?? null);

        return view('admin.monitoring.index', compact('ujians', 'selectedUjianId'));
    }

    /**
     * Endpoint Polling Data Real-time (AJAX JSON)
     * Optimasi: Agregasi via SQL withCount, Select Kolom Spesifik, & Query Ringan (< 100ms)
     */
    public function fetchData(Request $request): JsonResponse
    {
        $ujianId = $request->input('ujian_id');

        if (!$ujianId) {
            return response()->json(['data' => [], 'summary' => []]);
        }

        // Cache metadata ujian selama 1 menit untuk mengurangi Overhead Query
        $jumlahSoal = Cache::remember("ujian_jumlah_soal_{$ujianId}", 60, function () use ($ujianId) {
            return Ujian::where('id', $ujianId)->value('jumlah_soal') ?? 0;
        });

        // Query Utama: Fetch Attempt + Hitung Jumlah Jawaban Terisi Langsung via SQL
        $attempts = UjianPeserta::query()
            ->select([
                'id',
                'ujian_id',
                'peserta_id',
                'status',
                'fullscreen_exit_count',
                'tab_switch_count',
                'window_blur_count',
                'last_activity_at',
                'ip_address',
            ])
            ->with([
                'peserta' => function ($query) {
                    $query->select('id', 'nomor_peserta', 'nama_lengkap');
                }
            ])
            ->withCount([
                'jawabans as jumlah_dijawab' => function ($query) {
                    $query->whereNotNull('jawaban_terpilih');
                }
            ])
            ->where('ujian_id', $ujianId)
            ->get();

        $data = [];
        $summary = [
            'total_assigned' => 0,
            'in_progress'    => 0,
            'submitted'      => 0,
            'expired'        => 0,
            'cancelled'      => 0,
            'high_violation' => 0,
        ];

        $now = now();

        foreach ($attempts as $attempt) {
            $status = $attempt->status;

            if (isset($summary[$status])) {
                $summary[$status]++;
            } else if ($status === 'assigned') {
                $summary['total_assigned']++;
            }

            $jumlahDijawab = (int) $attempt->jumlah_dijawab;
            $progressPercent = $jumlahSoal > 0
                ? (int) round(($jumlahDijawab / $jumlahSoal) * 100)
                : 0;

            $totalViolations = $attempt->fullscreen_exit_count + $attempt->tab_switch_count + $attempt->window_blur_count;
            if ($totalViolations >= 3) {
                $summary['high_violation']++;
            }

            $lastActivityDiff = $attempt->last_activity_at
                ? $attempt->last_activity_at->diffInSeconds($now)
                : null;

            $data[] = [
                'attempt_id'            => $attempt->id,
                'nomor_peserta'         => $attempt->peserta->nomor_peserta ?? '-',
                'nama_peserta'          => $attempt->peserta->nama_lengkap ?? '-',
                'status'                => $status,
                'jumlah_dijawab'        => $jumlahDijawab,
                'total_soal'            => $jumlahSoal,
                'progress_percent'      => $progressPercent,
                'fullscreen_exit_count' => $attempt->fullscreen_exit_count,
                'tab_switch_count'      => $attempt->tab_switch_count,
                'window_blur_count'     => $attempt->window_blur_count,
                'total_violations'      => $totalViolations,
                'last_activity'         => $lastActivityDiff !== null ? $this->formatDiffText($lastActivityDiff) : '-',
                'is_online'             => $lastActivityDiff !== null && $lastActivityDiff <= 15,
                'ip_address'            => $attempt->ip_address ?? '-',
            ];
        }

        return response()->json([
            'data'    => $data,
            'summary' => $summary,
            'time'    => $now->format('H:i:s'),
        ]);
    }

    /**
     * Action: Reset Attempt Peserta (PRD Section 7.5)
     */
    public function resetAttempt(Request $request, int|string $attemptId): JsonResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan reset attempt wajib diisi untuk kebutuhan audit.',
            'alasan.min'      => 'Alasan minimal 5 karakter.',
        ]);

        $attempt = UjianPeserta::findOrFail((int) $attemptId);
        $adminId = Auth::id() ?? 0;

        DB::transaction(function () use ($attempt, $validated, $adminId) {
            // 1. Batalkan Attempt Lama
            $attempt->update([
                'status' => 'cancelled',
            ]);

            // 2. Buat Attempt Baru Berstatus 'assigned'
            UjianPeserta::create([
                'ujian_id'   => $attempt->ujian_id,
                'peserta_id' => $attempt->peserta_id,
                'status'     => 'assigned',
            ]);

            // 3. Log Aksi Admin ke Audit Log (PRD 7.5)
            Log::info("RESET ATTEMPT: Admin ID {$adminId} mereset attempt ID {$attempt->id} milik Peserta ID {$attempt->peserta_id}. Alasan: " . $validated['alasan']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Attempt peserta berhasil direset. Peserta dapat memulai ulang ujian.',
        ]);
    }

    /**
     * Action: Perpanjang Waktu Ujian (PRD Section 7.5)
     */
    public function extendTime(Request $request, int|string $attemptId): JsonResponse
    {
        $validated = $request->validate([
            'tambahan_menit' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        $attempt = UjianPeserta::findOrFail((int) $attemptId);

        if (!in_array($attempt->status, ['in_progress', 'assigned'])) {
            return response()->json(['success' => false, 'message' => 'Hanya attempt yang sedang berjalan yang dapat diperpanjang.'], 400);
        }

        $currentExpired = $attempt->expired_at ?? now();
        $newExpired = $currentExpired->copy()->addMinutes((int) $validated['tambahan_menit']);

        $attempt->update([
            'expired_at' => $newExpired,
        ]);

        $adminId = Auth::id() ?? 0;
        Log::info("EXTEND TIME: Admin ID {$adminId} menambah {$validated['tambahan_menit']} menit pada attempt ID {$attempt->id}.");

        return response()->json([
            'success' => true,
            'message' => "Waktu pengerjaan berhasil ditambah {$validated['tambahan_menit']} menit.",
        ]);
    }

    private function formatDiffText(int $seconds): string
    {
        if ($seconds < 5) return 'Baru saja';
        if ($seconds < 60) return "{$seconds} dtk lalu";
        $minutes = (int) floor($seconds / 60);
        return "{$minutes} mnt lalu";
    }
}
