<?php

namespace App\Filament\Resources\ServiceRequestResource\Pages;

use App\Filament\Resources\ServiceRequestResource;
use Filament\Resources\Pages\CreateRecord;

class CreateServiceRequest extends CreateRecord
{
    protected static string $resource = ServiceRequestResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ticket_type_id'] = 2; // Assuming 2 is the ID for Service Request type
        
        // If subcategory is set, make sure priority is correct and calculate SLA
        if (isset($data['ticket_subcategory_id'])) {
            $subcategory = \App\Models\TicketSubcategory::find($data['ticket_subcategory_id']);
            if ($subcategory && $subcategory->ticket_priority_id) {
                // Set the priority from the subcategory
                $data['ticket_priority_id'] = $subcategory->ticket_priority_id;
                
                // Calculate SLA based on the priority
                $tempRecord = new \stdClass();
                static::getResource()::calculateSlaDeadlines($tempRecord, $subcategory->ticket_priority_id);
                
                // Set the calculated SLA values
                if (isset($tempRecord->sla_policy_id)) {
                    $data['sla_policy_id'] = $tempRecord->sla_policy_id;
                }
                if (isset($tempRecord->sla_response_deadline)) {
                    $data['sla_response_deadline'] = $tempRecord->sla_response_deadline;
                }
                if (isset($tempRecord->sla_resolution_deadline)) {
                    $data['sla_resolution_deadline'] = $tempRecord->sla_resolution_deadline;
                }
            } else {
                // If subcategory has no priority, use default priority (1)
                $data['ticket_priority_id'] = 1;
                
                // Calculate SLA for default priority
                $tempRecord = new \stdClass();
                static::getResource()::calculateSlaDeadlines($tempRecord, 1);
                
                // Set the calculated SLA values
                if (isset($tempRecord->sla_policy_id)) {
                    $data['sla_policy_id'] = $tempRecord->sla_policy_id;
                }
                if (isset($tempRecord->sla_response_deadline)) {
                    $data['sla_response_deadline'] = $tempRecord->sla_response_deadline;
                }
                if (isset($tempRecord->sla_resolution_deadline)) {
                    $data['sla_resolution_deadline'] = $tempRecord->sla_resolution_deadline;
                }
            }
        }
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        $ticket = $this->record;
        
        // Send notifications
        static::getResource()::sendTicketCreatedNotifications($ticket);
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}