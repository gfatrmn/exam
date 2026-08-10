<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Tampilkan Form Login Peserta
     */
    public function showLoginForm()
    {
        if (Auth::guard('peserta')->check()) {
            return redirect()->route('peserta.dashboard');
        }

        return view('peserta.auth.login');
    }

    /**
     * Proses Autentikasi Login (Login menggunakan Nama Peserta)
     */
    public function login(Request $request)
    {
        // 1. Validasi Input
        $request->validate([
            'nama_lengkap' => ['required', 'string', 'trim'],
            'password'     => ['required', 'string'],
        ], [
            'nama_lengkap.required' => 'Nama peserta wajib diisi.',
            'password.required'     => 'Password wajib diisi.',
        ]);

        // 2. Rate Limiting Protection (Maksimal 5 percobaan salah per menit)
        $throttleKey = Str::lower($request->input('nama_lengkap')) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'nama_lengkap' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // 3. Kredensial Login (Pakai nama_lengkap + password)
        $credentials = [
            'nama_lengkap' => $request->input('nama_lengkap'),
            'password'     => $request->input('password'),
        ];

        // 4. Attempt Auth Guard 'peserta'
        if (Auth::guard('peserta')->attempt($credentials, $request->boolean('remember'))) {
            // Hit / Reset rate limiter jika berhasil
            RateLimiter::clear($throttleKey);

            // Regenerasi Sesi untuk Keamanan (Mencegah Session Hijacking/Fixation)
            $request->session()->regenerate();

            $peserta = Auth::guard('peserta')->user();

            // Cek jika akun dinonaktifkan admin
            if (isset($peserta->is_active) && !$peserta->is_active) {
                Auth::guard('peserta')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'nama_lengkap' => 'Akun Anda dinonaktifkan oleh administrator. Silakan hubungi pengawas.',
                ]);
            }

            return redirect()->intended(route('peserta.dashboard'));
        }

        // Catat kegagalan attempt rate limiter
        RateLimiter::hit($throttleKey);

        return back()->withErrors([
            'nama_lengkap' => 'Nama peserta atau password yang Anda masukkan tidak sesuai.',
        ])->onlyInput('nama_lengkap');
    }

    /**
     * Logout Peserta
     */
    public function logout(Request $request)
    {
        Auth::guard('peserta')->logout();

        // Invalidate session & token CSRF
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('peserta.login');
    }
}
