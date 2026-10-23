<?php
namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Database\Eloquent\Builder;

class TypeReportExport implements FromQuery, WithHeadings, WithMapping, WithTitle, ShouldAutoSize, WithStyles, WithColumnWidths
{
    protected Builder $query;
    protected ?string $startDate;
    protected ?string $endDate;
    protected string $selectedTypes;

    public function __construct(Builder $query, ?string $startDate, ?string $endDate, string $selectedTypes)
    {
        $this->query = $query;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->selectedTypes = $selectedTypes;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            ['Type Report'],
            ['Date Range: ' . ($this->startDate ? date('M d, Y', strtotime($this->startDate)) : 'N/A') .
                ' - ' . ($this->endDate ? date('M d, Y', strtotime($this->endDate)) : 'N/A')],
            ['Selected Types: ' . $this->selectedTypes],
            [''],
            [
                '#',
                'Name',
                'Bureau',
                'Division',
                'Brand',
                'Processor',
                'Serial Number',
                'Year Acquired',
                'Type',
                'Domain'
            ],
        ];
    }

    public function map($row): array
    {
        static $counter = 0;
        $counter++;

        // Handle encrypted name - get the user and decrypt the name
        $name = 'N/A';
        if ($row->user_id) {
            $user = User::find($row->user_id);
            $name = $user ? $user->name : 'N/A';
        }

        return [
            $counter,
            $name, // Use the decrypted name
            $row->bureau,
            $row->division,
            $row->brand_name,
            $row->processor_name,
            $row->sn,
            $row->year_acquired,
            $row->computer_type,
            $row->domain ?? '',
        ];
    }

    public function title(): string
    {
        return 'Type Report';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]], // Title
            2 => ['font' => ['bold' => true]], // Date Range
            3 => ['font' => ['bold' => true]], // Selected Types
            5 => ['font' => ['bold' => true]], // Column headers
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,  // # column
            'B' => 25, // Name
            'C' => 11, // Bureau
            'D' => 11, // Division
            'E' => 25, // Brand
            'F' => 45, // Processor
            'G' => 35, // Serial Number
            'H' => 10, // Year Acquired
            'I' => 25, // Type
            'J' => 15, // Domain
        ];
    }
}