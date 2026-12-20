<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RouteReportExport implements FromCollection, WithHeadings, WithTitle, WithStyles, ShouldAutoSize, WithEvents
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function __construct(
        private array $rows,
        private string $routeMode,
        private string $date,
        private string $statusFilter = 'all',
    ) {}

    public function collection()
    {
        return collect($this->rows)->values()->map(function (array $row, int $idx) {
            $areaLabel = trim(implode(' - ', array_filter([
                $row['area_code'] ?? null,
                $row['area_name'] ?? null,
            ])));

            $locationUrl = $row['navigation_url'] ?? '';
            $addressText = $row['location_text'] ?? '';

            if ($this->routeMode === 'customer') {
                return [
                    'order'        => $idx + 1,
                    'code'         => $row['customer_code'] ?? '',
                    'name'         => $row['customer_name'] ?? '',
                    'phone'        => (string) ($row['phone'] ?? ''),
                    'area'         => $areaLabel,
                    'address'      => $addressText,
                    'location_url' => $locationUrl,
                    'status'       => $row['status_label'] ?? '',
                    'gps'          => ! empty($row['has_location']) ? 'Mapped' : 'No GPS',
                    'balance'      => number_format((float) ($row['balance'] ?? 0), 2, '.', ''),
                    'paid_today'   => number_format((float) ($row['collected_amount_today'] ?? 0), 2, '.', ''),
                ];
            }

            return [
                'order'        => $row['visit_order'] ?? ($idx + 1),
                'code'         => $row['customer_code'] ?? '',
                'name'         => $row['customer_name'] ?? '',
                'phone'        => (string) ($row['phone'] ?? ''),
                'area'         => $areaLabel,
                'address'      => $addressText,
                'location_url' => $locationUrl,
                'status'       => ! empty($row['has_missing_amount']) ? 'Visited / Missing' : 'Visited',
                'time'         => $row['collected_time'] ?? '',
                'amount'       => number_format((float) ($row['amount'] ?? 0), 2, '.', ''),
                'distance_km'  => $row['distance_from_prev_km'] !== null
                    ? number_format((float) $row['distance_from_prev_km'], 2, '.', '')
                    : '',
                'balance'      => number_format((float) ($row['balance'] ?? 0), 2, '.', ''),
            ];
        });
    }

    public function headings(): array
    {
        if ($this->routeMode === 'customer') {
            return [
                '#',
                'Customer Code',
                'Customer Name',
                'Mobile Number',
                'Area Name',
                'Address / Location',
                'Location URL (Google Maps)',
                'Status',
                'GPS Status',
                'Balance Due',
                'Collected Today',
            ];
        }

        return [
            '#',
            'Customer Code',
            'Customer Name',
            'Mobile Number',
            'Area Name',
            'Address / Location',
            'Location URL (Google Maps)',
            'Status',
            'Collected Time',
            'Amount Collected',
            'Distance (km)',
            'Balance Due',
        ];
    }

    public function title(): string
    {
        $prefix = $this->routeMode === 'customer' ? 'Customer Route' : 'Collection Route';
        if ($this->routeMode === 'customer' && $this->statusFilter !== 'all') {
            $prefix .= ' (' . ucfirst($this->statusFilter) . ')';
        }

        return mb_substr($prefix . ' ' . $this->date, 0, 31);
    }

    public function styles(Worksheet $sheet): array
    {
        $lastCol = $this->routeMode === 'customer' ? 'K' : 'L';

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
            "A1:{$lastCol}1" => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = $this->routeMode === 'customer' ? 'K' : 'L';
                $rowCount = count($this->rows);

                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:{$lastCol}" . max(1, $rowCount + 1));

                foreach (array_values($this->rows) as $idx => $row) {
                    $excelRow = $idx + 2;

                    // Keep mobile numbers strictly as text (prevents scientific notation)
                    $phone = (string) ($row['phone'] ?? '');
                    if ($phone !== '') {
                        $sheet->setCellValueExplicit("D{$excelRow}", $phone, DataType::TYPE_STRING);
                    }

                    // Make Location URL a real clickable hyperlink in Excel / Google Sheets
                    $url = (string) ($row['navigation_url'] ?? '');
                    if ($url !== '' && str_starts_with($url, 'https://')) {
                        $cell = $sheet->getCell("G{$excelRow}");
                        $cell->setValue($url);
                        $cell->getHyperlink()->setUrl($url);
                        $sheet->getStyle("G{$excelRow}")->getFont()
                            ->setUnderline(true)
                            ->getColor()->setARGB('FF1D4ED8');
                    }
                }

                if ($rowCount > 0) {
                    $sheet->getStyle("F2:F" . ($rowCount + 1))
                        ->getAlignment()->setWrapText(true);
                }
            },
        ];
    }
}
