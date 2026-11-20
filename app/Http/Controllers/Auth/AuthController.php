<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Tampilkan Form Login Universal
     */
    public function showLoginForm()
    {
        // Jika sudah terautentikasi sebagai Admin (Guard Web)
        if (Auth::guard('web')->check()) {
            return redirect()->route('admin.dashboard');
        }

        // Jika sudah terautentikasi sebagai Peserta (Guard Peserta)
        if (Auth::guard('peserta')->check()) {
            return redirect()->route('peserta.dashboard');
        }

        return view('auth.login');
    }

    /**
     * Proses Login Universal (Support Admin & Peserta)
     */
    public function login(Request $request)
    {
        // 1. Sanitasi Input (Perbaikan: Hindari validator 'trim' ilegal di Laravel)
        $request->merge([
            'login_input' => trim((string) $request->input('login_input')),
        ]);

        // 2. Validasi Input
        $request->validate([
            'login_input' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login_input.required' => 'Email / Nama / ID Peserta wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = $request->input('login_input');
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // 3. Proteksi Rate Limiter (Max 5x percobaan salah per IP & input)
        $throttleKey = Str::lower($loginInput).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login_input' => "Terlalu banyak percobaan gagal. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // ----------------------------------------------------
        // 4. ATTEMPT 1: LOGIN SEBAGAI ADMIN (Guard 'web')
        // ----------------------------------------------------
        $adminField = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
        if (Auth::guard('web')->attempt([$adminField => $loginInput, 'password' => $password], $remember)) {
            RateLimiter::clear($throttleKey);

            // Keamanan: Invalidate & Regenerate Session ID
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        // ----------------------------------------------------
        // 5. ATTEMPT 2: LOGIN SEBAGAI PESERTA (Guard 'peserta')
        // ----------------------------------------------------
        $pesertaAttempt = Auth::guard('peserta')->attempt(['nama_lengkap' => $loginInput, 'password' => $password], $remember)
            || Auth::guard('peserta')->attempt(['nomor_peserta' => $loginInput, 'password' => $password], $remember)
            || Auth::guard('peserta')->attempt(['email' => $loginInput, 'password' => $password], $remember);

        if ($pesertaAttempt) {
            $peserta = Auth::guard('peserta')->user();

            // Check Status Keaktifan Akun Peserta
            if (isset($peserta->is_active) && ! $peserta->is_active) {
                Auth::guard('peserta')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'login_input' => 'Akun Anda dinonaktifkan oleh administrator. Silakan hubungi pengawas.',
                ])->onlyInput('login_input');
            }

            RateLimiter::clear($throttleKey);

            // Keamanan: Invalidate & Regenerate Session ID
            $request->session()->regenerate();

            return redirect()->intended(route('peserta.dashboard'));
        }

        // 6. Catat Kegagalan Attempt (Trigger Rate Limiter)
        RateLimiter::hit($throttleKey);

        return back()->withErrors([
            'login_input' => 'Identitas akun atau password yang Anda masukkan salah.',
        ])->onlyInput('login_input');
    }

    /**
     * Logout Universal (Admin & Peserta)
     */
    public function logout(Request $request)
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        if (Auth::guard('peserta')->check()) {
            Auth::guard('peserta')->logout();
        }

        // Keamanan: Bersihkan Seluruh Payload Sesi & Regenerate CSRF Token
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
