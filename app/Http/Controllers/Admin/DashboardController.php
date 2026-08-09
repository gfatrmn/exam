<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HasilUjian;
use App\Models\Peserta;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Menampilkan data statistik & ringkasan ujian pada dashboard admin.
     * Menggunakan caching Redis pendek (30 detik) untuk menjaga performa server saat load tinggi.
     */
    public function index()
    {
        // 1. Metric Ringkasan (Cached 30 detik untuk efisiensi query DB)
        $stats = Cache::remember('admin_dashboard_stats', 30, function () {
            return [
                'total_peserta'     => Peserta::count(),
                'total_ujian'       => Ujian::count(),
                'ujian_aktif'       => Ujian::where('status', 'published')->count(),
                'peserta_sedang_uji'=> UjianPeserta::where('status', 'in_progress')->count(),
                'total_submitted'   => UjianPeserta::whereIn('status', ['submitted', 'expired'])->count(),
                'rata_rata_nilai'   => round(HasilUjian::avg('nilai') ?? 0, 2),
            ];
        });

        // 2. Daftar Ujian Aktif / Berlangsung
        $activeExams = Ujian::where('status', 'published')
            ->withCount([
                'ujianPesertas as total_assigned',
                'ujianPesertas as total_in_progress' => function ($query) {
                    $query->where('status', 'in_progress');
                },
                'ujianPesertas as total_completed' => function ($query) {
                    $query->whereIn('status', ['submitted', 'expired']);
                }
            ])
            ->latest()
            ->take(5)
            ->get();

        // 3. Aktivitas Peserta & Pelanggaran Terbaru (Real-time monitoring snapshot)
        $recentAttempts = UjianPeserta::with(['peserta:id,nama_lengkap,nomor_peserta', 'ujian:id,judul'])
            ->where('status', 'in_progress')
            ->orderBy('last_activity_at', 'desc')
            ->take(6)
            ->get();

        // 4. Distribution Kelulusan
        $graduationStats = Cache::remember('admin_graduation_stats', 60, function () {
            $lulus = HasilUjian::where('status', 'lulus')->count();
            $tidakLulus = HasilUjian::where('status', 'tidak_lulus')->count();
            $total = $lulus + $tidakLulus;

            return [
                'lulus' => $lulus,
                'tidak_lulus' => $tidakLulus,
                'persentase_lulus' => $total > 0 ? round(($lulus / $total) * 100, 1) : 0,
            ];
        });

        return view('admin.dashboard', compact('stats', 'activeExams', 'recentAttempts', 'graduationStats'));
    }
}
