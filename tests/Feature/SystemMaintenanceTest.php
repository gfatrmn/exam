<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_admin_users_list(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.users.index'));

        $response->assertStatus(200);
        $response->assertSee($admin->name);
    }

    public function test_admin_can_create_new_admin_user(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin, 'web')
            ->post(route('admin.users.store'), [
                'name' => 'New Administrator',
                'email' => 'newadmin@example.com',
                'password' => 'password123',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'newadmin@example.com',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.create',
        ]);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = User::factory()->create();
        User::factory()->create(); // Second admin so total > 1

        $response = $this->actingAs($admin, 'web')
            ->delete(route('admin.users.destroy', $admin->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
        ]);
    }

    public function test_admin_can_download_database_backup(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.backup.download'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/sql');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'database.backup',
        ]);
    }

    public function test_admin_can_view_audit_logs(): void
    {
        $admin = User::factory()->create();
        AuditLog::log('test.action', 'Testing audit log display');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.audit-logs.index'));

        $response->assertStatus(200);
        $response->assertSee('Testing audit log display');
    }
}
