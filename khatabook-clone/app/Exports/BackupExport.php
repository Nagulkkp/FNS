<?php

namespace App\Exports;

use App\Models\Customer;
use App\Models\Ledger;
use App\Models\Reminder;
use App\Models\Transaction;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BackupExport implements WithMultipleSheets
{
    public function __construct(private array $include) {}

    public function sheets(): array
    {
        $sheets = [];

        if (in_array('customers', $this->include)) {
            $rows = Customer::with('area')->orderBy('name')->get();
            $sheets[] = new class($rows) implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(private $rows) {}
                public function collection()
                {
                    return $this->rows->map(fn ($c) => [
                        $c->customer_code,
                        $c->name,
                        $c->phone ?? '',
                        $c->area?->code ?? '',
                        number_format((float) $c->current_balance, 2),
                        ucfirst($c->status),
                        $c->has_missing_amount ? 'Yes' : 'No',
                    ]);
                }
                public function headings(): array
                {
                    return ['Code', 'Name', 'Phone', 'Area', 'Balance', 'Status', 'Missing Amt'];
                }
                public function title(): string { return 'Customers'; }
                public function styles(Worksheet $sheet): array
                {
                    return [1 => ['font' => ['bold' => true]]];
                }
            };
        }

        if (in_array('transactions', $this->include)) {
            $rows = Transaction::with('ledger.customer', 'ledger.supplier')->orderBy('transaction_date')->get();
            $sheets[] = new class($rows) implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(private $rows) {}
                public function collection()
                {
                    return $this->rows->map(fn ($t) => [
                        $t->transaction_no,
                        $t->transaction_date->format('Y-m-d'),
                        $t->ledger->customer?->name ?? $t->ledger->supplier?->name ?? '',
                        ucfirst($t->transaction_type),
                        ucfirst($t->payment_method),
                        number_format((float) $t->amount, 2),
                        $t->note ?? '',
                    ]);
                }
                public function headings(): array
                {
                    return ['Txn No', 'Date', 'Customer', 'Type', 'Method', 'Amount', 'Note'];
                }
                public function title(): string { return 'Transactions'; }
                public function styles(Worksheet $sheet): array
                {
                    return [1 => ['font' => ['bold' => true]]];
                }
            };
        }

        if (in_array('ledgers', $this->include)) {
            $rows = Ledger::with('customer', 'supplier')->get();
            $sheets[] = new class($rows) implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(private $rows) {}
                public function collection()
                {
                    return $this->rows->map(fn ($l) => [
                        $l->ledger_no,
                        ucfirst($l->ledger_type),
                        $l->customer?->name ?? $l->supplier?->name ?? '',
                        number_format((float) $l->total_amount, 2),
                        number_format((float) $l->paid_amount, 2),
                        number_format((float) $l->balance_amount, 2),
                        $l->remarks ?? '',
                    ]);
                }
                public function headings(): array
                {
                    return ['Ledger No', 'Type', 'Party', 'Total', 'Paid', 'Balance', 'Remarks'];
                }
                public function title(): string { return 'Ledgers'; }
                public function styles(Worksheet $sheet): array
                {
                    return [1 => ['font' => ['bold' => true]]];
                }
            };
        }

        if (in_array('reminders', $this->include)) {
            $rows = Reminder::with('customer')->orderBy('reminder_date')->get();
            $sheets[] = new class($rows) implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(private $rows) {}
                public function collection()
                {
                    return $this->rows->map(fn ($r) => [
                        $r->customer?->name ?? '',
                        $r->reminder_date->format('Y-m-d'),
                        ucfirst($r->status),
                        $r->message ?? '',
                    ]);
                }
                public function headings(): array
                {
                    return ['Customer', 'Date', 'Status', 'Message'];
                }
                public function title(): string { return 'Reminders'; }
                public function styles(Worksheet $sheet): array
                {
                    return [1 => ['font' => ['bold' => true]]];
                }
            };
        }

        return $sheets;
    }
}
