<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\HasilUjian;
use App\Models\PilihanJawaban;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Services\ExamService;
use App\Services\ScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExamController extends Controller
{
    protected ExamService $examService;
    protected ScoringService $scoringService;

    public function __construct(ExamService $examService, ScoringService $scoringService)
    {
        $this->examService = $examService;
        $this->scoringService = $scoringService;
    }

    /**
     * Halaman Welcome / Konfirmasi Sebelum Ujian
     */
    public function welcome(Ujian $ujian): View|RedirectResponse|Response
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        // 1. Validasi Gerbang Akses Global Admin (Cached)
        $aksesUjianBuka = (bool) Cache::get('sistem_akses_ujian_buka', true);
        if (!$aksesUjianBuka) {
            return response()->view('peserta.ujian.closed', compact('ujian'), 403);
        }

        // 2. Validasi Status Terbit Ujian
        if (!$ujian->is_published) {
            abort(403, 'Ujian ini belum diterbitkan oleh administrator.');
        }

        // 3. Atomik Fetch or Create Record Attempt
        $attempt = UjianPeserta::firstOrCreate(
            [
                'ujian_id'   => $ujian->id,
                'peserta_id' => $peserta->id,
            ],
            [
                'status' => 'assigned',
            ]
        );

        if (in_array($attempt->status, ['submitted', 'expired'])) {
            return redirect()->route('peserta.ujian.selesai', $ujian->id);
        }

        if ($attempt->status === 'in_progress') {
            return redirect()->route('peserta.ujian.show', $ujian->id);
        }

        return view('peserta.ujian.welcome', compact('peserta', 'ujian', 'attempt'));
    }

    /**
     * Memulai Ujian (Set Waktu Mulai & Expired)
     */
    public function start(Ujian $ujian, Request $request): RedirectResponse
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        $aksesUjianBuka = (bool) Cache::get('sistem_akses_ujian_buka', true);
        if (!$aksesUjianBuka || !$ujian->is_published) {
            return redirect()->route('peserta.dashboard')->with('error', 'Akses ujian sedang ditutup.');
        }

        $now = now();
        if ($ujian->waktu_mulai && $now->lessThan($ujian->waktu_mulai)) {
            return redirect()->back()->with('error', 'Waktu pelaksanaan ujian belum dimulai.');
        }

        if ($ujian->waktu_selesai && $now->greaterThan($ujian->waktu_selesai)) {
            return redirect()->back()->with('error', 'Waktu akses ujian telah berakhir.');
        }

        // Mencegah Race Condition saat generate random soal
        DB::transaction(function () use ($peserta, $ujian, $request) {
            $this->examService->startExam(
                $peserta,
                $ujian,
                $request->ip(),
                $request->userAgent()
            );
        });

        return redirect()->route('peserta.ujian.show', $ujian->id);
    }

    /**
     * Lembar Pengerjaan Ujian (CAT Engine Interface)
     */
    public function show(Ujian $ujian): View|RedirectResponse
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        $attempt = UjianPeserta::where('ujian_id', $ujian->id)
            ->where('peserta_id', $peserta->id)
            ->firstOrFail();

        if (in_array($attempt->status, ['submitted', 'expired'])) {
            return redirect()->route('peserta.ujian.selesai', $ujian->id);
        }

        // Auto-Submit Jika Waktu Expired Telah Terlampaui
        if ($attempt->expired_at && now()->greaterThanOrEqualTo($attempt->expired_at)) {
            $this->scoringService->submitExam($attempt);
            return redirect()->route('peserta.ujian.selesai', $ujian->id);
        }

        // High-Performance Eager Loading: Ambil Kolom Spesifik Saja
        $ujianSoals = $attempt->ujianSoals()
            ->with([
                'soal' => function ($q) {
                    $q->select('id', 'pertanyaan', 'gambar');
                },
                'soal.pilihanJawabans' => function ($q) {
                    $q->select('id', 'soal_id', 'teks_pilihan');
                }
            ])
            ->orderBy('urutan_soal', 'asc')
            ->get();

        // 1 Single Lightweight Query untuk Jawaban & Bookmark
        $answersQuery = DB::table('jawabans')
            ->where('ujian_peserta_id', $attempt->id)
            ->select('soal_id', 'pilihan_jawaban_id', 'is_bookmarked')
            ->get();

        $jawabans = $answersQuery->whereNotNull('pilihan_jawaban_id')
            ->pluck('pilihan_jawaban_id', 'soal_id')
            ->toArray();

        $bookmarks = $answersQuery->where('is_bookmarked', 1)
            ->pluck('is_bookmarked', 'soal_id')
            ->toArray();

        return view('peserta.ujian.show', compact('peserta', 'ujian', 'attempt', 'ujianSoals', 'jawabans', 'bookmarks'));
    }

    /**
     * API: Menyimpan Jawaban Peserta (Autosave Via AJAX)
     */
    public function saveAnswer(Ujian $ujian, Request $request): JsonResponse
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        $attempt = UjianPeserta::where('ujian_id', $ujian->id)
            ->where('peserta_id', $peserta->id)
            ->where('status', 'in_progress')
            ->first();

        if (!$attempt) {
            return response()->json(['success' => false, 'message' => 'Sesi ujian telah berakhir.'], 403);
        }

        // Cek Batas Waktu Eksplisit
        if ($attempt->expired_at && now()->greaterThanOrEqualTo($attempt->expired_at)) {
            $this->scoringService->submitExam($attempt);
            return response()->json(['success' => false, 'message' => 'Waktu ujian telah habis.', 'expired' => true], 403);
        }

        // Keamanan Ketat: Memastikan pilihan_jawaban_id BENAR-BENAR milik soal_id yang dikirim
        $validated = $request->validate([
            'soal_id' => 'required|integer|exists:soals,id',
            'pilihan_jawaban_id' => 'required|integer',
        ]);

        $isValidPilihan = PilihanJawaban::where('id', $validated['pilihan_jawaban_id'])
            ->where('soal_id', $validated['soal_id'])
            ->exists();

        if (!$isValidPilihan) {
            return response()->json(['success' => false, 'message' => 'Pilihan jawaban tidak valid untuk soal ini.'], 422);
        }

        $this->scoringService->saveAnswer($attempt, $validated['soal_id'], $validated['pilihan_jawaban_id']);

        return response()->json([
            'success'   => true,
            'message'   => 'Jawaban tersimpan.',
            'timestamp' => now()->format('H:i:s'),
        ]);
    }

    /**
     * API: Tandai Soal / Ragu-Ragu (Bookmark)
     */
    public function toggleBookmark(Ujian $ujian, Request $request): JsonResponse
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        $attempt = UjianPeserta::where('ujian_id', $ujian->id)
            ->where('peserta_id', $peserta->id)
            ->where('status', 'in_progress')
            ->first();

        if (!$attempt) {
            return response()->json(['success' => false, 'message' => 'Sesi ujian tidak aktif.'], 403);
        }

        $validated = $request->validate([
            'soal_id' => 'required|integer|exists:soals,id',
        ]);

        $isBookmarked = $this->scoringService->toggleBookmark($attempt, $validated['soal_id']);

        return response()->json([
            'success'       => true,
            'is_bookmarked' => $isBookmarked,
        ]);
    }

    /**
     * API: Logging Event Kecurangan
     */
    public function logEvent(Ujian $ujian, Request $request): JsonResponse
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        $attempt = UjianPeserta::where('ujian_id', $ujian->id)
            ->where('peserta_id', $peserta->id)
            ->first();

        if ($attempt && $attempt->status === 'in_progress') {
            $eventType = $request->input('event_type', 'tab_switch');

            match ($eventType) {
                'fullscreen_exit' => $attempt->increment('fullscreen_exit_count'),
                'window_blur'     => $attempt->increment('window_blur_count'),
                default           => $attempt->increment('tab_switch_count'),
            };

            $attempt->update(['last_activity_at' => now()]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Submit Akhir Ujian (Kirim Seluruh Jawaban & Hitung Skor)
     */
    public function submit(Ujian $ujian): RedirectResponse
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        // Lock for update mencegah submit ganda serentak
        DB::transaction(function () use ($ujian, $peserta) {
            $attempt = UjianPeserta::where('ujian_id', $ujian->id)
                ->where('peserta_id', $peserta->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($attempt->status !== 'submitted') {
                $this->scoringService->submitExam($attempt);
            }
        });

        return redirect()->route('peserta.ujian.selesai', $ujian->id);
    }

    /**
     * Halaman Ringkasan Hasil / Selesai Ujian
     */
    public function selesai(Ujian $ujian): View
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        // 🛡️ SECURITY GUARD: Wajib Cek Rilis Nilai
        if (!$ujian->tampilkan_nilai) {
            abort(403, 'Hasil dan nilai ujian belum dirilis oleh administrator.');
        }

        $attempt = UjianPeserta::where('ujian_id', $ujian->id)
            ->where('peserta_id', $peserta->id)
            ->firstOrFail();

        $hasil = HasilUjian::where('ujian_peserta_id', $attempt->id)->first();

        return view('peserta.ujian.selesai', compact('peserta', 'ujian', 'attempt', 'hasil'));
    }
}
