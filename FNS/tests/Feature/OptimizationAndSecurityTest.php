<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OptimizationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_deactivated_user_is_blocked_mid_session_and_on_api(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'status' => 'active']);
        $this->actingAs($staff)->get('/dashboard')->assertOk();

        $staff->update(['status' => 'inactive']);
        $this->actingAs($staff)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        Sanctum::actingAs($staff);
        $this->getJson('/api/me')->assertForbidden();
    }

    public function test_open_redirect_is_blocked_on_transaction_update(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $txn = app(TransactionService::class)->record([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'transaction_type' => 'credit',
            'amount' => 500,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->put(route('transactions.update', $txn), [
            'ledger_id' => $txn->ledger_id,
            'transaction_type' => 'credit',
            'amount' => 600,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
            'redirect_to' => 'https://evil.example/phish',
        ]);

        $response->assertRedirect(route('transactions.index'));
    }

    public function test_supplier_calculated_balance_excludes_inactive_transactions(): void
    {
        $supplier = Supplier::factory()->create(['opening_balance' => 100]);
        $service = app(TransactionService::class);

        $activeTxn = $service->record([
            'ledger_type' => 'supplier',
            'supplier_id' => $supplier->id,
            'transaction_type' => 'credit',
            'amount' => 500,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
        ]);

        $inactiveTxn = $service->record([
            'ledger_type' => 'supplier',
            'supplier_id' => $supplier->id,
            'transaction_type' => 'credit',
            'amount' => 300,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
        ]);
        $service->setActive($inactiveTxn, false);

        $supplier->refresh();
        $this->assertSame(600.0, (float) $supplier->current_balance);
        $this->assertSame(600.0, $supplier->calculatedBalance());
    }

    public function test_deleting_ledger_recalculates_party_balance(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['opening_balance' => 0]);
        $ledger = Ledger::factory()->create([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
        ]);

        app(TransactionService::class)->record([
            'ledger_id' => $ledger->id,
            'transaction_type' => 'credit',
            'amount' => 1000,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
        ]);
        $this->assertSame(1000.0, (float) $customer->fresh()->current_balance);

        $this->actingAs($admin)->delete(route('ledgers.destroy', $ledger))->assertRedirect(route('ledgers.index'));
        $this->assertSame(0.0, (float) $customer->fresh()->current_balance);
    }

    public function test_api_customer_update_adjusts_balance_for_opening_balance_change(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create([
            'opening_balance' => 100,
            'current_balance' => 600,
        ]);

        Sanctum::actingAs($admin);
        $this->putJson("/api/customers/{$customer->id}", [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'opening_balance' => 250,
            'status' => 'active',
        ])->assertOk();

        $this->assertSame(750.0, (float) $customer->fresh()->current_balance);
    }

    public function test_setting_and_area_cache_invalidate_on_update(): void
    {
        $setting = Setting::current();
        $setting->update(['company_name' => 'Fast Ledger Co']);
        $this->assertSame('Fast Ledger Co', Setting::current()->company_name);

        Area::create(['code' => 'A1', 'name' => 'North', 'sort_order' => 1]);
        $this->assertCount(1, Area::allOrdered());
        Area::create(['code' => 'B2', 'name' => 'South', 'sort_order' => 2]);
        $this->assertCount(2, Area::allOrdered());
    }

    public function test_bulk_recalculate_many_matches_single_recalculate(): void
    {
        $customer = Customer::factory()->create(['opening_balance' => 100]);
        $loan = Ledger::factory()->create([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'is_loan' => true,
            'status' => 'active',
        ]);
        $other = Ledger::factory()->create([
            'ledger_type' => 'customer',
            'customer_id' => $customer->id,
            'is_loan' => false,
            'status' => 'active',
        ]);

        \App\Models\Transaction::create([
            'transaction_no' => 'TXN-90000001',
            'ledger_id' => $loan->id,
            'transaction_type' => 'credit',
            'amount' => 1000,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
            'is_active' => true,
        ]);
        \App\Models\Transaction::create([
            'transaction_no' => 'TXN-90000002',
            'ledger_id' => $loan->id,
            'transaction_type' => 'payment',
            'amount' => 1000,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
            'is_active' => true,
        ]);
        \App\Models\Transaction::create([
            'transaction_no' => 'TXN-90000003',
            'ledger_id' => $other->id,
            'transaction_type' => 'credit',
            'amount' => 450,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
            'is_active' => true,
        ]);

        app(\App\Services\LedgerService::class)->recalculateMany([$loan->id, $other->id]);

        $loan->refresh();
        $other->refresh();
        $customer->refresh();

        $this->assertSame('completed', $loan->status);
        $this->assertSame(0.0, (float) $loan->balance_amount);
        $this->assertSame(450.0, (float) $other->balance_amount);
        $this->assertSame(550.0, (float) $customer->current_balance);
    }

    public function test_app_cache_memoizes_version_and_coalesces_bumps_in_transaction(): void
    {
        \App\Support\AppCache::resetRequestCache();
        \Illuminate\Support\Facades\Cache::forever('fns:data_v', 10);

        $this->assertSame(10, \App\Support\AppCache::version());

        // Inside a transaction, multiple bumps coalesce into a single persisted write on commit.
        \Illuminate\Support\Facades\DB::transaction(function () {
            \App\Support\AppCache::bump();
            \App\Support\AppCache::bump();
            \App\Support\AppCache::bump();
            $this->assertSame(13, \App\Support\AppCache::version());
            $this->assertSame(10, (int) \Illuminate\Support\Facades\Cache::get('fns:data_v'));
        });

        $this->assertSame(13, (int) \Illuminate\Support\Facades\Cache::get('fns:data_v'));

        // On rollback, pending bump is discarded and not persisted.
        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                \App\Support\AppCache::bump();
                throw new \RuntimeException('abort tx');
            });
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame(13, (int) \Illuminate\Support\Facades\Cache::get('fns:data_v'));
        $this->assertSame(13, \App\Support\AppCache::version());
    }

    public function test_collections_renders_area_key_and_inline_area_and_flag_popup_triggers(): void
    {
        $admin = User::factory()->admin()->create();
        $area  = Area::create(['code' => 'AM1', 'name' => 'ayanapuram', 'sort_order' => 1]);
        $cust  = Customer::factory()->create([
            'name'    => 'Krishnaveni Am1',
            'area_id' => $area->id,
        ]);

        app(\App\Services\LoanService::class)->create($cust, [
            'amount'          => 6250,
            'collection_type' => 'weekly',
            'period_days'     => 70,
        ]);

        $res = $this->actingAs($admin)->get(route('collections.index'));
        $res->assertOk();
        $res->assertSee('data-area-key="area-' . $area->id . '"', false);
        $res->assertSee('data-change-area', false);
        $res->assertSee('data-change-flag', false);
        $res->assertSee('fns:collCollapsed:s', false);

        // Customer name must appear before inline area/flag badges inside the customer row.
        $html = $res->getContent();
        $namePos = strpos($html, 'Krishnaveni Am1');
        $areaBtnPos = strpos($html, 'coll-inline-area');
        $flagBtnPos = strpos($html, 'coll-inline-flag');
        $this->assertNotFalse($namePos);
        $this->assertNotFalse($areaBtnPos);
        $this->assertNotFalse($flagBtnPos);
        $this->assertLessThan($areaBtnPos, $namePos);
        $this->assertLessThan($flagBtnPos, $namePos);
    }
}
