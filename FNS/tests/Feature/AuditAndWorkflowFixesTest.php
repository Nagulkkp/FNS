<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LoanService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditAndWorkflowFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_loan_row_shows_settled_signal_instead_of_newer_loan_balance(): void
    {
        $admin    = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['opening_balance' => 0, 'current_balance' => 0]);

        $loanService = app(LoanService::class);
        $oldLoan = $loanService->create($customer, [
            'amount'           => 13500,
            'collection_type'  => 'daily',
            'period_days'      => 100,
            'start_date'       => now()->subDays(10)->toDateString(),
            'payment_method'   => 'cash',
        ]);

        // Pay off old loan completely
        $closingTxn = $loanService->recordCollection($oldLoan, [
            'amount'           => 13500,
            'payment_method'   => 'cash',
            'transaction_date' => now()->toDateString(),
        ]);

        // Issue a new 50,000 loan immediately afterward
        $newLoan = $loanService->create($customer, [
            'amount'           => 50000,
            'collection_type'  => 'daily',
            'period_days'      => 100,
            'start_date'       => now()->toDateString(),
            'payment_method'   => 'cash',
        ]);

        $this->assertSame('completed', $oldLoan->fresh()->status);
        $this->assertSame(50000.0, (float) $customer->fresh()->current_balance);

        // Transactions page: closing row must show Settled and Loan bal ₹0.00, NOT ₹50,000.00 in Signals/Loan bal
        $res = $this->actingAs($admin)->get(route('transactions.index'));
        $res->assertOk();
        $html = $res->getContent();

        $tablePos   = strpos($html, '<table');
        $this->assertNotFalse($tablePos);
        $posClosing = strpos($html, $closingTxn->transaction_no, $tablePos);
        $this->assertNotFalse($posClosing);
        $trStart = strrpos(substr($html, 0, $posClosing), '<tr');
        $trEnd   = strpos($html, '</tr>', $posClosing);
        $closingRowHtml = substr($html, $trStart, $trEnd - $trStart);

        // Extract the Signals cell (<td class="text-center">...</td>)
        $sigStart = strpos($closingRowHtml, '<td class="text-center">');
        $sigEnd   = strpos($closingRowHtml, '</td>', $sigStart);
        $signalCell = substr($closingRowHtml, $sigStart, $sigEnd - $sigStart);

        $this->assertStringContainsString('Loan bal:', $closingRowHtml);
        $this->assertStringContainsString('0.00', $closingRowHtml);
        $this->assertStringContainsString('Settled', $signalCell);
        $this->assertStringNotContainsString('50,000.00', $signalCell);

        // Reports page: same historical signal & fixed Clear link
        $reportRes = $this->actingAs($admin)->get(route('reports.index', ['period' => 'monthly']));
        $reportRes->assertOk();
        $reportHtml = $reportRes->getContent();
        $this->assertStringContainsString(route('reports.index'), $reportHtml);

        $rTablePos = strpos($reportHtml, '<table');
        $this->assertNotFalse($rTablePos);
        $rPos   = strpos($reportHtml, $closingTxn->transaction_no, $rTablePos);
        $this->assertNotFalse($rPos);
        $rStart = strrpos(substr($reportHtml, 0, $rPos), '<tr');
        $rEnd   = strpos($reportHtml, '</tr>', $rPos);
        $reportClosingRow = substr($reportHtml, $rStart, $rEnd - $rStart);

        $rSigStart = strpos($reportClosingRow, '<td class="text-center">');
        $rSigEnd   = strpos($reportClosingRow, '</td>', $rSigStart);
        $reportSignalCell = substr($reportClosingRow, $rSigStart, $rSigEnd - $rSigStart);

        $this->assertStringContainsString('Settled', $reportSignalCell);
        $this->assertStringNotContainsString('50,000.00', $reportSignalCell);
    }

    public function test_ledger_show_has_back_button_actions_and_filters(): void
    {
        $admin    = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['name' => 'Raja Stores']);
        $txn      = app(TransactionService::class)->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'credit',
            'amount'           => 2500,
            'transaction_date' => now()->toDateString(),
        ]);
        $ledger = $txn->ledger;

        $res = $this->actingAs($admin)->get(route('ledgers.show', $ledger));
        $res->assertOk()
            ->assertSee('Back to Ledgers')
            ->assertSee('Customer Profile')
            ->assertSee('New Entry')
            ->assertSee($txn->transaction_no);

        // Search and kind filters on ledgers.index
        $this->actingAs($admin)->get(route('ledgers.index', ['search' => 'Raja', 'kind' => 'general']))
            ->assertOk()
            ->assertSee($ledger->ledger_no);

        $this->actingAs($admin)->get(route('ledgers.index', ['search' => 'Raja', 'kind' => 'loan']))
            ->assertOk()
            ->assertDontSee($ledger->ledger_no);
    }

    public function test_recording_payment_to_specific_active_loan_and_toggle_active_redirect(): void
    {
        $admin    = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['opening_balance' => 0]);

        $loanService = app(LoanService::class);
        $oldLoan = $loanService->create($customer, [
            'amount'         => 1000,
            'start_date'     => now()->subDays(5)->toDateString(),
            'payment_method' => 'cash',
        ]);
        $loanService->recordCollection($oldLoan, [
            'amount'           => 1000,
            'transaction_date' => now()->subDays(2)->toDateString(),
        ]);
        $activeLoan = $loanService->create($customer, [
            'amount'         => 5000,
            'start_date'     => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        // Create page exposes customer's active loan
        $this->actingAs($admin)
            ->get(route('transactions.create', ['customer_id' => $customer->id, 'type' => 'payment']))
            ->assertOk()
            ->assertSee($activeLoan->ledger_no);

        // Storing with explicit ledger_id targets activeLoan (not oldLoan)
        $this->actingAs($admin)->post(route('transactions.store'), [
            'ledger_id'        => $activeLoan->id,
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 1000,
            'payment_method'   => 'cash',
            'transaction_date' => now()->toDateString(),
            'redirect_to'      => route('loans.show', $activeLoan),
        ])->assertRedirect(route('loans.show', $activeLoan));

        $this->assertSame(4000.0, (float) $activeLoan->fresh()->balance_amount);
        $this->assertSame(0.0, (float) $oldLoan->fresh()->balance_amount);

        // toggle-active honours redirect_to
        $txn = $activeLoan->transactions()->where('transaction_type', 'payment')->firstOrFail();
        $this->actingAs($admin)->patch(route('transactions.toggle-active', $txn), [
            'redirect_to' => route('loans.show', $activeLoan),
        ])->assertRedirect(route('loans.show', $activeLoan));

        $this->assertFalse($txn->fresh()->is_active);
        $this->assertSame(5000.0, (float) $activeLoan->fresh()->balance_amount);
    }

    public function test_inactive_loan_is_excluded_from_calculated_balance_and_customer_show(): void
    {
        $admin    = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['opening_balance' => 0]);

        $loanService = app(LoanService::class);
        $loan = $loanService->create($customer, [
            'amount'         => 3000,
            'start_date'     => now()->toDateString(),
            'payment_method' => 'cash',
        ]);
        $loanService->markInactive($loan);

        $this->assertSame(0.0, (float) $customer->fresh()->current_balance);
        $this->assertSame(0.0, $customer->fresh()->calculatedBalance());

        $this->actingAs($admin)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertViewHas('currentBalance', 0.0);
    }

    public function test_loan_show_dashboard_and_collections_due_filter_work(): void
    {
        $admin = User::factory()->admin()->create();
        $area  = Area::create(['code' => 'T1', 'name' => 'Test Area', 'sort_order' => 1]);
        $cust  = Customer::factory()->create(['area_id' => $area->id, 'has_missing_amount' => false]);
        $supp  = Supplier::factory()->create();

        $loan = app(LoanService::class)->create($cust, [
            'amount'          => 10000,
            'collection_type' => 'daily',
            'period_days'     => 100,
            'start_date'      => now()->subDays(2)->toDateString(),
            'payment_method'  => 'cash',
        ]);

        $this->actingAs($admin)->get(route('loans.show', $loan))
            ->assertOk()
            ->assertSee('Quick Collect Payment')
            ->assertSee('Repayment Progress')
            ->assertSee('Mark Completed');

        $this->actingAs($admin)->get(route('loans.create', ['customer_id' => $cust->id]))
            ->assertOk()
            ->assertSee('Est. Installment');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Due Today &amp; Overdue Loans', false)
            ->assertSee($cust->name);

        $this->actingAs($admin)->getJson(route('collections.index', ['due_today' => 1]))
            ->assertOk()
            ->assertJsonStructure(['tbody', 'grandTotals', 'summary' => ['completed_loans'], 'totalCount']);

        $this->actingAs($admin)->get(route('suppliers.show', $supp))->assertOk();
        $this->actingAs($admin)->get(route('suppliers.index'))->assertOk()->assertSee('Suppliers Summary');
    }

    public function test_login_with_remember_checkbox_on_or_1_succeeds(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        // Standard browser checkbox value "on" must authenticate & set remember_token
        $resOn = $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ]);
        $resOn->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);

        $this->post('/logout');
        $this->assertGuest();

        // Explicit value="1" also succeeds
        $resOne = $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);
        $resOne->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_ledgers_empty_status_filter_and_dashboard_secondary_endpoint_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $cust  = Customer::create([
            'customer_code'   => 'CUST-LDG-TST',
            'name'            => 'Ledger Filter Test Customer',
            'phone'           => '9876500112',
            'opening_balance' => 0,
            'current_balance' => 0,
            'status'          => 'active',
        ]);

        $loan = app(LoanService::class)->create($cust, [
            'amount'          => 1000,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => now()->toDateString(),
        ]);

        // Empty ?status=&type=&search= must NOT filter by status IS NULL
        $this->actingAs($admin)->get(route('ledgers.index', ['kind' => 'loan', 'status' => '', 'type' => '', 'search' => '']))
            ->assertOk()
            ->assertSee($loan->ledger_no);

        // Background deferred endpoint for dashboard chart & reminders
        $this->actingAs($admin)->getJson(route('dashboard.secondary'))
            ->assertOk()
            ->assertJsonStructure(['chart' => ['labels', 'credit', 'debit', 'collection'], 'reminders_html']);
    }
}
