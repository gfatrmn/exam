<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HasilUjian;
use App\Models\Ujian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HasilUjianController extends Controller
{
    /**
     * Menampilkan rekapitulasi hasil & pemeringkatan ujian
     */
    public function index(Request $request)
    {
        $ujians = Ujian::select('id', 'judul', 'passing_grade')
            ->orderBy('created_at', 'desc')
            ->get();

        $selectedUjianId = $request->get('ujian_id', $ujians->first()->id ?? null);
        $search = trim((string) $request->get('search', ''));

        if ($request->ajax()) {
            return $this->getRealtimeData($selectedUjianId, $search);
        }

        return view('admin.hasil.index', compact('ujians', 'selectedUjianId'));
    }

    /**
     * Fetch Data Realtime via AJAX
     */
    private function getRealtimeData($selectedUjianId, string $search): JsonResponse
    {
        if (!$selectedUjianId) {
            return response()->json([
                'data' => [],
                'total_peserta' => 0,
                'total_lulus' => 0,
                'rata_rata' => '0.0',
                'pagination' => ''
            ]);
        }

        $query = HasilUjian::with([
            'ujianPeserta.peserta:id,nama_lengkap,nomor_peserta,asal_instansi',
            'ujianPeserta.ujian:id,passing_grade'
        ])
        ->whereHas('ujianPeserta', function ($q) use ($selectedUjianId) {
            $q->where('ujian_id', $selectedUjianId)
              ->where('status', 'submitted');
        });

        if (!empty($search)) {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $search);
            $query->whereHas('ujianPeserta.peserta', function ($q) use ($escapedSearch) {
                $q->where('nama_lengkap', 'like', "%{$escapedSearch}%")
                  ->orWhere('nomor_peserta', 'like', "%{$escapedSearch}%")
                  ->orWhere('asal_instansi', 'like', "%{$escapedSearch}%");
            });
        }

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

            $rank = (($currentPage - 1) * $perPage) + $index + 1;
            $isLulus = strtolower($item->status ?? '') === 'lulus';

            return [
                'rank' => $rank,
                'nama' => e($peserta->nama_lengkap ?? 'Peserta'),
                'nomor' => e($peserta->nomor_peserta ?? '-'),
                'instansi' => e($peserta->asal_instansi ?? 'Umum'),
                'jumlah_benar' => (int) $item->jumlah_benar,
                'jumlah_salah' => (int) $item->jumlah_salah,
                'jumlah_kosong' => (int) $item->jumlah_kosong,
                'total_bobot' => number_format((float) $item->total_bobot, 0),
                'nilai' => number_format((float) $item->nilai, 1, '.', ''),
                'status' => strtolower($item->status ?? 'tidak_lulus'),
                'is_lulus' => $isLulus,
                'detail_url' => route('admin.hasil.show', $item->id)
            ];
        });

        return response()->json([
            'data' => $formattedData,
            'total_peserta' => $totalPeserta,
            'total_lulus' => $totalLulus,
            'rata_rata' => $rataRataNilai,
            'pagination' => (string) $hasil->links()
        ]);
    }

    /**
     * Detail Lembar Jawaban Peserta + Dukungan Multi-Ujian Peserta
     */
    public function show(int|string $id, Request $request)
    {
        // 1. Ambil Attempt Pilihan Utama
        $attempt = HasilUjian::with([
            'ujianPeserta.peserta',
            'ujianPeserta.ujian:id,judul,passing_grade,durasi_menit',
            'ujianPeserta.jawabans.soal.pilihanJawabans',
            'ujianPeserta.jawabans.pilihanJawaban'
        ])->findOrFail($id);

        $pesertaId = $attempt->ujianPeserta->peserta_id;

        // 2. Ambil Semua Riwayat Pengerjaan Ujian Peserta Ini (High-Performance Query)
        $riwayatUjianPeserta = HasilUjian::with('ujianPeserta.ujian:id,judul')
            ->whereHas('ujianPeserta', function ($q) use ($pesertaId) {
                $q->where('peserta_id', $pesertaId)
                  ->where('status', 'submitted');
            })
            ->orderByDesc('created_at')
            ->get();

        // 3. Opsi Switch Ujian Terpilih
        $targetHasilId = $request->get('hasil_id', $attempt->id);

        if ($targetHasilId != $attempt->id) {
            $attempt = HasilUjian::with([
                'ujianPeserta.peserta',
                'ujianPeserta.ujian:id,judul,passing_grade,durasi_menit',
                'ujianPeserta.jawabans.soal.pilihanJawabans',
                'ujianPeserta.jawabans.pilihanJawaban'
            ])->findOrFail($targetHasilId);
        }

        return view('admin.hasil.show', compact('attempt', 'riwayatUjianPeserta'));
    }

    /**
     * Export Rekapitulasi CSV/Excel
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $ujianId = $request->get('ujian_id');
        $ujian = Ujian::findOrFail($ujianId);

        $filename = "Hasil_Ujian_" . Str::slug($ujian->judul) . "_" . date('Ymd_His') . ".csv";

        $response = new StreamedResponse(function () use ($ujianId, $ujian) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Rank', 'Nomor Peserta', 'Nama Peserta', 'Instansi',
                'Benar', 'Salah', 'Kosong', 'Total Bobot', 'Nilai (%)',
                'Passing Grade', 'Status'
            ]);

            $rank = 0;

            HasilUjian::with(['ujianPeserta.peserta:id,nama_lengkap,nomor_peserta,asal_instansi'])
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

                        fputcsv($handle, [
                            $rank,
                            $peserta->nomor_peserta ?? '-',
                            $peserta->nama_lengkap ?? '-',
                            $peserta->asal_instansi ?? '-',
                            $item->jumlah_benar,
                            $item->jumlah_salah,
                            $item->jumlah_kosong,
                            $item->total_bobot,
                            number_format((float) $item->nilai, 2, '.', ''),
                            $ujian->passing_grade . '%',
                            strtoupper($item->status ?? 'TIDAK LULUS')
                        ]);
                    }
                });

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        return $response;
    }
}
