<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CheckExamAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ambil status akses global dari cache (default: true)
        $aksesUjianBuka = (bool) Cache::get('sistem_akses_ujian_buka', true);

        if (! $aksesUjianBuka) {
            // 1. Jika request via AJAX/Fetch (Auto-Save / Toggle Bookmark)
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses pengerjaan ujian secara global telah ditutup oleh administrator.',
                    'access_closed' => true,
                ], 403);
            }

            // 2. Ambil parameter Ujian dari route jika ada
            $ujian = $request->route('ujian');

            // 3. Tampilkan Halaman Peringatan Khusus Ujian Ditutup
            return response()->view('peserta.ujian.closed', compact('ujian'), 403);
        }

        return $next($request);
    }
}
