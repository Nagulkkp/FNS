<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_page_loads_for_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/reports?period=monthly')
            ->assertOk()
            ->assertViewIs('reports.index');
    }

    public function test_report_pdf_can_be_downloaded(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/reports/export/pdf?period=monthly');
        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
    }

    public function test_report_totals_reflect_transactions(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $service = app(TransactionService::class);

        $service->record(['ledger_type' => 'customer', 'customer_id' => $customer->id, 'transaction_type' => 'credit', 'amount' => 1000, 'transaction_date' => now()->toDateString()]);
        $service->record(['ledger_type' => 'customer', 'customer_id' => $customer->id, 'transaction_type' => 'payment', 'amount' => 300, 'transaction_date' => now()->toDateString()]);

        $report = app(\App\Services\ReportService::class)->generate('monthly', null, null);

        $this->assertEquals(1000, $report['credit_total']);
        $this->assertEquals(300, $report['collection_total']);
        $this->assertEquals(700, $report['balance_total']);
    }
}
