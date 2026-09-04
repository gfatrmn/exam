<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSystemSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_settings_page(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.settings.general'));

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Sistem');
    }

    public function test_admin_can_update_system_settings(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin, 'web')
            ->put(route('admin.settings.update'), [
                'app_name' => 'Portal Test Baru',
                'welcome_message' => 'Selamat datang di ujian online baru',
                'primary_color' => '#10b981',
                'sidebar_theme' => 'light',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('Portal Test Baru', SystemSetting::get('app_name'));
        $this->assertEquals('Selamat datang di ujian online baru', SystemSetting::get('welcome_message'));
        $this->assertEquals('#10b981', SystemSetting::get('primary_color'));
        $this->assertEquals('light', SystemSetting::get('sidebar_theme'));
    }

    public function test_admin_can_reset_system_settings(): void
    {
        $admin = User::factory()->create();

        SystemSetting::set('app_name', 'Custom Name');

        $response = $this->actingAs($admin, 'web')
            ->post(route('admin.settings.reset'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('Portal Seleksi PKL', SystemSetting::get('app_name'));
    }
}
