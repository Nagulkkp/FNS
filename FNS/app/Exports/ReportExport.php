<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExport implements FromCollection, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    public function __construct(private array $report) {}

    public function collection()
    {
        return $this->report['transactions']->map(function ($txn) {
            $party = party_name($txn->ledger->customer ?? $txn->ledger->supplier);

            return [
                'transaction_no' => $txn->transaction_no,
                'date' => $txn->transaction_date->format('Y-m-d'),
                'party' => $party,
                'type' => ucfirst($txn->transaction_type),
                'method' => ucfirst($txn->payment_method),
                'amount' => number_format((float) $txn->amount, 2),
                'note' => $txn->note,
            ];
        });
    }

    public function headings(): array
    {
        return ['Transaction No', 'Date', 'Party', 'Type', 'Method', 'Amount', 'Note'];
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
}
