<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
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

        // 5. Status Akses Ujian Global & Waktu Freeze (Jika Ada)
        $aksesUjianBuka = (bool) Cache::get('sistem_akses_ujian_buka', true);
        $ditutupPada = Cache::get('sistem_akses_ujian_ditutup_pada');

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
            'aksesUjianBuka',
            'ditutupPada'
        ));
    }

    /**
     * Switch On/Off Gerbang Akses Ujian bagi Seluruh Peserta.
     * Mengimplementasikan fitur Freeze / Pause Waktu Otomatis berkinerja tinggi (Atomic Single Query).
     */
    public function toggleUjianAkses(Request $request): RedirectResponse
    {
        $currentState = (bool) Cache::get('sistem_akses_ujian_buka', true);
        $newState = ! $currentState;

        // 1. Simpan State Baru ke Cache Server (Redis/Database Cache)
        Cache::forever('sistem_akses_ujian_buka', $newState);

        if (! $newState) {
            // =========================================================================
            // AKSI: GERBANG DITUTUP (FREEZE / PAUSE WAKTU UJIAN)
            // =========================================================================
            $nowTimestamp = now()->timestamp;
            Cache::forever('sistem_akses_ujian_ditutup_pada', $nowTimestamp);

            AuditLog::log(
                'ujian.freeze_access',
                'Gerbang akses ujian ditutup secara global oleh Administrator (penghitungan waktu pengerjaan di-freeze sementara).'
            );

            return redirect()->back()->with('warning', 'Akses pengerjaan ujian secara global berhasil DITUTUP. Waktu ujian seluruh peserta saat ini otomatis di-freeze (dihentikan sementara).');
        } else {
            // =========================================================================
            // AKSI: GERBANG DIBUKA KEMBALI (UNFREEZE / RESUME & KOMPENSASI WAKTU OTOMATIS)
            // =========================================================================
            $closedTimestamp = Cache::pull('sistem_akses_ujian_ditutup_pada');
            $affected = 0;
            $durasiTeks = '';

            if ($closedTimestamp) {
                $deltaSeconds = max(0, now()->timestamp - (int) $closedTimestamp);

                // Minimal jeda 3 detik agar tidak memicu update jika tombol hanya diklik on/off instan
                if ($deltaSeconds >= 3) {
                    // ATOMIC SINGLE QUERY UPDATE (PERFORMA TINGGI O(1))
                    // Langsung dieksekusi di level database engine tanpa overhead looping model Eloquent
                    $driver = DB::getDriverName();
                    $dateAddExpr = ($driver === 'sqlite')
                        ? "datetime(expired_at, '+".(int) $deltaSeconds." seconds')"
                        : 'DATE_ADD(expired_at, INTERVAL '.(int) $deltaSeconds.' SECOND)';

                    $affected = DB::table('ujian_pesertas')
                        ->where('status', 'in_progress')
                        ->whereNotNull('expired_at')
                        ->update([
                            'expired_at' => DB::raw($dateAddExpr),
                        ]);

                    if ($deltaSeconds >= 60) {
                        $menit = floor($deltaSeconds / 60);
                        $detik = $deltaSeconds % 60;
                        $durasiTeks = $detik > 0 ? "{$menit} menit {$detik} detik" : "{$menit} menit";
                    } else {
                        $durasiTeks = "{$deltaSeconds} detik";
                    }

                    AuditLog::log(
                        'ujian.resume_access',
                        "Gerbang akses ujian dibuka kembali. Waktu {$affected} peserta aktif otomatis dikompensasikan perpanjangan {$durasiTeks}.",
                        ['delta_seconds' => $deltaSeconds, 'affected_peserta' => $affected]
                    );
                }
            }

            $pesan = 'Akses pengerjaan ujian secara global berhasil DIBUKA KEMBALI.';
            if ($affected > 0 && ! empty($durasiTeks)) {
                $pesan .= " Waktu pengerjaan {$affected} peserta aktif otomatis dikompensasikan perpanjangan selama {$durasiTeks}.";
            }

            return redirect()->back()->with('success', $pesan);
        }
    }
}
