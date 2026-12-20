<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Exports\RouteReportExport;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\ReportService;
use App\Services\TodayCollectionReportService;
use App\Support\AppCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $service,
        private TodayCollectionReportService $todayCollectionReportService,
    ) {}

    public function index(Request $request)
    {
        $report = $this->service->generate(
            $request->input('period', 'monthly'),
            $request->input('from'),
            $request->input('to'),
            $request->filled('area_id') ? (int) $request->area_id : null,
            $request->filled('incentive_type') ? (string) $request->input('incentive_type') : null,
            $request->filled('customer_id') ? (int) $request->customer_id : null,
            $request->filled('sort_dir') ? (string) $request->input('sort_dir') : 'desc',
        );

        $balanceAgg = AppCache::remember('reports:balances:v2', 120, function () {
            $cust = Customer::visible()
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance < 0 THEN ABS(current_balance) ELSE 0 END), 0) as give_total')
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance > 0 THEN current_balance ELSE 0 END), 0) as get_total')
                ->first();

            $supp = Supplier::query()
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance < 0 THEN ABS(current_balance) ELSE 0 END), 0) as give_total')
                ->selectRaw('COALESCE(SUM(CASE WHEN current_balance > 0 THEN current_balance ELSE 0 END), 0) as get_total')
                ->first();

            $custGive = (float) ($cust->give_total ?? 0);
            $custGet  = (float) ($cust->get_total ?? 0);
            $suppGive = (float) ($supp->give_total ?? 0);
            $suppGet  = (float) ($supp->get_total ?? 0);

            return [
                'give_total' => round($custGive + $suppGive, 2),
                'get_total'  => round($custGet + $suppGet, 2),
                'cust_give'  => $custGive,
                'cust_get'   => $custGet,
                'supp_give'  => $suppGive,
                'supp_get'   => $suppGet,
            ];
        });

        $youllGive = $balanceAgg['give_total'];
        $youllGet  = $balanceAgg['get_total'];
        $balanceBreakdown = $balanceAgg;

        $areas     = Area::allOrdered();
        $customers = Customer::visible()->orderBy('name')->get(['id', 'customer_code', 'name']);

        return view('reports.index', compact('report', 'youllGive', 'youllGet', 'balanceBreakdown', 'areas', 'customers'));
    }

    public function exportPdf(Request $request)
    {
        $report = $this->service->generate(
            $request->input('period', 'monthly'),
            $request->input('from'),
            $request->input('to'),
            $request->filled('area_id') ? (int) $request->area_id : null,
            $request->filled('incentive_type') ? (string) $request->input('incentive_type') : null,
            $request->filled('customer_id') ? (int) $request->customer_id : null,
            $request->filled('sort_dir') ? (string) $request->input('sort_dir') : 'desc',
        );

        $html = view('reports.pdf', [
            'report' => $report,
            'setting' => app_setting(),
        ])->render();
        $html = preg_replace('/>\s+</', '><', $html) ?? $html;

        $pdf = Pdf::loadHTML($html)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a4');

        return $pdf->stream('report-' . $report['from'] . '-to-' . $report['to'] . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $report = $this->service->generate(
            $request->input('period', 'monthly'),
            $request->input('from'),
            $request->input('to'),
            $request->filled('area_id') ? (int) $request->area_id : null,
            $request->filled('incentive_type') ? (string) $request->input('incentive_type') : null,
            $request->filled('customer_id') ? (int) $request->customer_id : null,
            $request->filled('sort_dir') ? (string) $request->input('sort_dir') : 'desc',
        );

        return Excel::download(
            new ReportExport($report),
            'report-' . $report['from'] . '-to-' . $report['to'] . '.xlsx'
        );
    }

    public function todayCollections(Request $request)
    {
        [$report, $routeMode, $areas, $statusFilter] = $this->resolveRouteReport($request);

        return view('reports.today_collections', compact('report', 'areas', 'routeMode', 'statusFilter'));
    }

    public function exportTodayCollectionsPdf(Request $request)
    {
        [$report, $routeMode, $areas, $statusFilter, $rows, $areaLabel, $filenameBase] = $this->resolveRouteReport($request);

        $html = view('reports.today_collections_pdf', [
            'report'       => $report,
            'routeMode'    => $routeMode,
            'rows'         => $rows,
            'areaLabel'    => $areaLabel,
            'statusFilter' => $statusFilter,
            'setting'      => app_setting(),
        ])->render();
        $html = preg_replace('/>\s+</', '><', $html) ?? $html;

        $pdf = Pdf::loadHTML($html)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a4', 'landscape');

        return $pdf->stream($filenameBase . '.pdf');
    }

    public function exportTodayCollectionsExcel(Request $request)
    {
        [$report, $routeMode, $areas, $statusFilter, $rows, $areaLabel, $filenameBase] = $this->resolveRouteReport($request);

        return Excel::download(
            new RouteReportExport($rows, $routeMode, $report['date'], $statusFilter),
            $filenameBase . '.xlsx'
        );
    }

    /**
     * Resolve shared route report data, filtered export rows, and download filename.
     *
     * @return array{0:array,1:string,2:\Illuminate\Support\Collection,3:string,4:array,5:string,6:string}
     */
    private function resolveRouteReport(Request $request): array
    {
        $routeMode = $request->input('route_mode') === 'customer' ? 'customer' : 'collection_date';
        $areaId = $request->filled('area_id') ? (int) $request->area_id : null;
        $statusFilter = in_array($request->input('status'), ['all', 'paid', 'pending', 'missing', 'settled', 'mapped', 'unmapped'], true)
            ? (string) $request->input('status')
            : 'all';

        $report = $this->todayCollectionReportService->generate(
            $request->input('date'),
            $areaId,
        );

        $areas = Area::allOrdered();
        $selectedArea = $areaId ? $areas->firstWhere('id', $areaId) : null;
        $areaLabel = $selectedArea
            ? trim($selectedArea->code . ($selectedArea->name ? ' — ' . $selectedArea->name : ''))
            : 'All Areas';

        $rows = $routeMode === 'customer'
            ? TodayCollectionReportService::filterCustomerRouteByStatus($report['customer_route'], $statusFilter)
            : $report['timeline'];

        $filenameBase = ($routeMode === 'customer' ? 'customer-route-' : 'collection-route-') . $report['date'];
        if ($selectedArea && $selectedArea->code) {
            $slugArea = preg_replace('/[^a-z0-9]+/i', '-', strtolower($selectedArea->code));
            $filenameBase .= '-' . trim($slugArea, '-');
        }
        if ($routeMode === 'customer' && $statusFilter !== 'all') {
            $filenameBase .= '-' . $statusFilter;
        }

        return [$report, $routeMode, $areas, $statusFilter, $rows, $areaLabel, $filenameBase];
    }
}
