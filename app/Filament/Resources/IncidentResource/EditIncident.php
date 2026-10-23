<?php

namespace App\Filament\Resources\IncidentResource\Pages;

use App\Filament\Resources\IncidentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditIncident extends EditRecord
{
    protected static string $resource = IncidentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Calculate SLA when loading an existing record
        if ($this->record && $this->record->ticket_priority_id) {
            IncidentResource::calculateSlaDeadlines($this->record, $this->record->ticket_priority_id);
            
            // Add the calculated values to the form data
            $data['sla_policy_id'] = $this->record->sla_policy_id;
            $data['sla_response_deadline'] = $this->record->sla_response_deadline;
            $data['sla_resolution_deadline'] = $this->record->sla_resolution_deadline;
        }
        
        return $data;
    }
}