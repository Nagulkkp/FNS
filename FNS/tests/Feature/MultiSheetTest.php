<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Sheet;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\LoanService;
use App\Services\ReportService;
use App\Support\SheetContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_fns_sheet_exists_and_isolates_new_sheet_with_fresh_codes_and_empty_areas(): void
    {
        $admin = User::factory()->admin()->create();

        // Data created in default FNS sheet
        $areaFns = Area::create(['code' => 'A1', 'name' => 'FNS North']);
        $custFns = Customer::factory()->create([
            'name'          => 'FNS Customer',
            'customer_code' => 'CUST-00001',
            'area_id'       => $areaFns->id,
        ]);
        $loanFns = app(LoanService::class)->create($custFns, [
            'amount'          => 10000,
            'principal'       => 8000,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => today()->toDateString(),
        ]);

        $fnsSheet = Sheet::where('is_default', true)->firstOrFail();
        $this->assertSame('FNS', $fnsSheet->name);
        $this->assertSame($fnsSheet->id, $custFns->sheet_id);

        // Admin creates a new sheet "Shop 2" (auto-switches into it)
        $this->actingAs($admin)->post(route('sheets.store'), [
            'name'         => 'Shop 2',
            'code'         => 'S2',
            'switch_after' => '1',
        ])->assertRedirect(route('dashboard'));

        $shop2 = Sheet::where('name', 'Shop 2')->firstOrFail();
        $this->assertSame($shop2->id, session('active_sheet_id'));

        // New sheet starts with an empty Area Master & zero FNS customers/loans
        $this->actingAs($admin)->get(route('areas.index'))
            ->assertOk()
            ->assertDontSee('FNS North');

        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee('FNS Customer');

        // Cross-sheet customer profile returns 404 while in Shop 2
        $this->actingAs($admin)->get(route('customers.show', $custFns))->assertNotFound();

        // Same area code A1 and fresh CUST-00001 / SUPP-00001 / LED-000001 / TXN-00000001 work in Shop 2!
        $this->actingAs($admin)->post(route('areas.store'), [
            'code' => 'A1',
            'name' => 'Shop 2 North',
        ])->assertRedirect(route('areas.index'));

        $this->actingAs($admin)->post(route('customers.store'), [
            'name'            => 'Shop 2 Customer',
            'phone'           => '9876543210',
            'opening_balance' => 0,
            'status'          => 'active',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('suppliers.store'), [
            'name'            => 'Shop 2 Supplier',
            'phone'           => '9123456780',
            'opening_balance' => 0,
            'status'          => 'active',
        ])->assertRedirect();

        $cust2 = Customer::where('name', 'Shop 2 Customer')->firstOrFail();
        $supp2 = Supplier::where('name', 'Shop 2 Supplier')->firstOrFail();
        $this->assertSame('CUST-00001', $cust2->customer_code);
        $this->assertSame('SUPP-00001', $supp2->supplier_code);

        $loan2 = app(LoanService::class)->create($cust2, [
            'amount'          => 5000,
            'principal'       => 4000,
            'collection_type' => 'weekly',
            'period_days'     => 70,
            'start_date'      => today()->toDateString(),
        ]);
        $txn2 = $loan2->transactions()->firstOrFail();
        $this->assertSame('TXN-00000001', $txn2->transaction_no);

        // Dashboard and Reports in Shop 2 reflect ONLY Shop 2 (5000, not 10000)
        $stats2 = app(DashboardService::class)->stats();
        $this->assertSame(1, $stats2['total_customers']);
        $this->assertEquals(5000.00, $stats2['total_credit']);

        $report2 = app(ReportService::class)->generate('daily', null, null);
        $this->assertEquals(5000.00, $report2['credit_total']);

        // Clear Data in Shop 2 must NOT touch FNS data
        $this->actingAs($admin)->delete(route('import.clear'), [
            'confirm'             => 'DELETE',
            'delete_customers'    => '1',
            'delete_areas'        => '1',
        ])->assertRedirect();

        // Switch back to FNS -> all FNS data is completely intact
        $this->actingAs($admin)->post(route('sheets.switch', $fnsSheet))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('FNS Customer');

        $statsFns = app(DashboardService::class)->stats();
        $this->assertEquals(10000.00, $statsFns['total_credit']);
    }

    public function test_three_role_permissions_and_staff_sheet_restrictions(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin      = User::factory()->admin()->create();
        $staff      = User::factory()->create(['role' => 'staff']);

        $fns   = SheetContext::ensureDefaultSheet();
        $shop2 = Sheet::create(['name' => 'Shop 2', 'code' => 'S2', 'status' => 'active']);

        // Staff cannot view, create, update, or delete sheets
        $this->actingAs($staff)->get(route('sheets.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('sheets.store'), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($staff)->put(route('sheets.update', $shop2), ['name' => 'Rename'])->assertForbidden();
        $this->actingAs($staff)->delete(route('sheets.destroy', $shop2))->assertForbidden();

        // Unassigned staff can switch sheets freely
        $this->actingAs($staff)->post(route('sheets.switch', $shop2))->assertRedirect(route('dashboard'));
        $this->assertSame($shop2->id, session('active_sheet_id'));

        // Assign staff ONLY to Shop 2 -> switching back to FNS is now forbidden (403)
        $staff->sheets()->sync([$shop2->id]);
        $this->actingAs($staff)->post(route('sheets.switch', $fns))->assertForbidden();
        $this->actingAs($staff)->post(route('sheets.switch', $shop2))->assertRedirect(route('dashboard'));

        // Admin cannot edit or delete Super Admin, nor create a Super Admin
        $this->actingAs($admin)->get(route('users.edit', $superAdmin))->assertForbidden();
        $this->actingAs($admin)->delete(route('users.destroy', $superAdmin))->assertForbidden();
        $this->actingAs($admin)->post(route('users.store'), [
            'name'                  => 'New Super',
            'email'                 => 'newsuper@example.com',
            'role'                  => 'super_admin',
            'status'                => 'active',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors(['role']);

        // Super Admin can create another Super Admin and manage sheets
        $this->actingAs($superAdmin)->post(route('users.store'), [
            'name'                  => 'Second Super',
            'email'                 => 'super2@example.com',
            'role'                  => 'super_admin',
            'status'                => 'active',
            'password'              => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['email' => 'super2@example.com', 'role' => 'super_admin']);

        // Default FNS sheet cannot be deleted even by Super Admin
        $this->actingAs($superAdmin)->delete(route('sheets.destroy', $fns))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('sheets', ['id' => $fns->id]);
    }
}
