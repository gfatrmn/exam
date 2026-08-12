<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriSoal;
use App\Models\Peserta;
use App\Models\Soal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan Ringkasan Data Dashboard Admin Seleksi PKL.
     */
    public function index(): View
    {
        // 1. Total Peserta Unik Terdaftar (Akurat & Cepat)
        $totalPeserta = Peserta::count();

        // 2. Query Aggregation Sesi Penugasan Ujian & Hasil (Single High Performance Query)
        $statsUjian = DB::table('ujian_pesertas')
            ->leftJoin('hasil_ujians', 'ujian_pesertas.id', '=', 'hasil_ujians.ujian_peserta_id')
            ->selectRaw("
                COUNT(ujian_pesertas.id) as total_sesi,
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
        $totalKategori = KategoriSoal::count();

        // Hitung Persentase Kelulusan
        $totalSelesai = $statsUjian->total_selesai ?? 0;
        $totalLulus = $statsUjian->total_lulus ?? 0;
        $tingkatKelulusan = $totalSelesai > 0 ? round(($totalLulus / $totalSelesai) * 100, 1) : 0;

        // Persentase Progress Pengerjaan Sesi
        $totalSesi = $statsUjian->total_sesi ?? 0;
        $persenBelum = $totalSesi > 0 ? round((($statsUjian->total_belum ?? 0) / $totalSesi) * 100, 1) : 0;
        $persenMengerjakan = $totalSesi > 0 ? round((($statsUjian->total_mengerjakan ?? 0) / $totalSesi) * 100, 1) : 0;
        $persenSelesai = $totalSesi > 0 ? round(($totalSelesai / $totalSesi) * 100, 1) : 0;

        // 3. Top 5 Peserta Nilai Tertinggi (Aman dengan Select Spesifik)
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

        // 4. Distribusi Peserta Berdasarkan Asal Instansi (Top 5 Instansi - Safe Query)
        $distribusiInstansi = Peserta::select('asal_instansi', DB::raw('COUNT(id) as total'))
            ->whereNotNull('asal_instansi')
            ->where('asal_instansi', '!=', '')
            ->groupBy('asal_instansi')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        // 5. Status Akses Ujian Global
        $aksesUjianBuka = (bool) Cache::get('sistem_akses_ujian_buka', true);

        return view('admin.dashboard', compact(
            'totalPeserta',
            'statsUjian',
            'totalSoal',
            'totalKategori',
            'tingkatKelulusan',
            'persenBelum',
            'persenMengerjakan',
            'persenSelesai',
            'topPeserta',
            'distribusiInstansi',
            'aksesUjianBuka'
        ));
    }

    /**
     * Switch On/Off Gerbang Akses Ujian bagi Seluruh Peserta.
     */
    public function toggleUjianAkses(Request $request): RedirectResponse
    {
        $currentState = (bool) Cache::get('sistem_akses_ujian_buka', true);
        $newState = !$currentState;

        // Simpan Permanen ke Cache Server
        Cache::forever('sistem_akses_ujian_buka', $newState);

        $statusTeks = $newState ? 'DIBUKA' : 'DITUTUP';
        $alertType = $newState ? 'success' : 'warning';

        return redirect()->back()->with($alertType, "Akses pengerjaan ujian secara global berhasil {$statusTeks}.");
    }
}
