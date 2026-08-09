<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Peserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PesertaController extends Controller
{
    /**
     * Tampilkan daftar peserta dengan pencarian dan paginasi yang dioptimasi.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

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
            // Generate Nomor Peserta Unik di Level Server: PKL-YYYYMMDD-XXXX
            $nomorPeserta = $this->generateUniqueNomorPeserta();

            // Generate Random Plain Password untuk dibagikan oleh Admin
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
     * Hapus peserta dari sistem.
     */
    public function destroy($id)
    {
        $peserta = Peserta::findOrFail($id);

        // Gunakan forceDelete() agar terhapus permanen meski model pakai SoftDeletes
        if (method_exists($peserta, 'forceDelete')) {
            $peserta->forceDelete();
        } else {
            $peserta->delete();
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
