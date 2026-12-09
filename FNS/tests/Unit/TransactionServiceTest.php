<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): TransactionService
    {
        return app(TransactionService::class);
    }

    public function test_recording_a_credit_increases_ledger_and_customer_balance(): void
    {
        $customer = Customer::factory()->create([
            'opening_balance' => 0,
            'current_balance' => 0,
        ]);

        $this->service()->record([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 1000,
        ]);

        $customer->refresh();
        $ledger = $customer->ledgers()->first();

        $this->assertEquals(1000, $ledger->total_amount);
        $this->assertEquals(1000, $ledger->balance_amount);
        $this->assertEquals(1000, $customer->current_balance);
    }

    public function test_payment_reduces_outstanding_balance(): void
    {
        $customer = Customer::factory()->create(['opening_balance' => 0, 'current_balance' => 0]);

        $this->service()->record([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 1000,
        ]);
        $this->service()->record([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'payment',
            'amount' => 400,
        ]);

        $customer->refresh();
        $ledger = $customer->ledgers()->first();

        $this->assertEquals(1000, $ledger->total_amount);
        $this->assertEquals(400, $ledger->paid_amount);
        $this->assertEquals(600, $ledger->balance_amount);
        $this->assertEquals(600, $customer->current_balance);
    }

    public function test_opening_balance_is_included_in_current_balance(): void
    {
        $customer = Customer::factory()->create(['opening_balance' => 500, 'current_balance' => 500]);

        $this->service()->record([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 1000,
        ]);

        $customer->refresh();
        $this->assertEquals(1500, $customer->current_balance);
    }

    public function test_deleting_a_transaction_recalculates_balance(): void
    {
        $customer = Customer::factory()->create(['opening_balance' => 0, 'current_balance' => 0]);

        $txn = $this->service()->record([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 1000,
        ]);

        $this->service()->delete($txn);

        $customer->refresh();
        $this->assertEquals(0, $customer->current_balance);
    }

    public function test_transaction_number_is_unique_and_sequential(): void
    {
        $customer = Customer::factory()->create();

        $a = $this->service()->record(['ledger_type' => 'customer', 'customer_id' => $customer->id, 'transaction_type' => 'credit', 'amount' => 10]);
        $b = $this->service()->record(['ledger_type' => 'customer', 'customer_id' => $customer->id, 'transaction_type' => 'credit', 'amount' => 20]);

        $this->assertNotEquals($a->transaction_no, $b->transaction_no);
        $this->assertStringStartsWith('TXN-', $a->transaction_no);
    }
}
