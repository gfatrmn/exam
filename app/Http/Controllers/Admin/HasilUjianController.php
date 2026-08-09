<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HasilUjian;
use App\Models\Ujian;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HasilUjianController extends Controller
{
    /**
     * Menampilkan daftar rekapitulasi hasil & pemeringkatan ujian
     */
    public function index(Request $request)
    {
        $ujians = Ujian::select('id', 'judul', 'passing_grade')
            ->orderBy('created_at', 'desc')
            ->get();

        $selectedUjianId = $request->get('ujian_id', $ujians->first()->id ?? null);
        $search = trim($request->get('search', ''));

        // Jika Request dari AJAX (Fetch Realtime)
        if ($request->ajax()) {
            return $this->getRealtimeData($selectedUjianId, $search);
        }

        return view('admin.hasil.index', compact('ujians', 'selectedUjianId'));
    }

    /**
     * Fetch Data Realtime via AJAX
     */
    private function getRealtimeData($selectedUjianId, $search)
    {
        if (!$selectedUjianId) {
            return response()->json([
                'data' => [],
                'total_peserta' => 0,
                'total_lulus' => 0,
                'rata_rata' => 0,
                'pagination' => ''
            ]);
        }

        $query = HasilUjian::with([
            'ujianPeserta.user:id,name,nomor_peserta,instansi',
            'ujianPeserta.ujian:id,passing_grade'
        ])
        ->whereHas('ujianPeserta', function ($q) use ($selectedUjianId) {
            $q->where('ujian_id', $selectedUjianId);
        });

        if (!empty($search)) {
            $query->whereHas('ujianPeserta.user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nomor_peserta', 'like', "%{$search}%")
                  ->orWhere('instansi', 'like', "%{$search}%");
            });
        }

        // Agregat Statistik Realtime
        $statsQuery = clone $query;
        $totalPeserta = $statsQuery->count();
        $totalLulus = (clone $statsQuery)->where('status', 'lulus')->count();
        $rataRataNilai = round($statsQuery->avg('nilai') ?? 0, 1);

        // Sorting Peringkat Utama
        $hasil = $query->orderBy('nilai', 'desc')
            ->orderBy('durasi_pengerjaan', 'asc')
            ->paginate(15);

        // Mapping Data untuk JSON Aman
        $formattedData = collect($hasil->items())->map(function ($item, $index) use ($hasil) {
            $user = $item->ujianPeserta->user ?? null;
            $ujian = $item->ujianPeserta->ujian ?? null;
            $rank = $hasil->firstItem() + $index;

            return [
                'rank' => $rank,
                'nama' => e($user->name ?? 'Peserta'),
                'nomor' => e($user->nomor_peserta ?? '-'),
                'instansi' => e($user->instansi ?? 'Umum'),
                'jumlah_benar' => $item->jumlah_benar,
                'jumlah_salah' => $item->jumlah_salah,
                'jumlah_kosong' => $item->jumlah_kosong,
                'total_bobot' => number_format($item->total_bobot, 0),
                'nilai' => number_format($item->nilai, 1),
                'status' => strtolower($item->status),
                'is_lulus' => strtolower($item->status) === 'lulus',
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
     * Detail Lembar Jawaban Peserta
     */
    public function show(int|string $id)
    {
        $attempt = HasilUjian::with([
            'ujianPeserta.user:id,name,nomor_peserta,instansi,email',
            'ujianPeserta.ujian:id,judul,passing_grade,durasi_menit',
            'ujianPeserta.jawabanDetails.soal'
        ])->findOrFail($id);

        return view('admin.hasil.show', compact('attempt'));
    }

    /**
     * Export Rekapitulasi CSV/Excel
     */
    public function exportExcel(Request $request)
    {
        $ujianId = $request->get('ujian_id');
        $ujian = Ujian::findOrFail($ujianId);

        $filename = "Hasil_Ujian_" . Str::slug($ujian->judul) . "_" . date('Ymd_His') . ".csv";

        $response = new StreamedResponse(function () use ($ujianId, $ujian) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, ['Rank', 'Nomor Peserta', 'Nama Peserta', 'Instansi', 'Benar', 'Salah', 'Kosong', 'Total Bobot', 'Nilai (%)', 'Passing Grade', 'Status']);

            HasilUjian::with(['ujianPeserta.user:id,name,nomor_peserta,instansi'])
                ->whereHas('ujianPeserta', function ($q) use ($ujianId) {
                    $q->where('ujian_id', $ujianId);
                })
                ->orderBy('nilai', 'desc')
                ->orderBy('durasi_pengerjaan', 'asc')
                ->chunk(500, function ($attempts) use ($handle, $ujian) {
                    static $rank = 0;
                    foreach ($attempts as $item) {
                        $rank++;
                        $user = $item->ujianPeserta->user ?? null;
                        fputcsv($handle, [
                            $rank,
                            $user->nomor_peserta ?? '-',
                            $user->name ?? '-',
                            $user->instansi ?? '-',
                            $item->jumlah_benar,
                            $item->jumlah_salah,
                            $item->jumlah_kosong,
                            $item->total_bobot,
                            number_format($item->nilai, 2),
                            $ujian->passing_grade . '%',
                            strtoupper($item->status)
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
