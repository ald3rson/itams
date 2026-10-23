<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Database\Eloquent\Builder;

class RTSListExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected Builder $query;
    protected ?string $startDate;
    protected ?string $endDate;
    protected array $selectedStatus;

    public function __construct(Builder $query, ?string $startDate = null, ?string $endDate = null, array $selectedStatus = [])
    {
        $this->query = $query;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->selectedStatus = $selectedStatus;
    }

    public function collection()
    {
        return $this->query->get();
    }

    public function headings(): array
    {
        return [
            'Job Order No.',
            'Serial Number',
            'Computer Name',
            'Owner Name',
            'Bureau',
            'Division',
            'Brand',
            'Type',
            'Operating System',
            'Processor',
            'RAM',
            'Storage',
            'RTS Reason',
            'RTS Status',
            'Assigned To',
            'System Health',
            'Created Date',
            'Created By',
        ];
    }

    public function map($service): array
    {
        return [
            $service->job_order_no,
            $service->peripheral->sn ?? 'N/A',
            $service->peripheral->computer_name ?? 'N/A',
            $service->user->name ?? 'N/A',
            $service->user->bureau ?? 'N/A',
            $service->user->division ?? 'N/A',
            $service->peripheral->brand->name ?? 'N/A',
            $service->peripheral->type->name ?? 'N/A',
            $service->peripheral->osystem->name ?? 'N/A',
            $service->peripheral->processor->name ?? 'N/A',
            $service->peripheral->rcapacity->name ?? 'N/A',
            $service->peripheral->scapacity->name ?? 'N/A',
            $service->rts_reason ?? 'N/A',
            ucfirst(str_replace('_', ' ', $service->rts_status)),
            $service->assignee->name ?? 'Not assigned',
            $service->system_health ?? 'N/A',
            $service->created_at->format('M d, Y H:i'),
            $service->createdBy->name ?? 'N/A',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Auto-size columns
        foreach (range('A', 'R') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Style the header row
        $sheet->getStyle('A1:R1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => '4F46E5'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);

        // Style data rows
        $highestRow = $sheet->getHighestRow();
        if ($highestRow > 1) {
            $sheet->getStyle('A2:R' . $highestRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Alternate row colors
            for ($row = 2; $row <= $highestRow; $row++) {
                if ($row % 2 == 0) {
                    $sheet->getStyle('A' . $row . ':R' . $row)->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'color' => ['rgb' => 'F8F9FA'],
                        ],
                    ]);
                }
            }
        }

        return [];
    }

    public function title(): string
    {
        $title = 'RTS List Report';
        
        if ($this->startDate && $this->endDate) {
            $title .= ' (' . $this->startDate . ' to ' . $this->endDate . ')';
        } elseif ($this->startDate) {
            $title .= ' (From ' . $this->startDate . ')';
        } elseif ($this->endDate) {
            $title .= ' (Until ' . $this->endDate . ')';
        }

        if (!empty($this->selectedStatus)) {
            $title .= ' - Status: ' . implode(', ', $this->selectedStatus);
        }

        return $title;
    }
}