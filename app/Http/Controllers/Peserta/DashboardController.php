<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Halaman Dashboard Utama Peserta Ujian
     */
    public function index(): View
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        // 1. Ambil seluruh ujian yang PUBLISHED (Hanya ambil kolom yang diperlukan)
        $publishedUjians = Ujian::select('id', 'waktu_mulai', 'is_published')
            ->where('is_published', true)
            ->get();

        // 2. Auto-assign peserta ke ujian published yang belum di-assign
        if ($publishedUjians->isNotEmpty()) {
            $assignedUjianIds = UjianPeserta::where('peserta_id', $peserta->id)
                ->pluck('ujian_id')
                ->toArray();

            $missingUjianIds = $publishedUjians->pluck('id')->diff($assignedUjianIds);

            if ($missingUjianIds->isNotEmpty()) {
                $now = now();
                $insertData = [];
                foreach ($missingUjianIds as $ujianId) {
                    $insertData[] = [
                        'ujian_id'   => $ujianId,
                        'peserta_id' => $peserta->id,
                        'status'     => 'assigned',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                UjianPeserta::insert($insertData);
            }
        }

        // 3. Eager load & Urutkan Ujian Berdasarkan Prioritas Status (Multi-level Sorting)
        $ujians = Ujian::with([
                'kategori:id,nama_kategori',
                'ujianPesertas' => function ($query) use ($peserta) {
                    $query->where('peserta_id', $peserta->id)
                          ->with(['hasilUjian:id,ujian_peserta_id,nilai,status,jumlah_soal,jumlah_benar,waktu_selesai,durasi_pengerjaan']);
                }
            ])
            ->where('is_published', true)
            ->get()
            ->map(function ($ujian) {
                $ujian->attempts = $ujian->ujianPesertas;
                $ujian->soals_count = $ujian->jumlah_soal;
                return $ujian;
            })
            // IMPLEMENTASI MULTI-LEVEL SORTING
            ->sortBy(function ($ujian) {
                $attempt = $ujian->attempts->first();
                $status = $attempt->status ?? 'assigned';
                $now = now();
                $waktuMulai = $ujian->waktu_mulai ? \Carbon\Carbon::parse($ujian->waktu_mulai) : null;
                $waktuSelesai = $ujian->waktu_selesai ? \Carbon\Carbon::parse($ujian->waktu_selesai) : null;

                $isBelumMulai = $waktuMulai && $now->lessThan($waktuMulai);
                $isSudahSelesai = $waktuSelesai && $now->greaterThan($waktuSelesai);

                // Priority 1: Sedang Dikerjakan (Urutan 100)
                if ($status === 'in_progress') {
                    return 100;
                }

                // Priority 2: Tersedia / Siap Dikerjakan (Urutan 200)
                if ($status === 'assigned' && !$isBelumMulai && !$isSudahSelesai) {
                    return 200;
                }

                // Priority 3: Belum Dimulai / Jadwal Mendatang (Urutan 300 + Timestamp Waktu Mulai)
                if ($status === 'assigned' && $isBelumMulai) {
                    return 3000000000 + ($waktuMulai ? $waktuMulai->timestamp : 0);
                }

                // Priority 4: Selesai / Submitted (Urutan 400 + Inverse Timestamp Submitted)
                if ($status === 'submitted') {
                    $submittedAt = $attempt->submitted_at ? \Carbon\Carbon::parse($attempt->submitted_at) : $now;
                    return 4000000000 + (2147483647 - $submittedAt->timestamp);
                }

                // Priority 5: Expired / Kadaluarsa (Urutan 500)
                return 5000000000;
            })
            ->values(); // Reset indeks array agar rapi di Blade

        return view('peserta.dashboard', compact('peserta', 'ujians'));
    }

    /**
     * Tampilkan Instruksi Ujian
     */
    public function showInstructions(Ujian $ujian): View
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        if (!$ujian->is_published) {
            abort(403, 'Ujian ini belum diterbitkan oleh administrator.');
        }

        $attempt = UjianPeserta::firstOrCreate(
            [
                'ujian_id'   => $ujian->id,
                'peserta_id' => $peserta->id,
            ],
            [
                'status' => 'assigned',
            ]
        );

        return view('peserta.instructions', compact('peserta', 'ujian', 'attempt'));
    }
}
