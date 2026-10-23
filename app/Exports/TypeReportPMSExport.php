<?php
namespace App\Exports;

use App\Models\Peripheral;
use App\Models\User;
use App\Models\Service;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Database\Eloquent\Builder;

class TypeReportPMSExport implements FromQuery, WithHeadings, WithMapping, WithTitle, ShouldAutoSize, WithStyles, WithColumnWidths
{
    protected Builder $query;
    protected ?string $startDate = null;
    protected ?string $endDate = null;
    protected string $selectedTypes = '';
    protected int $year;

    public function __construct(Builder $query, ?string $startDate = null, ?string $endDate = null, string $selectedTypes = '', ?int $year = null)
    {
        $this->query = $query;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->selectedTypes = $selectedTypes;
        // If year is not provided, use the current year
        $this->year = $year ?? date('Y');
    }

    public function query()
    {
        // Return the query as is, since we're already accessing the right data
        return $this->query;
    }

    public function headings(): array
    {
        return [
            ['CY' . $this->year . ' COMPUTERS INVENTORY AND PREVENTIVE MAINTENANCE'],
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
                'RAM',
                'Storage',
                'Operating System',
                'O365',
                'AV',
                'NinjaOne',
                'Domain',
                'PMS Date',
                'Status',
                'End User Signature'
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

        // We need to fetch rcapacity, scapacity, and osystem directly through 
        // additional queries since they're not part of the main query
        $peripheral = Peripheral::find($row->id);
        $ram = $peripheral && $peripheral->rcapacity ? $peripheral->rcapacity->name : 'N/A';
        $storage = $peripheral && $peripheral->scapacity ? $peripheral->scapacity->name : 'N/A';
        
        // Get the original OS name
        $originalOs = $peripheral && $peripheral->osystem ? $peripheral->osystem->name : 'N/A';
        
        // Abbreviate the OS name
        $os = $this->abbreviateOS($originalOs);

        // Use domain from the main query (better performance)
        $domain = $row->domain ?? '';
        
        // Format RTS status for the Status column
        $rtsStatus = '';
        if (!empty($row->rts_status)) {
            $rtsStatus = 'RTS';
        }

        // Get the latest PMS date for this peripheral
        $pmsDate = $this->getLatestPMSDate($row->id);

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
            $ram,       // RAM from rcapacity relation
            $storage,   // Storage from scapacity relation
            $os,        // OS from osystem relation (abbreviated)
            '',         // Office 365 - blank column
            '',         // Antivirus - blank column
            '',         // NinjaOne - blank column
            $domain,    // Domain
            $pmsDate,   // PMS Date - now populated with actual PMS date
            $rtsStatus, // Status - RTS Status goes here
            ''          // End User Signature - blank column
        ];
    }

    /**
     * Get the latest PMS date for a peripheral
     * 
     * @param int $peripheralId
     * @return string
     */
    protected function getLatestPMSDate(int $peripheralId): string
    {
        $pmsService = Service::where('peripheral_id', $peripheralId)
            ->where('relation_type', 'PMS')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($pmsService && $pmsService->created_at) {
            return $pmsService->created_at->format('Y-m-d');
        }

        return '';
    }

    /**
     * Abbreviate Operating System names
     * 
     * @param string $osName The original OS name
     * @return string The abbreviated OS name
     */
    protected function abbreviateOS(string $osName): string
    {
        // If it's N/A, return as is
        if ($osName === 'N/A') {
            return $osName;
        }

        // Abbreviate Windows operating systems
        if (str_contains($osName, 'Windows 11 Professional')) {
            return 'Win 11 Pro';
        } else if (str_contains($osName, 'Windows 11 Home')) {
            return 'Win 11 Home';
        } else if (str_contains($osName, 'Windows 11')) {
            return 'Win 11';
        } else if (str_contains($osName, 'Windows 10 Professional')) {
            return 'Win 10 Pro';
        } else if (str_contains($osName, 'Windows 10 Home')) {
            return 'Win 10 Home';
        } else if (str_contains($osName, 'Windows 10')) {
            return 'Win 10';
        } else if (str_contains($osName, 'Windows 8.1 Professional')) {
            return 'Win 8.1 Pro';
        } else if (str_contains($osName, 'Windows 8.1')) {
            return 'Win 8.1';
        } else if (str_contains($osName, 'Windows 8 Professional')) {
            return 'Win 8 Pro';
        } else if (str_contains($osName, 'Windows 8')) {
            return 'Win 8';
        } else if (str_contains($osName, 'Windows 7 Professional')) {
            return 'Win 7 Pro';
        } else if (str_contains($osName, 'Windows 7')) {
            return 'Win 7';
        }
        
        // For macOS
        if (str_contains($osName, 'macOS')) {
            // Extract the version if it exists
            preg_match('/macOS\s*([\d\.]+|Monterey|Ventura|Sonoma|Big Sur|Catalina|Mojave|High Sierra)/i', $osName, $matches);
            if (!empty($matches[1])) {
                return 'macOS ' . $matches[1];
            }
            return 'macOS';
        }
        
        // For Linux
        if (str_contains($osName, 'Ubuntu')) {
            preg_match('/Ubuntu\s*([\d\.]+)/i', $osName, $matches);
            if (!empty($matches[1])) {
                return 'Ubuntu ' . $matches[1];
            }
            return 'Ubuntu';
        }
        
        // If no abbreviation rule matches, return the original
        return $osName;
    }

    public function title(): string
    {
        return 'CY' . $this->year . ' PMS Report';
    }

    public function styles(Worksheet $sheet)
    {
        // Apply styles to the header and title rows
        $sheet->mergeCells('A1:S1');
        
        // Add auto filter to the header row
        $sheet->setAutoFilter('A3:S3');
        
        return [
            1 => ['font' => ['bold' => true, 'size' => 14], 'alignment' => ['horizontal' => 'center']], // Title
            3 => ['font' => ['bold' => true], 'alignment' => ['horizontal' => 'center']], // Column headers
            'A3:S3' => ['fill' => ['fillType' => 'solid', 'color' => ['rgb' => 'E2EFDA']]], // Header background
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,  // # column
            'B' => 25, // Name
            'C' => 11, // Bureau
            'D' => 11, // Division
            'E' => 20, // Brand
            'F' => 30, // Processor
            'G' => 20, // Serial Number
            'H' => 10, // Year Acquired
            'I' => 15, // Type
            'J' => 10, // RAM
            'K' => 10, // Storage
            'L' => 15, // Operating System
            'M' => 6,  // O365
            'N' => 6,  // AV
            'O' => 12, // NinjaOne
            'P' => 12, // Domain
            'Q' => 12, // PMS Date
            'R' => 12, // Status
            'S' => 25, // End User Signature
        ];
    }
}