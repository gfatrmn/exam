<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\HasilUjian;
use App\Models\Ujian;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HasilUjianController extends Controller
{
    /**
     * Menampilkan rekapitulasi hasil & pemeringkatan ujian
     */
    public function index(Request $request)
    {
        $ujians = Ujian::select('id', 'judul', 'passing_grade', 'tampilkan_nilai')
            ->orderBy('created_at', 'desc')
            ->get();

        $selectedUjianId = $request->get('ujian_id', $ujians->first()->id ?? null);
        $search = trim((string) $request->get('search', ''));
        $status = trim((string) $request->get('status', 'semua'));

        if ($request->ajax()) {
            return $this->getRealtimeData($selectedUjianId, $search, $status);
        }

        $currentUjian = $ujians->firstWhere('id', $selectedUjianId);

        return view('admin.hasil.index', compact('ujians', 'selectedUjianId', 'currentUjian'));
    }

    /**
     * Toggle Rilis Nilai Ujian ke Peserta
     */
    public function toggleTampilkanNilai(int|string $id): JsonResponse
    {
        try {
            $ujian = Ujian::findOrFail((int) $id);

            $newStatus = ! $ujian->tampilkan_nilai;
            $ujian->tampilkan_nilai = $newStatus;
            $ujian->save();

            $statusText = $newStatus ? 'dirilis ke peserta' : 'disembunyikan (terkunci)';

            AuditLog::log(
                'ujian.toggle_tampilkan_nilai',
                "Status rilis nilai ujian '{$ujian->judul}' diubah menjadi: ".($newStatus ? 'Dirilis' : 'Terkunci'),
                ['ujian_id' => $ujian->id, 'tampilkan_nilai' => $newStatus]
            );

            return response()->json([
                'success' => true,
                'tampilkan_nilai' => (bool) $newStatus,
                'message' => "Nilai ujian '{$ujian->judul}' berhasil {$statusText}.",
            ]);
        } catch (\Throwable $e) {
            Log::error('ERROR TOGGLE RILIS NILAI: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah status rilis nilai: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * UBAH STATUS KELULUSAN MASSAL / BULK UPDATE (OPTIMIZED WITH SINGLE DB QUERY)
     */
    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:hasil_ujians,id',
            'status' => 'required|in:lulus,tidak_lulus',
        ]);

        try {
            $ids = array_map('intval', $request->ids);
            $status = strtolower($request->status);

            DB::transaction(function () use ($ids, $status) {
                HasilUjian::whereIn('id', $ids)
                    ->update([
                        'status' => $status,
                        'updated_at' => now(),
                    ]);
            });

            $totalUpdated = count($ids);
            $statusLabel = $status === 'lulus' ? 'LULUS' : 'TIDAK LULUS';

            AuditLog::log(
                'hasil.bulk_update_status',
                "Mengubah status kelulusan {$totalUpdated} peserta menjadi ".strtoupper($statusLabel),
                ['count' => $totalUpdated, 'status' => $status]
            );

            return response()->json([
                'success' => true,
                'message' => "Berhasil mengubah status {$totalUpdated} peserta menjadi {$statusLabel}.",
            ]);
        } catch (\Throwable $e) {
            Log::error('ERROR BULK UPDATE HASIL STATUS: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui status peserta secara massal: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fetch Data Realtime via AJAX
     */
    private function getRealtimeData($selectedUjianId, string $search, string $status): JsonResponse
    {
        try {
            if (! $selectedUjianId) {
                return response()->json([
                    'data' => [],
                    'total_peserta' => 0,
                    'total_lulus' => 0,
                    'rata_rata' => '0.0',
                    'passing_grade' => 70,
                    'is_published' => false,
                    'pagination' => '',
                ]);
            }

            $currentUjian = Ujian::select('id', 'passing_grade', 'tampilkan_nilai')->find($selectedUjianId);

            $query = HasilUjian::with([
                'ujianPeserta:id,ujian_id,peserta_id,status,fullscreen_exit_count,tab_switch_count,window_blur_count,started_at,submitted_at',
                'ujianPeserta.peserta:id,nama_lengkap,nomor_peserta,asal_instansi',
                'ujianPeserta.ujian:id,passing_grade,tampilkan_nilai',
            ])
                ->whereHas('ujianPeserta', function ($q) use ($selectedUjianId) {
                    $q->where('ujian_id', $selectedUjianId)
                        ->where('status', 'submitted');
                });

            // Filter status Lulus / Tidak Lulus
            if (in_array(strtolower($status), ['lulus', 'tidak_lulus'])) {
                $query->where('status', strtolower($status));
            }

            // Filtering pencarian aman dari SQL Injection
            if (! empty($search)) {
                $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search);
                $query->whereHas('ujianPeserta.peserta', function ($q) use ($escapedSearch) {
                    $q->where('nama_lengkap', 'like', "%{$escapedSearch}%")
                        ->orWhere('nomor_peserta', 'like', "%{$escapedSearch}%")
                        ->orWhere('asal_instansi', 'like', "%{$escapedSearch}%");
                });
            }

            // Agregasi Ringan Single Query Database
            $stats = (clone $query)->selectRaw("
                COUNT(id) as total_peserta,
                SUM(CASE WHEN LOWER(status) = 'lulus' THEN 1 ELSE 0 END) as total_lulus,
                AVG(nilai) as rata_rata
            ")->first();

            $totalPeserta = (int) ($stats->total_peserta ?? 0);
            $totalLulus = (int) ($stats->total_lulus ?? 0);
            $rataRataNilai = number_format((float) ($stats->rata_rata ?? 0), 1, '.', '');

            $hasil = $query->orderBy('nilai', 'desc')
                ->orderBy('durasi_pengerjaan', 'asc')
                ->paginate(15);

            $currentPage = $hasil->currentPage();
            $perPage = $hasil->perPage();

            $formattedData = collect($hasil->items())->map(function ($item, $index) use ($currentPage, $perPage) {
                $peserta = $item->ujianPeserta->peserta ?? null;
                $ujianPeserta = $item->ujianPeserta ?? null;

                $rank = (($currentPage - 1) * $perPage) + $index + 1;
                $isLulus = strtolower($item->status ?? '') === 'lulus';

                $totalPelanggaran = 0;
                if ($ujianPeserta) {
                    $totalPelanggaran = (int) ($ujianPeserta->fullscreen_exit_count ?? 0)
                        + (int) ($ujianPeserta->tab_switch_count ?? 0)
                        + (int) ($ujianPeserta->window_blur_count ?? 0);
                }

                // Hitung Durasi Akurat
                $waktuMulai = $item->waktu_mulai ?? ($ujianPeserta->started_at ?? null);
                $waktuSelesai = $item->waktu_selesai ?? ($ujianPeserta->submitted_at ?? null);

                if ($waktuMulai && $waktuSelesai) {
                    $start = Carbon::parse($waktuMulai);
                    $end = Carbon::parse($waktuSelesai);
                    $totalDetik = abs((int) $start->diffInSeconds($end));
                } else {
                    $totalDetik = abs((int) ($item->durasi_pengerjaan ?? 0));
                }

                $menit = floor($totalDetik / 60);
                $detik = $totalDetik % 60;
                $formattedDurasi = "{$menit} mnt {$detik} dtk";

                return [
                    'id' => $item->id,
                    'rank' => $rank,
                    'nama' => e($peserta->nama_lengkap ?? 'Peserta'),
                    'nomor' => e($peserta->nomor_peserta ?? '-'),
                    'instansi' => e($peserta->asal_instansi ?? 'Umum'),
                    'jumlah_benar' => (int) $item->jumlah_benar,
                    'jumlah_salah' => (int) $item->jumlah_salah,
                    'jumlah_kosong' => (int) $item->jumlah_kosong,
                    'total_pelanggaran' => $totalPelanggaran,
                    'detail_pelanggaran' => [
                        'exit_fullscreen' => (int) ($ujianPeserta->fullscreen_exit_count ?? 0),
                        'tab_switch' => (int) ($ujianPeserta->tab_switch_count ?? 0),
                        'window_blur' => (int) ($ujianPeserta->window_blur_count ?? 0),
                    ],
                    'nilai' => number_format((float) $item->nilai, 1, '.', ''),
                    'status' => strtolower($item->status ?? 'tidak_lulus'),
                    'is_lulus' => $isLulus,
                    'durasi' => $formattedDurasi,
                    'detail_url' => route('admin.hasil.show', $item->id),
                ];
            });

            return response()->json([
                'data' => $formattedData,
                'total_peserta' => $totalPeserta,
                'total_lulus' => $totalLulus,
                'rata_rata' => $rataRataNilai,
                'passing_grade' => number_format((float) ($currentUjian->passing_grade ?? 70), 0),
                'is_published' => (bool) ($currentUjian->tampilkan_nilai ?? false),
                'pagination' => (string) $hasil->links(),
            ]);
        } catch (\Throwable $e) {
            Log::error('ERROR FETCH REALTIME HASIL UJIAN: '.$e->getMessage());

            return response()->json([
                'error' => true,
                'message' => 'Gagal mengambil data hasil ujian: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detail Lembar Jawaban Peserta
     */
    public function show(int|string $id, Request $request)
    {
        $attempt = HasilUjian::with([
            'ujianPeserta.peserta',
            'ujianPeserta.ujian:id,judul,passing_grade,durasi_menit,tampilkan_nilai',
            'ujianPeserta.jawabans.soal.pilihanJawabans',
            'ujianPeserta.jawabans.pilihanJawaban',
        ])->findOrFail($id);

        $pesertaId = $attempt->ujianPeserta->peserta_id;

        $riwayatUjianPeserta = HasilUjian::with('ujianPeserta.ujian:id,judul')
            ->whereHas('ujianPeserta', function ($q) use ($pesertaId) {
                $q->where('peserta_id', $pesertaId)
                    ->where('status', 'submitted');
            })
            ->orderByDesc('created_at')
            ->get();

        $targetHasilId = $request->get('hasil_id', $attempt->id);

        if ($targetHasilId != $attempt->id) {
            $attempt = HasilUjian::with([
                'ujianPeserta.peserta',
                'ujianPeserta.ujian:id,judul,passing_grade,durasi_menit,tampilkan_nilai',
                'ujianPeserta.jawabans.soal.pilihanJawabans',
                'ujianPeserta.jawabans.pilihanJawaban',
            ])->findOrFail($targetHasilId);
        }

        return view('admin.hasil.show', compact('attempt', 'riwayatUjianPeserta'));
    }

    /**
     * Export / Preview Rekapitulasi Hasil Ujian ke PDF
     */
    public function exportPdf(Request $request)
    {
        $ujianId = $request->get('ujian_id');
        $ujian = Ujian::findOrFail($ujianId);

        $attempts = HasilUjian::with([
            'ujianPeserta:id,ujian_id,peserta_id,fullscreen_exit_count,tab_switch_count,window_blur_count',
            'ujianPeserta.peserta:id,nama_lengkap,nomor_peserta,asal_instansi',
        ])
            ->whereHas('ujianPeserta', function ($q) use ($ujianId) {
                $q->where('ujian_id', $ujianId)
                    ->where('status', 'submitted');
            })
            ->orderBy('nilai', 'desc')
            ->orderBy('durasi_pengerjaan', 'asc')
            ->get();

        return view('admin.hasil.pdf', [
            'ujian' => $ujian,
            'attempts' => $attempts,
            'tanggal' => now()->translatedFormat('d F Y'),
        ]);
    }

    /**
     * Export Rekapitulasi CSV/Excel
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $ujianId = $request->get('ujian_id');
        $ujian = Ujian::findOrFail($ujianId);

        $filename = 'Hasil_Ujian_'.Str::slug($ujian->judul).'_'.date('Ymd_His').'.csv';

        $response = new StreamedResponse(function () use ($ujianId, $ujian) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Rank',
                'Nomor Peserta',
                'Nama Peserta',
                'Instansi',
                'Benar',
                'Salah',
                'Kosong',
                'Tab Switch',
                'Exit Fullscreen',
                'Window Blur',
                'Total Pelanggaran',
                'Durasi Pengerjaan',
                'Nilai (%)',
                'Passing Grade',
                'Status',
            ]);

            $rank = 0;

            HasilUjian::with([
                'ujianPeserta:id,ujian_id,peserta_id,fullscreen_exit_count,tab_switch_count,window_blur_count,started_at,submitted_at',
                'ujianPeserta.peserta:id,nama_lengkap,nomor_peserta,asal_instansi',
            ])
                ->whereHas('ujianPeserta', function ($q) use ($ujianId) {
                    $q->where('ujian_id', $ujianId)
                        ->where('status', 'submitted');
                })
                ->orderBy('nilai', 'desc')
                ->orderBy('durasi_pengerjaan', 'asc')
                ->chunk(500, function ($attempts) use ($handle, $ujian, &$rank) {
                    foreach ($attempts as $item) {
                        $rank++;
                        $peserta = $item->ujianPeserta->peserta ?? null;
                        $ujianPeserta = $item->ujianPeserta ?? null;

                        $tabSwitch = (int) ($ujianPeserta->tab_switch_count ?? 0);
                        $exitFS = (int) ($ujianPeserta->fullscreen_exit_count ?? 0);
                        $windowBlur = (int) ($ujianPeserta->window_blur_count ?? 0);
                        $totalPelanggaran = $tabSwitch + $exitFS + $windowBlur;

                        $waktuMulai = $item->waktu_mulai ?? ($ujianPeserta->started_at ?? null);
                        $waktuSelesai = $item->waktu_selesai ?? ($ujianPeserta->submitted_at ?? null);

                        if ($waktuMulai && $waktuSelesai) {
                            $start = Carbon::parse($waktuMulai);
                            $end = Carbon::parse($waktuSelesai);
                            $totalDetik = abs((int) $start->diffInSeconds($end));
                        } else {
                            $totalDetik = abs((int) ($item->durasi_pengerjaan ?? 0));
                        }

                        $menit = floor($totalDetik / 60);
                        $detik = $totalDetik % 60;
                        $durasiTxt = "{$menit} mnt {$detik} dtk";

                        fputcsv($handle, [
                            $rank,
                            $peserta->nomor_peserta ?? '-',
                            $peserta->nama_lengkap ?? '-',
                            $peserta->asal_instansi ?? '-',
                            $item->jumlah_benar,
                            $item->jumlah_salah,
                            $item->jumlah_kosong,
                            $tabSwitch.'x',
                            $exitFS.'x',
                            $windowBlur.'x',
                            $totalPelanggaran.'x',
                            $durasiTxt,
                            number_format((float) $item->nilai, 2, '.', ''),
                            $ujian->passing_grade.'%',
                            strtoupper($item->status ?? 'TIDAK LULUS'),
                        ]);
                    }
                });

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');

        return $response;
    }
}
