<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_access_settings(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->get('/settings')->assertForbidden();
    }

    public function test_staff_cannot_access_user_management(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->get('/users')->assertForbidden();
    }

    public function test_admin_can_access_settings_and_users(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/settings')->assertOk();
        $this->actingAs($admin)->get('/users')->assertOk();
    }

    public function test_staff_can_manage_customers(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->get('/customers')->assertOk();
    }
}
