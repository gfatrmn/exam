<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SystemSettingController extends Controller
{
    public function index()
    {
        $settings = [
            'app_name' => SystemSetting::get('app_name', 'Portal Seleksi PKL'),
            'welcome_message' => SystemSetting::get('welcome_message', 'Silakan periksa jadwal ujian seleksi Anda...'),
            'app_logo' => SystemSetting::get('app_logo'),
            'app_favicon' => SystemSetting::get('app_favicon'),
            'primary_color' => SystemSetting::get('primary_color', '#4f46e5'),
            'sidebar_theme' => SystemSetting::get('sidebar_theme', 'dark'),
            'hero_gradient_from' => SystemSetting::get('hero_gradient_from', '#312e81'),
            'hero_gradient_to' => SystemSetting::get('hero_gradient_to', '#1e3a8a'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'primary_color' => $this->sanitizeHex($request->input('primary_color')),
            'hero_gradient_from' => $this->sanitizeHex($request->input('hero_gradient_from')),
            'hero_gradient_to' => $this->sanitizeHex($request->input('hero_gradient_to')),
        ]);

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'welcome_message' => ['required', 'string', 'max:1000'],
            'app_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'app_favicon' => ['nullable', 'file', 'mimes:png,ico', 'max:512'],
            'primary_color' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'sidebar_theme' => ['required', 'in:dark,light'],
            'hero_gradient_from' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'hero_gradient_to' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
        ]);

        SystemSetting::set('app_name', strip_tags($validated['app_name']));
        SystemSetting::set('welcome_message', strip_tags($validated['welcome_message']));
        SystemSetting::set('primary_color', $validated['primary_color']);
        SystemSetting::set('sidebar_theme', $validated['sidebar_theme']);
        SystemSetting::set('hero_gradient_from', $validated['hero_gradient_from']);
        SystemSetting::set('hero_gradient_to', $validated['hero_gradient_to']);

        if ($request->hasFile('app_logo')) {
            $oldLogo = SystemSetting::get('app_logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            SystemSetting::set('app_logo', $request->file('app_logo')->store('settings', 'public'));
        }

        if ($request->hasFile('app_favicon')) {
            $oldFavicon = SystemSetting::get('app_favicon');
            if ($oldFavicon && Storage::disk('public')->exists($oldFavicon)) {
                Storage::disk('public')->delete($oldFavicon);
            }
            SystemSetting::set('app_favicon', $request->file('app_favicon')->store('settings', 'public'));
        }

        AuditLog::log(
            'setting.update',
            'Mengubah konfigurasi identitas portal & warna tema'
        );

        return redirect()->back()->with('success', 'Pengaturan umum dan warna tema berhasil diperbarui.');
    }

    /**
     * Reset Pengaturan ke Default Pabrik & Hapus Seluruh Cache Setting
     */
    public function reset(): RedirectResponse
    {
        // 1. Hapus berkas fisik logo & favicon lama
        $oldLogo = SystemSetting::get('app_logo');
        if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
            Storage::disk('public')->delete($oldLogo);
        }

        $oldFavicon = SystemSetting::get('app_favicon');
        if ($oldFavicon && Storage::disk('public')->exists($oldFavicon)) {
            Storage::disk('public')->delete($oldFavicon);
        }

        // 2. Daftar nilai default
        $defaults = [
            'app_name' => 'Portal Seleksi PKL',
            'welcome_message' => 'Silakan periksa jadwal ujian seleksi Anda di bawah ini dan perhatikan instruksi sebelum memulai pengerjaan.',
            'app_logo' => null,
            'app_favicon' => null,
            'primary_color' => '#4f46e5',
            'sidebar_theme' => 'dark',
            'hero_gradient_from' => '#312e81',
            'hero_gradient_to' => '#1e3a8a',
        ];

        // 3. Simpan ke database & bersihkan cache per-key
        foreach ($defaults as $key => $value) {
            SystemSetting::set($key, $value);
            Cache::forget("system_setting.{$key}");
        }

        AuditLog::log(
            'setting.reset',
            'Mereset pengaturan sistem dan warna tema ke default pabrik'
        );

        return redirect()->back()->with('success', 'Pengaturan sistem & cache berhasil dikembalikan ke posisi default.');
    }

    private function sanitizeHex(?string $hex): ?string
    {
        if (! $hex) {
            return $hex;
        }
        $hex = trim($hex);

        return str_starts_with($hex, '#') ? $hex : '#'.$hex;
    }
}
