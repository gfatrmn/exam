<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KategoriSoal;
use App\Models\Peserta;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UjianController extends Controller
{
    /**
     * Menampilkan daftar jadwal ujian.
     */
    public function index(Request $request): View
    {
        $search = strtolower(trim((string) $request->input('search', '')));

        $ujians = Ujian::with(['kategori'])
            ->withCount([
                'ujianPesertas',
                'ujianPesertas as attempts_in_progress_count' => function ($query) {
                    $query->where('status', 'in_progress');
                },
            ])
            ->when(! empty($search), function ($query) use ($search) {
                $query->where(DB::raw('LOWER(judul)'), 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.ujian.index', compact('ujians', 'search'));
    }

    /**
     * Form Tambah Jadwal Ujian.
     */
    public function create(): View
    {
        // Mengambil kategori aktif yang belum di-soft delete
        $kategoris = KategoriSoal::where('is_active', true)->get();

        return view('admin.ujian.create', compact('kategoris'));
    }

    /**
     * Menyimpan Jadwal Ujian Baru & Assign Peserta Otomatis.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_soal_id' => ['required', 'exists:kategori_soals,id'],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'durasi_menit' => ['required', 'integer', 'min:5', 'max:360'],
            'jumlah_soal' => ['required', 'integer', 'min:1'],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after:waktu_mulai'],
            'is_random_soal' => ['nullable', 'boolean'],
            'is_random_opsi' => ['nullable', 'boolean'],
            'assign_all' => ['nullable', 'boolean'],
        ], [
            'kategori_soal_id.required' => 'Pilih kategori bank soal terlebih dahulu.',
            'judul.required' => 'Judul ujian wajib diisi.',
            'durasi_menit.required' => 'Durasi pengerjaan wajib diisi.',
            'jumlah_soal.required' => 'Jumlah soal wajib diisi.',
            'waktu_mulai.required' => 'Waktu mulai akses ujian wajib diisi.',
            'waktu_selesai.required' => 'Waktu selesai akses ujian wajib diisi.',
            'waktu_selesai.after' => 'Waktu selesai harus lebih lambat daripada waktu mulai.',
        ]);

        $availableQuestions = Soal::where('kategori_soal_id', $validated['kategori_soal_id'])->count();
        if ($validated['jumlah_soal'] > $availableQuestions) {
            return redirect()->back()
                ->withInput()
                ->with('error', "Jumlah soal yang diminta ({$validated['jumlah_soal']}) melebihi stok bank soal yang tersedia ({$availableQuestions} soal). Silakan kurangi jumlah soal atau isi bank soal terlebih dahulu.");
        }

        $validated['is_random_soal'] = $request->has('is_random_soal');
        $validated['is_random_opsi'] = $request->has('is_random_opsi');

        try {
            DB::transaction(function () use ($validated, $request) {
                $ujian = Ujian::create($validated);

                if ($request->has('assign_all')) {
                    $pesertaIds = Peserta::pluck('id');
                    $insertData = [];
                    $now = now();

                    foreach ($pesertaIds as $pesertaId) {
                        $insertData[] = [
                            'ujian_id' => $ujian->id,
                            'peserta_id' => $pesertaId,
                            'status' => 'assigned',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (! empty($insertData)) {
                        UjianPeserta::insert($insertData);
                    }
                }
            });

            AuditLog::log(
                'ujian.create',
                "Membuat jadwal ujian baru: {$validated['judul']}",
                ['kategori_id' => $validated['kategori_soal_id'], 'waktu_mulai' => $validated['waktu_mulai'], 'waktu_selesai' => $validated['waktu_selesai']]
            );

            return redirect()->route('admin.ujian.index')
                ->with('success', 'Jadwal ujian berhasil dikonfigurasi dan disimpan.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan sistem saat menyimpan data: ' . $e->getMessage());
        }
    }

    /**
     * Form Edit Jadwal Ujian.
     */
    public function edit(int|string $id): View|RedirectResponse
    {
        $ujian = Ujian::withCount(['ujianPesertas', 'ujianPesertas as attempts_in_progress_count' => function ($query) {
            $query->where('status', 'in_progress');
        }])->findOrFail((int) $id);

        // Kunci edit jika ada peserta yang sedang mengerjakan
        if ($ujian->attempts_in_progress_count > 0) {
            return redirect()->route('admin.ujian.index')
                ->with('error', 'Gagal membuka form edit! Ujian ini sedang berlangsung dan dikerjakan oleh peserta.');
        }

        $kategoris = KategoriSoal::where('is_active', true)->get();

        return view('admin.ujian.edit', compact('ujian', 'kategoris'));
    }

    /**
     * Memperbarui Data Ujian.
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $ujian = Ujian::findOrFail((int) $id);

        // Proteksi Server-Side jika dipaksa update saat in_progress
        if ($ujian->ujianPesertas()->where('status', 'in_progress')->exists()) {
            return redirect()->route('admin.ujian.index')
                ->with('error', 'Gagal memperbarui! Ada peserta yang sedang mengerjakan ujian ini.');
        }

        $validated = $request->validate([
            'kategori_soal_id' => ['required', 'exists:kategori_soals,id'],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'durasi_menit' => ['required', 'integer', 'min:5', 'max:360'],
            'jumlah_soal' => ['required', 'integer', 'min:1'],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after:waktu_mulai'],
            'is_random_soal' => ['nullable', 'boolean'],
            'is_random_opsi' => ['nullable', 'boolean'],
        ]);

        $availableQuestions = Soal::where('kategori_soal_id', $validated['kategori_soal_id'])->count();
        if ($validated['jumlah_soal'] > $availableQuestions) {
            return redirect()->back()
                ->withInput()
                ->with('error', "Jumlah soal yang diminta ({$validated['jumlah_soal']}) melebihi stok bank soal yang tersedia ({$availableQuestions} soal).");
        }

        $validated['is_random_soal'] = $request->has('is_random_soal');
        $validated['is_random_opsi'] = $request->has('is_random_opsi');

        $ujian->update($validated);

        if ($ujian->is_published) {
            Cache::put("ujian_config_{$ujian->id}", $ujian, now()->addHours(12));
        }

        AuditLog::log(
            'ujian.update',
            "Mengubah jadwal/konfigurasi ujian: {$ujian->judul}",
            ['ujian_id' => $ujian->id, 'judul' => $ujian->judul]
        );

        return redirect()->route('admin.ujian.index')
            ->with('success', 'Konfigurasi jadwal ujian berhasil diperbarui.');
    }

    /**
     * Toggle Publish / Unpublish Ujian.
     */
    public function togglePublish(int|string $id): RedirectResponse
    {
        $ujian = Ujian::findOrFail((int) $id);

        if ($ujian->ujianPesertas()->where('status', 'in_progress')->exists()) {
            return redirect()->route('admin.ujian.index')
                ->with('error', 'Gagal mengubah status publikasi! Ujian sedang berlangsung.');
        }

        $newStatus = ! $ujian->is_published;
        $ujian->update(['is_published' => $newStatus]);

        if ($newStatus) {
            Cache::put("ujian_config_{$ujian->id}", $ujian, now()->addHours(12));
            $msg = 'Ujian berhasil DITERBITKAN. Peserta terpilih dapat melihat ujian ini.';
        } else {
            Cache::forget("ujian_config_{$ujian->id}");
            $msg = 'Ujian DITARIK kembali (Unpublished).';
        }

        AuditLog::log(
            'ujian.toggle_publish',
            "Mengubah status publikasi ujian '{$ujian->judul}' menjadi: " . ($newStatus ? 'Published' : 'Draft'),
            ['ujian_id' => $ujian->id, 'is_published' => $newStatus]
        );

        return redirect()->route('admin.ujian.index')->with('success', $msg);
    }

    /**
     * Menghapus Jadwal Ujian (Support AJAX & Regular Form Submit).
     */
    public function destroy(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $ujian = Ujian::findOrFail((int) $id);

        // Kunci mutlak penghapusan jika ada attempt yang in_progress
        if ($ujian->ujianPesertas()->where('status', 'in_progress')->exists()) {
            $errorMessage = 'Gagal menghapus! Masih ada peserta yang sedang mengerjakan ujian ini.';

            if ($request->wantsJson()) {
                return response()->json(['message' => $errorMessage], 422);
            }

            return redirect()->route('admin.ujian.index')->with('error', $errorMessage);
        }

        $judul = $ujian->judul;
        $idUjian = $ujian->id;

        DB::transaction(function () use ($ujian) {
            Cache::forget("ujian_config_{$ujian->id}");
            $ujian->delete();
        });

        AuditLog::log(
            'ujian.delete',
            "Menghapus jadwal ujian: {$judul}",
            ['ujian_id' => $idUjian, 'judul' => $judul]
        );

        $successMessage = "Jadwal ujian '{$judul}' berhasil dihapus.";

        if ($request->wantsJson()) {
            return response()->json(['message' => $successMessage], 200);
        }

        return redirect()->route('admin.ujian.index')->with('success', $successMessage);
    }
}
