<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriSoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriSoalController extends Controller
{
    /**
     * Menampilkan daftar kategori soal dengan pencarian dan paginasi yang dioptimasi.
     */
    public function index(Request $request): View
    {
        $search = strtolower(trim((string) $request->input('search', '')));

        $kategoris = KategoriSoal::query()
            ->select(['id', 'kode_kategori', 'nama_kategori', 'target_peserta', 'deskripsi', 'is_active', 'created_at'])
            ->when(!empty($search), function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where(DB::raw('LOWER(kode_kategori)'), 'like', "%{$search}%")
                      ->orWhere(DB::raw('LOWER(nama_kategori)'), 'like', "%{$search}%")
                      ->orWhere(DB::raw('LOWER(target_peserta)'), 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kategori.index', compact('kategoris', 'search'));
    }

    /**
     * Menyimpan kategori soal baru dengan validasi ketat dan sanitasi data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_kategori'  => ['required', 'string', 'max:50', 'alpha_dash', 'unique:kategori_soals,kode_kategori'],
            'nama_kategori'  => ['required', 'string', 'max:255'],
            'target_peserta' => ['required', 'string', Rule::in(['NOC', 'Teknisi', 'Umum'])],
            'deskripsi'      => ['nullable', 'string', 'max:1000'],
        ], [
            'kode_kategori.alpha_dash' => 'Kode kategori hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'kode_kategori.unique'     => 'Kode kategori sudah terdaftar pada sistem.',
            'target_peserta.in'        => 'Target bidang peserta tidak valid.',
        ]);

        // Sanitasi Data sebelum disimpan
        $sanitizedData = [
            'kode_kategori'  => strtoupper(trim(strip_tags($validated['kode_kategori']))),
            'nama_kategori'  => trim(strip_tags($validated['nama_kategori'])),
            'target_peserta' => $validated['target_peserta'],
            'deskripsi'      => isset($validated['deskripsi']) ? trim(strip_tags($validated['deskripsi'])) : null,
            'is_active'      => true,
        ];

        DB::transaction(function () use ($sanitizedData) {
            KategoriSoal::create($sanitizedData);
        });

        return redirect()->route('admin.kategori.index')
            ->with('success', 'Kategori soal berhasil ditambahkan.');
    }

    /**
     * Memperbarui data kategori soal secara terisolasi dan aman.
     */
    public function update(Request $request, int|string $id): RedirectResponse
    {
        $kategori = KategoriSoal::findOrFail((int) $id);

        $validated = $request->validate([
            'kode_kategori'  => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('kategori_soals', 'kode_kategori')->ignore($kategori->id)],
            'nama_kategori'  => ['required', 'string', 'max:255'],
            'target_peserta' => ['required', 'string', Rule::in(['NOC', 'Teknisi', 'Umum'])],
            'deskripsi'      => ['nullable', 'string', 'max:1000'],
            'is_active'      => ['required', 'boolean'],
        ], [
            'kode_kategori.alpha_dash' => 'Kode kategori hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'kode_kategori.unique'     => 'Kode kategori sudah digunakan oleh data lain.',
            'target_peserta.in'        => 'Target bidang peserta tidak valid.',
        ]);

        // Sanitasi Data sebelum pembaruan
        $sanitizedData = [
            'kode_kategori'  => strtoupper(trim(strip_tags($validated['kode_kategori']))),
            'nama_kategori'  => trim(strip_tags($validated['nama_kategori'])),
            'target_peserta' => $validated['target_peserta'],
            'deskripsi'      => isset($validated['deskripsi']) ? trim(strip_tags($validated['deskripsi'])) : null,
            'is_active'      => (bool) $validated['is_active'],
        ];

        DB::transaction(function () use ($kategori, $sanitizedData) {
            $kategori->update($sanitizedData);
        });

        return redirect()->route('admin.kategori.index')
            ->with('success', 'Kategori soal berhasil diperbarui.');
    }

    /**
     * Menghapus (Soft Delete) kategori soal dari sistem.
     */
    public function destroy(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $kategori = KategoriSoal::findOrFail((int) $id);
        $namaKategori = $kategori->nama_kategori;

        DB::transaction(function () use ($kategori) {
            $kategori->delete(); // Otomatis mengisi kolom deleted_at (Soft Delete)
        });

        $successMessage = "Kategori soal '{$namaKategori}' berhasil dihapus.";

        if ($request->wantsJson()) {
            return response()->json(['message' => $successMessage], 200);
        }

        return redirect()->route('admin.kategori.index')
            ->with('success', $successMessage);
    }
}
