<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportService $service) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('view-reports'), 403);

        $report = $this->service->generate(
            $request->input('period', 'monthly'),
            $request->input('from'),
            $request->input('to'),
        );

        return response()->json([
            'period' => $report['period'],
            'from' => $report['from'],
            'to' => $report['to'],
            'summary' => [
                'credit_total' => $report['credit_total'],
                'debit_total' => $report['debit_total'],
                'collection_total' => $report['collection_total'],
                'balance_total' => $report['balance_total'],
            ],
            'transactions' => TransactionResource::collection($report['transactions']),
        ]);
    }
}
