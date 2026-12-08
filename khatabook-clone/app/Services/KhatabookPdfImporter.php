<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Transaction;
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
        'transactions_imported' => 0,
        'parse_errors'          => 0,
        'errors'                => [],
        'extracted_rows'        => [],
    ];

    private array $customerCache = [];
    private array $ledgerCache   = [];
    private array $touchedLedgers = [];
    private ?int  $customerSeq   = null;
    private ?int  $txnSeq        = null;

    /** Import this batch belongs to (used to tag created records for later cleanup) */
    private ?int  $pdfImportId   = null;

    /** Area codes sorted longest-first for reliable matching */
    private array $areaCodes = [];
    /** uppercase code → Area model */
    private array $areaCache = [];

    public function __construct(
        private TransactionService $transactionService,
        private LedgerService      $ledgerService
    ) {}

    // ─── Public entry point ──────────────────────────────────────────────────────

    public function import(string $pdfPath, int $userId, ?int $pdfImportId = null): array
    {
        $this->pdfImportId   = $pdfImportId;
        $this->customerCache = [];
        $this->ledgerCache   = [];
        $this->touchedLedgers = [];
        $this->customerSeq   = null;
        $this->txnSeq        = null;
        $this->loadAreaCodes();

        $text = $this->extractText($pdfPath);
        $rows = $this->parseRows($text);

        if (empty($rows)) {
            $this->results['errors'][] = 'No transaction rows could be parsed from the PDF.';
            return $this->results;
        }

        // Pass 1 — build a map of raw-compound-name → known canonical customer name
        $knownRawNames = $this->buildKnownRawNames($rows);

        DB::transaction(function () use ($rows, $knownRawNames, $userId) {
            foreach ($rows as $row) {
                $this->importRow($row, $knownRawNames, $userId);
            }

            // Recalculate each touched ledger & owning party ONCE instead of per row.
            foreach ($this->touchedLedgers as $ledger) {
                $this->ledgerService->recalculate($ledger->fresh());
            }
        });

        return $this->results;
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

    private function findOrCreateArea(string $code): Area
    {
        $upper = strtoupper($code);
        if (isset($this->areaCache[$upper])) {
            return $this->areaCache[$upper];
        }
        $area = Area::firstOrCreate(
            ['code' => $upper],
            [
                'name'          => $upper === 'OTHERS' ? 'Others Route' : '',
                'sort_order'    => (Area::max('sort_order') ?? 0) + 1,
                'pdf_import_id' => $this->pdfImportId,
            ]
        );
        $this->areaCache[$upper] = $area;
        if (!in_array($upper, $this->areaCodes)) {
            array_unshift($this->areaCodes, $upper);
        }
        return $area;
    }

    // ─── PDF text extraction ─────────────────────────────────────────────────────

    private function extractText(string $pdfPath): string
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

    // ─── Import ──────────────────────────────────────────────────────────────────

    private function importRow(array $row, array $knownRawNames, int $userId): void
    {
        if ($row['debit'] == 0 && $row['credit'] == 0) {
            $this->results['parse_errors']++;
            $this->results['extracted_rows'][] = [
                'date'       => $row['date']->toDateString(),
                'raw_middle' => $row['middle'],
                'error'      => 'Zero debit and credit',
            ];
            return;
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
            return;
        }

        $parsed     = $this->parseCompoundName($rawName);
        $hasMissing = $parsed['has_missing'] || stripos((string) $note, 'nill') !== false;

        // Assign to detected area, or OTHERS if no proper route was found
        $area = $parsed['area_code']
            ? $this->findOrCreateArea($parsed['area_code'])
            : $this->findOrCreateArea('OTHERS');

        $customer = $this->findOrCreateCustomer(
            $rawName,
            $parsed['referred_by'],
            $area,
            $hasMissing,
            $userId
        );

        if ($hasMissing && !$customer->has_missing_amount) {
            $customer->has_missing_amount = true;
            $customer->saveQuietly();
        }

        // PDF Debit(-)  = you gave → app 'credit'
        // PDF Credit(+) = received → app 'payment'
        $txnType = $row['debit'] > 0 ? 'credit' : 'payment';
        $amount  = $row['debit'] > 0 ? $row['debit'] : $row['credit'];

        $ledger = $this->ledgerCache[$customer->id]
            ??= $this->ledgerService->primaryLedgerFor('customer', $customer->id);

        if ($this->txnSeq === null) {
            $this->txnSeq = (int) (Transaction::max('id') ?? 0);
        }
        $this->txnSeq++;

        Transaction::create([
            'transaction_no'   => 'TXN-' . str_pad((string) $this->txnSeq, 8, '0', STR_PAD_LEFT),
            'ledger_id'        => $ledger->id,
            'transaction_type' => $txnType,
            'amount'           => $amount,
            'payment_method'   => 'cash',
            'transaction_date' => $row['date']->toDateString(),
            'note'             => $note,
            'is_active'        => true,
            'created_by'       => $userId,
            'pdf_import_id'    => $this->pdfImportId,
        ]);

        $this->touchedLedgers[$ledger->id] = $ledger;

        $this->results['transactions_imported']++;

        // Track extracted row for JSON storage and verification
        $this->results['extracted_rows'][] = [
            'date'             => $row['date']->toDateString(),
            'raw_middle'       => $row['middle'],
            'stored_name'      => $rawName,
            'note'             => $note,
            'customer_name'    => $parsed['name'],
            'referred_by'      => $parsed['referred_by'],
            'area_code'        => $parsed['area_code'] ?? 'OTHERS',
            'has_missing'      => $hasMissing,
            'debit'            => $row['debit'],
            'credit'           => $row['credit'],
            'transaction_type' => $txnType,
            'amount'           => $amount,
        ];
    }

    private function findOrCreateCustomer(
        string  $name,
        ?string $referredBy,
        ?Area   $area,
        bool    $hasMissing,
        int     $userId
    ): Customer {
        $key = strtolower($name);

        if (isset($this->customerCache[$key])) {
            return $this->customerCache[$key];
        }

        $customer = Customer::whereRaw('LOWER(name) = ?', [$key])->first();

        if (!$customer) {
            if ($this->customerSeq === null) {
                $this->customerSeq = (int) (Customer::max('id') ?? 0);
            }
            $this->customerSeq++;

            $customer = Customer::create([
                'customer_code'      => 'CUST-' . str_pad((string) $this->customerSeq, 5, '0', STR_PAD_LEFT),
                'name'               => $name,
                'phone'              => '0000000000',
                'opening_balance'    => 0,
                'current_balance'    => 0,
                'status'             => 'active',
                'area_id'            => $area?->id,
                'referred_by'        => $referredBy,
                'has_missing_amount' => $hasMissing,
                'created_by'         => $userId,
                'pdf_import_id'      => $this->pdfImportId,
            ]);
            $this->results['customers_created']++;
        } else {
            $dirty = false;
            if ($area && !$customer->area_id)            { $customer->area_id = $area->id; $dirty = true; }
            if ($referredBy && !$customer->referred_by)  { $customer->referred_by = $referredBy; $dirty = true; }
            if ($dirty) $customer->saveQuietly();
        }

        $this->customerCache[$key] = $customer;
        return $customer;
    }
}
