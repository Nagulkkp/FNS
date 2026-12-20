<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_view_customer_list(): void
    {
        Customer::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get('/customers')
            ->assertOk()
            ->assertViewIs('customers.index');
    }

    public function test_admin_can_create_a_customer_with_primary_ledger(): void
    {
        $response = $this->actingAs($this->admin())->post('/customers', [
            'name' => 'Acme Traders',
            'phone' => '9876543210',
            'email' => 'acme@example.com',
            'opening_balance' => 1000,
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', ['name' => 'Acme Traders', 'current_balance' => 1000]);

        $customer = Customer::first();
        $this->assertEquals(1, $customer->ledgers()->count());
    }

    public function test_customer_creation_validates_required_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/customers', ['name' => '', 'phone' => ''])
            ->assertSessionHasErrors(['name'])
            ->assertSessionDoesntHaveErrors(['phone']);

        // Creating a customer without phone succeeds
        $this->actingAs($admin)
            ->post('/customers', [
                'name'   => 'No Phone Customer',
                'phone'  => '',
                'status' => 'active',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'name'  => 'No Phone Customer',
            'phone' => null,
        ]);

        // Invalid phone format is still rejected when provided
        $this->actingAs($admin)
            ->post('/customers', [
                'name'   => 'Bad Phone Customer',
                'phone'  => 'abc',
                'status' => 'active',
            ])
            ->assertSessionHasErrors(['phone']);
    }

    public function test_admin_can_update_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin())->put("/customers/{$customer->id}", [
            'name' => 'Updated Name',
            'phone' => '9999999999',
            'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'Updated Name']);
    }

    public function test_admin_can_delete_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/customers/{$customer->id}")
            ->assertRedirect('/customers');

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }
}
