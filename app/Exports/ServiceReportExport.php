<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\RelationType;

class ServiceReportExport implements FromQuery, WithHeadings, WithMapping
{
    protected Builder $query;
    protected $startDate;
    protected $endDate;
    protected $selectedRelationTypes;

    public function __construct(Builder $query, $startDate, $endDate, $selectedRelationTypes)
    {
        $this->query = $query;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->selectedRelationTypes = $selectedRelationTypes;
    }

    public function query()
    {
        // Add assignee to eager loading
        return $this->query->with(['user', 'peripheral', 'createdBy', 'assignee']);
    }

    protected function shouldIncludeSoftwareChecks(): bool
    {
        return in_array(RelationType::PMS->value, $this->selectedRelationTypes);
    }

    public function headings(): array
    {
        $baseHeadings = [
            'Job Order No.',
            'Date',
            'User',
            'Bureau',
            'Division',
            'Brand',
            'Peripheral SN',
            'Processor',
            'Year Acquired',
            'Type',
            'IP Address',
            'Problem',
        ];
        
        $softwareCheckHeadings = [
            'Windows Update',
            'Office 365',
            'Antivirus',
            'NinjaOne Agent',
        ];
        
        $finalHeadings = [
            'Service Type',
            'Status',
            'Technician',
        ];
        
        return $this->shouldIncludeSoftwareChecks()
            ? array_merge($baseHeadings, $softwareCheckHeadings, $finalHeadings)
            : array_merge($baseHeadings, $finalHeadings);
    }

    public function map($row): array
    {
        $brand = is_string($row->peripheral?->brand)
            ? $row->peripheral?->brand
            : (json_decode($row->peripheral?->brand, true)['name'] ?? 'N/A');
            
        $processor = is_string($row->peripheral?->processor)
            ? $row->peripheral?->processor
            : (json_decode($row->peripheral?->processor, true)['name'] ?? 'N/A');
            
        $type = is_string($row->peripheral?->type)
            ? $row->peripheral?->type
            : (json_decode($row->peripheral?->type, true)['name'] ?? 'N/A');
            
        $softwareChecks = $row->software_checks ?? [];
        
        // Handle relation_type - it should be cast as enum in the model
        $serviceType = 'N/A';
        if ($row->relation_type) {
            if ($row->relation_type === RelationType::TRANSFER) {
                $serviceType = "TRANSFER: " . ($row->transfer_status ?? 'N/A');
            } else {
                // relation_type should be a RelationType enum instance
                $serviceType = $row->relation_type->value ?? $row->relation_type;
            }
        }
        
        // Handle status safely
        $status = 'N/A';
        if ($row->relation_type !== null && $row->relation_type === RelationType::TRANSFER) {
            $status = "Transfer: " . ucfirst($row->transfer_status ?? 'N/A');
        } else {
            $status = ucfirst($row->status ?? 'N/A');
        }
        
        $ipConfig = $row->peripheral?->ip_config ?? 'N/A';
        if ($ipConfig === 'dhcp') {
            $ipConfig = 'DHCP';
        }
        
        // Determine the technician (assignee or creator)
        $technician = $row->assignee?->name ?? $row->createdBy?->name ?? 'N/A';
        
        // Add note if assigned to someone different than creator
        if ($row->assignee_id && $row->assignee_id !== $row->created_by) {
            $technician .= " (Created by: " . ($row->createdBy?->name ?? 'N/A') . ")";
        }
        
        $baseData = [
            $row->job_order_no,
            $row->created_at->toDateString(),
            $row->user?->name ?? 'N/A',
            $row->user?->bureau ?? 'N/A',
            $row->user?->division ?? 'N/A',
            $brand,
            $row->peripheral?->sn ?? 'N/A',
            $processor,
            $row->peripheral?->year_acquired ?? 'N/A',
            $type,
            $ipConfig,
            $row->problem ?? 'N/A',
        ];
        
        $softwareCheckData = [
            in_array('windows', $softwareChecks) ? 'Updated' : 'Not Checked',
            in_array('office365', $softwareChecks) ? 'Installed' : 'Not Checked',
            in_array('antivirus', $softwareChecks) ? 'Installed' : 'Not Checked',
            in_array('ninjaone', $softwareChecks) ? 'Installed' : 'Not Checked',
        ];
        
        $finalData = [
            $serviceType,
            $status,
            $technician,
        ];
        
        return $this->shouldIncludeSoftwareChecks()
            ? array_merge($baseData, $softwareCheckData, $finalData)
            : array_merge($baseData, $finalData);
    }
}