<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriSoal;
use App\Models\Peserta;
use App\Models\Soal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Tampilkan Ringkasan Data Dashboard Admin Seleksi PKL.
     */
    public function index()
    {
        // 1. KPI Cards & Stat Pengerjaan (Menggunakan 1 Query Join & Aggregation)
        $stats = DB::table('peserta')
            ->leftJoin('ujian_pesertas', 'peserta.id', '=', 'ujian_pesertas.peserta_id')
            ->leftJoin('hasil_ujians', 'ujian_pesertas.id', '=', 'hasil_ujians.ujian_peserta_id')
            ->selectRaw("
                COUNT(DISTINCT peserta.id) as total_peserta,
                SUM(CASE WHEN ujian_pesertas.status = 'submitted' THEN 1 ELSE 0 END) as total_selesai,
                SUM(CASE WHEN ujian_pesertas.status = 'in_progress' THEN 1 ELSE 0 END) as total_mengerjakan,
                SUM(CASE WHEN ujian_pesertas.status = 'assigned' OR ujian_pesertas.status IS NULL THEN 1 ELSE 0 END) as total_belum,
                SUM(CASE WHEN hasil_ujians.status = 'lulus' THEN 1 ELSE 0 END) as total_lulus,
                SUM(CASE WHEN hasil_ujians.status = 'tidak_lulus' THEN 1 ELSE 0 END) as total_tidak_lulus,
                AVG(hasil_ujians.nilai) as rata_rata_nilai
            ")
            ->first();

        // Total Bank Soal & Kategori
        $totalSoal = Soal::count();
        $totalKategori = KategoriSoal::where('is_active', true)->count();

        // Hitung Persentase Kelulusan
        $totalSelesai = $stats->total_selesai ?? 0;
        $totalLulus = $stats->total_lulus ?? 0;
        $tingkatKelulusan = $totalSelesai > 0 ? round(($totalLulus / $totalSelesai) * 100, 1) : 0;

        // 2. Top 5 Peserta Nilai Tertinggi (Membaca dari Relasi hasil_ujians)
        $topPeserta = DB::table('hasil_ujians')
            ->join('ujian_pesertas', 'hasil_ujians.ujian_peserta_id', '=', 'ujian_pesertas.id')
            ->join('peserta', 'ujian_pesertas.peserta_id', '=', 'peserta.id')
            ->where('ujian_pesertas.status', 'submitted')
            ->select(
                'peserta.nomor_peserta',
                'peserta.nama_lengkap',
                'peserta.asal_instansi',
                'hasil_ujians.nilai',
                'hasil_ujians.status'
            )
            ->orderByDesc('hasil_ujians.nilai')
            ->orderBy('hasil_ujians.durasi_pengerjaan')
            ->take(5)
            ->get();

        // 3. Distribusi Peserta Berdasarkan Asal Instansi (Top 5 Instansi)
        $distribusiInstansi = Peserta::select('asal_instansi', DB::raw('COUNT(*) as total'))
            ->whereNotNull('asal_instansi')
            ->where('asal_instansi', '!=', '')
            ->groupBy('asal_instansi')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        // 4. Status Akses Ujian Global (Cache System)
        $aksesUjianBuka = Cache::get('sistem_akses_ujian_buka', true);

        return view('admin.dashboard', compact(
            'stats',
            'totalSoal',
            'totalKategori',
            'tingkatKelulusan',
            'topPeserta',
            'distribusiInstansi',
            'aksesUjianBuka'
        ));
    }

    /**
     * Switch On/Off Gerbang Akses Ujian bagi Seluruh Peserta.
     */
    public function toggleUjianAkses(Request $request)
    {
        $currentState = Cache::get('sistem_akses_ujian_buka', true);
        $newState = !$currentState;

        Cache::forever('sistem_akses_ujian_buka', $newState);

        $statusTeks = $newState ? 'DIBUKA' : 'DITUTUP';
        return redirect()->back()->with('success', "Akses pengerjaan ujian secara global berhasil {$statusTeks}.");
    }
}
