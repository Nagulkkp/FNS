<?php

namespace App\Exports;

use App\Services\TodayCollectionReportService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomerProfitExport implements FromCollection, WithHeadings, WithTitle, WithStyles, ShouldAutoSize, WithEvents
{
    public function __construct(
        private $customers,
        private array $ratings,
        private array $collectability = [],
    ) {}

    public function collection()
    {
        return $this->customers->map(function ($c) {
            $r      = $this->ratings[$c->id] ?? [];
            $col    = $this->collectability[$c->id] ?? [];
            $profit = round((float) $c->loan_profit, 2);

            return [
                $c->customer_code,
                party_name($c),
                $c->area?->code ?? '—',
                $c->phone,
                TodayCollectionReportService::formatLocationText($c->address, $c->landmark) ?? '—',
                $c->hasLocation() ? $c->navigation_url : '',
                $c->referred_by ?? '—',
                $col['meta']['label'] ?? '—',
                $col['last_payment_date'] ?? '—',
                $col['days_unpaid'] ?? '—',
                round((float) $c->total_lent, 2),
                round((float) $c->total_collected, 2),
                round((float) ($c->total_discount ?? 0), 2),
                round((float) ($c->total_referral_bonus ?? 0), 2),
                $profit,
                $profit >= 0 ? 'Profit' : 'Loss',
                $r['label'] ?? 'Unrated',
                $r['percent'] ?? '',
                $r['recommended_limit'] ?? 0,
                $r['outstanding'] ?? 0,
                $r['avg_repayment_days'] ?? '—',
                $r['completed_loans'] ?? 0,
                $r['active_loans'] ?? 0,
            ];
        });
    }

    public function headings(): array
    {
        $sym = currency_symbol();

        return [
            'Code', 'Name', 'Area', 'Phone', 'Permanent Address / Landmark', 'Permanent Location URL', 'Referred By',
            'Trust Flag', 'Last Paid', 'Days Unpaid',
            "Total Lent ({$sym})", "Total Collected ({$sym})", "Discount ({$sym})", "Referral Bonus ({$sym})", "Net Profit / Loss ({$sym})", 'Status',
            'Rating', 'Rating %', 'Recommended Limit', 'Outstanding',
            'Avg Repayment (days)', 'Completed Loans', 'Active Loans',
        ];
    }

    public function title(): string
    {
        return 'Customer Profit Report ' . now()->format('Y-m-d');
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F4FF']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                for ($row = 2; $row <= $highestRow; $row++) {
                    $cell = $sheet->getCell("F{$row}");
                    $url = (string) $cell->getValue();
                    if ($url !== '' && str_starts_with($url, 'https://')) {
                        $cell->getHyperlink()->setUrl($url);
                        $sheet->getStyle("F{$row}")->getFont()
                            ->setUnderline(true)
                            ->getColor()->setARGB('FF1D4ED8');
                    }
                }
            },
        ];
    }
}
