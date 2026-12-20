<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExport implements FromCollection, WithHeadings, WithTitle, WithStyles, ShouldAutoSize, WithEvents
{
    public function __construct(private array $report) {}

    public function collection()
    {
        $rows = $this->report['transactions']->map(function ($txn) {
            $isSupplier = $txn->ledger?->ledger_type === 'supplier';
            $cust = $txn->ledger?->customer;
            $party = party_name($cust ?? $txn->ledger?->supplier);
            $hasEntryGps = $txn->hasCollectionLocation();
            $hasCustGps = $cust && $cust->hasLocation();
            $locSource = $hasEntryGps ? 'Collection GPS' : ($hasCustGps ? 'Customer Pin' : 'No GPS');
            $locUrl = $hasEntryGps ? $txn->collection_location_url : ($hasCustGps ? $cust->navigation_url : '');
            $typeLabel = $txn->transaction_type === 'credit'
                ? ($isSupplier ? 'Supplier Return' : 'Customer Given')
                : ucfirst($txn->transaction_type);

            return [
                'transaction_no' => $txn->transaction_no,
                'date' => $txn->transaction_date->format('Y-m-d'),
                'party_type' => $isSupplier ? 'Supplier' : 'Customer',
                'party' => $party,
                'type' => $typeLabel,
                'method' => ucfirst($txn->payment_method),
                'amount' => number_format((float) $txn->amount, 2),
                'note' => $txn->note,
                'location_source' => $locSource,
                'location_url' => $locUrl,
            ];
        });

        foreach ($this->report['incentive_loans'] ?? collect() as $il) {
            $cust = $il->customer;
            $custName = party_name($cust);
            $refName  = $il->referrerCustomer ? party_name($il->referrerCustomer) : null;
            $locSource = ($cust && $cust->hasLocation()) ? 'Customer Pin' : 'No GPS';
            $locUrl = ($cust && $cust->hasLocation()) ? $cust->navigation_url : '';
            if ((float) $il->discount_amount > 0) {
                $rows->push([
                    'transaction_no' => $il->ledger_no,
                    'date' => optional($il->start_date)->format('Y-m-d'),
                    'party_type' => 'Customer',
                    'party' => $custName,
                    'type' => 'Discount (Non-Loan)',
                    'method' => 'Cash',
                    'amount' => number_format((float) $il->discount_amount, 2),
                    'note' => $il->incentive_note ?: 'Customer loan discount',
                    'location_source' => $locSource,
                    'location_url' => $locUrl,
                ]);
            }
            if ((float) $il->referral_bonus > 0) {
                $rows->push([
                    'transaction_no' => $il->ledger_no,
                    'date' => optional($il->start_date)->format('Y-m-d'),
                    'party_type' => 'Customer',
                    'party' => $refName ? "{$refName} (Ref for {$custName})" : $custName,
                    'type' => 'Referral Bonus',
                    'method' => 'Cash',
                    'amount' => number_format((float) $il->referral_bonus, 2),
                    'note' => $il->incentive_note ?: 'Referral bonus (non-returnable)',
                    'location_source' => $locSource,
                    'location_url' => $locUrl,
                ]);
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['Transaction No', 'Date', 'Party Type', 'Party', 'Type', 'Method', 'Amount', 'Note', 'Location Type', 'Collection Location URL'];
    }

    public function title(): string
    {
        return 'Report ' . $this->report['from'] . ' to ' . $this->report['to'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                for ($row = 2; $row <= $highestRow; $row++) {
                    $cell = $sheet->getCell("J{$row}");
                    $url = (string) $cell->getValue();
                    if ($url !== '' && str_starts_with($url, 'https://')) {
                        $cell->getHyperlink()->setUrl($url);
                        $sheet->getStyle("J{$row}")->getFont()
                            ->setUnderline(true)
                            ->getColor()->setARGB('FF1D4ED8');
                    }
                }
            },
        ];
    }
}
