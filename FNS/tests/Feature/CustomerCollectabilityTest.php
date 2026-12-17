<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\User;
use App\Services\CustomerCollectabilityService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class CustomerCollectabilityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function createCustomerWithHistory(array $attrs, string $creditDate, float $creditAmt, ?string $payDate = null, float $payAmt = 0): Customer
    {
        $customer = Customer::factory()->create(array_merge([
            'opening_balance' => 0,
            'status'          => 'active',
        ], $attrs));

        $txns = app(TransactionService::class);
        $txns->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'credit',
            'amount'           => $creditAmt,
            'transaction_date' => $creditDate,
        ]);

        if ($payDate !== null && $payAmt > 0) {
            $txns->record([
                'ledger_type'      => 'customer',
                'customer_id'      => $customer->id,
                'transaction_type' => 'payment',
                'amount'           => $payAmt,
                'transaction_date' => $payDate,
            ]);
        }

        return $customer->fresh();
    }

    public function test_auto_classifies_customers_into_three_collectability_tiers(): void
    {
        $today = Carbon::today();

        // 1. Reliable: paid 5 days ago
        $reliable = $this->createCustomerWithHistory(
            ['name' => 'Raja Reliable'],
            $today->copy()->subDays(20)->toDateString(),
            5000,
            $today->copy()->subDays(5)->toDateString(),
            1000
        );

        // 2. Chance to Pay: unpaid 45 days (< 6 months)
        $chance = $this->createCustomerWithHistory(
            ['name' => 'Chitra Delayed'],
            $today->copy()->subDays(60)->toDateString(),
            4000,
            $today->copy()->subDays(45)->toDateString(),
            500
        );

        // 3. Won't Pay / Missing: missing flag or 6+ months unpaid
        $missing = $this->createCustomerWithHistory(
            ['name' => 'Mani Missing', 'has_missing_amount' => true],
            $today->copy()->subDays(15)->toDateString(),
            3000,
            $today->copy()->subDays(10)->toDateString(),
            500
        );

        $sixMonthsUnpaid = $this->createCustomerWithHistory(
            ['name' => 'Senthil Old'],
            $today->copy()->subDays(220)->toDateString(),
            2500,
            $today->copy()->subDays(190)->toDateString(),
            500
        );

        $service = app(CustomerCollectabilityService::class);
        $map = $service->classifyMany(collect([$reliable, $chance, $missing, $sixMonthsUnpaid]));

        $this->assertSame(CustomerCollectabilityService::FLAG_RELIABLE, $map[$reliable->id]['flag']);
        $this->assertSame(CustomerCollectabilityService::FLAG_CHANCE, $map[$chance->id]['flag']);
        $this->assertSame(CustomerCollectabilityService::FLAG_NOT_PAYABLE, $map[$missing->id]['flag']);
        $this->assertSame(CustomerCollectabilityService::FLAG_NOT_PAYABLE, $map[$sixMonthsUnpaid->id]['flag']);
    }

    public function test_manual_collectability_endpoint_syncs_has_missing_amount(): void
    {
        $admin    = $this->admin();
        $customer = Customer::factory()->create(['has_missing_amount' => false, 'payment_flag' => null]);

        // Set Won't Pay -> forces has_missing_amount = true
        $this->actingAs($admin)
            ->patchJson("/customers/{$customer->id}/collectability", ['payment_flag' => 'not_payable'])
            ->assertOk()
            ->assertJsonPath('flag', 'not_payable')
            ->assertJsonPath('has_missing_amount', true);

        $customer->refresh();
        $this->assertSame('not_payable', $customer->payment_flag);
        $this->assertTrue((bool) $customer->has_missing_amount);

        // Set Chance to Pay -> clears has_missing_amount = false
        $this->actingAs($admin)
            ->patchJson("/customers/{$customer->id}/collectability", ['payment_flag' => 'partial_chance'])
            ->assertOk()
            ->assertJsonPath('flag', 'partial_chance')
            ->assertJsonPath('has_missing_amount', false);

        $customer->refresh();
        $this->assertSame('partial_chance', $customer->payment_flag);
        $this->assertFalse((bool) $customer->has_missing_amount);

        // Clear manual flag (Auto)
        $this->actingAs($admin)
            ->patchJson("/customers/{$customer->id}/collectability", ['payment_flag' => null])
            ->assertOk();

        $customer->refresh();
        $this->assertNull($customer->payment_flag);
        $this->assertFalse((bool) $customer->has_missing_amount);
    }

    public function test_customers_index_and_report_filter_by_trust_flag_and_unpaid_duration_with_header_breakdown(): void
    {
        $admin = $this->admin();
        $today = Carbon::today();

        // Trusted: balance 4000, paid 4d ago
        $reliable = $this->createCustomerWithHistory(
            ['name' => 'Alpha Trusted'],
            $today->copy()->subDays(15)->toDateString(),
            5000,
            $today->copy()->subDays(4)->toDateString(),
            1000
        );

        // Chance: balance 2500, paid 40d ago
        $chance = $this->createCustomerWithHistory(
            ['name' => 'Beta Chance'],
            $today->copy()->subDays(70)->toDateString(),
            3000,
            $today->copy()->subDays(40)->toDateString(),
            500
        );

        // Not payable: balance 1500, paid 200d ago
        $nill = $this->createCustomerWithHistory(
            ['name' => 'Gamma Nill', 'has_missing_amount' => true, 'payment_flag' => 'not_payable'],
            $today->copy()->subDays(220)->toDateString(),
            2000,
            $today->copy()->subDays(200)->toDateString(),
            500
        );

        // Unfiltered index AJAX returns breakdown totals across all 3 tiers:
        // reliable=4000, chance=2500, not_payable=1500, active_collectable=6500
        $res = $this->actingAs($admin)
            ->getJson('/customers', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $this->assertSame(1, $res->json('reliableCount'));
        $this->assertSame(1, $res->json('chanceCount'));
        $this->assertSame(1, $res->json('notPayableCount'));
        $this->assertStringContainsString('4,000', (string) $res->json('reliableTotal'));
        $this->assertStringContainsString('2,500', (string) $res->json('chanceTotal'));
        $this->assertStringContainsString('1,500', (string) $res->json('notPayableTotal'));
        $this->assertStringContainsString('6,500', (string) $res->json('activeCollectable'));

        // Filter trust_flag=partial_chance on index
        $this->actingAs($admin)
            ->get('/customers?trust_flag=partial_chance')
            ->assertOk()
            ->assertSee('Beta Chance')
            ->assertDontSee('Alpha Trusted')
            ->assertDontSee('Gamma Nill');

        // Filter unpaid_filter=30_plus shows Beta (40d) + Gamma (200d), excludes Alpha (4d)
        $this->actingAs($admin)
            ->get('/customers/report?unpaid_filter=30_plus')
            ->assertOk()
            ->assertSee('Beta Chance')
            ->assertSee('Gamma Nill')
            ->assertDontSee('Alpha Trusted');

        // Filter unpaid_filter=6_months shows only Gamma (200d)
        $this->actingAs($admin)
            ->get('/customers/report?unpaid_filter=6_months')
            ->assertOk()
            ->assertSee('Gamma Nill')
            ->assertDontSee('Beta Chance')
            ->assertDontSee('Alpha Trusted');

        // Filter trust_flag=reliable on report shows only Alpha
        $this->actingAs($admin)
            ->get('/customers/report?trust_flag=reliable')
            ->assertOk()
            ->assertSee('Alpha Trusted')
            ->assertDontSee('Beta Chance');
    }

    public function test_sync_unpaid_nill_workflow_and_command_respect_existing_nill_names(): void
    {
        $admin = $this->admin();
        $today = Carbon::today();

        // Candidate A: 7 months unpaid, name does NOT contain 'nill' -> appends ' nill'
        $noNillName = $this->createCustomerWithHistory(
            ['name' => 'Kala Devi', 'has_missing_amount' => false],
            $today->copy()->subDays(250)->toDateString(),
            3000,
            $today->copy()->subDays(210)->toDateString(),
            500
        );

        // Candidate B: 7 months unpaid, name ALREADY has 'nill' (case-insensitive) -> keep name intact
        $alreadyNill = $this->createCustomerWithHistory(
            ['name' => 'Kumar Vv1 Nill', 'has_missing_amount' => false],
            $today->copy()->subDays(250)->toDateString(),
            2000,
            $today->copy()->subDays(210)->toDateString(),
            500
        );

        // Candidate C: recent payer -> untouched
        $recent = $this->createCustomerWithHistory(
            ['name' => 'Selvi Active', 'has_missing_amount' => false],
            $today->copy()->subDays(30)->toDateString(),
            2000,
            $today->copy()->subDays(10)->toDateString(),
            500
        );

        // Preview endpoint
        $preview = $this->actingAs($admin)
            ->getJson('/customers/sync-unpaid-nill/preview')
            ->assertOk();

        $this->assertSame(2, $preview->json('matched_count'));
        $this->assertSame(1, $preview->json('names_appended'));
        $this->assertSame(1, $preview->json('already_named_nill'));

        // Execute POST sync
        $this->actingAs($admin)
            ->post('/customers/sync-unpaid-nill')
            ->assertRedirect();

        $noNillName->refresh();
        $alreadyNill->refresh();
        $recent->refresh();

        $this->assertSame('Kala Devi nill', $noNillName->name);
        $this->assertTrue((bool) $noNillName->has_missing_amount);
        $this->assertSame('not_payable', $noNillName->payment_flag);

        $this->assertSame('Kumar Vv1 Nill', $alreadyNill->name);
        $this->assertTrue((bool) $alreadyNill->has_missing_amount);
        $this->assertSame('not_payable', $alreadyNill->payment_flag);

        $this->assertSame('Selvi Active', $recent->name);
        $this->assertFalse((bool) $recent->has_missing_amount);

        // Re-running artisan command should find 0 remaining candidates needing update
        $exit = Artisan::call('customers:sync-unpaid-nill', ['--dry-run' => true]);
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Updated: 0', Artisan::output());
    }

    public function test_customer_report_exports_csv_excel_and_pdf_with_collectability_filters(): void
    {
        $admin = $this->admin();
        $today = Carbon::today();

        $this->createCustomerWithHistory(
            ['name' => 'Export Reliable'],
            $today->copy()->subDays(20)->toDateString(),
            3000,
            $today->copy()->subDays(3)->toDateString(),
            1000
        );
        $this->createCustomerWithHistory(
            ['name' => 'Export Missing', 'has_missing_amount' => true, 'payment_flag' => 'not_payable'],
            $today->copy()->subDays(200)->toDateString(),
            3000,
            $today->copy()->subDays(190)->toDateString(),
            500
        );

        // CSV filtered to not_payable
        $csvRes = $this->actingAs($admin)
            ->get('/customers/report/export?trust_flag=not_payable')
            ->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('Trust Flag', $csvContent);
        $this->assertStringContainsString('Export Missing', $csvContent);
        $this->assertStringNotContainsString('Export Reliable', $csvContent);

        // Excel & PDF exports
        $this->actingAs($admin)
            ->get('/customers/report/export/excel?trust_flag=reliable')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/customers/report/export/pdf?trust_flag=not_payable')
            ->assertOk();
    }

    public function test_customers_whose_net_profit_exceeds_outstanding_are_trusted_even_when_delayed(): void
    {
        $admin   = $this->admin();
        $today   = Carbon::today();
        $loanSvc = app(\App\Services\LoanService::class);

        // 1) Meenakshi case: Net Profit > Outstanding, even though delayed (67d ago)
        // Past completed loan: 12,500 collectible / 10,000 principal (80%) -> +2,500 profit
        // Active loan: 2,500 collectible / 2,000 principal, paid 1,000 67d ago -> outstanding 1,500
        // Total Net Profit across valid loans: (12500 + 1000) - (10000 + 2000) = +1,500 ... let's make profit 3,000 > outstanding 1,500!
        $trustedByProfit = Customer::factory()->create(['name' => 'Meenakshi Profitable', 'status' => 'active']);
        $oldLoan = $loanSvc->create($trustedByProfit, [
            'amount' => 20000, 'principal' => 16000, 'collection_type' => 'weekly', 'period_days' => 70,
            'start_date' => $today->copy()->subDays(160)->toDateString(),
        ]);
        $loanSvc->recordCollection($oldLoan, ['amount' => 20000, 'transaction_date' => $today->copy()->subDays(100)->toDateString()]); // +4,000 profit
        $curLoan = $loanSvc->create($trustedByProfit, [
            'amount' => 2500, 'principal' => 2000, 'collection_type' => 'weekly', 'period_days' => 30,
            'start_date' => $today->copy()->subDays(80)->toDateString(),
        ]);
        $loanSvc->recordCollection($curLoan, ['amount' => 1000, 'transaction_date' => $today->copy()->subDays(67)->toDateString()]); // -1,000 so far -> Net Profit = +3,000 > Outstanding 1,500

        // 2) Vasanthi case: Outstanding > Net Profit AND delayed -> Chance to Pay
        $chanceByOutstanding = Customer::factory()->create(['name' => 'Vasanthi At Risk', 'status' => 'active']);
        $vOld = $loanSvc->create($chanceByOutstanding, [
            'amount' => 10000, 'principal' => 8000, 'collection_type' => 'weekly', 'period_days' => 70,
            'start_date' => $today->copy()->subDays(160)->toDateString(),
        ]);
        $loanSvc->recordCollection($vOld, ['amount' => 10000, 'transaction_date' => $today->copy()->subDays(100)->toDateString()]); // +2,000 profit
        $vCur = $loanSvc->create($chanceByOutstanding, [
            'amount' => 20000, 'principal' => 16000, 'collection_type' => 'weekly', 'period_days' => 30,
            'start_date' => $today->copy()->subDays(80)->toDateString(),
        ]);
        $loanSvc->recordCollection($vCur, ['amount' => 15000, 'transaction_date' => $today->copy()->subDays(61)->toDateString()]); // Net Profit = (25000 - 24000) = +1,000 < Outstanding 5,000

        // 3) Net Profit > Outstanding BUT 6+ months unpaid -> Still Won't Pay / Missing
        $sixMoProfitable = Customer::factory()->create(['name' => 'Old Nill Profitable', 'status' => 'active']);
        $nOld = $loanSvc->create($sixMoProfitable, [
            'amount' => 20000, 'principal' => 16000, 'collection_type' => 'weekly', 'period_days' => 70,
            'start_date' => $today->copy()->subDays(300)->toDateString(),
        ]);
        $loanSvc->recordCollection($nOld, ['amount' => 20000, 'transaction_date' => $today->copy()->subDays(220)->toDateString()]);
        $nCur = $loanSvc->create($sixMoProfitable, [
            'amount' => 2500, 'principal' => 2000, 'collection_type' => 'weekly', 'period_days' => 70,
            'start_date' => $today->copy()->subDays(210)->toDateString(),
        ]);
        $loanSvc->recordCollection($nCur, ['amount' => 1000, 'transaction_date' => $today->copy()->subDays(195)->toDateString()]);

        $svc = app(CustomerCollectabilityService::class);
        $map = $svc->classifyMany(collect([
            $trustedByProfit->fresh(),
            $chanceByOutstanding->fresh(),
            $sixMoProfitable->fresh(),
        ]));

        $this->assertSame(CustomerCollectabilityService::FLAG_RELIABLE, $map[$trustedByProfit->id]['flag']);
        $this->assertTrue($map[$trustedByProfit->id]['profit_covers_outstanding']);
        $this->assertSame(CustomerCollectabilityService::FLAG_CHANCE, $map[$chanceByOutstanding->id]['flag']);
        $this->assertFalse($map[$chanceByOutstanding->id]['profit_covers_outstanding']);
        $this->assertSame(CustomerCollectabilityService::FLAG_NOT_PAYABLE, $map[$sixMoProfitable->id]['flag']);

        // Verify across Customers Index, Customer Report, Customer Show, and Customer Panel
        $this->actingAs($admin)
            ->get(route('customers.report', ['trust_flag' => 'reliable']))
            ->assertOk()
            ->assertSee('Meenakshi Profitable')
            ->assertDontSee('Vasanthi At Risk')
            ->assertDontSee('Old Nill Profitable');

        $this->actingAs($admin)
            ->get(route('customers.report', ['trust_flag' => 'partial_chance']))
            ->assertOk()
            ->assertSee('Vasanthi At Risk')
            ->assertDontSee('Meenakshi Profitable');

        $this->actingAs($admin)
            ->get(route('customers.index', ['trust_flag' => 'reliable']))
            ->assertOk()
            ->assertSee('Meenakshi Profitable')
            ->assertDontSee('Vasanthi At Risk');

        $this->actingAs($admin)
            ->get(route('customers.show', $trustedByProfit))
            ->assertOk()
            ->assertSee('Will Pay / Trusted')
            ->assertSee('Profit &gt; Due', false);

        $this->actingAs($admin)
            ->get(route('customers.panel', $trustedByProfit))
            ->assertOk()
            ->assertSee('Will Pay / Trusted')
            ->assertSee('Profit &gt; Due', false);
    }
}
