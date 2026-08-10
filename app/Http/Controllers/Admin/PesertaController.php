<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\PesertaImport;
use App\Models\Peserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;

class PesertaController extends Controller
{
    /**
     * Tampilkan daftar peserta dengan pencarian, paginasi, dan dukungan AJAX Fetch.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $pesertas = Peserta::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_peserta', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nomor_telepon', 'like', "%{$search}%")
                        ->orWhere('asal_instansi', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.peserta.index', compact('pesertas', 'search'));
    }

    /**
     * Simpan peserta baru dengan generasi nomor peserta otomatis (PKL-YYYYMMDD-XXXX).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap'  => ['required', 'string', 'max:255'],
            'email'         => ['required', 'string', 'email', 'max:255', 'unique:peserta,email'],
            'nomor_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'asal_instansi' => ['nullable', 'string', 'max:255'],
        ], [
            'email.unique'        => 'Email sudah terdaftar pada sistem.',
            'nomor_telepon.regex' => 'Format nomor telepon tidak valid.',
        ]);

        DB::beginTransaction();
        try {
            $nomorPeserta = $this->generateUniqueNomorPeserta();
            $randomPassword = Str::random(8);

            Peserta::create([
                'nomor_peserta' => $nomorPeserta,
                'nama_lengkap'  => strip_tags($validated['nama_lengkap']),
                'email'         => strtolower(trim($validated['email'])),
                'nomor_telepon' => trim($validated['nomor_telepon']),
                'asal_instansi' => $validated['asal_instansi'] ? strip_tags($validated['asal_instansi']) : null,
                'password'      => Hash::make($randomPassword),
            ]);

            DB::commit();

            return redirect()->route('admin.peserta.index')
                ->with('success', "Peserta berhasil ditambahkan. Nomor: {$nomorPeserta} | Password Akun: {$randomPassword}");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan peserta: ' . $e->getMessage());
        }
    }

    /**
     * Import data peserta massal dari file Excel (.xlsx, .xls) atau CSV.
     * Menggunakan package Maatwebsite\Excel untuk parsing performa tinggi dan validasi otomatis.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'], // Max 5MB
        ], [
            'file_excel.required' => 'Silakan pilih file Excel / CSV terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus berupa .xlsx, .xls, atau .csv',
            'file_excel.max'      => 'Ukuran file tidak boleh melebihi 5 MB.',
        ]);

        try {
            // Impor menggunakan class App\Imports\PesertaImport
            Excel::import(new PesertaImport, $request->file('file_excel'));

            return redirect()->route('admin.peserta.index')
                ->with('success', 'Data peserta berhasil diimpor secara massal.');

        } catch (ValidationException $e) {
            $failures = $e->failures();
            $errorMessages = [];

            foreach ($failures as $failure) {
                $errorMessages[] = "Baris " . $failure->row() . ": " . implode(', ', $failure->errors());
            }

            return redirect()->back()
                ->with('error', 'Gagal mengimpor data karena terdapat kesalahan validasi pada isi file:')
                ->withErrors($errorMessages);

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat memproses file import: ' . $e->getMessage());
        }
    }

    /**
     * Perbarui data peserta.
     */
    public function update(Request $request, $id)
    {
        $peserta = Peserta::findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap'  => ['required', 'string', 'max:255'],
            'email'         => ['required', 'string', 'email', 'max:255', Rule::unique('peserta', 'email')->ignore($peserta->id)],
            'nomor_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'asal_instansi' => ['nullable', 'string', 'max:255'],
        ], [
            'email.unique'        => 'Email sudah terdaftar pada sistem.',
            'nomor_telepon.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $peserta->update([
            'nama_lengkap'  => strip_tags($validated['nama_lengkap']),
            'email'         => strtolower(trim($validated['email'])),
            'nomor_telepon' => trim($validated['nomor_telepon']),
            'asal_instansi' => $validated['asal_instansi'] ? strip_tags($validated['asal_instansi']) : null,
        ]);

        return redirect()->route('admin.peserta.index')
            ->with('success', 'Data peserta berhasil diperbarui.');
    }

    /**
     * Hapus peserta dari sistem (Mendukung AJAX dan HTTP Normal).
     */
    public function destroy(Request $request, $id)
    {
        $peserta = Peserta::findOrFail($id);

        if (method_exists($peserta, 'forceDelete')) {
            $peserta->forceDelete();
        } else {
            $peserta->delete();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data peserta berhasil dihapus.'
            ]);
        }

        return redirect()->route('admin.peserta.index')
            ->with('success', 'Data peserta berhasil dihapus.');
    }

    /**
     * Helper privat untuk membuat nomor peserta unik terjamin (Zero Collision).
     */
    private function generateUniqueNomorPeserta(): string
    {
        $datePrefix = 'PKL-' . now()->format('Ymd') . '-';

        do {
            $random = strtoupper(Str::random(4));
            $nomorPeserta = $datePrefix . $random;
        } while (Peserta::where('nomor_peserta', $nomorPeserta)->exists());

        return $nomorPeserta;
    }
}
