<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Reminder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\LoanService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanDiscountAndReferralTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_creating_loan_with_discount_and_referral_bonus_does_not_affect_loan_or_customer_balances(): void
    {
        $admin    = $this->admin();
        $borrower = Customer::factory()->create(['opening_balance' => 0, 'current_balance' => 0]);
        $referrer = Customer::factory()->create(['opening_balance' => 0, 'current_balance' => 0]);

        $response = $this->actingAs($admin)->post(route('loans.store'), [
            'customer_id'          => $borrower->id,
            'amount'               => 12500,
            'principal'            => 9500,
            'discount_amount'      => 500,
            'referral_bonus'       => 200,
            'referral_customer_id' => $referrer->id,
            'incentive_note'       => 'Round 10k given + 200 ref',
            'collection_type'      => 'weekly',
            'period_days'          => 70,
            'start_date'           => today()->toDateString(),
            'payment_method'       => 'cash',
        ]);

        $response->assertRedirect(route('customers.show', $borrower));

        $loan = Ledger::where('customer_id', $borrower->id)->where('is_loan', true)->firstOrFail();
        $this->assertEquals(12500.00, (float) $loan->total_amount);
        $this->assertEquals(12500.00, (float) $loan->balance_amount);
        $this->assertEquals(9500.00, (float) $loan->principal_amount);
        $this->assertEquals(500.00, (float) $loan->discount_amount);
        $this->assertEquals(200.00, (float) $loan->referral_bonus);
        $this->assertEquals($referrer->id, $loan->referral_customer_id);
        $this->assertEquals(10200.00, $loan->totalCashOut());

        $borrower->refresh();
        $referrer->refresh();
        $this->assertEquals(12500.00, (float) $borrower->current_balance);
        $this->assertEquals(0.00, (float) $referrer->current_balance);
    }

    public function test_referral_bonus_requires_existing_different_referrer_customer(): void
    {
        $admin    = $this->admin();
        $borrower = Customer::factory()->create();

        $this->actingAs($admin)->post(route('loans.store'), [
            'customer_id'     => $borrower->id,
            'amount'          => 10000,
            'referral_bonus'  => 500,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => today()->toDateString(),
            'payment_method'  => 'cash',
        ])->assertSessionHasErrors(['referral_customer_id']);

        $this->actingAs($admin)->post(route('loans.store'), [
            'customer_id'          => $borrower->id,
            'amount'               => 10000,
            'referral_bonus'       => 500,
            'referral_customer_id' => $borrower->id,
            'collection_type'      => 'weekly',
            'period_days'          => 70,
            'start_date'           => today()->toDateString(),
            'payment_method'       => 'cash',
        ])->assertSessionHasErrors(['referral_customer_id']);
    }

    public function test_dashboard_and_collections_cash_in_hand_matches_user_example(): void
    {
        $admin = $this->admin();
        $loanService = app(LoanService::class);
        $today = today()->toDateString();

        // Existing active loan that brings in ₹35,000 collection today
        $payer = Customer::factory()->create();
        $payerLoan = $loanService->create($payer, [
            'amount'          => 50000,
            'principal'       => 40000,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => today()->subDays(10)->toDateString(),
        ]);
        $loanService->recordCollection($payerLoan, [
            'amount'           => 35000,
            'transaction_date' => $today,
            'payment_method'   => 'cash',
        ]);

        // Customer 1: 9,500 actual, 12,500 collectible, 0 discount
        $c1 = Customer::factory()->create();
        $loanService->create($c1, [
            'amount'          => 12500,
            'principal'       => 9500,
            'discount_amount' => 0,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => $today,
        ]);

        // Customer 2: 9,500 actual + 500 discount = 10,000 out, 12,500 collectible
        $c2 = Customer::factory()->create();
        $loanService->create($c2, [
            'amount'          => 12500,
            'principal'       => 9500,
            'discount_amount' => 500,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => $today,
        ]);

        // Customer 3: 4,750 actual, 6,250 collectible, 0 discount
        $c3 = Customer::factory()->create();
        $loanService->create($c3, [
            'amount'          => 6250,
            'principal'       => 4750,
            'discount_amount' => 0,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => $today,
        ]);

        $stats = app(DashboardService::class)->stats();

        $this->assertEquals(35000.00, $stats['todays_collection']);
        $this->assertEquals(23750.00, $stats['today_principal_given']);
        $this->assertEquals(500.00, $stats['today_discount_given']);
        $this->assertEquals(0.00, $stats['today_referral_bonus']);
        $this->assertEquals(24250.00, $stats['today_cash_given']);
        $this->assertEquals(10750.00, $stats['today_cash_in_hand']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Today Cash in Hand')
            ->assertSee('10,750.00');

        $this->actingAs($admin)
            ->getJson(route('collections.index'))
            ->assertOk()
            ->assertJsonPath('summary.todays_cash_given', money(24250))
            ->assertJsonPath('summary.todays_cash_in_hand', money(10750));
    }

    public function test_blank_principal_uses_eighty_percent_and_includes_referral_bonus_in_cash_out(): void
    {
        $loanService = app(LoanService::class);
        $today       = today()->toDateString();
        $referrer    = Customer::factory()->create();
        $borrower    = Customer::factory()->create();

        // No principal passed -> 80% of 12,500 = 10,000 + 500 referral = 10,500 cash out
        $loanService->create($borrower, [
            'amount'               => 12500,
            'principal'            => null,
            'discount_amount'      => 0,
            'referral_bonus'       => 500,
            'referral_customer_id' => $referrer->id,
            'collection_type'      => 'weekly',
            'period_days'          => 70,
            'start_date'           => $today,
        ]);

        $stats = app(DashboardService::class)->stats();

        $this->assertEquals(10000.00, $stats['today_principal_given']);
        $this->assertEquals(500.00, $stats['today_referral_bonus']);
        $this->assertEquals(10500.00, $stats['today_cash_given']);
        $this->assertEquals(-10500.00, $stats['today_cash_in_hand']);
    }

    public function test_report_filters_and_exports_work_with_discounts_and_referrals(): void
    {
        $admin    = $this->admin();
        $areaA    = Area::create(['code' => 'A1', 'name' => 'North']);
        $areaB    = Area::create(['code' => 'B1', 'name' => 'South']);
        $referrer = Customer::factory()->create(['area_id' => $areaA->id]);
        $cDisc    = Customer::factory()->create(['area_id' => $areaA->id, 'name' => 'Discount Cust']);
        $cRef     = Customer::factory()->create(['area_id' => $areaB->id, 'name' => 'Referral Cust']);

        $loanService = app(LoanService::class);
        $today       = today()->toDateString();

        $loanService->create($cDisc, [
            'amount'          => 12500,
            'principal'       => 9500,
            'discount_amount' => 500,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => $today,
        ]);

        $loanService->create($cRef, [
            'amount'               => 10000,
            'principal'            => 8000,
            'referral_bonus'       => 300,
            'referral_customer_id' => $referrer->id,
            'collection_type'      => 'weekly',
            'period_days'          => 70,
            'start_date'           => $today,
        ]);

        $reportService = app(ReportService::class);

        $discReport = $reportService->generate('daily', null, null, null, 'discount', null);
        $this->assertEquals(500.00, $discReport['discount_total']);
        $this->assertEquals(0.00, $discReport['referral_total']);
        $this->assertCount(1, $discReport['incentive_loans']);
        $this->assertEquals($cDisc->id, $discReport['incentive_loans']->first()->customer_id);

        $refReport = $reportService->generate('daily', null, null, null, 'referral', null);
        $this->assertEquals(300.00, $refReport['referral_total']);
        $this->assertEquals(0.00, $refReport['discount_total']);
        $this->assertCount(1, $refReport['incentive_loans']);
        $this->assertEquals($cRef->id, $refReport['incentive_loans']->first()->customer_id);

        // Filtering by referrer customer_id finds the loan they referred
        $byReferrer = $reportService->generate('daily', null, null, null, 'any', $referrer->id);
        $this->assertCount(1, $byReferrer['incentive_loans']);

        $this->actingAs($admin)
            ->get(route('reports.index', ['period' => 'daily', 'incentive_type' => 'any']))
            ->assertOk()
            ->assertSee('Discount Cust')
            ->assertSee('Referral Cust');

        $this->actingAs($admin)
            ->get(route('reports.pdf', ['period' => 'daily', 'incentive_type' => 'any']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('reports.excel', ['period' => 'daily', 'incentive_type' => 'any']))
            ->assertOk();
    }

    public function test_customer_profit_report_deducts_discount_and_referral_and_supports_filters(): void
    {
        $admin    = $this->admin();
        $referrer = Customer::factory()->create(['name' => 'Ref Master']);
        $cDisc    = Customer::factory()->create(['name' => 'Disc Borrower']);
        $cPlain   = Customer::factory()->create(['name' => 'Plain Borrower']);

        $loanService = app(LoanService::class);
        $today       = today()->toDateString();

        // Collected 10,000, Principal 9,500, Discount 500, Referral 200 -> Net Profit = -200
        $loan = $loanService->create($cDisc, [
            'amount'               => 12500,
            'principal'            => 9500,
            'discount_amount'      => 500,
            'referral_bonus'       => 200,
            'referral_customer_id' => $referrer->id,
            'collection_type'      => 'weekly',
            'period_days'          => 70,
            'start_date'           => $today,
        ]);
        $loanService->recordCollection($loan, ['amount' => 10000, 'transaction_date' => $today]);

        // Collected 10,000, Principal 8,000 -> Net Profit = +2,000
        $loan2 = $loanService->create($cPlain, [
            'amount'          => 10000,
            'principal'       => 8000,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => $today,
        ]);
        $loanService->recordCollection($loan2, ['amount' => 10000, 'transaction_date' => $today]);

        $this->actingAs($admin)
            ->get(route('customers.report', ['incentive_filter' => 'discount']))
            ->assertOk()
            ->assertSee('Disc Borrower')
            ->assertDontSee('Plain Borrower');

        $this->actingAs($admin)
            ->get(route('customers.report', ['profit_filter' => 'loss']))
            ->assertOk()
            ->assertSee('Disc Borrower')
            ->assertDontSee('Plain Borrower');

        $this->actingAs($admin)
            ->get(route('customers.show', $cDisc))
            ->assertOk()
            ->assertSee('Discount Received')
            ->assertSee('500.00');
    }

    public function test_editing_loan_updates_discount_and_referral_without_changing_balance(): void
    {
        $admin    = $this->admin();
        $borrower = Customer::factory()->create();
        $referrer = Customer::factory()->create();

        $loan = app(LoanService::class)->create($borrower, [
            'amount'          => 12500,
            'principal'       => 9500,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => today()->toDateString(),
        ]);

        $this->actingAs($admin)->put(route('loans.update', $loan), [
            'loan_amount'          => 12500,
            'principal_amount'     => 9500,
            'discount_amount'      => 500,
            'referral_bonus'       => 250,
            'referral_customer_id' => $referrer->id,
            'incentive_note'       => 'Updated later',
            'start_date'           => today()->toDateString(),
            'period_days'          => 70,
            'collection_type'      => 'weekly',
        ])->assertRedirect(route('customers.show', $borrower->id));

        $loan->refresh();
        $borrower->refresh();

        $this->assertEquals(500.00, (float) $loan->discount_amount);
        $this->assertEquals(250.00, (float) $loan->referral_bonus);
        $this->assertEquals($referrer->id, $loan->referral_customer_id);
        $this->assertEquals(12500.00, (float) $loan->balance_amount);
        $this->assertEquals(12500.00, (float) $borrower->current_balance);
    }

    public function test_customer_report_supports_multiple_area_selection(): void
    {
        $admin = $this->admin();
        $a1    = Area::create(['code' => 'VV', 'name' => 'VV Route']);
        $a2    = Area::create(['code' => 'MS2', 'name' => 'MS2 Route']);
        $a3    = Area::create(['code' => 'YP1', 'name' => 'YP1 Route']);

        Customer::factory()->create(['name' => 'VV Cust', 'area_id' => $a1->id]);
        Customer::factory()->create(['name' => 'MS2 Cust', 'area_id' => $a2->id]);
        Customer::factory()->create(['name' => 'YP1 Cust', 'area_id' => $a3->id]);

        $this->actingAs($admin)
            ->get(route('customers.report', ['area_ids' => [$a1->id, $a2->id]]))
            ->assertOk()
            ->assertSee('VV Cust')
            ->assertSee('MS2 Cust')
            ->assertDontSee('YP1 Cust')
            ->assertSee('Clear Areas (2)');
    }

    public function test_reports_and_transactions_default_to_recent_first_and_surface_referral_and_principal(): void
    {
        $admin    = $this->admin();
        $oldCust  = Customer::factory()->create(['name' => 'Old Borrower']);
        $nagul    = Customer::factory()->create(['name' => 'Nagul Jio']);
        $vishnu   = Customer::factory()->create(['name' => 'Vishnu Referrer']);

        $loanService = app(LoanService::class);
        $oldLoan = $loanService->create($oldCust, [
            'amount'          => 5000,
            'principal'       => 4000,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => now()->subDays(10)->toDateString(),
        ]);

        $newLoan = $loanService->create($nagul, [
            'amount'               => 12500,
            'principal'            => 9500,
            'discount_amount'      => 0,
            'referral_bonus'       => 500,
            'referral_customer_id' => $vishnu->id,
            'incentive_note'       => 'Referred by Vishnu',
            'collection_type'      => 'weekly',
            'period_days'          => 70,
            'start_date'           => today()->toDateString(),
        ]);

        // Reports default DESC: Nagul (today) appears before Old Borrower (10 days ago)
        $reportDesc = $this->actingAs($admin)->get(route('reports.index'))->assertOk();
        $reportDesc->assertSeeInOrder(['Nagul Jio', 'Old Borrower']);
        $reportDesc->assertSee('9,500')->assertSee('Vishnu Referrer');

        // Reports ASC: Old Borrower appears before Nagul Jio
        $this->actingAs($admin)
            ->get(route('reports.index', ['sort_dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Old Borrower', 'Nagul Jio']);

        // Transactions default recent: Nagul (today) before Old Borrower + Discounts & Referral Bonuses breakdown
        $txnDesc = $this->actingAs($admin)
            ->get(route('transactions.index', [
                'from' => now()->subDays(15)->toDateString(),
                'to'   => today()->toDateString(),
            ]))
            ->assertOk();
        $txnDesc->assertSee('Discounts & Referral Bonuses')
            ->assertSee('Vishnu Referrer')
            ->assertSee('9,500')
            ->assertSee('500')
            ->assertSeeInOrder([$newLoan->ledger_number, $oldLoan->ledger_number]);

        // Transactions oldest
        $this->actingAs($admin)
            ->get(route('transactions.index', [
                'from' => now()->subDays(15)->toDateString(),
                'to'   => today()->toDateString(),
                'sort' => 'oldest',
            ]))
            ->assertOk()
            ->assertSeeInOrder([$oldLoan->ledger_number, $newLoan->ledger_number]);

        // Referrer (Vishnu) has 0 loans of his own, yet still sees Referral Bonuses Earned on profile
        $this->actingAs($admin)
            ->get(route('customers.show', $vishnu))
            ->assertOk()
            ->assertSee('Referral Bonuses Earned')
            ->assertSee('Nagul Jio')
            ->assertSee($newLoan->ledger_number)
            ->assertSee('500.00');
    }

    public function test_all_other_grids_default_to_recent_first_and_support_sort_filters(): void
    {
        $admin = $this->admin();
        $loanService = app(LoanService::class);

        $cOld = Customer::factory()->create(['name' => 'Alpha Old', 'created_at' => now()->subDays(10)]);
        $cNew = Customer::factory()->create(['name' => 'Zeta New', 'created_at' => now()]);

        $oldLoan = $loanService->create($cOld, [
            'amount'          => 3000,
            'principal'       => 2400,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => now()->subDays(10)->toDateString(),
        ]);
        $newLoan = $loanService->create($cNew, [
            'amount'          => 6000,
            'principal'       => 4800,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => today()->toDateString(),
        ]);

        // Customer Report defaults recent first, supports oldest
        $this->actingAs($admin)->get(route('customers.report'))
            ->assertOk()
            ->assertSeeInOrder(['Zeta New', 'Alpha Old']);
        $this->actingAs($admin)->get(route('customers.report', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Old', 'Zeta New']);

        // Ledgers default newest first, support oldest
        $this->actingAs($admin)->get(route('ledgers.index'))
            ->assertOk()
            ->assertSeeInOrder([$newLoan->ledger_number, $oldLoan->ledger_number]);
        $this->actingAs($admin)->get(route('ledgers.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder([$oldLoan->ledger_number, $newLoan->ledger_number]);

        // Collections default recent first, support oldest
        $this->actingAs($admin)->get(route('collections.index'))
            ->assertOk()
            ->assertSeeInOrder(['Zeta New', 'Alpha Old']);
        $this->actingAs($admin)->get(route('collections.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Old', 'Zeta New']);

        // Suppliers default newest first, support oldest
        $sOld = Supplier::factory()->create(['name' => 'Old Supplier', 'created_at' => now()->subDays(10)]);
        $sNew = Supplier::factory()->create(['name' => 'New Supplier', 'created_at' => now()]);
        $this->actingAs($admin)->get(route('suppliers.index'))
            ->assertOk()
            ->assertSeeInOrder(['New Supplier', 'Old Supplier']);
        $this->actingAs($admin)->get(route('suppliers.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['Old Supplier', 'New Supplier']);

        // Reminders default desc, support asc (both in upcoming bucket so order within section is tested)
        Reminder::create([
            'ledger_id'     => $oldLoan->id,
            'customer_id'   => $cOld->id,
            'reminder_date' => today()->toDateString(),
            'amount'        => 100,
            'channel'       => 'whatsapp',
            'status'        => 'pending',
            'message'       => 'Old Reminder Note',
            'created_by'    => $admin->id,
        ]);
        Reminder::create([
            'ledger_id'     => $newLoan->id,
            'customer_id'   => $cNew->id,
            'reminder_date' => now()->addDays(5)->toDateString(),
            'amount'        => 200,
            'channel'       => 'whatsapp',
            'status'        => 'pending',
            'message'       => 'New Reminder Note',
            'created_by'    => $admin->id,
        ]);
        $this->actingAs($admin)->get(route('reminders.index'))
            ->assertOk()
            ->assertSeeInOrder(['Zeta New', 'Alpha Old']);
        $this->actingAs($admin)->get(route('reminders.index', ['sort_dir' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alpha Old', 'Zeta New']);
    }

    public function test_timezone_ist_separates_yesterday_collections_and_collection_header_shows_today_total_and_borrower_names_referrer(): void
    {
        $admin  = $this->admin();
        $nagul  = Customer::factory()->create(['name' => 'Nagul Jio']);
        $vishnu = Customer::factory()->create(['name' => 'Vishnu Referrer']);

        // Default timezone should resolve to Asia/Kolkata
        $this->assertSame('Asia/Kolkata', config('app.timezone'));

        // Freeze UTC time at 2026-12-17 19:00:00 UTC == 2026-12-18 00:30:00 IST
        $this->travelTo(\Carbon\Carbon::create(2026, 12, 17, 19, 0, 0, 'UTC'));
        $this->assertSame('2026-12-18', today()->toDateString());

        $loanService = app(LoanService::class);
        $loan = $loanService->create($nagul, [
            'amount'               => 12500,
            'principal'            => 9500,
            'referral_bonus'       => 500,
            'referral_customer_id' => $vishnu->id,
            'collection_type'      => 'weekly',
            'period_days'          => 70,
            'start_date'           => '2026-12-17',
        ]);

        // Collection made yesterday (2026-12-17) MUST NOT count as Today (2026-12-18 IST)
        $loanService->recordCollection($loan, [
            'amount'           => 200,
            'transaction_date' => '2026-12-17',
        ]);

        $this->actingAs($admin)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertSee('grand-total-today-val')
            ->assertSee('data-today-count="0"', false)
            ->assertDontSee('data-today-count="1"', false);

        // Record a collection today (2026-12-18 IST) and verify header total & JSON payload update
        $loanService->recordCollection($loan, [
            'amount'           => 350,
            'transaction_date' => '2026-12-18',
        ]);

        $this->actingAs($admin)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertSee('data-today-count="1"', false)
            ->assertSee('350.00');

        $this->actingAs($admin)
            ->getJson(route('collections.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('grandTotals.today_collected', money(350));

        // Borrower (Nagul) profile explicitly names Vishnu as the referrer who received ₹500
        $this->actingAs($admin)
            ->get(route('customers.show', $nagul))
            ->assertOk()
            ->assertSee('Paid to Referrer')
            ->assertSee('Paid to: Vishnu Referrer')
            ->assertSee('Vishnu Referrer');

        $this->travelBack();
    }

    public function test_editing_loan_disbursal_transaction_shows_and_updates_principal_discount_and_referral(): void
    {
        $admin    = $this->admin();
        $borrower = Customer::factory()->create(['name' => 'Txn Borrower']);
        $referrer = Customer::factory()->create(['name' => 'Txn Referrer']);

        $loan = app(LoanService::class)->create($borrower, [
            'amount'          => 12500,
            'principal'       => 9500,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => today()->toDateString(),
        ]);

        $disbursalTxn = $loan->transactions()->where('transaction_type', 'credit')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('transactions.edit', $disbursalTxn))
            ->assertOk()
            ->assertSee('Loan Principal, Discount &amp; Referral Bonus', false)
            ->assertSee('Edit Full Loan')
            ->assertSee('Txn Referrer');

        $this->actingAs($admin)
            ->put(route('transactions.update', $disbursalTxn), [
                'ledger_id'            => $loan->id,
                'transaction_type'     => 'credit',
                'amount'               => 12500,
                'payment_method'       => 'cash',
                'transaction_date'     => today()->toDateString(),
                'is_active'            => 1,
                'loan_fields_present'  => 1,
                'principal_amount'     => 9000,
                'discount_amount'      => 500,
                'referral_bonus'       => 250,
                'referral_customer_id' => $referrer->id,
                'incentive_note'       => 'Edited from txn page',
            ])
            ->assertRedirect(route('transactions.index'));

        $loan->refresh();
        $borrower->refresh();

        $this->assertEquals(9000.00, (float) $loan->principal_amount);
        $this->assertEquals(500.00, (float) $loan->discount_amount);
        $this->assertEquals(250.00, (float) $loan->referral_bonus);
        $this->assertEquals($referrer->id, $loan->referral_customer_id);
        $this->assertSame('Edited from txn page', $loan->incentive_note);
        $this->assertEquals(12500.00, (float) $loan->balance_amount);
        $this->assertEquals(12500.00, (float) $borrower->current_balance);
    }
}
