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
        ];

        foreach ($defaultSettings as $key => $value) {
            SystemSetting::set($key, $value);
        }
    }
}
