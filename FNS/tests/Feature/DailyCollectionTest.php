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

    public function test_collections_search_respects_status_filter_and_is_case_insensitive(): void
    {
        $admin = User::factory()->admin()->create();
        $loanService = app(\App\Services\LoanService::class);

        $cust = Customer::factory()->create([
            'name'               => 'Meena Alakesan VV Fns',
            'has_missing_amount' => false,
        ]);

        // Completed loan (paid yesterday so it is not kept by today's collection rule)
        $completedLoan = $loanService->create($cust, [
            'amount'          => 5000,
            'collection_type' => 'weekly',
            'start_date'      => now()->subDays(10)->toDateString(),
        ]);
        $loanService->recordCollection($completedLoan, [
            'amount'           => 5000,
            'transaction_date' => now()->subDay()->toDateString(),
        ]);
        $this->assertSame('completed', $completedLoan->fresh()->status);

        // Active loan
        $activeLoan = $loanService->create($cust, [
            'amount'          => 12500,
            'collection_type' => 'weekly',
            'start_date'      => now()->subDays(5)->toDateString(),
        ]);
        $this->assertSame('active', $activeLoan->fresh()->status);

        // 1. Default page load: only active loan appears
        $this->actingAs($admin)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertSee($activeLoan->ledger_no)
            ->assertDontSee($completedLoan->ledger_no);

        // 2. Name search with default/active status & mixed case: only active loan appears
        $this->actingAs($admin)
            ->getJson(route('collections.index', ['customer' => 'ALAKESAN', 'status' => ['active']]))
            ->assertOk()
            ->assertJsonPath('totalCount', 1)
            ->assertSee($activeLoan->ledger_no)
            ->assertDontSee($completedLoan->ledger_no);

        // 3. Name search without status param (lowercase): defaults to active only
        $this->actingAs($admin)
            ->getJson(route('collections.index', ['customer' => 'alakesan']))
            ->assertOk()
            ->assertJsonPath('totalCount', 1)
            ->assertSee($activeLoan->ledger_no)
            ->assertDontSee($completedLoan->ledger_no);

        // 4. Name search with Completed status filter: only completed loan appears
        $this->actingAs($admin)
            ->getJson(route('collections.index', ['customer' => 'alakesan', 'status' => ['completed']]))
            ->assertOk()
            ->assertJsonPath('totalCount', 1)
            ->assertSee($completedLoan->ledger_no)
            ->assertDontSee($activeLoan->ledger_no);

        // 5. Name search with All Statuses (status[]=): both active and completed appear
        $this->actingAs($admin)
            ->getJson(route('collections.index', ['customer' => 'aLaKeSaN', 'status' => ['']]))
            ->assertOk()
            ->assertJsonPath('totalCount', 2)
            ->assertSee($activeLoan->ledger_no)
            ->assertSee($completedLoan->ledger_no);

        // 6. Verify PostgreSQL grammar compiles case-insensitive whereLike as ILIKE
        $pgGrammar = new \Illuminate\Database\Query\Grammars\PostgresGrammar(
            \Illuminate\Support\Facades\DB::connection()
        );
        $pgSql = (new \Illuminate\Database\Query\Builder(
            \Illuminate\Support\Facades\DB::connection(),
            $pgGrammar
        ))->from('customers')->whereLike('name', '%alakesan%')->toSql();
        $this->assertStringContainsString('ilike', strtolower($pgSql));
    }

    public function test_collections_and_quick_collect_support_custom_past_entry_date(): void
    {
        $admin = User::factory()->admin()->create();
        $loanService = app(\App\Services\LoanService::class);
        $cust = Customer::factory()->create(['has_missing_amount' => false]);

        $loan = $loanService->create($cust, [
            'amount'          => 5000,
            'collection_type' => 'weekly',
            'start_date'      => now()->subDays(10)->toDateString(),
        ]);

        $yesterday = now()->subDay()->toDateString();

        // 1. Daily collection index renders global & row date inputs + searchable select enhancer
        $this->actingAs($admin)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertSee('id="dcGlobalEntryDate"', false)
            ->assertSee('name="transaction_date"', false)
            ->assertSee('id="qcDateInput"', false)
            ->assertSee('initSearchableSelects', false);

        // 2. Inline collection recorded for yesterday returns is_today=false and stores yesterday's date
        $res = $this->actingAs($admin)
            ->postJson(route('collections.collect', $loan), [
                'amount'           => 500,
                'transaction_date' => $yesterday,
            ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_today', false)
            ->assertJsonPath('transaction_date', $yesterday)
            ->assertJsonPath('today.count', 0)
            ->assertJsonPath('loan.remaining', 4500);

        $txn1 = Transaction::where('ledger_id', $loan->id)
            ->where('transaction_type', 'payment')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($yesterday, $txn1->transaction_date->toDateString());
        $this->assertSame($yesterday, $txn1->collected_at->toDateString());

        // 3. Quick Collect recorded for yesterday also stores yesterday's date
        $qcRes = $this->actingAs($admin)
            ->postJson(route('collections.quick-collect'), [
                'customer_id'      => $cust->id,
                'transaction_type' => 'payment',
                'amount'           => 500,
                'payment_method'   => 'cash',
                'transaction_date' => $yesterday,
            ]);

        $qcRes->assertOk()->assertJsonPath('ok', true);
        $txn2 = Transaction::where('ledger_id', $loan->id)
            ->where('transaction_type', 'payment')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($yesterday, $txn2->transaction_date->toDateString());
        $this->assertSame(4000.0, (float) $loan->fresh()->balance_amount);

        // 4. Inline entry update can move today's entry to yesterday
        $todayRes = $this->actingAs($admin)
            ->postJson(route('collections.collect', $loan), [
                'amount'           => 250,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('is_today', true)
            ->assertJsonPath('today.count', 1);

        $todayTxn = Transaction::where('ledger_id', $loan->id)
            ->where('transaction_type', 'payment')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('collections.update-entry', $todayTxn), [
                'amount'           => 300,
                'transaction_date' => $yesterday,
            ])
            ->assertOk()
            ->assertJsonPath('today.count', 0)
            ->assertJsonPath('loan.remaining', 3700);

        $this->assertSame($yesterday, $todayTxn->fresh()->transaction_date->toDateString());

        // 5. Future dates are rejected
        $this->actingAs($admin)
            ->post(route('collections.collect', $loan), [
                'amount'           => 100,
                'transaction_date' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('transaction_date');
    }

    public function test_loan_amount_can_be_edited_and_recalculates_balances(): void
    {
        $admin = User::factory()->admin()->create();
        $loanService = app(\App\Services\LoanService::class);
        $cust = Customer::factory()->create(['opening_balance' => 0]);

        $loan = $loanService->create($cust, [
            'amount'          => 10000,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => now()->subDays(5)->toDateString(),
        ]);

        $loanService->recordCollection($loan, ['amount' => 3000]);

        // Edit page shows editable loan_amount field without "Cannot be changed"
        $this->actingAs($admin)
            ->get(route('loans.edit', $loan))
            ->assertOk()
            ->assertSee('name="loan_amount"', false)
            ->assertDontSee('Cannot be changed');

        // 1. Increase loan amount from 10000 to 12500
        $this->actingAs($admin)
            ->put(route('loans.update', $loan), [
                'loan_amount'      => 12500,
                'principal_amount' => 10000,
                'collection_type'  => 'weekly',
                'period_days'      => 70,
                'start_date'       => now()->subDays(5)->toDateString(),
                'remarks'          => 'Updated amount',
            ])
            ->assertRedirect(route('customers.show', $cust));

        $loan->refresh();
        $this->assertSame(12500.0, (float) $loan->total_amount);
        $this->assertSame(3000.0, (float) $loan->paid_amount);
        $this->assertSame(9500.0, (float) $loan->balance_amount);
        $this->assertSame('active', $loan->status);
        $this->assertSame(9500.0, (float) $cust->fresh()->current_balance);

        // 2. Reduce loan amount to equal paid amount (3000) -> auto-completes loan
        $this->actingAs($admin)
            ->put(route('loans.update', $loan), [
                'loan_amount'     => 3000,
                'collection_type' => 'weekly',
                'period_days'     => 70,
                'start_date'      => now()->subDays(5)->toDateString(),
            ])
            ->assertRedirect(route('customers.show', $cust));

        $loan->refresh();
        $this->assertSame(3000.0, (float) $loan->total_amount);
        $this->assertSame(0.0, (float) $loan->balance_amount);
        $this->assertSame('completed', $loan->status);
        $this->assertSame(0.0, (float) $cust->fresh()->current_balance);

        // 3. Loan with 0 credit transactions (e.g. missing disbursal) gets credit created on edit
        $zeroLoan = app(\App\Services\LedgerService::class)->create([
            'ledger_type'     => 'customer',
            'customer_id'     => $cust->id,
            'is_loan'         => true,
            'collection_type' => 'daily',
            'period_days'     => 100,
            'start_date'      => now()->toDateString(),
            'due_date'        => now()->addDays(100)->toDateString(),
            'status'          => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('loans.update', $zeroLoan), [
                'loan_amount'      => 11875,
                'principal_amount' => 9500,
                'collection_type'  => 'daily',
                'period_days'      => 100,
                'start_date'       => now()->toDateString(),
            ])
            ->assertRedirect(route('customers.show', $cust));

        $zeroLoan->refresh();
        $this->assertSame(11875.0, (float) $zeroLoan->total_amount);
        $this->assertSame(11875.0, (float) $zeroLoan->balance_amount);
        $this->assertSame(11875.0, (float) $cust->fresh()->current_balance);
    }

    public function test_customer_profile_ledger_history_shows_per_loan_running_balance_and_all_history_balance(): void
    {
        $admin = User::factory()->admin()->create();
        $cust  = Customer::factory()->create(['opening_balance' => 12500]);

        $loan = app(\App\Services\LoanService::class)->create($cust, [
            'amount'          => 12500,
            'collection_type' => 'daily',
            'period_days'     => 100,
            'start_date'      => now()->toDateString(),
        ]);

        $txn = Transaction::where('ledger_id', $loan->id)
            ->where('transaction_type', 'credit')
            ->firstOrFail();

        $res = $this->actingAs($admin)->get(route('customers.show', $cust));
        $res->assertOk()
            ->assertViewHas('runningBalMap', fn ($m) => ($m[$txn->id] ?? null) === 25000.0)
            ->assertViewHas('ledgerRunningBalMap', fn ($m) => ($m[$txn->id] ?? null) === 12500.0)
            ->assertSee('data-bal-ledger="₹12,500.00"', false)
            ->assertSee('data-bal-all="₹25,000.00"', false)
            ->assertSee('data-loan-id="all-opening"', false)
            ->assertSee('id="customerNewEntryBtn"', false)
            ->assertSee('New Loan');
    }

    public function test_supplier_profile_has_add_entry_form_with_date_and_records_transaction(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = \App\Models\Supplier::factory()->create(['opening_balance' => 0]);
        $yesterday = now()->subDay()->toDateString();

        $this->actingAs($admin)
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('Add Entry')
            ->assertSee('name="transaction_date"', false)
            ->assertSee('New Entry');

        $this->actingAs($admin)
            ->post(route('transactions.store'), [
                'ledger_type'      => 'supplier',
                'supplier_id'      => $supplier->id,
                'transaction_type' => 'payment',
                'amount'           => 5000,
                'payment_method'   => 'cash',
                'transaction_date' => $yesterday,
                'note'             => 'Supplier receipt',
                'redirect_to'      => route('suppliers.show', $supplier),
            ])
            ->assertRedirect(route('suppliers.show', $supplier));

        $txn = Transaction::latest('id')->firstOrFail();
        $this->assertSame($yesterday, $txn->transaction_date->toDateString());
        $this->assertSame($yesterday, $txn->collected_at->toDateString());
        $this->assertSame(-5000.0, (float) $supplier->fresh()->current_balance);
    }

    public function test_transactions_page_displays_header_totals_for_all_and_filtered_results(): void
    {
        $admin    = User::factory()->admin()->create();
        $area     = Area::create(['code' => 'T9', 'name' => 'Market', 'sort_order' => 1]);
        $cust     = Customer::factory()->create(['name' => 'Arun Kumar', 'area_id' => $area->id]);
        $supplier = \App\Models\Supplier::factory()->create(['name' => 'Muthu Supplier']);
        $txnSvc   = app(TransactionService::class);

        $today     = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $txnSvc->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $cust->id,
            'transaction_type' => 'credit',
            'amount'           => 10000,
            'payment_method'   => 'cash',
            'transaction_date' => $yesterday,
        ]);
        $txnSvc->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $cust->id,
            'transaction_type' => 'payment',
            'amount'           => 1500,
            'payment_method'   => 'upi',
            'transaction_date' => $today,
        ]);
        $txnSvc->record([
            'ledger_type'      => 'supplier',
            'supplier_id'      => $supplier->id,
            'transaction_type' => 'credit',
            'amount'           => 2500,
            'payment_method'   => 'cash',
            'transaction_date' => $today,
        ]);

        // 1. Unfiltered header totals
        $this->actingAs($admin)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertViewHas('summary', fn ($s) =>
                $s['total_count'] === 3
                && $s['total_given'] === 12500.0
                && $s['customer_given'] === 10000.0
                && $s['supplier_given'] === 2500.0
                && $s['total_collected'] === 1500.0
                && $s['net'] === 11000.0
                && $s['customer_net'] === 8500.0
                && $s['cash_count'] === 2
                && $s['upi_count'] === 1
            )
            ->assertSee('Customer Given')
            ->assertSee('Supplier Return')
            ->assertSee('Total Given')
            ->assertSee('Total Collected')
            ->assertSee('Matching Entries');

        // 2. Filtered by date=today & method=cash -> only supplier ₹2,500 credit matches
        $this->actingAs($admin)
            ->get(route('transactions.index', ['from' => $today, 'to' => $today, 'method' => 'cash']))
            ->assertOk()
            ->assertViewHas('summary', fn ($s) =>
                $s['total_count'] === 1
                && $s['total_given'] === 2500.0
                && $s['total_collected'] === 0.0
                && $s['net'] === 2500.0
            )
            ->assertSee('Method: CASH')
            ->assertSee('Active filters:');

        // 3. Search matches supplier name case-insensitively
        $this->actingAs($admin)
            ->get(route('transactions.index', ['search' => 'muthu']))
            ->assertOk()
            ->assertViewHas('summary', fn ($s) =>
                $s['total_count'] === 1
                && $s['total_given'] === 2500.0
            )
            ->assertSee('Muthu Supplier');
    }

    public function test_customers_list_can_be_filtered_by_added_date_range(): void
    {
        $admin = User::factory()->admin()->create();

        $oldCust = Customer::factory()->create([
            'name'            => 'Old Added Customer',
            'current_balance' => 1000,
        ]);
        $oldCust->forceFill(['created_at' => now()->subDays(30)])->saveQuietly();

        // PDF-imported customer whose row created_at is this month, but whose
        // earliest business transaction was 45 days ago -> should NOT match this month
        $pdfImport = \App\Models\PdfImport::create([
            'user_id'           => $admin->id,
            'original_filename' => 'khata.pdf',
            'extracted_rows'    => [],
            'import_results'    => [],
        ]);
        $importedOldCust = Customer::factory()->create([
            'name'            => 'Imported Historical Customer',
            'current_balance' => 5000,
            'pdf_import_id'   => $pdfImport->id,
        ]);
        app(TransactionService::class)->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $importedOldCust->id,
            'transaction_type' => 'credit',
            'amount'           => 5000,
            'transaction_date' => now()->subDays(45)->toDateString(),
        ]);

        $todayCust = Customer::factory()->create([
            'name'            => 'Today Added Customer',
            'current_balance' => 2500,
        ]);

        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $oldDate = now()->subDays(30)->toDateString();

        // 1. Page renders added-date filter controls
        $this->actingAs($admin)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('id="custFromDate"', false)
            ->assertSee('id="custToDate"', false)
            ->assertSee('id="custAddedTodayBtn"', false);

        // 2. Filter this month via AJAX -> excludes 45-day-old PDF imported customer, includes Today Added Customer
        $ajaxHeaders = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
        $this->actingAs($admin)
            ->get(route('customers.index', ['from' => $monthStart, 'to' => $today]), $ajaxHeaders)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('youllGet', '₹2,500.00')
            ->assertSee('Today Added Customer')
            ->assertDontSee('Imported Historical Customer')
            ->assertDontSee('Old Added Customer');

        // 3. Filter added 30 days ago -> returns only Old Added Customer
        $this->actingAs($admin)
            ->get(route('customers.index', ['from' => $oldDate, 'to' => $oldDate]), $ajaxHeaders)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('youllGet', '₹1,000.00')
            ->assertSee('Old Added Customer')
            ->assertDontSee('Today Added Customer');
    }

    public function test_customers_opening_balance_filter_and_route_map_controls(): void
    {
        $admin = User::factory()->admin()->create();

        $withOpening = Customer::factory()->create([
            'name'            => 'Customer With Opening',
            'opening_balance' => 12500,
            'current_balance' => 12500,
            'latitude'        => 13.0827,
            'longitude'       => 80.2707,
        ]);
        $withoutOpening = Customer::factory()->create([
            'name'            => 'Customer Zero Opening',
            'opening_balance' => 0,
            'current_balance' => 5000,
            'latitude'        => 13.0850,
            'longitude'       => 80.2750,
        ]);

        // 1. Opening balance filter lists only customers with non-zero opening_balance
        $ajaxHeaders = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
        $this->actingAs($admin)
            ->get(route('customers.index', ['filter' => 'opening']), $ajaxHeaders)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('youllGet', '₹12,500.00')
            ->assertSee('Customer With Opening')
            ->assertDontSee('Customer Zero Opening');

        // 2. Route map renders high-zoom satellite layer, dual route mode switcher, guided navigator & stop zoom buttons
        $this->actingAs($admin)
            ->get(route('reports.today-collections'))
            ->assertOk()
            ->assertSee('Satellite (Hybrid)', false)
            ->assertSee('maxZoom: 22', false)
            ->assertSee('data-route-mode="collection_date"', false)
            ->assertSee('data-route-mode="customer"', false)
            ->assertSee('id="startGuidedRouteBtn"', false)
            ->assertSee('id="guidedRouteBar"', false)
            ->assertSee('id="fitRouteBoundsBtn"', false)
            ->assertSee('route-zoom-btn', false)
            ->assertSee('route-pin-tooltip', false);

        // 3. Collection Date route prioritizes entry collector_lat/lng over customer permanent pin
        $area1 = Area::create(['code' => 'R1', 'name' => 'First Area', 'sort_order' => 1]);
        $area2 = Area::create(['code' => 'R2', 'name' => 'Second Area', 'sort_order' => 2]);

        $c1 = Customer::factory()->create([
            'name'      => 'Entry GPS Customer',
            'area_id'   => $area2->id,
            'latitude'  => 13.01000000,
            'longitude' => 80.20000000,
        ]);
        $c2 = Customer::factory()->create([
            'name'      => 'Area One Customer',
            'area_id'   => $area1->id,
            'latitude'  => 13.09000000,
            'longitude' => 80.29000000,
        ]);

        app(TransactionService::class)->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $c1->id,
            'transaction_type' => 'payment',
            'amount'           => 500,
            'transaction_date' => now()->toDateString(),
            'collector_lat'    => '13.05550000',
            'collector_lng'    => '80.25550000',
        ]);

        $report = app(\App\Services\TodayCollectionReportService::class)->generate(now()->toDateString());
        $entryStop = collect($report['mapped_stops'])->firstWhere('customer_id', $c1->id);
        $this->assertNotNull($entryStop);
        $this->assertEquals(13.0555, $entryStop['latitude']);
        $this->assertEquals(80.2555, $entryStop['longitude']);
        $this->assertSame('entry', $entryStop['location_source']);

        // 4. Customer Wise Route follows Area Master sort_order (R1 before R2)
        $routeIds = array_column($report['customer_route'], 'customer_id');
        $posA1 = array_search($c2->id, $routeIds, true);
        $posA2 = array_search($c1->id, $routeIds, true);
        $this->assertNotFalse($posA1);
        $this->assertNotFalse($posA2);
        $this->assertLessThan($posA2, $posA1);

        $this->actingAs($admin)
            ->get(route('reports.today-collections', ['route_mode' => 'customer']))
            ->assertOk()
            ->assertSee('Customer Wise Route')
            ->assertSee('Area One Customer')
            ->assertSee('Entry GPS Customer')
            ->assertSee('fetchOsrmRoadRoute', false)
            ->assertSee('pendingRouteStops', false);

        // 5. Pending markers in collection_date mode carry pending_order and follow Area Master order
        $cPending1 = Customer::factory()->create([
            'name'            => 'Pending R1',
            'area_id'         => $area1->id,
            'current_balance' => 1000,
            'latitude'        => 13.09500000,
            'longitude'       => 80.29500000,
        ]);
        $cPending2 = Customer::factory()->create([
            'name'            => 'Pending R2',
            'area_id'         => $area2->id,
            'current_balance' => 1000,
            'latitude'        => 13.01500000,
            'longitude'       => 80.20500000,
        ]);
        \App\Support\AppCache::bump();

        $reportWithPending = app(\App\Services\TodayCollectionReportService::class)->generate(now()->toDateString());
        $pendingIds = array_column($reportWithPending['pending_markers'], 'customer_id');
        $posP1 = array_search($cPending1->id, $pendingIds, true);
        $posP2 = array_search($cPending2->id, $pendingIds, true);
        $this->assertNotFalse($posP1);
        $this->assertNotFalse($posP2);
        $this->assertLessThan($posP2, $posP1);
        $this->assertSame(1, $reportWithPending['pending_markers'][0]['pending_order']);
    }

    public function test_clicking_customer_area_can_change_area_inline_via_ajax(): void
    {
        $admin = User::factory()->admin()->create();
        $areaOld = Area::create(['code' => 'OTHERS', 'name' => 'Others', 'sort_order' => 1]);
        $areaNew = Area::create(['code' => 'SPT1', 'name' => 'SPT Route 1', 'sort_order' => 2]);

        $customer = Customer::factory()->create([
            'name'    => 'Marakatham Test',
            'area_id' => $areaOld->id,
        ]);

        // List, panel & profile render clickable data-change-area badge & Change Area modal
        $this->actingAs($admin)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('id="changeCustomerAreaModal"', false)
            ->assertSee('data-change-area', false)
            ->assertSee('OTHERS');

        $this->actingAs($admin)
            ->get(route('customers.panel', $customer))
            ->assertOk()
            ->assertSee('data-change-area', false)
            ->assertSee('OTHERS');

        $this->actingAs($admin)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('data-change-area', false);

        // PATCH updates customer area via AJAX
        $ajaxHeaders = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
        $this->actingAs($admin)
            ->patch(route('customers.update-area', $customer), ['area_id' => $areaNew->id], $ajaxHeaders)
            ->assertOk()
            ->assertJson([
                'ok'          => true,
                'customer_id' => $customer->id,
                'area_id'     => $areaNew->id,
                'area_code'   => 'SPT1',
                'area_name'   => 'SPT Route 1',
            ]);

        $this->assertSame($areaNew->id, $customer->fresh()->area_id);

        // Clearing area to null also works cleanly
        $this->actingAs($admin)
            ->patch(route('customers.update-area', $customer), ['area_id' => null], $ajaxHeaders)
            ->assertOk()
            ->assertJson([
                'ok'        => true,
                'area_id'   => null,
                'area_code' => null,
            ]);

        $this->assertNull($customer->fresh()->area_id);
    }

    public function test_customer_profile_from_collections_keeps_collection_nav_active_and_preserves_exact_back_state(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['name' => 'Bharathi Test']);
        $ledger = Ledger::factory()->create([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'is_loan'     => true,
            'status'      => 'active',
        ]);

        // 1. Daily Collection links to customer profile with from=collections & includes state restoration hooks
        $this->actingAs($admin)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertSee('from=collections', false)
            ->assertSee('__fnsRestoreListState', false);

        // 2. Opening Customer Profile from Daily Collection does NOT activate Customers tab; activates Daily Collection & sets smart Back URL
        $collReturn = '/collections?status=active&customer=Bharathi';
        $fromCollHtml = $this->actingAs($admin)
            ->get(route('customers.show', ['customer' => $customer->id, 'from' => 'collections', 'return_to' => $collReturn]))
            ->assertOk()
            ->assertSee('Back to Daily Collection')
            ->assertSee('href="' . e($collReturn) . '"', false)
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/class="nav-link active"[^>]*href="[^"]*\/customers"/', $fromCollHtml);
        $this->assertMatchesRegularExpression('/class="nav-link active"[^>]*href="[^"]*\/collections"/', $fromCollHtml);

        // 3. Opening Customer Profile from Customers filtered page keeps exact Customers URL on Back button
        $custReturn = '/customers?page=2&search=Bharathi';
        $fromCustHtml = $this->actingAs($admin)
            ->get(route('customers.show', ['customer' => $customer->id, 'return_to' => $custReturn]))
            ->assertOk()
            ->assertSee('Back to Customers')
            ->assertSee('href="' . e($custReturn) . '"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/class="nav-link active"[^>]*href="[^"]*\/customers"/', $fromCustHtml);

        // 4. Open-redirect / external return_to values are rejected cleanly
        $this->actingAs($admin)
            ->get(route('customers.show', ['customer' => $customer->id, 'from' => 'collections', 'return_to' => 'https://evil.example/phish']))
            ->assertOk()
            ->assertSee('Back to Daily Collection')
            ->assertDontSee('evil.example');

        // 5. Customers index includes customer selection state restoration helpers
        $this->actingAs($admin)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('__fnsRestoreListState', false)
            ->assertSee('openMobileCustomerShow', false)
            ->assertSee('data-smart-back', false);

        // 6. All main index pages automatically render a Back button while Dashboard does not
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertDontSee('data-fallback-url="', false);
        foreach ([
            route('suppliers.index'),
            route('ledgers.index'),
            route('transactions.index'),
            route('reminders.index'),
            route('reports.today-collections'),
            route('reports.index'),
            route('areas.index'),
            route('users.index'),
            route('import.index'),
        ] as $pageUrl) {
            $this->actingAs($admin)
                ->get($pageUrl)
                ->assertOk()
                ->assertSee('data-fallback-url="', false);
        }

        // 7. Inner show/edit/create pages honor return_to cleanly and PJAX renders universal scroll restoration
        $txnReturn = '/transactions?page=3&type=payment';
        $this->actingAs($admin)
            ->get(route('ledgers.show', ['ledger' => $ledger->id, 'return_to' => $txnReturn]))
            ->assertOk()
            ->assertSee('data-smart-back', false)
            ->assertSee('href="' . e($txnReturn) . '"', false)
            ->assertSee('restoreUniversalPageState', false);

        $this->actingAs($admin)
            ->get(route('loans.edit', ['loan' => $ledger->id, 'return_to' => $collReturn]))
            ->assertOk()
            ->assertSee('data-smart-back', false)
            ->assertSee('href="' . e($collReturn) . '"', false);

        // 8. Ongoing loan (start_date < today) does NOT display 'New loan today' even if a credit txn is dated today,
        //    whereas a loan started today DOES display 'New loan today' with the exact disbursal amount.
        $pastLoan = app(\App\Services\LoanService::class)->create($customer, [
            'amount'          => 10000,
            'collection_type' => 'weekly',
            'period_days'     => 100,
            'start_date'      => now()->subDays(10)->toDateString(),
            'payment_method'  => 'cash',
        ]);
        app(TransactionService::class)->record([
            'ledger_id'        => $pastLoan->id,
            'transaction_type' => 'credit',
            'amount'           => 2500,
            'transaction_date' => now()->toDateString(),
        ]);
        $todayLoan = app(\App\Services\LoanService::class)->create($customer, [
            'amount'          => 5000,
            'collection_type' => 'daily',
            'period_days'     => 100,
            'start_date'      => now()->toDateString(),
            'payment_method'  => 'cash',
        ]);

        $collHtml = $this->actingAs($admin)->get(route('collections.index'))->assertOk()->getContent();
        $pastPos = strpos($collHtml, 'id="loan-row-' . $pastLoan->id . '"');
        $pastEnd = strpos($collHtml, '</tr>', $pastPos);
        $this->assertNotFalse($pastPos);
        $this->assertStringNotContainsString('New loan today', substr($collHtml, $pastPos, $pastEnd - $pastPos));

        $todayPos = strpos($collHtml, 'id="loan-row-' . $todayLoan->id . '"');
        $todayEnd = strpos($collHtml, '</tr>', $todayPos);
        $this->assertNotFalse($todayPos);
        $todayRowHtml = substr($collHtml, $todayPos, $todayEnd - $todayPos);
        $this->assertStringContainsString('New loan today', $todayRowHtml);
        $this->assertStringContainsString('5,000.00', $todayRowHtml);

        // 9. Route Map includes Google Blue casing and current-location nearest ordering helpers
        $this->actingAs($admin)
            ->get(route('reports.today-collections'))
            ->assertOk()
            ->assertSee('createGoogleBlueRouteLayer', false)
            ->assertSee('orderStopsNearestFrom', false)
            ->assertSee('Your Current Location', false);
    }
}
