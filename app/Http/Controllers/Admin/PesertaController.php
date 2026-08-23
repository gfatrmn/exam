<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\PesertaImport;
use App\Models\AuditLog;
use App\Models\Peserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:peserta,email'],
            'nomor_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'asal_instansi' => ['nullable', 'string', 'max:255'],
        ], [
            'email.unique' => 'Email sudah terdaftar pada sistem.',
            'nomor_telepon.regex' => 'Format nomor telepon tidak valid.',
        ]);

        DB::beginTransaction();
        try {
            $nomorPeserta = $this->generateUniqueNomorPeserta();
            $randomPassword = Str::random(8);

            Peserta::create([
                'nomor_peserta' => $nomorPeserta,
                'nama_lengkap' => strip_tags($validated['nama_lengkap']),
                'email' => strtolower(trim($validated['email'])),
                'nomor_telepon' => trim($validated['nomor_telepon']),
                'asal_instansi' => $validated['asal_instansi'] ? strip_tags($validated['asal_instansi']) : null,
                'password' => Hash::make($randomPassword),
            ]);

            AuditLog::log(
                'peserta.create',
                "Menambahkan peserta baru: {$validated['nama_lengkap']} ({$nomorPeserta})",
                ['nomor_peserta' => $nomorPeserta, 'email' => $validated['email']]
            );

            DB::commit();

            return redirect()->route('admin.peserta.index')
                ->with('success', "Peserta berhasil ditambahkan. Nomor: {$nomorPeserta} | Password Akun: {$randomPassword}");
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan peserta: '.$e->getMessage());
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
            'file_excel.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv',
            'file_excel.max' => 'Ukuran file tidak boleh melebihi 5 MB.',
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
                $errorMessages[] = 'Baris '.$failure->row().': '.implode(', ', $failure->errors());
            }

            return redirect()->back()
                ->with('error', 'Gagal mengimpor data karena terdapat kesalahan validasi pada isi file:')
                ->withErrors($errorMessages);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat memproses file import: '.$e->getMessage());
        }
    }

    /**
     * Perbarui data peserta.
     */
    public function update(Request $request, $id)
    {
        $peserta = Peserta::findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('peserta', 'email')->ignore($peserta->id)],
            'nomor_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'asal_instansi' => ['nullable', 'string', 'max:255'],
        ], [
            'email.unique' => 'Email sudah terdaftar pada sistem.',
            'nomor_telepon.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $peserta->update([
            'nama_lengkap' => strip_tags($validated['nama_lengkap']),
            'email' => strtolower(trim($validated['email'])),
            'nomor_telepon' => trim($validated['nomor_telepon']),
            'asal_instansi' => $validated['asal_instansi'] ? strip_tags($validated['asal_instansi']) : null,
        ]);

        AuditLog::log(
            'peserta.update',
            "Mengubah data peserta: {$peserta->nama_lengkap} ({$peserta->nomor_peserta})",
            ['peserta_id' => $peserta->id]
        );

        return redirect()->route('admin.peserta.index')
            ->with('success', 'Data peserta berhasil diperbarui.');
    }

    /**
     * Hapus peserta dari sistem (Mendukung AJAX dan HTTP Normal).
     */
    public function destroy(Request $request, $id)
    {
        $peserta = Peserta::findOrFail($id);

        $nama = $peserta->nama_lengkap;
        $nomor = $peserta->nomor_peserta;
        $pesertaId = $peserta->id;

        if (method_exists($peserta, 'forceDelete')) {
            $peserta->forceDelete();
        } else {
            $peserta->delete();
        }

        AuditLog::log(
            'peserta.delete',
            "Menghapus data peserta: {$nama} ({$nomor})",
            ['peserta_id' => $pesertaId, 'nomor_peserta' => $nomor]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Data peserta berhasil dihapus.',
            ]);
        }

        return redirect()->route('admin.peserta.index')
            ->with('success', 'Data peserta berhasil dihapus.');
    }

    /**
     * Hapus masal data peserta terpilih secara efisien dan aman.
     */
    public function bulkDelete(Request $request)
    {
        // 1. Validasi Input (Max 1000 ID per siklus untuk proteksi performa DB)
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:1000',
            'ids.*' => 'required|string|exists:peserta,id',
        ], [
            'ids.required' => 'Tidak ada peserta yang dipilih untuk dihapus.',
            'ids.max' => 'Batas maksimum hapus masal adalah 1000 peserta sekali proses.',
            'ids.*.exists' => 'Salah satu data peserta yang dipilih tidak valid atau sudah dihapus.',
        ]);

        $ids = $validated['ids'];

        try {
            // 2. Jalankan Operasi dalam DB Transaction untuk Integritas Data
            $deletedCount = DB::transaction(function () use ($ids) {
                // Eksekusi Hapus Direct Massal via Single Query WHERE IN
                return Peserta::whereIn('id', $ids)->delete();
            });

            AuditLog::log(
                'peserta.bulk_delete',
                "Menghapus {$deletedCount} data peserta secara massal",
                ['count' => $deletedCount, 'ids' => $ids]
            );

            // 3. Response AJAX JSON
            return response()->json([
                'success' => true,
                'message' => "Berhasil menghapus {$deletedCount} data peserta.",
                'deleted_count' => $deletedCount,
            ], 200);
        } catch (\Throwable $th) {
            Log::error('Bulk Delete Peserta Error: '.$th->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data peserta terpilih dari database.',
            ], 500);
        }
    }

    /**
     * Reset password peserta ke password baru acak.
     */
    public function resetPassword(Request $request, $id)
    {
        $peserta = Peserta::findOrFail($id);
        $newPassword = Str::random(8);

        $peserta->update([
            'password' => Hash::make($newPassword),
        ]);

        AuditLog::log(
            'peserta.reset_password',
            "Mereset password akun peserta: {$peserta->nama_lengkap} ({$peserta->nomor_peserta})",
            ['peserta_id' => $peserta->id, 'nomor_peserta' => $peserta->nomor_peserta]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Password peserta {$peserta->nama_lengkap} berhasil direset.",
                'new_password' => $newPassword,
            ]);
        }

        return redirect()->back()->with('success', "Password peserta {$peserta->nama_lengkap} berhasil direset menjadi: {$newPassword}");
    }

    /**
     * Helper privat untuk membuat nomor peserta unik terjamin (Zero Collision).
     */
    private function generateUniqueNomorPeserta(): string
    {
        $datePrefix = 'PKL-'.now()->format('Ymd').'-';

        do {
            $random = strtoupper(Str::random(4));
            $nomorPeserta = $datePrefix.$random;
        } while (Peserta::where('nomor_peserta', $nomorPeserta)->exists());

        return $nomorPeserta;
    }
}
