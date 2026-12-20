<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LoanService;
use App\Services\TodayCollectionReportService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Database\Seeders\LocationReportDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationAndRouteReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => 'staff', 'status' => 'active']);
    }

    public function test_customer_create_and_edit_pages_include_leaflet_and_nominatim_picker(): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create([
            'latitude'  => 13.04180000,
            'longitude' => 80.23410000,
            'landmark'  => 'Near Panagal Park',
        ]);

        $this->actingAs($admin)
            ->get(route('customers.create'))
            ->assertOk()
            ->assertSee('customerMap')
            ->assertSee('nominatim.openstreetmap.org')
            ->assertSee('Use My Current GPS Location')
            ->assertSee('landmarkInput');

        $this->actingAs($admin)
            ->get(route('customers.edit', $customer))
            ->assertOk()
            ->assertSee('13.04180000')
            ->assertSee('80.23410000')
            ->assertSee('Near Panagal Park');
    }

    public function test_customer_location_fields_can_be_saved_and_updated(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('customers.store'), [
            'name'      => 'Kumar',
            'phone'     => '9876543210',
            'status'    => 'active',
            'latitude'  => '13.04181234',
            'longitude' => '80.23415678',
            'landmark'  => 'Opposite Bus Stop',
        ])->assertRedirect();

        $customer = Customer::where('name', 'Kumar')->firstOrFail();
        $this->assertEquals('13.04181234', $customer->latitude);
        $this->assertEquals('80.23415678', $customer->longitude);
        $this->assertEquals('Opposite Bus Stop', $customer->landmark);
        $this->assertEquals(
            'https://www.google.com/maps/dir/?api=1&destination=13.04181234,80.23415678',
            $customer->navigation_url
        );
    }

    public function test_navigate_button_shown_only_when_coordinates_exist(): void
    {
        $staff = $this->staff();

        $mapped = Customer::factory()->create([
            'name'      => 'Mapped Customer',
            'latitude'  => 13.04180000,
            'longitude' => 80.23410000,
            'landmark'  => 'Near Temple',
        ]);

        $unmapped = Customer::factory()->create([
            'name'      => 'Unmapped Customer',
            'latitude'  => null,
            'longitude' => null,
        ]);

        $expectedNavUrl = 'https://www.google.com/maps/dir/?api=1&destination=13.04180000,80.23410000';

        $this->actingAs($staff)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee($expectedNavUrl, false);

        $this->actingAs($staff)
            ->get(route('customers.show', $mapped))
            ->assertOk()
            ->assertSee($expectedNavUrl, false)
            ->assertSee('Near Temple');

        $this->actingAs($staff)
            ->get(route('customers.show', $unmapped))
            ->assertOk()
            ->assertDontSee('google.com/maps/dir');
    }

    public function test_transaction_logging_sets_collected_at_and_optional_collector_coordinates(): void
    {
        $staff = $this->staff();
        $customer = Customer::factory()->create();

        Carbon::setTestNow(Carbon::create(2026, 12, 9, 11, 15, 0));

        $this->actingAs($staff)->post(route('transactions.store'), [
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 500,
            'payment_method'   => 'cash',
            'transaction_date' => '2026-12-09',
            'collector_lat'    => '13.05000000',
            'collector_lng'    => '80.25000000',
        ])->assertRedirect();

        Carbon::setTestNow();

        $txn = Transaction::latest('id')->firstOrFail();
        $this->assertNotNull($txn->collected_at);
        $this->assertEquals('2026-12-09 11:15:00', $txn->collected_at->format('Y-m-d H:i:s'));
        $this->assertEquals('13.05000000', $txn->collector_lat);
        $this->assertEquals('80.25000000', $txn->collector_lng);
    }

    public function test_punctuality_comparison_detects_first_visit_early_late_and_on_time(): void
    {
        $txnService = app(TransactionService::class);
        $customer = Customer::factory()->create(['name' => 'Kumar']);

        $first = $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 200,
            'transaction_date' => '2026-12-05',
            'collected_at'     => Carbon::create(2026, 12, 5, 11, 30, 0),
        ]);
        $this->assertEquals('First visit', $first->punctuality['label']);
        $this->assertEquals('first', $first->punctuality['status']);

        $early = $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 200,
            'transaction_date' => '2026-12-06',
            'collected_at'     => Carbon::create(2026, 12, 6, 11, 0, 0),
        ]);
        $this->assertEquals('30 mins early', $early->punctuality['label']);
        $this->assertEquals('early', $early->punctuality['status']);
        $this->assertEquals('success', $early->punctuality['badge_color']);

        $late = $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 200,
            'transaction_date' => '2026-12-07',
            'collected_at'     => Carbon::create(2026, 12, 7, 11, 20, 0), // 20 mins after 11:00
        ]);
        $this->assertEquals('20 mins late', $late->punctuality['label']);
        $this->assertEquals('late', $late->punctuality['status']);
        $this->assertEquals('danger', $late->punctuality['badge_color']);

        $onTime = $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 200,
            'transaction_date' => '2026-12-08',
            'collected_at'     => Carbon::create(2026, 12, 8, 11, 24, 0), // +4 mins from 11:20
        ]);
        $this->assertEquals('On time', $onTime->punctuality['label']);
        $this->assertEquals('on_time', $onTime->punctuality['status']);
        $this->assertEquals('primary', $onTime->punctuality['badge_color']);
    }

    public function test_today_collection_route_report_orders_stops_and_computes_haversine_distance(): void
    {
        $staff = $this->staff();
        $area = Area::create(['code' => 'TNR', 'name' => 'T Nagar']);

        $kumar = Customer::factory()->create([
            'name'            => 'Kumar',
            'area_id'         => $area->id,
            'latitude'        => 13.04180000,
            'longitude'       => 80.23410000,
            'current_balance' => 1000,
        ]);
        $suresh = Customer::factory()->create([
            'name'            => 'Suresh',
            'area_id'         => $area->id,
            'latitude'        => 13.03390000,
            'longitude'       => 80.26760000,
            'current_balance' => 1000,
        ]);
        $pending = Customer::factory()->create([
            'name'            => 'Pending Gopal',
            'area_id'         => $area->id,
            'latitude'        => 13.08500000,
            'longitude'       => 80.21010000,
            'opening_balance' => 500,
            'current_balance' => 500,
        ]);

        $txnService = app(TransactionService::class);
        $today = today()->toDateString();
        $yesterday = today()->subDay()->toDateString();

        // Kumar previous at 11:30 AM, today at 11:00 AM (first visit today)
        $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $kumar->id,
            'transaction_type' => 'payment',
            'amount'           => 250,
            'transaction_date' => $yesterday,
            'collected_at'     => today()->subDay()->setTime(11, 30),
        ]);
        // Insert Suresh first in DB, Kumar second, to ensure chronological collected_at sorting works!
        $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $suresh->id,
            'transaction_type' => 'payment',
            'amount'           => 400,
            'transaction_date' => $today,
            'collected_at'     => today()->setTime(12, 15),
        ]);
        $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $kumar->id,
            'transaction_type' => 'payment',
            'amount'           => 300,
            'transaction_date' => $today,
            'collected_at'     => today()->setTime(11, 0),
        ]);

        $report = app(TodayCollectionReportService::class)->generate($today, $area->id);

        $this->assertEquals(700.0, $report['total_collected']);
        $this->assertEquals(2, $report['customers_visited']);
        $this->assertCount(2, $report['timeline']);
        $this->assertEquals('Kumar', $report['timeline'][0]['customer_name']);
        $this->assertEquals('30 mins early', $report['timeline'][0]['punctuality']['label']);
        $this->assertEquals('Suresh', $report['timeline'][1]['customer_name']);
        $this->assertEquals('First visit', $report['timeline'][1]['punctuality']['label']);
        $this->assertGreaterThan(3.0, $report['total_distance_km']);
        $this->assertCount(1, $report['pending_markers']);
        $this->assertEquals('Pending Gopal', $report['pending_markers'][0]['customer_name']);

        $this->actingAs($staff)
            ->get(route('reports.today-collections', ['date' => $today]))
            ->assertOk()
            ->assertSee('Kumar')
            ->assertSee('30 mins early')
            ->assertSee('Suresh')
            ->assertSee('Pending Gopal')
            ->assertSee('router.project-osrm.org');
    }

    public function test_demo_seeder_is_idempotent_and_populates_kumar_early_case(): void
    {
        $this->admin();
        $this->seed(LocationReportDemoSeeder::class);
        $this->seed(LocationReportDemoSeeder::class);

        $this->assertEquals(1, Customer::where('customer_code', 'DEMO-LOC-001')->count());

        $report = app(TodayCollectionReportService::class)->generate(today()->toDateString());
        $kumarStop = collect($report['timeline'])->firstWhere('customer_name', 'Kumar');

        $this->assertNotNull($kumarStop);
        $this->assertEquals('11:30 AM', $kumarStop['previous_time']);
        $this->assertEquals('11:00 AM', $kumarStop['collected_time']);
        $this->assertEquals('30 mins early', $kumarStop['punctuality']['label']);
        $this->assertGreaterThanOrEqual(2, count($report['pending_markers']));
    }

    public function test_entry_location_auto_maps_unmapped_customer_but_never_overwrites_existing_permanent_location(): void
    {
        $txnService = app(TransactionService::class);

        // Case 1: Customer has no permanent location yet -> auto-map from entry
        $unmapped = Customer::factory()->create([
            'name'      => 'Unmapped Party',
            'latitude'  => null,
            'longitude' => null,
        ]);

        $txn1 = $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $unmapped->id,
            'transaction_type' => 'payment',
            'amount'           => 250,
            'transaction_date' => today()->toDateString(),
            'collector_lat'    => '13.05550000',
            'collector_lng'    => '80.24440000',
        ]);

        $unmapped->refresh();
        $this->assertEquals('13.05550000', $unmapped->latitude);
        $this->assertEquals('80.24440000', $unmapped->longitude);
        $this->assertEquals('13.05550000', $txn1->collector_lat);
        $this->assertEquals('80.24440000', $txn1->collector_lng);

        // Case 2: Customer already has permanent location -> keep customer location, store new coords only on entry
        $mapped = Customer::factory()->create([
            'name'      => 'Mapped Party',
            'latitude'  => 13.04180000,
            'longitude' => 80.23410000,
        ]);

        $txn2 = $txnService->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $mapped->id,
            'transaction_type' => 'payment',
            'amount'           => 300,
            'transaction_date' => today()->toDateString(),
            'collector_lat'    => '13.09990000',
            'collector_lng'    => '80.29990000',
        ]);

        $mapped->refresh();
        $this->assertEquals('13.04180000', $mapped->latitude);
        $this->assertEquals('80.23410000', $mapped->longitude);
        $this->assertEquals('13.09990000', $txn2->collector_lat);
        $this->assertEquals('80.29990000', $txn2->collector_lng);
    }

    public function test_pwa_manifest_service_worker_and_offline_page_exist(): void
    {
        $this->assertFileExists(public_path('manifest.json'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertEquals('standalone', $manifest['display']);
        $this->assertEquals('#0f766e', $manifest['theme_color']);
    }

    public function test_quick_collect_endpoints_and_one_tap_action_bar_work(): void
    {
        $staff = $this->staff();
        $customer = Customer::factory()->create([
            'name'            => 'Karthik',
            'phone'           => '9840123456',
            'opening_balance' => 1000,
            'current_balance' => 1000,
            'latitude'        => 13.06040000,
            'longitude'       => 80.24960000,
        ]);

        // Quick customers endpoint returns searchable list
        $this->actingAs($staff)
            ->getJson(route('collections.quick-customers', ['q' => 'Karthik']))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Karthik']);

        // Quick collect logs payment, captures collector GPS, returns WhatsApp receipt URL
        $res = $this->actingAs($staff)
            ->postJson(route('collections.quick-collect'), [
                'customer_id'    => $customer->id,
                'amount'         => 250,
                'payment_method' => 'upi',
                'collector_lat'  => '13.06050000',
                'collector_lng'  => '80.24970000',
            ])
            ->assertOk()
            ->assertJson([
                'ok'                => true,
                'amount'            => 250.0,
                'remaining_balance' => 750.0,
            ]);

        $this->assertStringContainsString('https://wa.me/919840123456?text=', $res->json('whatsapp_url'));

        // Customer profile renders Call, Navigate, WhatsApp action bar & PWA hooks
        $this->actingAs($staff)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('tel:9840123456', false)
            ->assertSee('https://wa.me/919840123456?text=', false)
            ->assertSee('manifest.json', false)
            ->assertSee('quickCollectModal')
            ->assertSee('cust-profile-sticky');

        // Even when mobile_layout setting is 'web', mobile cards & compact filters still render
        \App\Models\Setting::current()->update(['mobile_layout' => 'web']);

        $this->actingAs($staff)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('d-md-none khata-list-wrap', false)
            ->assertSee('compact-filter-panel', false)
            ->assertSee('d-none d-md-block card', false);
    }

    public function test_quick_pin_location_update_and_nearest_gps_sorting(): void
    {
        $staff = $this->staff();

        $nearCustomer = Customer::factory()->create([
            'name' => 'Near Customer',
            'latitude' => '13.04300000',
            'longitude' => '80.23500000',
        ]);

        $farCustomer = Customer::factory()->create([
            'name' => 'Far Customer',
            'latitude' => '13.09000000',
            'longitude' => '80.28000000',
        ]);

        $unmappedCustomer = Customer::factory()->create([
            'name' => 'Unmapped Customer',
            'latitude' => null,
            'longitude' => null,
        ]);

        // Quick pin-drop modal endpoint updates location & returns navigation URL
        $this->actingAs($staff)
            ->patchJson(route('customers.update-location', $unmappedCustomer), [
                'latitude' => '13.06050000',
                'longitude' => '80.24970000',
                'landmark' => 'Near Corner Bakery',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'customer_id' => $unmappedCustomer->id,
                'landmark' => 'Near Corner Bakery',
            ]);

        $unmappedCustomer->refresh();
        $this->assertEquals('13.06050000', $unmappedCustomer->latitude);
        $this->assertEquals('80.24970000', $unmappedCustomer->longitude);
        $this->assertEquals('Near Corner Bakery', $unmappedCustomer->landmark);

        // Nearest First sort puts Near Customer first, then unmapped (now 13.0605), then Far Customer
        $res = $this->actingAs($staff)
            ->get(route('customers.index', [
                'sort_by' => 'nearest',
                'user_lat' => '13.0418',
                'user_lng' => '80.2341',
            ]))
            ->assertOk()
            ->assertSee('km away', false);

        $html = $res->getContent();
        $nearPos = strpos($html, 'Near Customer');
        $midPos = strpos($html, 'Unmapped Customer');
        $farPos = strpos($html, 'Far Customer');

        $this->assertNotFalse($nearPos);
        $this->assertNotFalse($midPos);
        $this->assertNotFalse($farPos);
        $this->assertLessThan($midPos, $nearPos);
        $this->assertLessThan($farPos, $midPos);
    }

    public function test_route_report_and_mobile_topbar_cleanups(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        // Today's Collection & Route Report has clean single-escaped ampersand, floating controls, stepper & modal
        $reportHtml = $this->actingAs($staff)
            ->get(route('reports.today-collections'))
            ->assertOk()
            ->assertSee('Chronological visit route, punctuality &amp; travel distance', false)
            ->assertDontSee('&amp;amp;', false)
            ->assertSee('pinLocationModal', false)
            ->assertSee('routeMapLocateBtn', false)
            ->assertSee('routeMapSearchInput', false)
            ->assertSee('pendingNearestBtn', false)
            ->getContent();

        $this->assertStringContainsString('lucide-chevron-left', $reportHtml);
        $this->assertStringContainsString('lucide-chevron-right', $reportHtml);

        // Mobile header rule: Dashboard shows drawerToggle on mobile; inner pages show mobileBackBtn & hide drawerToggle on mobile
        $dashHtml = $this->actingAs($staff)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('class="btn btn-light btn-sm btn-tap d-inline-flex"', $dashHtml);
        $this->assertStringContainsString('class="btn btn-light btn-sm btn-tap only-mobile-flex d-none"', $dashHtml);

        $txnHtml = $this->actingAs($staff)->get(route('transactions.index'))->assertOk()->getContent();
        $this->assertStringContainsString('class="btn btn-light btn-sm btn-tap d-none d-lg-inline-flex"', $txnHtml);
        $this->assertStringContainsString('class="btn btn-light btn-sm btn-tap only-mobile-flex "', $txnHtml);
    }

    public function test_customer_wise_route_covers_all_statuses_and_exports_pdf_and_excel(): void
    {
        $staff = $this->staff();
        $area1 = Area::create(['code' => 'A1', 'name' => 'Alpha Area', 'sort_order' => 1]);
        $area2 = Area::create(['code' => 'B2', 'name' => 'Beta Area', 'sort_order' => 2]);

        $paidCust = Customer::factory()->create([
            'name'            => 'Paid Mapped',
            'phone'           => '9840011111',
            'area_id'         => $area1->id,
            'address'         => '12 Main Road',
            'landmark'        => 'Near Bus Stand',
            'latitude'        => 13.08100000,
            'longitude'       => 80.22100000,
            'current_balance' => 0,
        ]);
        $pendingCust = Customer::factory()->create([
            'name'            => 'Pending Unmapped',
            'phone'           => '9840022222',
            'area_id'         => $area1->id,
            'address'         => '45 Cross Street',
            'latitude'        => null,
            'longitude'       => null,
            'opening_balance' => 1500,
            'current_balance' => 1500,
        ]);
        $missingCust = Customer::factory()->create([
            'name'               => 'Missing Nill Customer',
            'phone'              => '9840033333',
            'area_id'            => $area2->id,
            'address'            => '90 Bazaar Lane',
            'has_missing_amount' => true,
            'latitude'           => null,
            'longitude'          => null,
            'opening_balance'    => 500,
            'current_balance'    => 500,
        ]);
        $settledCust = Customer::factory()->create([
            'name'            => 'Settled Customer',
            'phone'           => '9840044444',
            'area_id'         => $area2->id,
            'latitude'        => 13.09500000,
            'longitude'       => 80.23500000,
            'current_balance' => 0,
        ]);
        $hiddenCust = Customer::factory()->create([
            'name'      => 'Hidden Secret Customer',
            'is_hidden' => true,
            'area_id'   => $area1->id,
        ]);

        $today = today()->toDateString();
        app(TransactionService::class)->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $paidCust->id,
            'transaction_type' => 'payment',
            'amount'           => 500,
            'transaction_date' => $today,
            'collected_at'     => today()->setTime(10, 0),
        ]);

        \App\Support\AppCache::bump();
        $report = app(TodayCollectionReportService::class)->generate($today);
        $names = array_column($report['customer_route'], 'customer_name');

        $this->assertContains('Paid Mapped', $names);
        $this->assertContains('Pending Unmapped', $names);
        $this->assertContains('Missing Nill Customer', $names);
        $this->assertContains('Settled Customer', $names);
        $this->assertNotContains('Hidden Secret Customer', $names);

        $paidRow = collect($report['customer_route'])->firstWhere('customer_id', $paidCust->id);
        $this->assertSame('paid', $paidRow['route_status']);
        $this->assertSame('9840011111', $paidRow['phone']);
        $this->assertSame('Alpha Area', $paidRow['area_name']);
        $this->assertStringContainsString('12 Main Road', $paidRow['location_text']);
        $this->assertStringContainsString('Near Bus Stand', $paidRow['location_text']);
        $this->assertStringContainsString('https://www.google.com/maps/dir/?api=1&destination=13.08100000,80.22100000', $paidRow['navigation_url']);

        $pendingRow = collect($report['customer_route'])->firstWhere('customer_id', $pendingCust->id);
        $this->assertSame('pending', $pendingRow['route_status']);
        $this->assertFalse($pendingRow['has_location']);
        $this->assertNull($pendingRow['navigation_url']);

        $missingRow = collect($report['customer_route'])->firstWhere('customer_id', $missingCust->id);
        $this->assertSame('missing', $missingRow['route_status']);
        $this->assertTrue($missingRow['has_missing_amount']);

        $this->assertSame(4, $report['customer_route_counts']['all']);
        $this->assertSame(1, $report['customer_route_counts']['paid']);
        $this->assertSame(1, $report['customer_route_counts']['pending']);
        $this->assertSame(1, $report['customer_route_counts']['missing']);
        $this->assertSame(1, $report['customer_route_counts']['settled']);
        $this->assertSame(2, $report['customer_route_counts']['mapped']);
        $this->assertSame(2, $report['customer_route_counts']['unmapped']);

        // Customer Wise page includes status chips, download buttons, share controls, and pending/missing/unmapped rows
        $this->actingAs($staff)
            ->get(route('reports.today-collections', ['route_mode' => 'customer', 'date' => $today]))
            ->assertOk()
            ->assertSee('customerStatusFilterBar', false)
            ->assertSee('routePdfExportBtn', false)
            ->assertSee('routeExcelExportBtn', false)
            ->assertSee('shareRouteNativeBtn', false)
            ->assertSee('shareRouteWhatsappBtn', false)
            ->assertSee('copyRouteTextBtn', false)
            ->assertSee('copyRouteLinkBtn', false)
            ->assertSee('Pending Unmapped')
            ->assertSee('Missing Nill Customer')
            ->assertSee('Settled Customer')
            ->assertDontSee('Hidden Secret Customer');

        // PDF exports succeed for both Collection Wise and Customer Wise (and filtered status)
        $this->actingAs($staff)
            ->get(route('reports.today-collections.pdf', ['route_mode' => 'collection_date', 'date' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($staff)
            ->get(route('reports.today-collections.pdf', ['route_mode' => 'customer', 'date' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($staff)
            ->get(route('reports.today-collections.pdf', ['route_mode' => 'customer', 'date' => $today, 'status' => 'missing']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Excel exports succeed for both modes
        $this->actingAs($staff)
            ->get(route('reports.today-collections.excel', ['route_mode' => 'collection_date', 'date' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($staff)
            ->get(route('reports.today-collections.excel', ['route_mode' => 'customer', 'date' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Collection Wise PDF view contains clickable Google Maps URLs, phone, area & address
        $pdfHtml = view('reports.today_collections_pdf', [
            'report'       => $report,
            'routeMode'    => 'collection_date',
            'rows'         => $report['timeline'],
            'areaLabel'    => 'All Areas',
            'statusFilter' => 'all',
            'setting'      => \App\Models\Setting::current(),
        ])->render();
        $this->assertStringContainsString('9840011111', $pdfHtml);
        $this->assertStringContainsString('Alpha Area', $pdfHtml);
        $this->assertStringContainsString('12 Main Road', $pdfHtml);
        $this->assertStringContainsString('href="https://www.google.com/maps/dir/?api=1&amp;destination=13.081,80.221"', $pdfHtml);

        $custPdfHtml = view('reports.today_collections_pdf', [
            'report'       => $report,
            'routeMode'    => 'customer',
            'rows'         => $report['customer_route'],
            'areaLabel'    => 'All Areas',
            'statusFilter' => 'all',
            'setting'      => \App\Models\Setting::current(),
        ])->render();
        $this->assertStringContainsString('Pending Unmapped', $custPdfHtml);
        $this->assertStringContainsString('Missing Nill Customer', $custPdfHtml);
        $this->assertStringContainsString('Settled Customer', $custPdfHtml);
        $this->assertStringContainsString('No GPS', $custPdfHtml);
        $this->assertStringContainsString('href="https://www.google.com/maps/dir/?api=1&amp;destination=13.08100000,80.22100000"', $custPdfHtml);
    }

    public function test_location_columns_appear_across_collection_customer_and_transaction_reports(): void
    {
        $admin = $this->admin();
        $area = Area::create(['code' => 'LOC', 'name' => 'Location Test Area', 'sort_order' => 1]);
        $customer = Customer::factory()->create([
            'name'            => 'Geo Party',
            'phone'           => '9840099999',
            'area_id'         => $area->id,
            'address'         => '100 Anna Salai',
            'landmark'        => 'Near Metro',
            'latitude'        => 13.06000000,
            'longitude'       => 80.24000000,
            'opening_balance' => 1000,
            'current_balance' => 1000,
        ]);

        // Collection recorded at a DIFFERENT GPS coordinate from the customer's permanent pin
        $txn = app(TransactionService::class)->record([
            'ledger_type'      => 'customer',
            'customer_id'      => $customer->id,
            'transaction_type' => 'payment',
            'amount'           => 250,
            'transaction_date' => today()->toDateString(),
            'collector_lat'    => '13.09990000',
            'collector_lng'    => '80.28880000',
        ]);

        $this->assertTrue($txn->hasCollectionLocation());
        $this->assertSame('https://www.google.com/maps/dir/?api=1&destination=13.09990000,80.28880000', $txn->collection_location_url);

        // 1. Period Report & PDF & Excel show COLLECTION GPS (13.0999, 80.2888)
        $this->actingAs($admin)
            ->get(route('reports.index', ['period' => 'daily']))
            ->assertOk()
            ->assertSee('Collection GPS')
            ->assertSee('13.09990000,80.28880000', false);

        $report = app(\App\Services\ReportService::class)->generate('daily', null, null);
        $repPdfHtml = view('reports.pdf', ['report' => $report, 'setting' => \App\Models\Setting::current()])->render();
        $this->assertStringContainsString('Collection GPS', $repPdfHtml);
        $this->assertStringContainsString('13.09990000,80.28880000', $repPdfHtml);

        $this->actingAs($admin)
            ->get(route('reports.excel', ['period' => 'daily']))
            ->assertOk();

        // 2. Transactions index shows Collection GPS
        $this->actingAs($admin)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Collection GPS')
            ->assertSee('13.09990000,80.28880000', false);

        // 3. Customer full transaction history (show page) shows Collection GPS
        $this->actingAs($admin)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Collection GPS')
            ->assertSee('13.09990000,80.28880000', false);

        // 4. Customer Report & PDF & Excel & CSV show PERMANENT location (13.06, 80.24), NOT entry GPS
        $this->actingAs($admin)
            ->get(route('customers.report'))
            ->assertOk()
            ->assertSee('Permanent Location')
            ->assertSee('Permanent Map')
            ->assertSee('13.06000000,80.24000000', false)
            ->assertDontSee('13.09990000,80.28880000', false);

        $this->actingAs($admin)
            ->get(route('customers.report.export.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('customers.report.export.excel'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $csvRes = $this->actingAs($admin)
            ->get(route('customers.report.export'))
            ->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('Permanent Location URL', $csvContent);
        $this->assertStringContainsString('13.06000000,80.24000000', $csvContent);
        $this->assertStringNotContainsString('13.09990000,80.28880000', $csvContent);

        // 5. Today's Collection Route map starts from live userLocationStop ("You")
        $routeHtml = $this->actingAs($admin)
            ->get(route('reports.today-collections'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('var visitedSourceStops = (userLocationStop && orderedVisitedStops.length >= 1)', $routeHtml);
        $this->assertStringContainsString('OSRM Single Route (From You)', $routeHtml);
    }
}
