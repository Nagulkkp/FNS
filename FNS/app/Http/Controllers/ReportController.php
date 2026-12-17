<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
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

        $pdf = Pdf::loadView('reports.pdf', [
            'report' => $report,
            'setting' => app_setting(),
        ])->setPaper('a4');

        return $pdf->download('report-' . $report['from'] . '-to-' . $report['to'] . '.pdf');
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
        $routeMode = $request->input('route_mode') === 'customer' ? 'customer' : 'collection_date';

        $report = $this->todayCollectionReportService->generate(
            $request->input('date'),
            $request->filled('area_id') ? (int) $request->area_id : null,
        );

        $areas = Area::allOrdered();

        return view('reports.today_collections', compact('report', 'areas', 'routeMode'));
    }
}
