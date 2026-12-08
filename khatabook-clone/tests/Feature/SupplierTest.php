<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_supplier(): void
    {
        $this->actingAs($this->admin())->post('/suppliers', [
            'name' => 'Global Supplies',
            'phone' => '9123456780',
            'opening_balance' => 0,
            'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('suppliers', ['name' => 'Global Supplies']);
    }

    public function test_admin_can_update_and_delete_supplier(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->admin())->put("/suppliers/{$supplier->id}", [
            'name' => 'Renamed Supplier',
            'phone' => '9000000000',
            'status' => 'inactive',
        ])->assertRedirect();

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'name' => 'Renamed Supplier', 'status' => 'inactive']);

        $this->actingAs($this->admin())->delete("/suppliers/{$supplier->id}")->assertRedirect('/suppliers');
        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }
}
