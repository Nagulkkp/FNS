<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_record_a_transaction_and_balance_updates(): void
    {
        $staff = User::factory()->create(); // staff by default
        $customer = Customer::factory()->create(['opening_balance' => 0, 'current_balance' => 0]);

        $this->actingAs($staff)->post('/transactions', [
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 2500,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect('/transactions');

        $this->assertDatabaseHas('transactions', ['amount' => 2500, 'transaction_type' => 'credit']);
        $this->assertEquals(2500, $customer->fresh()->current_balance);
    }

    public function test_transaction_amount_must_be_positive(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($admin)->post('/transactions', [
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => -50,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');
    }

    public function test_future_dated_transactions_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($admin)->post('/transactions', [
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 100,
            'payment_method' => 'cash',
            'transaction_date' => now()->addWeek()->toDateString(),
        ])->assertSessionHasErrors('transaction_date');
    }
}
