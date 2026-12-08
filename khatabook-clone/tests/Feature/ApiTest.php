<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_returns_a_token(): void
    {
        $user = User::factory()->admin()->create(['password' => 'password123']);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/customers')->assertUnauthorized();
    }

    public function test_authenticated_user_can_list_customers(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Customer::factory()->count(2)->create();

        $this->getJson('/api/customers')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'customer_code', 'name', 'current_balance']]]);
    }

    public function test_authenticated_user_can_create_a_transaction_via_api(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $customer = Customer::factory()->create(['opening_balance' => 0, 'current_balance' => 0]);

        $this->postJson('/api/transactions', [
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 750,
            'payment_method' => 'upi',
            'transaction_date' => now()->toDateString(),
        ])->assertCreated();

        $this->assertEquals(750, $customer->fresh()->current_balance);
    }
}
