<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LoanService;
use App\Services\TransactionService;
use Illuminate\Database\Seeder;

class LocationReportDemoSeeder extends Seeder
{
    /**
     * Seed idempotent sample mapped customers and timestamped collections
     * (including Kumar: previous at 11:30 AM, today at 11:00 AM -> 30 mins early)
     * so the interactive Leaflet map, OSRM route, and punctuality report work immediately.
     */
    public function run(LoanService $loanService, TransactionService $transactionService): void
    {
        $admin = User::where('role', 'admin')->first();
        $area = Area::firstOrCreate(
            ['code' => 'CHN-DEMO'],
            ['name' => 'Chennai Demo Route', 'location' => 'Chennai', 'sort_order' => 99]
        );

        $yesterday = today()->subDay();
        $today = today();

        $collectedSamples = [
            [
                'code'     => 'DEMO-LOC-001',
                'name'     => 'Kumar',
                'phone'    => '9840100001',
                'lat'      => '13.04180000',
                'lng'      => '80.23410000',
                'landmark' => 'Near Panagal Park, T. Nagar',
                'loan_amt' => 10000,
                'prev'     => ['time' => '11:30', 'amount' => 250], // 11:30 AM yesterday
                'today'    => ['time' => '11:00', 'amount' => 300], // 11:00 AM today => 30 mins early
            ],
            [
                'code'     => 'DEMO-LOC-002',
                'name'     => 'Suresh',
                'phone'    => '9840100002',
                'lat'      => '13.03390000',
                'lng'      => '80.26760000',
                'landmark' => 'Opposite Kapaleeshwarar Temple, Mylapore',
                'loan_amt' => 8000,
                'prev'     => ['time' => '11:30', 'amount' => 200], // 11:30 AM yesterday
                'today'    => ['time' => '11:50', 'amount' => 250], // 11:50 AM today => 20 mins late
            ],
            [
                'code'     => 'DEMO-LOC-003',
                'name'     => 'Priya',
                'phone'    => '9840100003',
                'lat'      => '13.00670000',
                'lng'      => '80.25730000',
                'landmark' => 'Near Adyar Signal Bus Stop',
                'loan_amt' => 12000,
                'prev'     => ['time' => '12:15', 'amount' => 300], // 12:15 PM yesterday
                'today'    => ['time' => '12:18', 'amount' => 300], // 12:18 PM today => On time (+3 mins)
            ],
            [
                'code'     => 'DEMO-LOC-004',
                'name'     => 'Ramesh',
                'phone'    => '9840100004',
                'lat'      => '13.01020000',
                'lng'      => '80.21560000',
                'landmark' => 'Guindy Industrial Estate Gate 2',
                'loan_amt' => 5000,
                'prev'     => null,                                  // No previous collection => First visit
                'today'    => ['time' => '12:45', 'amount' => 150], // 12:45 PM today
            ],
        ];

        foreach ($collectedSamples as $sample) {
            $customer = Customer::updateOrCreate(
                ['customer_code' => $sample['code']],
                [
                    'name'       => $sample['name'],
                    'phone'      => $sample['phone'],
                    'area_id'    => $area->id,
                    'latitude'   => $sample['lat'],
                    'longitude'  => $sample['lng'],
                    'landmark'   => $sample['landmark'],
                    'status'     => 'active',
                    'is_hidden'  => false,
                    'created_by' => $admin?->id,
                ]
            );

            $loan = $customer->ledgers()->where('is_loan', true)->first();
            if (! $loan) {
                $loan = $loanService->create($customer, [
                    'amount'          => $sample['loan_amt'],
                    'principal'       => $sample['loan_amt'] * 0.8,
                    'collection_type' => 'daily',
                    'period_days'     => 100,
                    'start_date'      => $yesterday->copy()->subDays(5)->toDateString(),
                    'note'            => 'Demo route loan for ' . $sample['name'],
                ]);
            }

            if ($sample['prev']) {
                $hasPrev = Transaction::where('ledger_id', $loan->id)
                    ->where('transaction_type', 'payment')
                    ->whereDate('transaction_date', $yesterday->toDateString())
                    ->exists();

                if (! $hasPrev) {
                    [$h, $m] = explode(':', $sample['prev']['time']);
                    $transactionService->record([
                        'ledger_id'        => $loan->id,
                        'transaction_type' => 'payment',
                        'amount'           => $sample['prev']['amount'],
                        'payment_method'   => 'cash',
                        'transaction_date' => $yesterday->toDateString(),
                        'collected_at'     => $yesterday->copy()->setTime((int) $h, (int) $m, 0),
                        'note'             => 'Demo previous visit',
                        'created_by'       => $admin?->id,
                    ]);
                }
            }

            $hasToday = Transaction::where('ledger_id', $loan->id)
                ->where('transaction_type', 'payment')
                ->whereDate('transaction_date', $today->toDateString())
                ->exists();

            if (! $hasToday) {
                [$h, $m] = explode(':', $sample['today']['time']);
                $transactionService->record([
                    'ledger_id'        => $loan->id,
                    'transaction_type' => 'payment',
                    'amount'           => $sample['today']['amount'],
                    'payment_method'   => 'cash',
                    'transaction_date' => $today->toDateString(),
                    'collected_at'     => $today->copy()->setTime((int) $h, (int) $m, 0),
                    'collector_lat'    => $sample['lat'],
                    'collector_lng'    => $sample['lng'],
                    'note'             => 'Demo today collection',
                    'created_by'       => $admin?->id,
                ]);
            }
        }

        // Pending mapped customers (appear as Red markers on the map)
        $pendingSamples = [
            [
                'code'     => 'DEMO-LOC-005',
                'name'     => 'Anitha',
                'phone'    => '9840100005',
                'lat'      => '13.08500000',
                'lng'      => '80.21010000',
                'landmark' => 'Anna Nagar Tower Park Main Gate',
                'loan_amt' => 7500,
            ],
            [
                'code'     => 'DEMO-LOC-006',
                'name'     => 'Karthik',
                'phone'    => '9840100006',
                'lat'      => '13.06040000',
                'lng'      => '80.24960000',
                'landmark' => 'Nungambakkam High Road',
                'loan_amt' => 6000,
            ],
        ];

        foreach ($pendingSamples as $pending) {
            $customer = Customer::updateOrCreate(
                ['customer_code' => $pending['code']],
                [
                    'name'       => $pending['name'],
                    'phone'      => $pending['phone'],
                    'area_id'    => $area->id,
                    'latitude'   => $pending['lat'],
                    'longitude'  => $pending['lng'],
                    'landmark'   => $pending['landmark'],
                    'status'     => 'active',
                    'is_hidden'  => false,
                    'created_by' => $admin?->id,
                ]
            );

            if (! $customer->ledgers()->where('is_loan', true)->exists()) {
                $loanService->create($customer, [
                    'amount'          => $pending['loan_amt'],
                    'principal'       => $pending['loan_amt'] * 0.8,
                    'collection_type' => 'daily',
                    'period_days'     => 100,
                    'start_date'      => $yesterday->copy()->subDays(3)->toDateString(),
                    'note'            => 'Demo pending loan for ' . $pending['name'],
                ]);
            }
        }
    }
}
