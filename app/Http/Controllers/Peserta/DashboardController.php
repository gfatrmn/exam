<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        // 1. Ambil seluruh ujian yang PUBLISHED
        $publishedUjians = Ujian::with(['kategori'])
            ->where('is_published', true)
            ->orderBy('waktu_mulai', 'desc')
            ->get();

        // 2. Auto-assign peserta ke ujian published yang belum di-assign (Mencegah data kosong)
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

        // 3. Eager load ujian_pesertas khusus untuk peserta ini
        $ujians = Ujian::with(['kategori', 'ujianPesertas' => function ($query) use ($peserta) {
                $query->where('peserta_id', $peserta->id);
            }])
            ->where('is_published', true)
            ->orderBy('waktu_mulai', 'desc')
            ->get()
            ->map(function ($ujian) {
                $ujian->attempts = $ujian->ujianPesertas;
                $ujian->soals_count = $ujian->jumlah_soal;
                return $ujian;
            });

        return view('peserta.dashboard', compact('peserta', 'ujians'));
    }

    /**
     * Tampilkan Instruksi Ujian
     */
    public function showInstructions(Ujian $ujian): View
    {
        /** @var \App\Models\Peserta $peserta */
        $peserta = Auth::guard('peserta')->user();

        // Pastikan record assignment tersedia
        $attempt = UjianPeserta::firstOrCreate(
            [
                'ujian_id'   => $ujian->id,
                'peserta_id' => $peserta->id,
            ],
            [
                'status' => 'assigned',
            ]
        );

        if (!$ujian->is_published) {
            abort(403, 'Ujian ini belum diterbitkan oleh administrator.');
        }

        return view('peserta.instructions', compact('peserta', 'ujian', 'attempt'));
    }
}
