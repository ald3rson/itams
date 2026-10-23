<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class BureauStatisticsExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize, WithStyles, WithColumnWidths
{
    protected Collection $data;
    protected string $selectedTypes;
    protected string $selectedStatuses;

    public function __construct(Collection $data, string $selectedTypes = '', string $selectedStatuses = '')
    {
        $this->data = $data;
        $this->selectedTypes = $selectedTypes;
        $this->selectedStatuses = $selectedStatuses;
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        $headers = [
            ['BUREAU DEVICE STATISTICS REPORT - ' . strtoupper($this->selectedStatuses)],
            [''],
            ['Device Types: ' . ($this->selectedTypes ?: 'All Types')],
            ['Status Types: ' . $this->selectedStatuses],
            ['Generated on: ' . now()->format('F d, Y g:i A')],
            [''],
        ];

        // Dynamic column headers based on selected statuses
        $columnHeaders = [
            'Bureau-Division',
            'Total Users',
            'Total Devices',
        ];

        // Add headers based on selected status types
        if (str_contains($this->selectedStatuses, 'PMS')) {
            $columnHeaders[] = 'PMS Count';
            $columnHeaders[] = 'PMS Percentage';
        }

        if (str_contains($this->selectedStatuses, 'RTS')) {
            $columnHeaders[] = 'RTS Count';
            $columnHeaders[] = 'RTS Percentage';
        }

        if (str_contains($this->selectedStatuses, 'DOMAIN')) {
            $columnHeaders[] = 'Domain Count';
            $columnHeaders[] = 'Domain Percentage';
        }

        if (str_contains($this->selectedStatuses, 'SOPHOS')) {
            $columnHeaders[] = 'Sophos Count';
            $columnHeaders[] = 'Sophos Percentage';
        }

        $headers[] = $columnHeaders;

        return $headers;
    }

    public function map($row): array
    {
        // Format bureau-division
        $bureauDivision = $row->bureau . ($row->division ? ' - ' . $row->division : '');
        
        $mappedRow = [
            $bureauDivision,
            $row->total_users,
            $row->total_computers,
        ];

        // Add data based on selected status types
        if (str_contains($this->selectedStatuses, 'PMS')) {
            $mappedRow[] = $row->pms_count;
            $mappedRow[] = number_format($row->pms_percentage, 1) . '%';
        }

        if (str_contains($this->selectedStatuses, 'RTS')) {
            $mappedRow[] = $row->rts_count;
            $mappedRow[] = number_format($row->rts_percentage, 1) . '%';
        }

        if (str_contains($this->selectedStatuses, 'DOMAIN')) {
            $mappedRow[] = $row->domain_count;
            $mappedRow[] = number_format($row->domain_percentage, 1) . '%';
        }

        if (str_contains($this->selectedStatuses, 'SOPHOS')) {
            $mappedRow[] = $row->sophos_count;
            $mappedRow[] = number_format($row->sophos_percentage, 1) . '%';
        }

        return $mappedRow;
    }

    public function title(): string
    {
        return 'Bureau Statistics';
    }

    public function styles(Worksheet $sheet)
    {
        // Determine the last column based on selected statuses
        $lastColumn = 'C'; // Default: Bureau-Division, Total Users, Total Devices
        
        $statusCount = 0;
        if (str_contains($this->selectedStatuses, 'PMS')) $statusCount++;
        if (str_contains($this->selectedStatuses, 'RTS')) $statusCount++;
        if (str_contains($this->selectedStatuses, 'DOMAIN')) $statusCount++;
        if (str_contains($this->selectedStatuses, 'SOPHOS')) $statusCount++;
        
        // Calculate last column based on number of status types selected
        $columnIndex = 2; // Start from C (Bureau-Division, Users, Devices = A, B, C)
        $columnIndex += $statusCount * 2; // Each status adds 2 columns (count + percentage)
        
        // Convert to Excel column letter
        $lastColumn = chr(65 + $columnIndex);

        // Merge title cell
        $sheet->mergeCells('A1:' . $lastColumn . '1');
        
        // Add auto filter to the header row (row 7)
        $sheet->setAutoFilter('A7:' . $lastColumn . '7');
        
        // Add totals row
        $lastRow = $this->data->count() + 7; // +7 for headers
        $sheet->mergeCells('A' . ($lastRow + 1) . ':B' . ($lastRow + 1));
        $sheet->setCellValue('A' . ($lastRow + 1), 'TOTALS');
        
        // Add SUM formulas for numeric columns
        $sheet->setCellValue('C' . ($lastRow + 1), '=SUM(C8:C' . $lastRow . ')');
        
        $colIndex = 4; // Start from column D
        if (str_contains($this->selectedStatuses, 'PMS')) {
            $sheet->setCellValue(chr(64 + $colIndex) . ($lastRow + 1), '=SUM(' . chr(64 + $colIndex) . '8:' . chr(64 + $colIndex) . $lastRow . ')');
            $colIndex += 2; // Skip percentage column
        }
        
        if (str_contains($this->selectedStatuses, 'RTS')) {
            $sheet->setCellValue(chr(64 + $colIndex) . ($lastRow + 1), '=SUM(' . chr(64 + $colIndex) . '8:' . chr(64 + $colIndex) . $lastRow . ')');
            $colIndex += 2; // Skip percentage column
        }
        
        if (str_contains($this->selectedStatuses, 'DOMAIN')) {
            $sheet->setCellValue(chr(64 + $colIndex) . ($lastRow + 1), '=SUM(' . chr(64 + $colIndex) . '8:' . chr(64 + $colIndex) . $lastRow . ')');
            $colIndex += 2; // Skip percentage column
        }

        if (str_contains($this->selectedStatuses, 'SOPHOS')) {
            $sheet->setCellValue(chr(64 + $colIndex) . ($lastRow + 1), '=SUM(' . chr(64 + $colIndex) . '8:' . chr(64 + $colIndex) . $lastRow . ')');
        }
        
        return [
            1 => ['font' => ['bold' => true, 'size' => 16], 'alignment' => ['horizontal' => 'center']], // Title
            3 => ['font' => ['bold' => true]], // Device Types
            4 => ['font' => ['bold' => true]], // Status Types
            5 => ['font' => ['bold' => true]], // Generated on
            7 => ['font' => ['bold' => true], 'alignment' => ['horizontal' => 'center']], // Column headers
            ($lastRow + 1) => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'color' => ['rgb' => 'E2EFDA']]], // Totals row
            'A7:' . $lastColumn . '7' => ['fill' => ['fillType' => 'solid', 'color' => ['rgb' => 'E2EFDA']]], // Header background
        ];
    }

    public function columnWidths(): array
    {
        $widths = [
            'A' => 30, // Bureau-Division (wider to accommodate both)
            'B' => 12, // Total Users
            'C' => 15, // Total Devices
        ];

        $colIndex = 4; // Start from column D
        if (str_contains($this->selectedStatuses, 'PMS')) {
            $widths[chr(64 + $colIndex)] = 12; // PMS Count
            $widths[chr(64 + $colIndex + 1)] = 15; // PMS Percentage
            $colIndex += 2;
        }

        if (str_contains($this->selectedStatuses, 'RTS')) {
            $widths[chr(64 + $colIndex)] = 12; // RTS Count
            $widths[chr(64 + $colIndex + 1)] = 15; // RTS Percentage
            $colIndex += 2;
        }

        if (str_contains($this->selectedStatuses, 'DOMAIN')) {
            $widths[chr(64 + $colIndex)] = 15; // Domain Count
            $widths[chr(64 + $colIndex + 1)] = 18; // Domain Percentage
            $colIndex += 2;
        }

        if (str_contains($this->selectedStatuses, 'SOPHOS')) {
            $widths[chr(64 + $colIndex)] = 15; // Sophos Count
            $widths[chr(64 + $colIndex + 1)] = 18; // Sophos Percentage
        }

        return $widths;
    }
}