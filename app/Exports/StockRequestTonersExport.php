<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StockRequestTonersExport implements FromCollection, WithHeadings, WithStyles, WithTitle, WithColumnWidths
{
    protected $query;
    protected $dateFrom;
    protected $dateTo;
    protected $selectedCategories;
    protected $itemSearch;
    protected $selectedCategories_raw;

    // Columns: A-No, B-Bureau, C-Division, D-ReceivedBy, E-RequestNumber,
    //          F-DateReleased, G-Item, H-Black, I-Cyan, J-Magenta, K-Yellow,
    //          L-ImagingKit, M-SerialNumbers

    public function __construct(
        $query,
        $dateFrom,
        $dateTo,
        $selectedCategories,
        $itemSearch = null,
        $selectedCategories_raw = []
    ) {
        $this->query                  = $query;
        $this->dateFrom               = $dateFrom;
        $this->dateTo                 = $dateTo;
        $this->selectedCategories     = $selectedCategories;
        $this->itemSearch             = $itemSearch;
        $this->selectedCategories_raw = $selectedCategories_raw;
    }

    /**
     * Parse the search string into an array of trimmed, non-empty terms.
     * Supports comma-separated input: "DR#35238, DR#35373"
     * Returns empty array if no search is active.
     */
    protected function getSearchTerms(): array
    {
        if (empty($this->itemSearch)) {
            return [];
        }

        return array_values(
            array_filter(
                array_map('trim', explode(',', $this->itemSearch))
            )
        );
    }

    /**
     * Returns true if the item name matches ANY of the search terms.
     */
    protected function matchesSearch(string $itemName): bool
    {
        $terms = $this->getSearchTerms();

        if (empty($terms)) {
            return true; // no search active — include everything
        }

        $itemNameLower = strtolower($itemName);

        foreach ($terms as $term) {
            if (str_contains($itemNameLower, strtolower($term))) {
                return true;
            }
        }

        return false;
    }

    public function collection()
    {
        $data = $this->query->get();

        $grouped      = collect();
        $bureauGroups = $data->groupBy(fn ($r) => $r->receiver->bureau ?? 'N/A');

        $rowNumber = 1;

        // Determine which categories to include based on filter
        $includeInkToner   = empty($this->selectedCategories_raw)
            || in_array('ink_toner', $this->selectedCategories_raw);
        $includeImagingKit = empty($this->selectedCategories_raw)
            || in_array('imaging_kit', $this->selectedCategories_raw);

        foreach ($bureauGroups as $bureau => $requests) {
            $blackTotal      = 0;
            $cyanTotal       = 0;
            $magentaTotal    = 0;
            $yellowTotal     = 0;
            $imagingKitTotal = 0;
            $hasRows         = false;

            foreach ($requests as $request) {
                foreach ($request->items as $item) {
                    $category = $item->stock->category;

                    // Only process ink_toner and imaging_kit
                    if ($category !== 'ink_toner' && $category !== 'imaging_kit') {
                        continue;
                    }

                    // Respect category filter
                    if ($category === 'ink_toner' && !$includeInkToner) continue;
                    if ($category === 'imaging_kit' && !$includeImagingKit) continue;

                    // Filter by item name — supports multiple comma-separated terms
                    if (!$this->matchesSearch($item->stock->name)) {
                        continue;
                    }

                    $row = [
                        'no'             => $rowNumber++,
                        'bureau'         => $request->receiver->bureau ?? 'N/A',
                        'division'       => $request->receiver->division ?? 'N/A',
                        'received_by'    => $request->receiver->name ?? 'N/A',
                        'request_number' => $request->request_number,
                        'date_released'  => $request->date_released
                            ? $request->date_released->format('M d, Y')
                            : 'N/A',
                        'item_name'      => $item->stock->name,
                        'black'          => 0,
                        'cyan'           => 0,
                        'magenta'        => 0,
                        'yellow'         => 0,
                        'imaging_kit'    => 0,
                        'serial_numbers' => $item->serialNumber
                            ? $item->serialNumber->serial_number
                            : '',
                    ];

                    if ($category === 'imaging_kit') {
                        $row['imaging_kit'] = $item->quantity;
                        $imagingKitTotal   += $item->quantity;
                    } else {
                        // ink_toner — detect color and assign to correct column
                        $color = strtolower($item->stock->color ?? '');

                        if (empty($color)) {
                            $itemName = strtolower($item->stock->name);
                            if (str_contains($itemName, 'black') || str_contains($itemName, 'blk')) {
                                $color = 'black';
                            } elseif (str_contains($itemName, 'cyan')) {
                                $color = 'cyan';
                            } elseif (str_contains($itemName, 'magenta')) {
                                $color = 'magenta';
                            } elseif (str_contains($itemName, 'yellow')) {
                                $color = 'yellow';
                            }
                        }

                        if (str_contains($color, 'black') || str_contains($color, 'blk')) {
                            $row['black'] = $item->quantity;
                            $blackTotal  += $item->quantity;
                        } elseif (str_contains($color, 'cyan')) {
                            $row['cyan'] = $item->quantity;
                            $cyanTotal   += $item->quantity;
                        } elseif (str_contains($color, 'magenta')) {
                            $row['magenta'] = $item->quantity;
                            $magentaTotal   += $item->quantity;
                        } elseif (str_contains($color, 'yellow')) {
                            $row['yellow'] = $item->quantity;
                            $yellowTotal   += $item->quantity;
                        }
                    }

                    $grouped->push($row);
                    $hasRows = true;
                }
            }

            // Only add subtotal if this bureau had at least one matching item
            if ($hasRows) {
                $grouped->push([
                    'no'             => '',
                    'bureau'         => 'SUBTOTAL (' . $bureau . ')',
                    'division'       => '',
                    'received_by'    => '',
                    'request_number' => '',
                    'date_released'  => '',
                    'item_name'      => '',
                    'black'          => $blackTotal      ?: '',
                    'cyan'           => $cyanTotal       ?: '',
                    'magenta'        => $magentaTotal    ?: '',
                    'yellow'         => $yellowTotal     ?: '',
                    'imaging_kit'    => $imagingKitTotal ?: '',
                    'serial_numbers' => '',
                ]);
            }
        }

        // Grand total — sum only from data rows (numeric 'no')
        $allRows = $grouped->filter(fn ($row) => is_numeric($row['no']));

        $grouped->push([
            'no'             => '',
            'bureau'         => 'GRAND TOTAL',
            'division'       => '',
            'received_by'    => '',
            'request_number' => '',
            'date_released'  => '',
            'item_name'      => '',
            'black'          => $allRows->sum('black')       ?: '',
            'cyan'           => $allRows->sum('cyan')        ?: '',
            'magenta'        => $allRows->sum('magenta')     ?: '',
            'yellow'         => $allRows->sum('yellow')      ?: '',
            'imaging_kit'    => $allRows->sum('imaging_kit') ?: '',
            'serial_numbers' => '',
        ]);

        return $grouped;
    }

    public function headings(): array
    {
        $headers = [
            ['STOCK REQUEST REPORT - TONER & IMAGING KIT BREAKDOWN'],
            [],
        ];

        if ($this->dateFrom || $this->dateTo) {
            $headers[] = [
                'Date Range: '
                . ($this->dateFrom
                    ? \Carbon\Carbon::parse($this->dateFrom)->format('M d, Y')
                    : 'Start')
                . ' to '
                . ($this->dateTo
                    ? \Carbon\Carbon::parse($this->dateTo)->format('M d, Y')
                    : 'End'),
            ];
        }

        if ($this->selectedCategories) {
            $headers[] = ['Categories: ' . $this->selectedCategories];
        }

        // Show each search term clearly in the header
        $terms = $this->getSearchTerms();
        if (!empty($terms)) {
            $headers[] = ['Search: ' . implode(', ', $terms)];
        }

        $headers[] = [];
        $headers[] = [
            'No.',
            'Bureau',
            'Division',
            'Received By',
            'Request Number',
            'Date Released',
            'Item',
            'Black',
            'Cyan',
            'Magenta',
            'Yellow',
            'Imaging Kit',
            'Serial Numbers',
        ];

        return $headers;
    }

    public function title(): string
    {
        return 'Toners & Imaging Kit Report';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No.
            'B' => 18,  // Bureau
            'C' => 18,  // Division
            'D' => 25,  // Received By
            'E' => 18,  // Request Number
            'F' => 15,  // Date Released
            'G' => 35,  // Item
            'H' => 10,  // Black
            'I' => 10,  // Cyan
            'J' => 10,  // Magenta
            'K' => 10,  // Yellow
            'L' => 14,  // Imaging Kit
            'M' => 18,  // Serial Numbers
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow   = $sheet->getHighestRow();
        $headerRow = 6;

        // Dynamically find the actual header row
        foreach (range(1, 12) as $row) {
            if ($sheet->getCell("A{$row}")->getValue() === 'No.') {
                $headerRow = $row;
                break;
            }
        }

        // Style title row — spans A:M (13 columns)
        $sheet->mergeCells('A1:M1');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Style info rows (date range, categories, search)
        if ($this->dateFrom || $this->dateTo || $this->selectedCategories || $this->itemSearch) {
            foreach (range(3, $headerRow - 2) as $row) {
                $sheet->mergeCells("A{$row}:M{$row}");
                $sheet->getStyle("A{$row}")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 10],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            }
        }

        // Style column header row
        $sheet->getStyle("A{$headerRow}:M{$headerRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D3D3D3'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        // Borders for all data rows
        $sheet->getStyle("A{$headerRow}:M{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        // Style subtotal and grand total rows
        for ($row = $headerRow + 1; $row <= $lastRow; $row++) {
            $bureauValue = $sheet->getCell("B{$row}")->getValue();

            if ($bureauValue && str_contains($bureauValue, 'SUBTOTAL')) {
                $sheet->getStyle("A{$row}:M{$row}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFEB9C'],
                    ],
                ]);
            }

            if ($bureauValue && str_contains($bureauValue, 'GRAND TOTAL')) {
                $sheet->getStyle("A{$row}:M{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFC000'],
                    ],
                ]);
            }
        }

        // Center-align quantity columns (Black, Cyan, Magenta, Yellow, Imaging Kit)
        $sheet->getStyle("H{$headerRow}:L{$lastRow}")->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Light blue tint on Imaging Kit column to distinguish from toner columns
        $sheet->getStyle("L{$headerRow}:L{$lastRow}")->applyFromArray([
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'DDEEFF'],
            ],
        ]);

        return [];
    }
}