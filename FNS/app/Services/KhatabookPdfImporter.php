<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Support\SheetContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Smalot\PdfParser\Parser;

/**
 * Imports Khatabook PDF exports (Customer All Transactions Report).
 *
 * PDF row format:
 *   Date  |  Name [ReferredBy] [AreaCode] [fns] [nill]  [Detail]  |  Debit(-)  |  Credit(+)
 *
 * Example name field:  "Jeyanthi kokila YP2 nill"
 *   customer  = "Jeyanthi"
 *   referredBy = "kokila"
 *   areaCode   = "YP2"
 *   hasMissing = true   (the word "nill" present)
 *
 * "fns" and "nill" after the area code are NOT area codes themselves.
 * When no AreaCode is present in the name string, the customer is assigned
 * to the "OTHERS" area.
 */
class KhatabookPdfImporter
{
    /** Words that look like area codes but are NOT routes */
    private const NON_AREA_WORDS = ['fns', 'nill'];

    private array $results = [
        'customers_created'     => 0,
        'suppliers_matched'     => 0,
        'transactions_imported' => 0,
        'parse_errors'          => 0,
        'errors'                => [],
        'extracted_rows'        => [],
    ];

    /** Import this batch belongs to (used to tag created records for later cleanup) */
    private ?int  $pdfImportId = null;

    /** Area codes sorted longest-first for reliable matching */
    private array $areaCodes = [];

    public function __construct(
        private LedgerService $ledgerService
    ) {}

    // ─── Public entry point ──────────────────────────────────────────────────────

    public function import(string $pdfPath, int $userId, ?int $pdfImportId = null): array
    {
        $this->pdfImportId = $pdfImportId;
        $this->results = [
            'customers_created'     => 0,
            'suppliers_matched'     => 0,
            'transactions_imported' => 0,
            'parse_errors'          => 0,
            'errors'                => [],
            'extracted_rows'        => [],
        ];
        $this->loadAreaCodes();

        $text = $this->extractText($pdfPath);
        $rows = $this->parseRows($text);

        if (empty($rows)) {
            $this->results['errors'][] = 'No transaction rows could be parsed from the PDF.';
            return $this->results;
        }

        // Load existing suppliers keyed by normalized lowercase name so rows
        // belonging to a Supplier (e.g. Muthu An) route straight to Suppliers
        // instead of creating duplicate Customers/Loans.
        $sheetId = SheetContext::activeId();
        $existingSuppliers = [];
        foreach (DB::table('suppliers')->where('sheet_id', $sheetId)->orderBy('id')->get(['id', 'name']) as $s) {
            $sKey = $this->normalizePartyKey($s->name);
            if ($sKey !== '') {
                $existingSuppliers[$sKey] ??= $s;
            }
        }

        // Pass 1 — build a map of raw-compound-name → known canonical party name
        $knownRawNames = $this->buildKnownRawNames($rows);
        foreach ($existingSuppliers as $sKey => $sup) {
            $knownRawNames[$sKey] ??= trim(preg_replace('/\s+/', ' ', $sup->name));
        }
        uasort($knownRawNames, fn ($a, $b) => strlen($b) - strlen($a));

        // Pass 2 — parse all rows in PHP memory first so DB writes can be bulked
        $areaCodeSet = array_flip(array_map('strtoupper', $this->areaCodes));
        $neededAreas = [];
        $parsedItems = [];

        foreach ($rows as $row) {
            if ($row['debit'] == 0 && $row['credit'] == 0) {
                $this->results['parse_errors']++;
                $this->results['extracted_rows'][] = [
                    'date'       => $row['date']->toDateString(),
                    'raw_middle' => $row['middle'],
                    'error'      => 'Zero debit and credit',
                ];
                continue;
            }

            [$rawName, $note] = $this->splitMiddle($row['middle'], $knownRawNames);

            if (!$rawName) {
                $this->results['parse_errors']++;
                $this->results['errors'][] = "Could not extract name from: {$row['middle']}";
                $this->results['extracted_rows'][] = [
                    'date'       => $row['date']->toDateString(),
                    'raw_middle' => $row['middle'],
                    'error'      => 'Could not extract name',
                ];
                continue;
            }

            $nameKey         = $this->normalizePartyKey($rawName);
            $matchedSupplier = $this->matchSupplier($nameKey, $existingSuppliers);

            // PDF Debit(-)  = you gave → app 'credit'
            // PDF Credit(+) = received → app 'payment'
            $txnType = $row['debit'] > 0 ? 'credit' : 'payment';
            $amount  = $row['debit'] > 0 ? $row['debit'] : $row['credit'];
            $dateStr = $row['date']->toDateString();

            if ($matchedSupplier) {
                $parsedItems[] = [
                    'entity_type' => 'supplier',
                    'supplier_id' => (int) $matchedSupplier->id,
                    'raw_name'    => $matchedSupplier->name,
                    'name_key'    => $nameKey,
                    'referred_by' => null,
                    'area_code'   => null,
                    'has_missing' => false,
                    'txn_type'    => $txnType,
                    'amount'      => round((float) $amount, 2),
                    'date'        => $dateStr,
                    'note'        => $note,
                ];

                $this->results['transactions_imported']++;
                $this->results['extracted_rows'][] = [
                    'date'             => $dateStr,
                    'raw_middle'       => $row['middle'],
                    'stored_name'      => $matchedSupplier->name,
                    'entity_type'      => 'supplier',
                    'note'             => $note,
                    'customer_name'    => $matchedSupplier->name,
                    'referred_by'      => null,
                    'area_code'        => null,
                    'has_missing'      => false,
                    'debit'            => $row['debit'],
                    'credit'           => $row['credit'],
                    'transaction_type' => $txnType,
                    'amount'           => $amount,
                ];
                continue;
            }

            $parsed     = $this->parseCompoundName($rawName);
            $hasMissing = $parsed['has_missing'] || stripos((string) $note, 'nill') !== false;
            $areaCode   = strtoupper($parsed['area_code'] ?? 'OTHERS');

            if (!isset($areaCodeSet[$areaCode])) {
                $areaCodeSet[$areaCode] = true;
                array_unshift($this->areaCodes, $areaCode);
            }
            $neededAreas[$areaCode] = true;

            $parsedItems[] = [
                'entity_type' => 'customer',
                'supplier_id' => null,
                'raw_name'    => $rawName,
                'name_key'    => strtolower($rawName),
                'referred_by' => $parsed['referred_by'],
                'area_code'   => $areaCode,
                'has_missing' => $hasMissing,
                'txn_type'    => $txnType,
                'amount'      => round((float) $amount, 2),
                'date'        => $dateStr,
                'note'        => $note,
            ];

            $this->results['transactions_imported']++;
            $this->results['extracted_rows'][] = [
                'date'             => $dateStr,
                'raw_middle'       => $row['middle'],
                'stored_name'      => $rawName,
                'entity_type'      => 'customer',
                'note'             => $note,
                'customer_name'    => $parsed['name'],
                'referred_by'      => $parsed['referred_by'],
                'area_code'        => $areaCode,
                'has_missing'      => $hasMissing,
                'debit'            => $row['debit'],
                'credit'           => $row['credit'],
                'transaction_type' => $txnType,
                'amount'           => $amount,
            ];
        }

        if (empty($parsedItems)) {
            return $this->results;
        }

        DB::transaction(function () use ($neededAreas, $parsedItems, $userId, $existingSuppliers, $sheetId) {
            $now = now()->toDateTimeString();

            // 1. Bulk-create missing Areas (customer rows only)
            $areaMap = DB::table('areas')->where('sheet_id', $sheetId)->get(['id', 'code'])
                ->mapWithKeys(fn ($a) => [strtoupper($a->code) => (int) $a->id])
                ->all();

            $missingAreaCodes = array_values(array_diff(array_keys($neededAreas), array_keys($areaMap)));
            if (!empty($missingAreaCodes)) {
                $sortOrder = (int) (DB::table('areas')->where('sheet_id', $sheetId)->max('sort_order') ?? 0);
                $areaRows  = [];
                foreach ($missingAreaCodes as $code) {
                    $sortOrder++;
                    $areaRows[] = [
                        'sheet_id'      => $sheetId,
                        'code'          => $code,
                        'name'          => $code === 'OTHERS' ? 'Others Route' : '',
                        'sort_order'    => $sortOrder,
                        'pdf_import_id' => $this->pdfImportId,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ];
                }
                foreach (array_chunk($areaRows, 250) as $chunk) {
                    DB::table('areas')->insert($chunk);
                }
                Area::clearCache($sheetId);
                $areaMap = DB::table('areas')->where('sheet_id', $sheetId)->get(['id', 'code'])
                    ->mapWithKeys(fn ($a) => [strtoupper($a->code) => (int) $a->id])
                    ->all();
            }

            // 2. Load existing Customers & bulk-create missing ones (skipping supplier rows)
            $existingCustomers = [];
            foreach (DB::table('customers')->where('sheet_id', $sheetId)->get(['id', 'name', 'area_id', 'referred_by', 'has_missing_amount']) as $c) {
                $existingCustomers[strtolower($c->name)] = $c;
            }

            $newCustomerRows  = [];
            $newCustomerCodes = [];
            $newCustomerMeta  = []; // name_key => ['area_id', 'referred_by', 'has_missing', 'name']
            $dirtyExisting    = []; // customer_id => fields to update
            $maxCustCode      = DB::table('customers')->where('sheet_id', $sheetId)->max('customer_code');
            $maxCustNum       = ($maxCustCode && preg_match('/(\d+)$/', (string) $maxCustCode, $m)) ? (int) $m[1] : 0;
            $customerSeq      = max((int) DB::table('customers')->where('sheet_id', $sheetId)->count(), $maxCustNum);

            foreach ($parsedItems as $item) {
                if ($item['entity_type'] !== 'customer') {
                    continue;
                }

                $key    = $item['name_key'];
                $areaId = $areaMap[$item['area_code']] ?? null;

                if (isset($existingCustomers[$key])) {
                    $c = $existingCustomers[$key];
                    if ($areaId && !$c->area_id) {
                        $c->area_id = $areaId;
                        $dirtyExisting[$c->id]['area_id'] = $areaId;
                    }
                    if ($item['referred_by'] && !$c->referred_by) {
                        $c->referred_by = $item['referred_by'];
                        $dirtyExisting[$c->id]['referred_by'] = $item['referred_by'];
                    }
                    if ($item['has_missing'] && !$c->has_missing_amount) {
                        $c->has_missing_amount = true;
                        $dirtyExisting[$c->id]['has_missing_amount'] = true;
                    }
                    continue;
                }

                if (!isset($newCustomerMeta[$key])) {
                    $customerSeq++;
                    $code = 'CUST-' . str_pad((string) $customerSeq, 5, '0', STR_PAD_LEFT);
                    $newCustomerCodes[] = $code;
                    $newCustomerMeta[$key] = [
                        'sheet_id'           => $sheetId,
                        'customer_code'      => $code,
                        'name'               => $item['raw_name'],
                        'phone'              => '0000000000',
                        'opening_balance'    => 0,
                        'current_balance'    => 0,
                        'status'             => 'active',
                        'area_id'            => $areaId,
                        'referred_by'        => $item['referred_by'],
                        'has_missing_amount' => $item['has_missing'],
                        'is_hidden'          => false,
                        'created_by'         => $userId,
                        'pdf_import_id'      => $this->pdfImportId,
                        'created_at'         => $now,
                        'updated_at'         => $now,
                    ];
                } else {
                    if ($item['has_missing']) {
                        $newCustomerMeta[$key]['has_missing_amount'] = true;
                    }
                    if ($areaId && !$newCustomerMeta[$key]['area_id']) {
                        $newCustomerMeta[$key]['area_id'] = $areaId;
                    }
                    if ($item['referred_by'] && !$newCustomerMeta[$key]['referred_by']) {
                        $newCustomerMeta[$key]['referred_by'] = $item['referred_by'];
                    }
                }
            }

            foreach ($dirtyExisting as $cid => $fields) {
                $fields['updated_at'] = $now;
                DB::table('customers')->where('id', $cid)->update($fields);
            }

            if (!empty($newCustomerMeta)) {
                $newCustomerRows = array_values($newCustomerMeta);
                foreach (array_chunk($newCustomerRows, 250) as $chunk) {
                    DB::table('customers')->insert($chunk);
                }
                $this->results['customers_created'] = count($newCustomerRows);

                foreach (array_chunk($newCustomerCodes, 500) as $codeChunk) {
                    foreach (DB::table('customers')->where('sheet_id', $sheetId)->whereIn('customer_code', $codeChunk)->get(['id', 'name']) as $c) {
                        $existingCustomers[strtolower($c->name)] = $c;
                    }
                }
            }

            // 3a. Load primary customer Ledgers & bulk-create missing ones
            $touchedCustomerIds = [];
            $touchedSupplierIds = [];
            foreach ($parsedItems as $item) {
                if ($item['entity_type'] === 'supplier') {
                    $touchedSupplierIds[$item['supplier_id']] = $item['raw_name'];
                } else {
                    $touchedCustomerIds[$existingCustomers[$item['name_key']]->id] = $existingCustomers[$item['name_key']]->name;
                }
            }
            $this->results['suppliers_matched'] = count($touchedSupplierIds);

            $ledgerByCustomer = [];
            foreach (array_chunk(array_keys($touchedCustomerIds), 500) as $cidChunk) {
                $rowsL = DB::table('ledgers')
                    ->where('ledger_type', 'customer')
                    ->whereIn('customer_id', $cidChunk)
                    ->orderBy('id')
                    ->get(['id', 'customer_id']);
                foreach ($rowsL as $l) {
                    $ledgerByCustomer[$l->customer_id] ??= (int) $l->id;
                }
            }

            $missingLedgerCustomerIds = array_values(array_diff(array_keys($touchedCustomerIds), array_keys($ledgerByCustomer)));
            $maxLedgerNo = DB::table('ledgers')->where('sheet_id', $sheetId)->max('ledger_no');
            $maxLedgerNum = ($maxLedgerNo && preg_match('/(\d+)$/', (string) $maxLedgerNo, $m)) ? (int) $m[1] : 0;
            $ledgerSeq = max((int) DB::table('ledgers')->where('sheet_id', $sheetId)->count(), $maxLedgerNum);
            if (!empty($missingLedgerCustomerIds)) {
                $newLedgerRows   = [];
                $newLedgerNos    = [];
                foreach ($missingLedgerCustomerIds as $cid) {
                    $ledgerSeq++;
                    $lno = 'LED-' . str_pad((string) $ledgerSeq, 6, '0', STR_PAD_LEFT);
                    $newLedgerNos[] = $lno;
                    $newLedgerRows[] = [
                        'sheet_id'       => $sheetId,
                        'ledger_no'      => $lno,
                        'customer_id'    => $cid,
                        'supplier_id'    => null,
                        'ledger_type'    => 'customer',
                        'is_loan'        => false,
                        'total_amount'   => 0,
                        'paid_amount'    => 0,
                        'balance_amount' => 0,
                        'status'         => 'active',
                        'remarks'        => 'Primary ledger for ' . $touchedCustomerIds[$cid],
                        'created_by'     => $userId,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];
                }
                foreach (array_chunk($newLedgerRows, 250) as $chunk) {
                    DB::table('ledgers')->insert($chunk);
                }
                foreach (array_chunk($newLedgerNos, 500) as $noChunk) {
                    foreach (DB::table('ledgers')->where('sheet_id', $sheetId)->whereIn('ledger_no', $noChunk)->get(['id', 'customer_id']) as $l) {
                        $ledgerByCustomer[$l->customer_id] = (int) $l->id;
                    }
                }
            }

            // 3b. Load primary supplier Ledgers & bulk-create missing ones (always non-loan)
            $ledgerBySupplier = [];
            foreach (array_chunk(array_keys($touchedSupplierIds), 500) as $sidChunk) {
                $rowsS = DB::table('ledgers')
                    ->where('ledger_type', 'supplier')
                    ->where('is_loan', false)
                    ->whereIn('supplier_id', $sidChunk)
                    ->orderBy('id')
                    ->get(['id', 'supplier_id']);
                foreach ($rowsS as $l) {
                    $ledgerBySupplier[$l->supplier_id] ??= (int) $l->id;
                }
            }

            $missingLedgerSupplierIds = array_values(array_diff(array_keys($touchedSupplierIds), array_keys($ledgerBySupplier)));
            if (!empty($missingLedgerSupplierIds)) {
                $newSupLedgerRows = [];
                $newSupLedgerNos  = [];
                foreach ($missingLedgerSupplierIds as $sid) {
                    $ledgerSeq++;
                    $lno = 'LED-' . str_pad((string) $ledgerSeq, 6, '0', STR_PAD_LEFT);
                    $newSupLedgerNos[] = $lno;
                    $newSupLedgerRows[] = [
                        'sheet_id'       => $sheetId,
                        'ledger_no'      => $lno,
                        'customer_id'    => null,
                        'supplier_id'    => $sid,
                        'ledger_type'    => 'supplier',
                        'is_loan'        => false,
                        'total_amount'   => 0,
                        'paid_amount'    => 0,
                        'balance_amount' => 0,
                        'status'         => 'active',
                        'remarks'        => 'Primary ledger for ' . $touchedSupplierIds[$sid],
                        'created_by'     => $userId,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];
                }
                foreach (array_chunk($newSupLedgerRows, 250) as $chunk) {
                    DB::table('ledgers')->insert($chunk);
                }
                foreach (array_chunk($newSupLedgerNos, 500) as $noChunk) {
                    foreach (DB::table('ledgers')->where('sheet_id', $sheetId)->whereIn('ledger_no', $noChunk)->get(['id', 'supplier_id']) as $l) {
                        $ledgerBySupplier[$l->supplier_id] = (int) $l->id;
                    }
                }
            }

            // 4. Bulk-insert Transactions in chunks of 500
            $maxTxnNo         = DB::table('transactions')->where('sheet_id', $sheetId)->max('transaction_no');
            $maxTxnNum        = ($maxTxnNo && preg_match('/(\d+)$/', (string) $maxTxnNo, $m)) ? (int) $m[1] : 0;
            $txnSeq           = max((int) DB::table('transactions')->where('sheet_id', $sheetId)->count(), $maxTxnNum);
            $txnRows          = [];
            $touchedLedgerIds = [];

            foreach ($parsedItems as $item) {
                $ledgerId = $item['entity_type'] === 'supplier'
                    ? $ledgerBySupplier[$item['supplier_id']]
                    : $ledgerByCustomer[$existingCustomers[$item['name_key']]->id];
                $touchedLedgerIds[$ledgerId] = true;
                $txnSeq++;

                $txnRows[] = [
                    'sheet_id'         => $sheetId,
                    'transaction_no'   => 'TXN-' . str_pad((string) $txnSeq, 8, '0', STR_PAD_LEFT),
                    'ledger_id'        => $ledgerId,
                    'transaction_type' => $item['txn_type'],
                    'amount'           => $item['amount'],
                    'payment_method'   => 'cash',
                    'transaction_date' => $item['date'],
                    'note'             => $item['note'],
                    'is_active'        => true,
                    'created_by'       => $userId,
                    'pdf_import_id'    => $this->pdfImportId,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }

            foreach (array_chunk($txnRows, 500) as $chunk) {
                DB::table('transactions')->insert($chunk);
            }

            // 5. Bulk-recalculate all touched ledgers & customers/suppliers in bulk
            $this->ledgerService->recalculateMany(array_keys($touchedLedgerIds));
        });

        return $this->results;
    }

    private function normalizePartyKey(string $name): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $name)));
    }

    private function matchSupplier(string $nameKey, array $existingSuppliers): ?object
    {
        if (isset($existingSuppliers[$nameKey])) {
            return $existingSuppliers[$nameKey];
        }

        $stripped = trim(preg_replace('/(?:\s+(?:fns|nill))+$/i', '', $nameKey));

        return $stripped !== '' ? ($existingSuppliers[$stripped] ?? null) : null;
    }

    // ─── Area helpers ────────────────────────────────────────────────────────────

    private function loadAreaCodes(): void
    {
        // Longest codes first so "VV W" matches before "VV"
        $this->areaCodes = Area::orderByRaw('LENGTH(code) DESC')
            ->orderBy('sort_order')
            ->pluck('code')
            ->toArray();
    }

    // ─── PDF text extraction ─────────────────────────────────────────────────────

    protected function extractText(string $pdfPath): string
    {
        $parser = new Parser();
        $pdf    = $parser->parseFile($pdfPath);
        $text   = '';
        foreach ($pdf->getPages() as $page) {
            $text .= $page->getText() . "\n";
        }
        return $text;
    }

    // ─── Line / row parsing ──────────────────────────────────────────────────────

    /** Full row pattern: date  middle-text  debit  credit */
    private const ROW_PATTERN =
        '/^(\d{1,2}\s+[A-Za-z]{3}\s+\d{4})\s+(.+?)\s+([\d,]+)\s+([\d,]+)\s*$/';

    /** Header/footer keywords that must never be merged into a note */
    private const NOISE_KEYWORDS = [
        'Debit', 'Credit', 'Account Statement', 'Grand Total',
        'Total Debit', 'Total Credit', 'Net Balance', 'Opening Balance',
    ];

    private function parseRows(string $text): array
    {
        $rows = [];

        // A logical row may wrap across several physical lines when a long
        // "Details" note (e.g. one containing a pasted URL) overflows the
        // column. Stitch wrapped lines back into a single row before parsing,
        // otherwise such transactions are silently dropped.
        foreach ($this->stitchRows(preg_split('/\r?\n/', $text)) as $line) {
            // date (DD Mon YYYY)  middle-text  debit  credit
            if (!preg_match(self::ROW_PATTERN, $line, $m)) {
                continue;
            }

            $dateStr   = trim($m[1]);
            $middle    = trim($m[2]);
            $rawDebit  = $m[3];
            $rawCredit = $m[4];

            // Skip column headers
            if (stripos($middle, 'Debit') !== false || stripos($middle, 'Credit') !== false) {
                continue;
            }

            try {
                $date = Carbon::createFromFormat('d M Y', $dateStr);
            } catch (\Exception) {
                $this->results['parse_errors']++;
                continue;
            }

            $rows[] = [
                'date'   => $date,
                'middle' => $middle,
                'debit'  => $this->parseAmount($rawDebit),
                'credit' => $this->parseAmount($rawCredit),
            ];
        }

        return $rows;
    }

    /**
     * Merge physical PDF lines into logical transaction rows.
     *
     * A row starts with a date and is "complete" once the trailing
     * Debit/Credit amount columns are present. Lines that arrive before the
     * row is complete are continuation fragments of the Details note and are
     * appended:
     *   - pure amount fragments (the wrapped Debit/Credit columns) are joined
     *     with a tab so the amounts stay separated;
     *   - note text fragments are joined with no separator, which faithfully
     *     reconstructs values that wrapped mid-token (e.g. URLs).
     */
    private function stitchRows(array $lines): array
    {
        $logical = [];
        $buffer  = '';

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $startsWithDate = (bool) preg_match('/^\d{1,2}\s+[A-Za-z]{3}\s+\d{4}\b/', $line);

            if ($startsWithDate) {
                if ($buffer !== '') {
                    $logical[] = $buffer;
                }
                $buffer = $line;
                continue;
            }

            // Continuation only matters while we are inside an incomplete row.
            if ($buffer === '' || $this->rowComplete($buffer)) {
                continue;
            }

            // Never fold a page header/footer into the note.
            if ($this->isNoise($line)) {
                continue;
            }

            if (preg_match('/^-?\s*[\d,]+(?:\s+[\d,]+)*$/', $line)) {
                $buffer .= "\t" . $line;   // wrapped amount columns
            } else {
                $buffer .= $line;          // wrapped note text
            }
        }

        if ($buffer !== '') {
            $logical[] = $buffer;
        }

        return $logical;
    }

    private function rowComplete(string $buffer): bool
    {
        return (bool) preg_match(self::ROW_PATTERN, $buffer);
    }

    private function isNoise(string $line): bool
    {
        foreach (self::NOISE_KEYWORDS as $keyword) {
            if (stripos($line, $keyword) !== false) {
                return true;
            }
        }
        return false;
    }

    private function parseAmount(string $raw): float
    {
        return (float) str_replace(',', '', $raw);
    }

    // ─── Compound name parsing ───────────────────────────────────────────────────

    /**
     * Pass 1: collect raw middle strings that end in " -" so we can recognise
     * them later when they appear with actual detail text appended.
     */
    private function buildKnownRawNames(array $rows): array
    {
        $known = [];
        foreach ($rows as $row) {
            if (preg_match('/^(.+?)\s+-\s*$/', $row['middle'], $m)) {
                $raw            = trim($m[1]);
                $known[strtolower($raw)] = $raw;
            }
        }
        // Longest first → avoids "Jeyanthi" matching before "Jeyanthi kokila YP2"
        uasort($known, fn ($a, $b) => strlen($b) - strlen($a));
        return $known;
    }

    /**
     * Extract the transaction detail note from the middle string.
     *
     * Middle can be:
     *   "Name ReferredBy AreaCode [fns] [nill]"         → no note
     *   "Name ReferredBy AreaCode [fns] [nill] - Note"  → note = "Note"
     *   "Name - Note"                                    → note = "Note"
     *   "Name Note" (merged columns)                     → resolve via knownRawNames
     *   "Name ReferredBy AreaCode [fns] Note" (no dash)  → split at end of area block
     */
    private function splitMiddle(string $middle, array $knownRawNames): array
    {
        // 0. Tab-delimited columns. In the source PDF the Name and Details
        //    columns are separated by a tab, so this is the authoritative
        //    split when present — it keeps even long/URL notes intact and out
        //    of the customer name. A "-" detail is the "no note" placeholder.
        if (str_contains($middle, "\t")) {
            [$namePart, $detailPart] = array_pad(explode("\t", $middle, 2), 2, '');
            $namePart   = trim(preg_replace('/\s+/', ' ', $namePart));
            $detailPart = trim($detailPart);
            $note = in_array($detailPart, ['', '-', '—'], true) ? null : $detailPart;
            return [$namePart, $note];
        }

        // 1. Explicit " - " separator
        if (str_contains($middle, ' - ')) {
            $pos = strpos($middle, ' - ');
            return [trim(substr($middle, 0, $pos)), trim(substr($middle, $pos + 3)) ?: null];
        }

        // 2. Ends with bare " -"
        if (preg_match('/^(.+?)\s+-\s*$/', $middle, $m)) {
            return [trim($m[1]), null];
        }

        // 3. Check if middle starts with a known raw-name (merged columns)
        $lower = strtolower($middle);
        foreach ($knownRawNames as $lowerKey => $rawName) {
            if (str_starts_with($lower, $lowerKey) && strlen($lower) > strlen($lowerKey)) {
                $note = trim(substr($middle, strlen($lowerKey)));
                return [$rawName, $note ?: null];
            }
        }

        // 4. Area-code-based split: find known area code in middle, then check
        //    if extra text follows the area block (area + optional fns/nill suffixes)
        foreach ($this->areaCodes as $code) {
            $escaped = preg_quote($code, '/');
            // Pattern: everything up to CODE + optional (fns|nill) words, then a note
            if (preg_match(
                '/^(.+?\s+' . $escaped . '(?:\s+(?:fns|nill))*)\s+(\S.+)$/i',
                $middle, $m
            )) {
                return [trim($m[1]), trim($m[2])];
            }
        }

        // 5. No note found — the whole middle is the compound name
        return [$middle, null];
    }

    /**
     * Parse a compound name string into its components.
     *
     * Format:  [CustomerName] [ReferredBy] [AreaCode] [fns] [nill]
     *
     * Detection rules:
     *  1. Scan for a known area code as a whole word (case-insensitive).
     *  2. If found:
     *       before = words before area code → last word = referrer, rest = name
     *       after  = words after area code  → check for "nill"
     *  3. If not found: try detecting a new ALL-CAPS token as area code,
     *       but exclude "fns" and "nill" (NON_AREA_WORDS).
     *  4. If still not found: assign to OTHERS route category.
     */
    private function parseCompoundName(string $raw): array
    {
        $raw = trim(preg_replace('/\s+/', ' ', $raw));

        // Try to find a known area code within the string
        foreach ($this->areaCodes as $code) {
            // Skip the OTHERS pseudo-code during name parsing
            if (strtoupper($code) === 'OTHERS') {
                continue;
            }
            $escaped = preg_quote($code, '/');
            if (preg_match('/^(.*?)\s+' . $escaped . '(\s+.*)?$/i', $raw, $m)) {
                $before   = trim($m[1]);
                $after    = trim($m[2] ?? '');
                $missing  = stripos($after . ' ' . $before, 'nill') !== false;
                $parts    = preg_split('/\s+/', $before, -1, PREG_SPLIT_NO_EMPTY);

                if (count($parts) >= 2) {
                    $referrer     = array_pop($parts);
                    $customerName = implode(' ', $parts);
                } else {
                    $referrer     = null;
                    $customerName = $before ?: $raw;
                }

                return [
                    'name'        => $customerName,
                    'referred_by' => $referrer,
                    'area_code'   => strtoupper($code),
                    'has_missing' => $missing,
                ];
            }
        }

        // No known area code — try detecting a new one:
        // pattern: "words in mixed case  ALLCAPS1  [nill]"
        // But exclude NON_AREA_WORDS (fns, nill) from being treated as area codes.
        if (preg_match('/^(.+?)\s+([A-Z]{1,4}[0-9]?(?:\s[A-Z]{1,2})?)\s*(nill)?$/i', $raw, $m)) {
            $candidate = strtoupper(trim($m[2]));
            // Only treat as code if not a reserved word and preceding text has lowercase
            if (!in_array(strtolower($candidate), self::NON_AREA_WORDS) && preg_match('/[a-z]/', $m[1])) {
                $before   = trim($m[1]);
                $missing  = isset($m[3]) && strtolower($m[3]) === 'nill';
                $parts    = preg_split('/\s+/', $before, -1, PREG_SPLIT_NO_EMPTY);

                if (count($parts) >= 2) {
                    $referrer     = array_pop($parts);
                    $customerName = implode(' ', $parts);
                } else {
                    $referrer     = null;
                    $customerName = $before;
                }

                return [
                    'name'        => $customerName,
                    'referred_by' => $referrer,
                    'area_code'   => $candidate,
                    'has_missing' => $missing,
                ];
            }
        }

        // No area code detected → will be assigned to OTHERS route
        $missing = stripos($raw, 'nill') !== false;
        return [
            'name'        => $raw,
            'referred_by' => null,
            'area_code'   => null,
            'has_missing' => $missing,
        ];
    }
}
