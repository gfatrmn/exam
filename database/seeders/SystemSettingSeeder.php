<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaultSettings = [
            // Identitas & Branding
            'app_name' => 'Portal Seleksi PKL',
            'welcome_message' => 'Silakan periksa jadwal ujian seleksi Anda di bawah ini dan perhatikan instruksi sebelum memulai pengerjaan.',
            'app_logo' => null,
            'app_favicon' => null,

            // Theme & Custom Colors
            'primary_color' => '#4f46e5', // Warna Utama (Indigo)
            'sidebar_theme' => 'dark',    // 'dark' | 'light'
            'hero_gradient_from' => '#312e81', // Warna Awal Gradient Banner
            'hero_gradient_to' => '#1e3a8a',   // Warna Akhir Gradient Banner
        ];

        foreach ($defaultSettings as $key => $value) {
            SystemSetting::set($key, $value);
        }
    }
}
