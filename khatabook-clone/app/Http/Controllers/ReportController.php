<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\Area;
use App\Models\Customer;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportService $service) {}

    public function index(Request $request)
    {
        $report = $this->service->generate(
            $request->input('period', 'monthly'),
            $request->input('from'),
            $request->input('to'),
            $request->filled('area_id') ? (int) $request->area_id : null,
        );

        $youllGive = abs((float) Customer::visible()->where('current_balance', '<', 0)->sum('current_balance'));
        $youllGet  = (float) Customer::visible()->where('current_balance', '>', 0)->sum('current_balance');

        $areas = Area::ordered()->get();

        return view('reports.index', compact('report', 'youllGive', 'youllGet', 'areas'));
    }

    public function exportPdf(Request $request)
    {
        $report = $this->service->generate(
            $request->input('period', 'monthly'),
            $request->input('from'),
            $request->input('to'),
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
        );

        return Excel::download(
            new ReportExport($report),
            'report-' . $report['from'] . '-to-' . $report['to'] . '.xlsx'
        );
    }
}
