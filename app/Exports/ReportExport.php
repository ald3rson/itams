<?php
namespace App\Exports;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Database\Eloquent\Builder;
class ReportExport implements FromQuery, WithHeadings, WithMapping
{
    protected Builder $query;
    protected $startDate;
    protected $endDate;
    protected $selectedBureau;
    
    public function __construct(Builder $query, $startDate, $endDate, $selectedBureau)
    {
        $this->query = $query;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->selectedBureau = $selectedBureau;
    }
    
    public function query()
    {
        return $this->query;
    }
    
    public function headings(): array
    {
        return [
            'User',
            'Bureau',
            'Division',
            'Peripheral Type',
            'Serial Number',
            'Brand',
            'Operating System',
            'IP Address',
        ];
    }
    
    public function map($row): array
    {
        // Format IP config for display
        $ipConfig = $row->peripheral?->ip_config ?? 'N/A';
        if ($ipConfig === 'dhcp') {
            $ipConfig = 'DHCP';
        }
        
        return [
            $row->user?->name ?? 'N/A',
            $row->user?->bureau ?? 'N/A',
            $row->user?->division ?? 'N/A',
            $row->peripheral?->type?->name ?? 'N/A',
            $row->peripheral?->sn ?? 'N/A',
            $row->peripheral?->brand?->name ?? 'N/A',
            $row->peripheral?->osystem?->name ?? 'N/A',
            $ipConfig,
        ];
    }
}