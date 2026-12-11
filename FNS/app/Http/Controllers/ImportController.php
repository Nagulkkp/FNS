<?php

namespace App\Http\Controllers;

use App\Exports\BackupExport;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\PdfImport;
use App\Models\Reminder;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\Area;
use App\Services\KhatabookPdfImporter;
use App\Services\LedgerService;
use App\Services\LegacyLoanMigrationService;
use App\Support\AppCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    public function __construct(private LedgerService $ledgerService) {}

    public function index()
    {
        $recentImports = PdfImport::where('user_id', auth()->id())
            ->latest()
            ->take(10)
            ->get();

        return view('import.index', compact('recentImports'));
    }

    public function store(Request $request, KhatabookPdfImporter $importer, LegacyLoanMigrationService $loanMigrationService)
    {
        set_time_limit(300);

        $request->validate([
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $originalName = $request->file('pdf_file')->getClientOriginalName();
        $path         = $request->file('pdf_file')->store('imports');
        $fullPath     = Storage::disk('local')->path($path);

        // Create the import record up-front so the importer can tag every
        // customer/area/transaction it creates with this import's id. That
        // link is what lets us cleanly delete an import's data later.
        $pdfImport = PdfImport::create([
            'user_id'           => auth()->id(),
            'original_filename' => $originalName,
            'stored_path'       => $path,
            'extracted_rows'    => [],
            'import_results'    => [],
        ]);

        try {
            $results = $importer->import($fullPath, auth()->id(), $pdfImport->id);

            // Auto-convert imported non-loan customer credits into daily loan
            // ledgers so imported customers immediately show on Daily Collection.
            $importedCustomerIds = Transaction::where('pdf_import_id', $pdfImport->id)
                ->join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                ->whereNotNull('ledgers.customer_id')
                ->distinct()
                ->pluck('ledgers.customer_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (! empty($importedCustomerIds)) {
                $loanStats = $loanMigrationService->migrate($importedCustomerIds);
                $results['loans_created'] = $loanStats['loans'];
            }
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            $pdfImport->delete();
        AppCache::bump();
            return back()->with('import_error', 'PDF parsing failed: ' . $e->getMessage());
        }

        // Separate extracted rows from summary results before storing
        $extractedRows = $results['extracted_rows'] ?? [];
        $importSummary = array_diff_key($results, ['extracted_rows' => true]);

        $pdfImport->update([
            'extracted_rows' => $extractedRows,
            'import_results' => $importSummary,
        ]);
        AppCache::bump();

        return back()
            ->with('import_results', $importSummary)
            ->with('pdf_import_id', $pdfImport->id);
    }

    /**
     * Delete an import and every record it created — its transactions,
     * customers, and any route/area that becomes empty as a result.
     */
    public function destroyImport(PdfImport $pdfImport): \Illuminate\Http\RedirectResponse
    {
        DB::transaction(function () use ($pdfImport) {
            $importCustomerIds = Customer::where('pdf_import_id', $pdfImport->id)->pluck('id');

            // Ledgers that lose this import's transactions but whose customer
            // survives (transactions added to pre-existing customers) need a
            // balance recalculation afterwards.
            $survivingLedgerIds = Transaction::where('pdf_import_id', $pdfImport->id)
                ->whereHas('ledger', function ($q) use ($importCustomerIds) {
                    $q->whereNull('customer_id')
                      ->orWhereNotIn('customer_id', $importCustomerIds);
                })
                ->pluck('ledger_id')
                ->unique();

            // Remove this import's transactions, then its customers (which
            // cascade-delete their ledgers and remaining transactions).
            Transaction::where('pdf_import_id', $pdfImport->id)->delete();
            Customer::where('pdf_import_id', $pdfImport->id)->delete();

            $this->ledgerService->recalculateMany($survivingLedgerIds->all());

            // Drop routes/areas this import created that no longer hold any customer.
            Area::where('pdf_import_id', $pdfImport->id)->doesntHave('customers')->delete();
            Area::clearCache();
        });

        if ($pdfImport->stored_path) {
            Storage::disk('local')->delete($pdfImport->stored_path);
        }
        $pdfImport->delete();
        AppCache::bump();

        return redirect()->route('import.index')
            ->with('clear_success', 'Import deleted along with its customers, transactions, and empty routes.');
    }

    public function verify(PdfImport $pdfImport)
    {
        $rows         = $pdfImport->extracted_rows ?? [];
        $verifiedRows = [];

        foreach ($rows as $row) {
            if (!empty($row['error'])) {
                $verifiedRows[] = array_merge($row, ['status' => 'error', 'db_customer' => null, 'db_transaction' => null]);
                continue;
            }

            $storedName  = $row['stored_name'] ?? null;
            $customer    = null;
            $supplier    = null;
            $transaction = null;
            $status      = 'not_found';

            if ($storedName) {
                $normName = strtolower(trim(preg_replace('/\s+/', ' ', $storedName)));
                $supplier = Supplier::whereRaw('LOWER(TRIM(name)) = ?', [$normName])->first();
                if (! $supplier) {
                    $customer = Customer::whereRaw('LOWER(TRIM(name)) = ?', [$normName])->first();
                }
            }

            if ($supplier) {
                $transaction = Transaction::join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->where('ledgers.supplier_id', $supplier->id)
                    ->where('transactions.transaction_date', $row['date'])
                    ->where('transactions.transaction_type', $row['transaction_type'])
                    ->where('transactions.amount', $row['amount'])
                    ->select('transactions.*')
                    ->first();

                $status = $transaction ? 'matched' : 'amount_mismatch';
            } elseif ($customer) {
                $transaction = Transaction::join('ledgers', 'ledgers.id', '=', 'transactions.ledger_id')
                    ->where('ledgers.customer_id', $customer->id)
                    ->where('transactions.transaction_date', $row['date'])
                    ->where('transactions.transaction_type', $row['transaction_type'])
                    ->where('transactions.amount', $row['amount'])
                    ->select('transactions.*')
                    ->first();

                $status = $transaction ? 'matched' : 'amount_mismatch';
            }

            $verifiedRows[] = array_merge($row, [
                'status'         => $status,
                'db_customer'    => $customer,
                'db_supplier'    => $supplier,
                'db_transaction' => $transaction,
            ]);
        }

        $matchedCount  = collect($verifiedRows)->where('status', 'matched')->count();
        $missingCount  = collect($verifiedRows)->where('status', 'not_found')->count();
        $mismatchCount = collect($verifiedRows)->where('status', 'amount_mismatch')->count();
        $errorCount    = collect($verifiedRows)->where('status', 'error')->count();

        // Header / grand totals so imported amounts can be reconciled directly
        // against the PDF's "Account Statement" figures.
        $totalDebit  = collect($rows)->sum(fn ($r) => (float) ($r['debit'] ?? 0));
        $totalCredit = collect($rows)->sum(fn ($r) => (float) ($r['credit'] ?? 0));
        $netTotal    = $totalDebit - $totalCredit;

        return view('import.verify', compact(
            'pdfImport', 'verifiedRows', 'matchedCount', 'missingCount',
            'mismatchCount', 'errorCount', 'totalDebit', 'totalCredit', 'netTotal'
        ));
    }

    public function export(Request $request)
    {
        $include = array_values(array_intersect(
            (array) $request->input('include', []),
            ['customers', 'transactions', 'ledgers', 'reminders']
        ));

        if (empty($include)) {
            return back()->with('export_error', 'Please select at least one data type to export.');
        }

        $filename = 'backup-' . now()->format('Y-m-d');

        if ($request->input('type') === 'pdf') {
            $data = $this->gatherData($include);
            $pdf  = Pdf::loadView('import.backup_pdf', compact('data', 'include'))
                       ->setPaper('a4', 'landscape');
            return $pdf->download($filename . '.pdf');
        }

        return Excel::download(new BackupExport($include), $filename . '.xlsx');
    }

    public function clearData(Request $request)
    {
        $request->validate([
            'confirm' => ['required', 'in:DELETE'],
        ]);

        $targets = array_filter([
            'areas'        => $request->boolean('delete_areas'),
            'customers'    => $request->boolean('delete_customers'),
            'ledgers'      => $request->boolean('delete_ledgers'),
            'transactions' => $request->boolean('delete_transactions'),
            'reminders'    => $request->boolean('delete_reminders'),
        ]);

        if (empty($targets)) {
            return back()->withErrors(['delete_types' => 'Select at least one data type to delete.']);
        }

        DB::transaction(function () use ($targets) {
            if ($targets['customers']    ?? false) Customer::query()->delete();
            if ($targets['ledgers']      ?? false) Ledger::query()->delete();
            if ($targets['transactions'] ?? false) Transaction::query()->delete();
            if ($targets['reminders']    ?? false) Reminder::query()->delete();
            if ($targets['areas']        ?? false) {
                Area::query()->delete();
                Area::clearCache();
            }
        });
        AppCache::bump();

        $labels  = ['areas' => 'Areas', 'customers' => 'Customers', 'ledgers' => 'Ledgers', 'transactions' => 'Transactions', 'reminders' => 'Reminders'];
        $cleared = implode(', ', array_values(array_intersect_key($labels, $targets)));

        return back()->with('clear_success', "Deleted: {$cleared}.");
    }

    private function gatherData(array $include): array
    {
        $data = [];
        if (in_array('customers', $include)) {
            $data['customers'] = Customer::with('area')->orderBy('name')->get();
        }
        if (in_array('transactions', $include)) {
            $data['transactions'] = Transaction::with('ledger.customer', 'ledger.supplier')->orderBy('transaction_date')->get();
        }
        if (in_array('ledgers', $include)) {
            $data['ledgers'] = Ledger::with('customer', 'supplier')->get();
        }
        if (in_array('reminders', $include)) {
            $data['reminders'] = Reminder::with('customer')->orderBy('reminder_date')->get();
        }
        return $data;
    }
}
