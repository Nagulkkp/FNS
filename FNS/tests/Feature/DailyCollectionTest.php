<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LegacyLoanMigrationService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_migration_splits_non_loan_credits_and_allocates_payments_fifo(): void
    {
        $customer = Customer::factory()->create(['opening_balance' => 0]);
        $txnService = app(TransactionService::class);

        // Simulate imported transactions on non-loan primary ledger
        $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'credit',
            'amount'           => 1000,
            'transaction_date' => '2026-01-01',
        ]);
        $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'credit',
            'amount'           => 2000,
            'transaction_date' => '2026-01-10',
        ]);
        // Single payment of 1500 spans loan 1 (1000) and loan 2 (500)
        $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 1500,
            'transaction_date' => '2026-01-15',
        ]);

        $customer->refresh();
        $this->assertSame(1500.0, (float) $customer->current_balance);

        $migrationService = app(LegacyLoanMigrationService::class);
        $this->assertSame(1, $migrationService->pendingCustomerCount());

        $stats = $migrationService->migrate();
        $this->assertSame(1, $stats['migrated']);
        $this->assertSame(2, $stats['loans']);
        $this->assertSame(1, $stats['splits']);
        $this->assertSame(0, $stats['failed']);
        $this->assertSame(0, $migrationService->pendingCustomerCount());

        $customer->refresh();
        $this->assertSame(1500.0, (float) $customer->current_balance);

        $loans = Ledger::loans()->where('customer_id', $customer->id)->orderBy('start_date')->get();
        $this->assertCount(2, $loans);
        $this->assertSame('completed', $loans[0]->status);
        $this->assertSame(0.0, (float) $loans[0]->balance_amount);
        $this->assertSame('active', $loans[1]->status);
        $this->assertSame(1500.0, (float) $loans[1]->balance_amount);
    }

    public function test_collections_page_displays_synced_loans_and_records_inline_collection(): void
    {
        $admin = User::factory()->admin()->create();
        $area  = Area::create(['code' => 'A1', 'name' => 'Town Center', 'sort_order' => 1]);
        $cust  = Customer::factory()->create(['area_id' => $area->id, 'has_missing_amount' => false]);

        $txnService = app(TransactionService::class);
        $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $cust->id,
            'transaction_type' => 'credit',
            'amount'           => 1000,
            'transaction_date' => now()->subDays(5)->toDateString(),
        ]);

        // Before sync, pending banner appears
        $resBefore = $this->actingAs($admin)->get(route('collections.index'));
        $resBefore->assertOk();
        $resBefore->assertSee('Sync to Daily Collection');

        // Sync via web route
        $syncRes = $this->actingAs($admin)->post(route('collections.sync-loans'));
        $syncRes->assertRedirect(route('collections.index'));

        // After sync, loan is listed in Daily Collection
        $resAfter = $this->actingAs($admin)->get(route('collections.index'));
        $resAfter->assertOk();
        $resAfter->assertSee($cust->name);
        $resAfter->assertDontSee('No loans match the current filters.');

        $loan = Ledger::loans()->where('customer_id', $cust->id)->firstOrFail();

        // Record AJAX collection
        $collectRes = $this->actingAs($admin)
            ->postJson(route('collections.collect', $loan), ['amount' => 400]);

        $collectRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('loan.remaining', 600);

        $loan->refresh();
        $this->assertSame(600.0, (float) $loan->balance_amount);
        $this->assertSame('active', $loan->status);
    }

    public function test_installment_counts_follow_weekly_10_daily_100_and_monthly_max_6_rules(): void
    {
        $admin = User::factory()->admin()->create();
        $loanService = app(\App\Services\LoanService::class);

        $c1 = Customer::factory()->create(['name' => 'Weekly 12500']);
        $weekly1 = $loanService->create($c1, ['amount' => 12500, 'collection_type' => 'weekly', 'period_days' => 70]);
        $this->assertSame(10, $weekly1->installmentCount());
        $this->assertSame(1250.0, $weekly1->installmentAmount());
        $this->assertSame(1250.0, $weekly1->suggestedCollectionAmount());

        $c2 = Customer::factory()->create(['name' => 'Weekly 6250']);
        $weekly2 = $loanService->create($c2, ['amount' => 6250, 'collection_type' => 'weekly', 'period_days' => 100]);
        $this->assertSame(10, $weekly2->installmentCount());
        $this->assertSame(625.0, $weekly2->suggestedCollectionAmount());

        $c3 = Customer::factory()->create(['name' => 'Weekly 18750']);
        $weekly3 = $loanService->create($c3, ['amount' => 18750, 'collection_type' => 'weekly']);
        $this->assertSame(10, $weekly3->installmentCount());
        $this->assertSame(1875.0, $weekly3->suggestedCollectionAmount());

        $c4 = Customer::factory()->create(['name' => 'Daily 12500']);
        $daily = $loanService->create($c4, ['amount' => 12500, 'collection_type' => 'daily', 'period_days' => 100]);
        $this->assertSame(100, $daily->installmentCount());
        $this->assertSame(125.0, $daily->suggestedCollectionAmount());

        $c5 = Customer::factory()->create(['name' => 'Monthly 12000']);
        $monthly = $loanService->create($c5, ['amount' => 12000, 'collection_type' => 'monthly', 'period_days' => 365]);
        $this->assertSame(6, $monthly->installmentCount());
        $this->assertSame(2000.0, $monthly->suggestedCollectionAmount());

        $this->actingAs($admin)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertSee('placeholder="1250"', false)
            ->assertSee('placeholder="625"', false)
            ->assertSee('placeholder="1875"', false);
    }
}
