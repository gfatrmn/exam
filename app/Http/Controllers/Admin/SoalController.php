<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriSoal;
use App\Models\Soal;
use App\Imports\SoalImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SoalController extends Controller
{
    /**
     * Menampilkan daftar bank soal dengan filter kategori dan pencarian.
     */
    public function index(Request $request): View
    {
        $search = strtolower(trim((string) $request->input('search', '')));
        $kategoriId = $request->input('kategori_id');

        $kategoris = KategoriSoal::where('is_active', true)->get();

        $soals = Soal::with('kategori')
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
     * Menyimpan data soal baru.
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

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request->file('gambar')->store('soal-gambar', 'public');
        }

        DB::transaction(function () use ($validated) {
            Soal::create($validated);
        });

        return redirect()->route('admin.soal.index')
            ->with('success', 'Soal berhasil ditambahkan ke bank soal.');
    }

    /**
     * Form Halaman Edit Soal
     */
    public function edit(int|string $id): View
    {
        $soal = Soal::findOrFail((int) $id);
        $kategoris = KategoriSoal::where('is_active', true)->get();

        return view('admin.soal.edit', compact('soal', 'kategoris'));
    }

    /**
     * Memperbarui data soal.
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
        }

        DB::transaction(function () use ($soal, $validated) {
            $soal->update($validated);
        });

        return redirect()->route('admin.soal.index')
            ->with('success', 'Data soal berhasil diperbarui.');
    }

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
                ->with('success', 'Berhasil mengimpor seluruh data soal ke dalam bank soal.');
        } catch (\Exception $e) {
            return redirect()->route('admin.soal.index')
                ->with('error', 'Gagal mengimpor file. Pastikan format header Excel sudah sesuai dengan template.');
        }
    }

    /**
     * Menghapus soal.
     */
    public function destroy(int|string $id): RedirectResponse
    {
        $soal = Soal::findOrFail((int) $id);

        DB::transaction(function () use ($soal) {
            if ($soal->gambar) {
                Storage::disk('public')->delete($soal->gambar);
            }
            $soal->delete();
        });

        return redirect()->route('admin.soal.index')
            ->with('success', 'Soal berhasil dihapus dari bank soal.');
    }
}
