<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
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
     * Optimasi: Select Kolom Spesifik & Subquery Count Ringan (< 50ms)
     */
    public function fetchData(Request $request): JsonResponse
    {
        $ujianId = $request->input('ujian_id');

        if (!$ujianId) {
            return response()->json([
                'data'    => [],
                'summary' => [
                    'total_assigned' => 0,
                    'in_progress'    => 0,
                    'submitted'      => 0,
                    'assigned'       => 0,
                    'expired'        => 0,
                    'cancelled'      => 0,
                    'high_violation' => 0,
                ],
                'time' => now()->format('H:i:s'),
            ]);
        }

        // Cache metadata jumlah soal selama 1 menit untuk mengurangi beban query
        $jumlahSoal = Cache::remember("ujian_jumlah_soal_{$ujianId}", 60, function () use ($ujianId) {
            return Ujian::where('id', $ujianId)->value('jumlah_soal') ?? 0;
        });

        // Query Utama: Fetch Attempt & Hitung Jumlah Jawaban via kolom pilihan_jawaban_id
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
                    $query->whereNotNull('pilihan_jawaban_id');
                }
            ])
            ->where('ujian_id', $ujianId)
            ->get();

        $data = [];
        $summary = [
            'total_assigned' => $attempts->count(),
            'in_progress'    => 0,
            'submitted'      => 0,
            'assigned'       => 0,
            'expired'        => 0,
            'cancelled'      => 0,
            'high_violation' => 0,
        ];

        $now = now();

        foreach ($attempts as $attempt) {
            $status = strtolower($attempt->status ?? 'assigned');

            if (array_key_exists($status, $summary)) {
                $summary[$status]++;
            }

            $jumlahDijawab = (int) $attempt->jumlah_dijawab;
            $progressPercent = $jumlahSoal > 0
                ? (int) min(100, round(($jumlahDijawab / $jumlahSoal) * 100))
                : 0;

            $totalViolations = (int) ($attempt->fullscreen_exit_count + $attempt->tab_switch_count + $attempt->window_blur_count);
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
                'fullscreen_exit_count' => (int) $attempt->fullscreen_exit_count,
                'tab_switch_count'      => (int) $attempt->tab_switch_count,
                'window_blur_count'     => (int) $attempt->window_blur_count,
                'total_violations'      => $totalViolations,
                'last_activity'         => $lastActivityDiff !== null ? $this->formatDiffText($lastActivityDiff) : 'Belum Ada Aktivitas',
                'is_online'             => $lastActivityDiff !== null && $lastActivityDiff <= 20,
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
     * Action: Reset Attempt Peserta (Sesuai PRD Section 7.5)[cite: 2]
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
        $ipAddress = $request->ip();

        DB::transaction(function () use ($attempt, $validated, $adminId, $ipAddress) {
            // 1. Ubah status attempt lama menjadi 'cancelled' (Riwayat tetap tersimpan)[cite: 2]
            $attempt->update([
                'status' => 'cancelled',
            ]);

            // 2. Buat record attempt baru berstatus 'assigned'[cite: 2]
            UjianPeserta::create([
                'ujian_id'   => $attempt->ujian_id,
                'peserta_id' => $attempt->peserta_id,
                'status'     => 'assigned',
            ]);

            // 3. Pencatatan Aksi Admin ke Audit Log & System Log (PRD 7.5 & 7.6)[cite: 2]
            try {
                if (class_exists(AuditLog::class)) {
                    AuditLog::create([
                        'user_id'    => $adminId,
                        'action'     => 'RESET_ATTEMPT',
                        'details'    => "Reset attempt ID {$attempt->id} (Peserta ID {$attempt->peserta_id}). Alasan: {$validated['alasan']}",
                        'ip_address' => $ipAddress,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal menyimpan AuditLog DB: " . $e->getMessage());
            }

            Log::info("RESET ATTEMPT: Admin ID {$adminId} mereset attempt ID {$attempt->id} milik Peserta ID {$attempt->peserta_id}. Alasan: " . $validated['alasan']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Attempt peserta berhasil direset. Peserta dapat memulai ulang ujian.',
        ]);
    }

    /**
     * Action: Perpanjang Waktu Ujian (Sesuai PRD Section 7.5)[cite: 2]
     */
    public function extendTime(Request $request, int|string $attemptId): JsonResponse
    {
        $validated = $request->validate([
            'tambahan_menit' => ['required', 'integer', 'min:1', 'max:120'],
        ]);

        $attempt = UjianPeserta::findOrFail((int) $attemptId);

        if (!in_array($attempt->status, ['in_progress', 'assigned'])) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya attempt yang berstatus aktif/berjalan yang dapat diperpanjang.'
            ], 400);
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
