<?php
namespace App\Filament\Resources\IncidentResource\Pages;

use App\Filament\Resources\IncidentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateIncident extends CreateRecord
{
    protected static string $resource = IncidentResource::class;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ticket_type_id'] = 1; // Assuming 1 is the ID for Incident type
        
        // If subcategory is set, make sure priority is correct
        if (isset($data['ticket_subcategory_id'])) {
            $subcategory = \App\Models\TicketSubcategory::find($data['ticket_subcategory_id']);
            
            if ($subcategory && $subcategory->ticket_priority_id) {
                // Override the priority with the subcategory's priority
                $data['ticket_priority_id'] = $subcategory->ticket_priority_id;
                
                // Recalculate SLA based on the correct priority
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