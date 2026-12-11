<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\PdfImport;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CustomerToSupplierService;
use App\Services\DashboardService;
use App\Services\KhatabookPdfImporter;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierMigrationAndImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrating_customer_muthu_an_to_supplier_preserves_transactions_and_combined_net_position(): void
    {
        $admin = User::factory()->admin()->create();
        $area  = Area::create(['code' => 'AN', 'name' => 'AN', 'sort_order' => 1]);

        // Another normal receivable customer (You'll Get = ₹50,000)
        $custGet = Customer::factory()->create([
            'name'            => 'Normal Customer',
            'opening_balance' => 0,
            'current_balance' => 0,
            'area_id'         => $area->id,
        ]);
        $custLedger = app(LedgerService::class)->create([
            'ledger_type'     => 'customer',
            'customer_id'     => $custGet->id,
            'is_loan'         => true,
            'collection_type' => 'daily',
            'period_days'     => 100,
            'start_date'      => now()->toDateString(),
        ]);
        Transaction::create([
            'transaction_no'   => 'TXN-000001',
            'ledger_id'        => $custLedger->id,
            'transaction_type' => 'credit',
            'amount'           => 50000,
            'payment_method'   => 'cash',
            'transaction_date' => now()->toDateString(),
            'is_active'        => true,
        ]);
        app(LedgerService::class)->recalculate($custLedger);

        // Supplier-like customer "Muthu An" (borrowed 20,000, repaid 5,000 -> -15,000 payable)
        $muthu = Customer::factory()->create([
            'name'            => 'Muthu An',
            'opening_balance' => 0,
            'current_balance' => 0,
            'area_id'         => $area->id,
            'created_by'      => $admin->id,
        ]);
        $oldLoan = app(LedgerService::class)->create([
            'ledger_type'     => 'customer',
            'customer_id'     => $muthu->id,
            'is_loan'         => true,
            'collection_type' => 'daily',
            'period_days'     => 100,
            'start_date'      => now()->subDays(5)->toDateString(),
        ]);
        Transaction::create([
            'transaction_no'   => 'TXN-000002',
            'ledger_id'        => $oldLoan->id,
            'transaction_type' => 'payment',
            'amount'           => 20000,
            'payment_method'   => 'cash',
            'transaction_date' => now()->subDays(5)->toDateString(),
            'is_active'        => true,
        ]);
        Transaction::create([
            'transaction_no'   => 'TXN-000003',
            'ledger_id'        => $oldLoan->id,
            'transaction_type' => 'credit',
            'amount'           => 5000,
            'payment_method'   => 'cash',
            'transaction_date' => now()->subDays(2)->toDateString(),
            'is_active'        => true,
        ]);
        app(LedgerService::class)->recalculate($oldLoan);

        $result = app(CustomerToSupplierService::class)->migrate('Muthu An');

        $this->assertSame('migrated', $result['status']);
        $this->assertSame(2, $result['transactions_moved']);
        $this->assertEquals(-15000.00, $result['current_balance']);
        $this->assertNull(Customer::find($muthu->id));

        $supplier = Supplier::findOrFail($result['supplier_id']);
        $this->assertSame('Muthu An', $supplier->name);
        $this->assertEquals(-15000.00, (float) $supplier->current_balance);
        $this->assertSame(1, $supplier->ledgers()->where('is_loan', false)->count());
        $this->assertSame(0, $supplier->ledgers()->where('is_loan', true)->count());

        // Idempotent second call
        $repeat = app(CustomerToSupplierService::class)->migrate('muthu an');
        $this->assertSame('already_migrated', $repeat['status']);

        // Dashboard combined stats: Get 50,000 - Give 15,000 = Net 35,000
        $stats = app(DashboardService::class)->stats();
        $this->assertEquals(50000.00, $stats['youll_get']);
        $this->assertEquals(15000.00, $stats['youll_give']);
        $this->assertEquals(35000.00, $stats['outstanding_balance']);
        $this->assertEquals(15000.00, $stats['supplier_youll_give']);

        // Reports combined Balances Overview renders 35,000.00 Cr
        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('50,000.00')
            ->assertSee('15,000.00')
            ->assertSee('35,000.00');

        // Daily Collection never lists supplier ledgers
        $this->actingAs($admin)
            ->get(route('collections.index'))
            ->assertOk()
            ->assertDontSee('Muthu An');
    }

    public function test_khatabook_pdf_importer_routes_existing_supplier_rows_to_supplier_ledger_and_verifies_cleanly(): void
    {
        $admin = User::factory()->admin()->create();
        Area::create(['code' => 'YP', 'name' => 'YP', 'sort_order' => 1]);

        $supplier = Supplier::create([
            'supplier_code'   => 'SUPP-00001',
            'name'            => 'Muthu An',
            'phone'           => '0000000000',
            'opening_balance' => 0,
            'current_balance' => 0,
            'status'          => 'active',
            'created_by'      => $admin->id,
        ]);
        app(LedgerService::class)->primaryLedgerFor('supplier', $supplier->id);

        $pdfImport = PdfImport::create([
            'user_id'           => $admin->id,
            'original_filename' => 'sample.pdf',
            'stored_path'       => 'imports/sample.pdf',
            'extracted_rows'    => [],
            'import_results'    => [],
        ]);

        $fakeImporter = new class(app(LedgerService::class)) extends KhatabookPdfImporter {
            protected function extractText(string $pdfPath): string
            {
                return implode("\n", [
                    "01 Dec 2026\tMuthu An\tCapital taken\t0\t10,000",
                    "02 Dec 2026\tMuthu An\tReturned\t3,000\t0",
                    "02 Dec 2026\tMuthu Ms YP\t-\t5,000\t0",
                ]);
            }
        };

        $results = $fakeImporter->import('dummy.pdf', $admin->id, $pdfImport->id);
        $pdfImport->update([
            'extracted_rows' => $results['extracted_rows'],
            'import_results' => array_diff_key($results, ['extracted_rows' => true]),
        ]);

        $this->assertSame(1, $results['customers_created']);
        $this->assertSame(1, $results['suppliers_matched']);
        $this->assertSame(3, $results['transactions_imported']);

        // Muthu An must NOT exist as a Customer; his balance on Supplier = 3,000 - 10,000 = -7,000
        $this->assertSame(0, Customer::where('name', 'Muthu An')->count());
        $supplier->refresh();
        $this->assertEquals(-7000.00, (float) $supplier->current_balance);
        $this->assertSame(2, $supplier->transactions()->count());

        // Customer "Muthu Ms YP" was still created normally as a Customer
        $cust = Customer::where('name', 'Muthu Ms YP')->firstOrFail();
        $this->assertEquals(5000.00, (float) $cust->current_balance);

        // Verify page matches all 3 rows (2 supplier + 1 customer) cleanly
        $this->actingAs($admin)
            ->get(route('import.verify', $pdfImport))
            ->assertOk()
            ->assertSee('Muthu An')
            ->assertSee('SUPP-00001')
            ->assertSee('Supplier');
    }
}
