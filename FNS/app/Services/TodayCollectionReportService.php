<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Transaction;
use App\Support\AppCache;
use Carbon\Carbon;

class TodayCollectionReportService
{
    /**
     * Build the chronological collection route, punctuality comparison,
     * Haversine distance fallback, and pending mapped customer markers
     * for the given date (defaults to today) and optional area filter.
     */
    public function generate(?string $date = null, ?int $areaId = null): array
    {
        $selectedDate = $date ? Carbon::parse($date)->toDateString() : today()->toDateString();

        return AppCache::remember("route_report:v3:{$selectedDate}:" . ($areaId ?? 'all'), 60, function () use ($selectedDate, $areaId) {
            return $this->buildReport($selectedDate, $areaId);
        });
    }

    private function buildReport(string $selectedDate, ?int $areaId): array
    {
        $nextDate = Carbon::parse($selectedDate)->addDay()->toDateString();

        $collections = Transaction::query()
            ->with(['ledger.customer.area'])
            ->active()
            ->ofType('payment')
            ->excludeHidden()
            ->whereHas('ledger', function ($q) use ($areaId) {
                $q->where('ledger_type', 'customer')
                    ->whereNotNull('customer_id')
                    ->when($areaId, fn ($lq) => $lq->whereHas('customer', fn ($c) => $c->where('area_id', $areaId)));
            })
            ->where('transaction_date', '>=', $selectedDate)
            ->where('transaction_date', '<', $nextDate)
            ->orderByRaw('COALESCE(collected_at, created_at) ASC')
            ->orderBy('id', 'asc')
            ->get();

        // Preload previous collection punctuality in a single query.
        Transaction::preloadPunctuality($collections);

        $timeline = [];
        $mappedStops = [];
        $collectedCustomerIds = [];
        $prevMappedLat = null;
        $prevMappedLng = null;
        $totalHaversineKm = 0.0;
        $mappedLegIdx = 0;

        foreach ($collections as $index => $txn) {
            $customer = $txn->ledger?->customer;
            if (! $customer) {
                continue;
            }

            $collectedCustomerIds[] = $customer->id;
            $punctuality = $txn->punctuality;
            $hasEntryGps = $txn->collector_lat !== null && $txn->collector_lng !== null;
            $hasCustGps  = $customer->hasLocation();
            $hasLocation = $hasEntryGps || $hasCustGps;

            $lat = null;
            $lng = null;
            $distanceFromPrev = null;
            $currentLegIndex = null;

            if ($hasLocation) {
                $lat = $hasEntryGps ? (float) $txn->collector_lat : (float) $customer->latitude;
                $lng = $hasEntryGps ? (float) $txn->collector_lng : (float) $customer->longitude;

                if ($prevMappedLat !== null && $prevMappedLng !== null) {
                    $distanceFromPrev = self::haversineKm($prevMappedLat, $prevMappedLng, $lat, $lng);
                    $totalHaversineKm += $distanceFromPrev;
                    $currentLegIndex = $mappedLegIdx;
                    $mappedLegIdx++;
                }

                $prevMappedLat = $lat;
                $prevMappedLng = $lng;
            }

            $navUrl = $hasLocation
                ? 'https://www.google.com/maps/dir/?api=1&destination=' . $lat . ',' . $lng
                : null;

            $rawPhone = preg_replace('/\D+/', '', (string) $customer->phone);
            $hasPhone = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;
            $waPhone = strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone;
            $collectedFormatted = $punctuality['current_time'] ?? $txn->effectiveCollectedAt()->format('h:i A');
            $company = app_setting('company_name', 'FNS');
            $waText = "Hello {$customer->name}, payment receipt: Paid " . money($txn->amount)
                . " on " . Carbon::parse($selectedDate)->format('d M Y') . ", {$collectedFormatted}"
                . ". Remaining balance: " . money($customer->current_balance) . ". Thank you — {$company}";

            $stop = [
                'visit_order'           => count($timeline) + 1,
                'transaction_id'        => $txn->id,
                'transaction_no'        => $txn->transaction_no,
                'amount'                => (float) $txn->amount,
                'amount_formatted'      => money($txn->amount),
                'payment_method'        => $txn->payment_method,
                'customer_id'           => $customer->id,
                'customer_name'         => party_name($customer),
                'customer_code'         => $customer->customer_code,
                'phone'                 => $customer->phone,
                'tel_url'               => $hasPhone ? ('tel:' . $rawPhone) : null,
                'whatsapp_url'          => $hasPhone ? ('https://wa.me/' . $waPhone . '?text=' . rawurlencode($waText)) : null,
                'area_code'             => $customer->area?->code,
                'landmark'              => $customer->landmark,
                'has_location'          => $hasLocation,
                'location_source'       => $hasEntryGps ? 'entry' : ($hasCustGps ? 'customer' : null),
                'latitude'              => $lat,
                'longitude'             => $lng,
                'navigation_url'        => $navUrl,
                'profile_url'           => route('customers.show', $customer),
                'edit_url'              => route('customers.edit', $customer),
                'collected_time'        => $collectedFormatted,
                'previous_time'         => $punctuality['previous_time'] ?? null,
                'previous_date'         => $punctuality['previous_date'] ?? null,
                'punctuality'           => $punctuality,
                'distance_from_prev_km' => $distanceFromPrev,
                'mapped_leg_index'      => $currentLegIndex,
                'collector_lat'         => $txn->collector_lat !== null ? (float) $txn->collector_lat : null,
                'collector_lng'         => $txn->collector_lng !== null ? (float) $txn->collector_lng : null,
            ];

            $timeline[] = $stop;

            if ($hasLocation) {
                $mappedStops[] = $stop;
            }
        }

        $collectedCustomerIds = array_values(array_unique($collectedCustomerIds));

        $pendingCustomers = Customer::query()
            ->with('area')
            ->active()
            ->visible()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when(! empty($collectedCustomerIds), fn ($q) => $q->whereNotIn('id', $collectedCustomerIds))
            ->when($areaId, fn ($q) => $q->where('area_id', $areaId))
            ->where(function ($q) {
                $q->where('current_balance', '>', 0.009)
                    ->orWhereHas('ledgers', fn ($l) => $l->where('is_loan', true)
                        ->where('status', 'active')
                        ->where('balance_amount', '>', 0.009));
            })
            ->orderBy('name')
            ->get();

        $lastMapped = ! empty($mappedStops) ? end($mappedStops) : null;
        $pendingOrdered = $this->orderCustomersGeographically(
            $pendingCustomers,
            $lastMapped['latitude'] ?? null,
            $lastMapped['longitude'] ?? null
        );

        $pendingMarkers = array_map(function (array $entry) {
            /** @var Customer $c */
            $c = $entry['customer'];

            return [
                'pending_order'         => $entry['order'],
                'customer_id'           => $c->id,
                'customer_name'         => party_name($c),
                'customer_code'         => $c->customer_code,
                'phone'                 => $c->phone,
                'area_code'             => $c->area?->code,
                'landmark'              => $c->landmark,
                'latitude'              => $entry['latitude'],
                'longitude'             => $entry['longitude'],
                'balance'               => (float) $c->current_balance,
                'balance_formatted'     => money($c->current_balance),
                'distance_from_prev_km' => $entry['distance_from_prev_km'],
                'navigation_url'        => $c->navigation_url,
                'profile_url'           => route('customers.show', $c),
            ];
        }, $pendingOrdered);

        // Customer-wise route ordered by Area Master sequence (sort_order, code) and
        // local nearest-neighbor within each area from first customer to last customer.
        $customerRoute = $this->buildCustomerRoute($areaId, $collectedCustomerIds);

        return [
            'date'              => $selectedDate,
            'area_id'           => $areaId,
            'total_collected'   => round((float) $collections->sum('amount'), 2),
            'customers_visited' => count($collectedCustomerIds),
            'entries_count'     => count($timeline),
            'total_distance_km' => round($totalHaversineKm, 2),
            'timeline'          => $timeline,
            'mapped_stops'      => $mappedStops,
            'pending_markers'   => $pendingMarkers,
            'customer_route'    => $customerRoute,
        ];
    }

    /**
     * Build an area-ordered, geographically linked customer-wise route
     * spanning from the first customer in the earliest area to the last customer.
     */
    private function buildCustomerRoute(?int $areaId, array $collectedCustomerIds): array
    {
        $customers = Customer::query()
            ->with('area')
            ->active()
            ->visible()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($areaId, fn ($q) => $q->where('area_id', $areaId))
            ->orderBy('name')
            ->get();

        if ($customers->isEmpty()) {
            return [];
        }

        $orderedGeo = $this->orderCustomersGeographically($customers);

        return array_map(function (array $entry) use ($collectedCustomerIds) {
            /** @var Customer $picked */
            $picked = $entry['customer'];
            $rawPhone = preg_replace('/\D+/', '', (string) $picked->phone);
            $hasPhone = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;

            return [
                'route_order'           => $entry['order'],
                'customer_id'           => $picked->id,
                'customer_name'         => party_name($picked),
                'customer_code'         => $picked->customer_code,
                'phone'                 => $picked->phone,
                'tel_url'               => $hasPhone ? ('tel:' . $rawPhone) : null,
                'area_code'             => $picked->area?->code,
                'area_name'             => $picked->area?->name,
                'landmark'              => $picked->landmark,
                'latitude'              => $entry['latitude'],
                'longitude'             => $entry['longitude'],
                'balance'               => (float) $picked->current_balance,
                'balance_formatted'     => money($picked->current_balance),
                'collected_today'       => in_array($picked->id, $collectedCustomerIds, true),
                'distance_from_prev_km' => $entry['distance_from_prev_km'],
                'navigation_url'        => $picked->navigation_url,
                'profile_url'           => route('customers.show', $picked),
            ];
        }, $orderedGeo);
    }

    /**
     * Order mapped customers by Area Master sequence and nearest-neighbor chains.
     *
     * @param  \Illuminate\Support\Collection<int, Customer>  $customers
     * @return array<int, array{order:int,customer:Customer,latitude:float,longitude:float,distance_from_prev_km:?float}>
     */
    private function orderCustomersGeographically($customers, ?float $startLat = null, ?float $startLng = null): array
    {
        if ($customers->isEmpty()) {
            return [];
        }

        $areasOrdered = Area::allOrdered();
        $areaSortMap = [];
        foreach ($areasOrdered as $idx => $a) {
            $areaSortMap[$a->id] = $idx;
        }

        // Group by area sort order so route starts in first Area Master area and ends in last.
        $grouped = $customers->groupBy(fn (Customer $c) => $c->area_id ? ($areaSortMap[$c->area_id] ?? 99999) : 999999)
            ->sortKeys();

        $ordered = [];
        $prevLat = $startLat;
        $prevLng = $startLng;

        foreach ($grouped as $group) {
            $remaining = $group->values()->all();
            while (! empty($remaining)) {
                $bestIdx = 0;
                if ($prevLat !== null && $prevLng !== null) {
                    $bestDist = INF;
                    foreach ($remaining as $i => $cand) {
                        $d = self::haversineKm($prevLat, $prevLng, (float) $cand->latitude, (float) $cand->longitude);
                        if ($d < $bestDist) {
                            $bestDist = $d;
                            $bestIdx  = $i;
                        }
                    }
                }
                /** @var Customer $picked */
                $picked = array_splice($remaining, $bestIdx, 1)[0];
                $lat = (float) $picked->latitude;
                $lng = (float) $picked->longitude;
                $distFromPrev = ($prevLat !== null && $prevLng !== null)
                    ? self::haversineKm($prevLat, $prevLng, $lat, $lng)
                    : null;

                $ordered[] = [
                    'order'                 => count($ordered) + 1,
                    'customer'              => $picked,
                    'latitude'              => $lat,
                    'longitude'             => $lng,
                    'distance_from_prev_km' => $distFromPrev,
                ];

                $prevLat = $lat;
                $prevLng = $lng;
            }
        }

        return $ordered;
    }

    /**
     * Calculate great-circle distance in kilometers between two coordinates.
     */
    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 2);
    }
}
