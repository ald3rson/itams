<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

class ServiceReportSummaryByBureauDivision implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    protected $data;
    protected $startDate;
    protected $endDate;
    
    public function __construct($data, $startDate, $endDate)
    {
        $this->data = $data;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }
    
    public function collection()
    {
        // Get date range for months
        $start = Carbon::parse($this->startDate);
        $end = Carbon::parse($this->endDate);
        
        // Generate list of months between start and end dates
        $months = [];
        $current = $start->copy()->startOfMonth();
        while ($current <= $end) {
            $months[] = $current->format('F');
            $current->addMonth();
        }
        
        // Group data by bureau and division
        $grouped = $this->data->groupBy(function($item) {
            $bureau = $item->user?->bureau ?? 'Unknown';
            $division = $item->user?->division ?? 'Unknown';
            return $bureau . '|' . $division;
        });
        
        // Process each bureau-division group
        $rows = collect();
        
        foreach ($grouped as $key => $services) {
            list($bureau, $division) = explode('|', $key);
            
            $row = [
                'bureau' => $bureau,
                'division' => $division,
            ];
            
            // Count services per month
            $monthCounts = [];
            foreach ($months as $month) {
                $count = $services->filter(function($service) use ($month) {
                    return Carbon::parse($service->created_at)->format('F') === $month;
                })->count();
                
                $monthCounts[$month] = $count > 0 ? $count : '';
            }
            
            // Calculate total
            $total = $services->count();
            
            $row = array_merge($row, $monthCounts, ['total' => $total]);
            $rows->push($row);
        }
        
        // Sort by bureau, then division
        $sorted = $rows->sortBy([
            ['bureau', 'asc'],
            ['division', 'asc'],
        ])->values();
        
        // Convert to array format for Excel
        $result = $sorted->map(function($row) use ($months) {
            $data = [$row['bureau'], $row['division']];
            foreach ($months as $month) {
                $data[] = $row[$month] ?? '';
            }
            $data[] = $row['total'];
            return $data;
        });
        
        return $result;
    }
    
    public function headings(): array
    {
        $start = Carbon::parse($this->startDate);
        $end = Carbon::parse($this->endDate);
        
        // Generate month headings
        $months = [];
        $current = $start->copy()->startOfMonth();
        while ($current <= $end) {
            $months[] = $current->format('F');
            $current->addMonth();
        }
        
        // Create title rows
        $startMonth = $start->format('F');
        $endMonth = $end->format('F');
        
        return [
            ['Summary of Service Report'], // Title row
            ["{$startMonth} to {$endMonth}"], // Date range row
            [], // Empty row
            array_merge(['Bureau', 'Division'], $months, ['TOTAL']) // Header row
        ];
    }
    
    public function styles(Worksheet $sheet)
    {
        $start = Carbon::parse($this->startDate);
        $end = Carbon::parse($this->endDate);
        
        // Count months for column calculation
        $monthCount = 0;
        $current = $start->copy()->startOfMonth();
        while ($current <= $end) {
            $monthCount++;
            $current->addMonth();
        }
        
        $lastColumn = chr(67 + $monthCount); // C is the third column (Bureau, Division, then months)
        $lastRow = $sheet->getHighestRow();
        
        // Merge title cells (row 1)
        $sheet->mergeCells("A1:{$lastColumn}1");
        
        // Merge date range cells (row 2)
        $sheet->mergeCells("A2:{$lastColumn}2");
        
        // Style title (row 1)
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        
        // Style date range (row 2)
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        
        // Style headers (row 4)
        $sheet->getStyle("A4:{$lastColumn}4")->applyFromArray([
            'font' => [
                'bold' => true,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E0E0E0'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);
        
        // Style data cells (starting from row 5)
        $sheet->getStyle("A5:{$lastColumn}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        
        // Style bureau and division columns (left align)
        $sheet->getStyle("A5:B{$lastRow}")->applyFromArray([
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
            ],
        ]);
        
        // Style TOTAL column (bold)
        $sheet->getStyle("{$lastColumn}4:{$lastColumn}{$lastRow}")->applyFromArray([
            'font' => [
                'bold' => true,
            ],
        ]);
        
        // Auto-size columns
        foreach (range('A', $lastColumn) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        return [];
    }
    
    public function title(): string
    {
        return 'Summary by Bureau Division';
    }
}