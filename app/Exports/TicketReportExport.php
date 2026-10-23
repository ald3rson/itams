<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use Carbon\Carbon;

class TicketReportExport implements FromQuery, WithHeadings, WithMapping, WithTitle, WithStyles, WithCustomStartCell, ShouldAutoSize, WithEvents
{
    protected $query;
    protected $startDate;
    protected $endDate;
    protected $selectedTypes;
    protected $selectedStatuses;
    protected $selectedCategories;

    public function __construct(Builder $query, $startDate = null, $endDate = null, $selectedTypes = '', $selectedStatuses = '', $selectedCategories = '')
    {
        $this->query = $query;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->selectedTypes = $selectedTypes;
        $this->selectedStatuses = $selectedStatuses;
        $this->selectedCategories = $selectedCategories;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            '#',
            'Job Order #',
            'Description',
            'Type',
            'Category',
            'Subcategory',
            'Status',
            'Priority',
            'Assigned To',
            'Created By',
            'Created Date',
            'Resolved Date',
            'Duration (Days)',
            'Attachments',
            'Requires Approval',
            'Bureau',
            'Division'
        ];
    }

    public function map($ticket): array
    {
        // Calculate duration in days if resolved
        $duration = null;
        if ($ticket->created_at && $ticket->resolved_at) {
            $duration = Carbon::parse($ticket->created_at)->diffInDays(Carbon::parse($ticket->resolved_at));
        }

        // Get bureau and division from creator
        $bureau = $ticket->creator->bureau ?? 'N/A';
        $division = $ticket->creator->division ?? 'N/A';

        // Format attachments count
        $attachmentsCount = is_array($ticket->attachments) ? count($ticket->attachments) : 0;

        return [
            $ticket->id,
            $ticket->job_order_no,
            $ticket->description,
            $ticket->type->name ?? 'N/A',
            $ticket->category->name ?? 'N/A',
            $ticket->subcategory->name ?? 'N/A',
            $ticket->status->name ?? 'N/A',
            $ticket->priority->name ?? 'N/A',
            $ticket->assignee->name ?? 'Unassigned',
            $ticket->creator->name ?? 'N/A',
            $ticket->created_at ? $ticket->created_at->format('m/d/Y H:i:s') : 'N/A',
            $ticket->resolved_at ? Carbon::parse($ticket->resolved_at)->format('m/d/Y H:i:s') : 'N/A',
            $duration,
            $attachmentsCount,
            $ticket->requires_approval ? 'Yes' : 'No',
            $bureau,
            $division
        ];
    }

    public function title(): string
    {
        return 'Ticket Report';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the header row (row 5)
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4F81BD'],
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Style the title row
            1 => [
                'font' => ['bold' => true, 'size' => 16],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Style the filter rows
            '2:4' => [
                'font' => ['bold' => true],
            ],
        ];
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                // Set the report title
                $event->sheet->setCellValue('A1', 'Ticket Report');
                
                // Set the date range and user
                $dateRangeText = 'Date Range: ' . 
                    ($this->startDate ? Carbon::parse($this->startDate)->format('M d, Y') : 'Any') . 
                    ' to ' . 
                    ($this->endDate ? Carbon::parse($this->endDate)->format('M d, Y') : 'Any');
                $event->sheet->setCellValue('A2', $dateRangeText);
                
                // Set filter information
                $event->sheet->setCellValue('A3', 'Types: ' . ($this->selectedTypes ?: 'All'));
                $event->sheet->setCellValue('A4', 'Categories: ' . ($this->selectedCategories ?: 'All'));
                $event->sheet->setCellValue('D4', 'Statuses: ' . ($this->selectedStatuses ?: 'All'));
                
                // Add timestamp
                $event->sheet->setCellValue('H2', 'Generated: ' . now()->format('F d, Y h:i A'));
                $event->sheet->setCellValue('H3', 'Generated By: ' . auth()->user()->name);
                
                // Merge cells for the title
                $event->sheet->mergeCells('A1:Q1');
                
                // Add borders to all cells with data
                $lastRow = $event->sheet->getHighestRow();
                $lastColumn = $event->sheet->getHighestColumn();
                
                // Conditional formatting for status column (G)
                $conditional1 = new \PhpOffice\PhpSpreadsheet\Style\Conditional();
                $conditional1->setConditionType(\PhpOffice\PhpSpreadsheet\Style\Conditional::CONDITION_CONTAINSTEXT);
                $conditional1->setOperatorType(\PhpOffice\PhpSpreadsheet\Style\Conditional::OPERATOR_CONTAINSTEXT);
                $conditional1->setText('Resolved');
                $conditional1->getStyle()->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                $conditional1->getStyle()->getFill()->getStartColor()->setRGB('C6EFCE');
                
                $conditional2 = new \PhpOffice\PhpSpreadsheet\Style\Conditional();
                $conditional2->setConditionType(\PhpOffice\PhpSpreadsheet\Style\Conditional::CONDITION_CONTAINSTEXT);
                $conditional2->setOperatorType(\PhpOffice\PhpSpreadsheet\Style\Conditional::OPERATOR_CONTAINSTEXT);
                $conditional2->setText('In Progress');
                $conditional2->getStyle()->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                $conditional2->getStyle()->getFill()->getStartColor()->setRGB('FFEB9C');
                
                $conditional3 = new \PhpOffice\PhpSpreadsheet\Style\Conditional();
                $conditional3->setConditionType(\PhpOffice\PhpSpreadsheet\Style\Conditional::CONDITION_CONTAINSTEXT);
                $conditional3->setOperatorType(\PhpOffice\PhpSpreadsheet\Style\Conditional::OPERATOR_CONTAINSTEXT);
                $conditional3->setText('Waiting');
                $conditional3->getStyle()->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
                $conditional3->getStyle()->getFill()->getStartColor()->setRGB('FFC7CE');
                
                $conditionalStyles = [$conditional1, $conditional2, $conditional3];
                $event->sheet->getStyle('G6:G'.$lastRow)->setConditionalStyles($conditionalStyles);
                
                // Add zebra striping
                for ($row = 6; $row <= $lastRow; $row += 2) {
                    $event->sheet->getStyle('A'.$row.':'.$lastColumn.$row)->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F9F9F9');
                }
                
                // Add thin borders to all data cells
                $event->sheet->getStyle('A5:'.$lastColumn.$lastRow)
                    ->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                
                // Adjust column widths
                $event->sheet->getColumnDimension('B')->setWidth(15); // Job Order
                $event->sheet->getColumnDimension('C')->setWidth(40); // Description
                
                // Freeze the header row
                $event->sheet->freezePane('A6');
            },
        ];
    }
}