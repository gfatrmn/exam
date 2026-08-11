<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Services\ExamService;
use App\Services\ScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
     * Halaman Petunjuk & Aturan Ujian (Welcome Screen)
     */
    public function welcome(Ujian $ujian): View
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        // 1. Otorisasi Keamanan: Cek apakah ujian dipublish & peserta di-assign
        if (!$ujian->is_published) {
            abort(403, 'Ujian ini belum diterbitkan oleh administrator.');
        }

        // Cek atau buat record attempt default
        $attempt = UjianPeserta::firstOrCreate(
            [
                'ujian_id'   => $ujian->id,
                'peserta_id' => $peserta->id,
            ],
            [
                'status' => 'assigned',
            ]
        );

        // Jika peserta sudah pernah submit atau expired, langsung lempar ke halaman selesai
        if (in_array($attempt->status, ['submitted', 'expired'])) {
            return redirect()->route('peserta.ujian.selesai', $ujian->id);
        }

        // Jika peserta sudah 'in_progress', langsung arahkan ke lembar pengerjaan
        if ($attempt->status === 'in_progress') {
            return redirect()->route('peserta.ujian.show', $ujian->id);
        }

        return view('peserta.ujian.welcome', compact('peserta', 'ujian', 'attempt'));
    }

    /**
     * Eksekusi "Mulai Ujian" (Set Expired Time & Generate Soal Acak)
     */
    public function start(Ujian $ujian, Request $request)
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        // Validasi jadwal akses
        $now = now();
        if ($now->lessThan($ujian->waktu_mulai) || $now->greaterThan($ujian->waktu_selesai)) {
            return redirect()->back()->with('error', 'Waktu akses ujian telah habis atau belum dimulai.');
        }

        // Jalankan service pengacak & pembuka timer server
        $this->examService->startExam(
            $peserta,
            $ujian,
            $request->ip(),
            $request->userAgent()
        );

        return redirect()->route('peserta.ujian.show', $ujian->id);
    }
}
