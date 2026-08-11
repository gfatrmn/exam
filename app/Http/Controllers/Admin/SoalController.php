<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\SoalImport;
use App\Models\KategoriSoal;
use App\Models\PilihanJawaban;
use App\Models\Soal;
use App\Services\AiQuestionGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class SoalController extends Controller
{
    /**
     * Menampilkan daftar bank soal dengan filter kategori, pencarian, dan eager loading pilihan jawaban.
     */
    public function index(Request $request): View
    {
        $search = strtolower(trim((string) $request->input('search', '')));
        $kategoriId = $request->input('kategori_id');

        $kategoris = KategoriSoal::where('is_active', true)->get();

        // Eager load relasi kategori & pilihanJawabans untuk optimasi performa query
        $soals = Soal::with(['kategoriSoal', 'pilihanJawabans'])
            ->when(!empty($kategoriId), function ($query) use ($kategoriId) {
                $query->where('kategori_soal_id', $kategoriId);
            })
            ->when(!empty($search), function ($query) use ($search) {
                $query->where(DB::raw('LOWER(pertanyaan)'), 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.soal.index', compact('soals', 'kategoris', 'search', 'kategoriId'));
    }

    /**
     * Form Halaman Tambah Soal
     */
    public function create(): View
    {
        $kategoris = KategoriSoal::where('is_active', true)->get();
        return view('admin.soal.create', compact('kategoris'));
    }

    /**
     * Menyimpan data soal baru beserta opsi pilihan jawaban (A-E) ke tabel terpisah.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_soal_id' => ['required', 'exists:kategori_soals,id'],
            'pertanyaan'       => ['required', 'string'],
            'gambar'           => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'opsi_a'           => ['required', 'string'],
            'opsi_b'           => ['required', 'string'],
            'opsi_c'           => ['required', 'string'],
            'opsi_d'           => ['required', 'string'],
            'opsi_e'           => ['nullable', 'string'],
            'kunci_jawaban'    => ['required', Rule::in(['a', 'b', 'c', 'd', 'e'])],
            'pembahasan'       => ['nullable', 'string'],
            'bobot_nilai'      => ['required', 'integer', 'min:1'],
        ]);

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $gambarPath = $request->file('gambar')->store('soal-gambar', 'public');
        }

        DB::transaction(function () use ($validated, $gambarPath) {
            // 1. Simpan Data Utama Soal
            $soal = Soal::create([
                'kategori_soal_id' => $validated['kategori_soal_id'],
                'pertanyaan'       => $validated['pertanyaan'],
                'gambar'           => $gambarPath,
                'pembahasan'       => $validated['pembahasan'] ?? null,
                'bobot_nilai'      => $validated['bobot_nilai'],
            ]);

            // 2. Petakan & Simpan Pilihan Jawaban (A-E) ke Tabel `pilihan_jawabans`
            $opsiMap = [
                'a' => $validated['opsi_a'],
                'b' => $validated['opsi_b'],
                'c' => $validated['opsi_c'],
                'd' => $validated['opsi_d'],
            ];

            if (!empty($validated['opsi_e'])) {
                $opsiMap['e'] = $validated['opsi_e'];
            }

            foreach ($opsiMap as $key => $teksPilihan) {
                PilihanJawaban::create([
                    'soal_id'          => $soal->id,
                    'teks_pilihan'     => trim($teksPilihan),
                    'is_jawaban_benar' => ($key === strtolower($validated['kunci_jawaban'])),
                ]);
            }
        });

        return redirect()->route('admin.soal.index')
            ->with('success', 'Soal dan pilihan jawaban berhasil ditambahkan ke bank soal.');
    }

    /**
     * Form Halaman Edit Soal
     */
    public function edit(int|string $id): View
    {
        $soal = Soal::with('pilihanJawabans')->findOrFail((int) $id);
        $kategoris = KategoriSoal::where('is_active', true)->get();

        return view('admin.soal.edit', compact('soal', 'kategoris'));
    }

    /**
     * Memperbarui data soal dan meregenerasi baris pilihan jawaban terkait.
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $soal = Soal::findOrFail((int) $id);

        $validated = $request->validate([
            'kategori_soal_id' => ['required', 'exists:kategori_soals,id'],
            'pertanyaan'       => ['required', 'string'],
            'gambar'           => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'opsi_a'           => ['required', 'string'],
            'opsi_b'           => ['required', 'string'],
            'opsi_c'           => ['required', 'string'],
            'opsi_d'           => ['required', 'string'],
            'opsi_e'           => ['nullable', 'string'],
            'kunci_jawaban'    => ['required', Rule::in(['a', 'b', 'c', 'd', 'e'])],
            'pembahasan'       => ['nullable', 'string'],
            'bobot_nilai'      => ['required', 'integer', 'min:1'],
        ]);

        if ($request->hasFile('gambar')) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('soal-gambar', 'public');
        } else {
            $validated['gambar'] = $soal->gambar;
        }

        DB::transaction(function () use ($soal, $validated) {
            // 1. Update Data Utama Soal
            $soal->update([
                'kategori_soal_id' => $validated['kategori_soal_id'],
                'pertanyaan'       => $validated['pertanyaan'],
                'gambar'           => $validated['gambar'],
                'pembahasan'       => $validated['pembahasan'] ?? null,
                'bobot_nilai'      => $validated['bobot_nilai'],
            ]);

            // 2. Hapus Opsi Lama & Ganti dengan Opsi Baru (Clean Sync)
            $soal->pilihanJawabans()->delete();

            $opsiMap = [
                'a' => $validated['opsi_a'],
                'b' => $validated['opsi_b'],
                'c' => $validated['opsi_c'],
                'd' => $validated['opsi_d'],
            ];

            if (!empty($validated['opsi_e'])) {
                $opsiMap['e'] = $validated['opsi_e'];
            }

            foreach ($opsiMap as $key => $teksPilihan) {
                PilihanJawaban::create([
                    'soal_id'          => $soal->id,
                    'teks_pilihan'     => trim($teksPilihan),
                    'is_jawaban_benar' => ($key === strtolower($validated['kunci_jawaban'])),
                ]);
            }
        });

        return redirect()->route('admin.soal.index')
            ->with('success', 'Data soal dan pilihan jawaban berhasil diperbarui.');
    }

    /**
     * Mengimpor data soal via file Excel.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file_excel' => ['required', 'mimes:xlsx,xls,csv', 'max:5048'],
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file_excel.max'      => 'Ukuran file maksimal adalah 5MB.',
        ]);

        try {
            Excel::import(new SoalImport, $request->file('file_excel'));

            return redirect()->route('admin.soal.index')
                ->with('success', 'Berhasil mengimpor seluruh data soal beserta pilihan jawabannya ke dalam bank soal.');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            // Menangkap error validasi dari tiap baris file Excel (misal: kode kategori tidak cocok, opsi kosong)
            $failures = $e->failures();
            $messages = [];

            foreach ($failures as $failure) {
                $messages[] = 'Baris ke-' . $failure->row() . ': ' . implode(', ', $failure->errors());
            }

            return redirect()->route('admin.soal.index')
                ->with('error', 'Gagal mengimpor file. Perbaiki baris berikut: ' . implode(' | ', array_slice($messages, 0, 3)));
        } catch (\Exception $e) {
            return redirect()->route('admin.soal.index')
                ->with('error', 'Gagal mengimpor file. Pastikan format header Excel sesuai template: kode_kategori, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, kunci_jawaban, pembahasan, bobot_nilai.');
        }
    }

    /**
     * Merancang dan menyimpan soal secara otomatis menggunakan Gemini AI ke tabel terpisah.
     */
    public function generateAi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_soal_id' => ['required', 'exists:kategori_soals,id'],
            'topik'            => ['required', 'string', 'max:255'],
            'jumlah'           => ['required', 'integer', 'min:1', 'max:50'],
        ], [
            'kategori_soal_id.required' => 'Pilih kategori soal terlebih dahulu.',
            'topik.required'            => 'Topik/Materi ujian wajib diisi.',
            'jumlah.max'                => 'Jumlah soal maksimal 50 butir sekali generate.',
        ]);

        $kategori = KategoriSoal::findOrFail($validated['kategori_soal_id']);

        try {
            // Panggil Service AI
            $soalArray = AiQuestionGenerator::generate(
                $validated['topik'],
                $kategori->kode_kategori,
                (int) $validated['jumlah']
            );

            if (empty($soalArray)) {
                return redirect()->route('admin.soal.index')
                    ->with('error', 'AI tidak mengembalikan struktur soal yang valid. Silakan coba beberapa saat lagi.');
            }

            // Simpan hasil ke Database dengan Transaksi
            $successCount = 0;
            DB::transaction(function () use ($soalArray, $kategori, &$successCount) {
                foreach ($soalArray as $item) {
                    if (!isset($item['pertanyaan'], $item['opsi_a'], $item['kunci_jawaban'])) {
                        continue;
                    }

                    // 1. Simpan Data Utama Soal
                    $soal = Soal::create([
                        'kategori_soal_id' => $kategori->id,
                        'pertanyaan'       => trim($item['pertanyaan']),
                        'pembahasan'       => $item['pembahasan'] ?? null,
                        'bobot_nilai'      => isset($item['bobot_nilai']) ? (int) $item['bobot_nilai'] : 1,
                    ]);

                    // 2. Simpan Opsi Pilihan Jawaban
                    $kunci = strtolower(trim($item['kunci_jawaban']));
                    $opsiMap = [
                        'a' => $item['opsi_a'] ?? '-',
                        'b' => $item['opsi_b'] ?? '-',
                        'c' => $item['opsi_c'] ?? '-',
                        'd' => $item['opsi_d'] ?? '-',
                    ];

                    if (isset($item['opsi_e']) && !empty(trim($item['opsi_e']))) {
                        $opsiMap['e'] = $item['opsi_e'];
                    }

                    foreach ($opsiMap as $key => $teksPilihan) {
                        PilihanJawaban::create([
                            'soal_id'          => $soal->id,
                            'teks_pilihan'     => trim($teksPilihan),
                            'is_jawaban_benar' => ($key === $kunci),
                        ]);
                    }

                    $successCount++;
                }
            });

            return redirect()->route('admin.soal.index')
                ->with('success', "Berhasil merancang dan menyimpan {$successCount} soal baru via AI!");
        } catch (\Exception $e) {
            return redirect()->route('admin.soal.index')
                ->with('error', 'Gagal AI: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus soal beserta gambar dan seluruh pilihan jawabannya (Cascade Hapus).
     */
    public function destroy(Request $request, int|string $id): JsonResponse|RedirectResponse
    {
        $soal = Soal::findOrFail((int) $id);

        DB::transaction(function () use ($soal) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            // Menghapus record pilihan jawaban dan soal secara bersisian
            $soal->pilihanJawabans()->delete();
            $soal->delete();
        });

        // Respons untuk pemanggilan via AJAX / Fetch API
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Soal berhasil dihapus dari bank soal.'
            ]);
        }

        // Redirect Fallback
        if ($request->filled('redirect_url')) {
            return redirect($request->input('redirect_url'))
                ->with('success', 'Soal berhasil dihapus dari bank soal.');
        }

        return redirect()->route('admin.soal.index')
            ->with('success', 'Soal berhasil dihapus dari bank soal.');
    }
}
