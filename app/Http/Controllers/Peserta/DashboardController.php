<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Halaman Dashboard Utama Peserta Ujian
     */
    public function index()
    {
        $peserta = Auth::guard('peserta')->user();

        // Mengambil daftar ujian yang aktif / dipublish
        $ujians = Ujian::where('is_published', true)
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        return view('peserta.dashboard', compact('peserta', 'ujians'));
    }

    /**
     * Tampilkan Instruksi Ujian
     */
    public function showInstructions(Ujian $ujian)
    {
        $peserta = Auth::guard('peserta')->user();

        return view('peserta.instructions', compact('peserta', 'ujian'));
    }
}
