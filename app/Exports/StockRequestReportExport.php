<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockRequestReportExport implements FromQuery, WithHeadings, WithMapping, WithTitle, WithStyles
{
    protected $query;
    protected $dateFrom;
    protected $dateTo;
    protected $selectedCategories;

    public function __construct($query, $dateFrom, $dateTo, $selectedCategories)
    {
        $this->query = $query;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
        $this->selectedCategories = $selectedCategories;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Request Number',
            'Received By',
            'Bureau',
            'Division',
            'Item',
            'Quantity',
            'Serial Number',
            'Category',
            'Date Released',
            'Status',
            'Remarks',
        ];
    }

    public function map($stockRequestItem): array
    {
        $category = match($stockRequestItem->stock->category) {
            'ink_toner' => 'Ink Toner',
            'imaging_kit' => 'Imaging Kit',
            'ssd' => 'SSD',
            'ram' => 'RAM',
            'laptop' => 'Laptop',
            'desktop' => 'Desktop',
            default => $stockRequestItem->stock->category,
        };

        return [
            $stockRequestItem->stockRequest->request_number,
            $stockRequestItem->stockRequest->receiver->name ?? 'N/A',
            $stockRequestItem->stockRequest->receiver->bureau ?? 'N/A',
            $stockRequestItem->stockRequest->receiver->division ?? 'N/A',
            $stockRequestItem->stock->name,
            $stockRequestItem->quantity,
            $stockRequestItem->serialNumber->serial_number ?? 'N/A',
            $category,
            $stockRequestItem->stockRequest->date_released ? $stockRequestItem->stockRequest->date_released->format('Y-m-d') : 'N/A',
            ucfirst($stockRequestItem->stockRequest->status),
            $stockRequestItem->stockRequest->remarks ?? '',
        ];
    }

    public function title(): string
    {
        return 'Stock Request Report';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}