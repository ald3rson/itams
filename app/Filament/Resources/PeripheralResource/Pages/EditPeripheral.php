<?php

namespace App\Filament\Resources\PeripheralResource\Pages;

use App\Filament\Resources\PeripheralResource;
use App\Models\PeripheralEditRequest;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditPeripheral extends EditRecord
{
    protected static string $resource = PeripheralResource::class;

    public function getTitle(): string
    {
        return '';
    }

    protected function getFormActions(): array
    {
        if (auth()->user()->hasRole('panel_user')) {
            return [];
        }
        return parent::getFormActions();
    }

    protected function handleRecordUpdate($record, array $data): \Illuminate\Database\Eloquent\Model
    {
        $user = auth()->user();
        
        // If technician or ticket_admin, handle protected fields
        if ($user->hasRole(['technician', 'ticket_admin'])) {
            $protectedFields = [
                'computer_name', 
                'sn', 
                'endpoint_protection', 
                'patch', 
                'osystem_id', 
                'scapacity_id', 
                'processor_id', 
                'rcapacity_id', 
                'year_acquired', 
                'ip_config', 
                'domain'
            ];
            $requestsCreated = false;
            
            foreach ($protectedFields as $field) {
                if (isset($data[$field]) && $data[$field] !== $record->$field) {
                    // Create edit request
                    PeripheralEditRequest::create([
                        'peripheral_id' => $record->id,
                        'requested_by' => $user->id,
                        'field_name' => $field,
                        'old_value' => $this->getFieldDisplayValue($record, $field),
                        'new_value' => $this->getFieldDisplayValue((object)$data, $field, $data[$field]),
                    ]);
                    
                    unset($data[$field]); // Don't update directly
                    $requestsCreated = true;
                }
            }
            
            if ($requestsCreated) {
                Notification::make()
                    ->title('Edit request submitted for approval')
                    ->warning()
                    ->send();
            }
        }
        
        // Update remaining fields
        if (!empty($data)) {
            $record->update($data);
        }
        
        return $record;
    }

    private function getFieldDisplayValue($record, $field, $rawValue = null)
    {
        $value = $rawValue ?? $record->$field ?? '';
        
        // Convert relationship IDs to readable names
        return match($field) {
            'osystem_id' => $this->getRelationshipName('App\Models\Osystem', $value),
            'processor_id' => $this->getRelationshipName('App\Models\Processor', $value),
            'scapacity_id' => $this->getRelationshipName('App\Models\Scapacity', $value),
            'rcapacity_id' => $this->getRelationshipName('App\Models\Rcapacity', $value),
            default => (string)$value,
        };
    }

    private function getRelationshipName($model, $id)
    {
        if (!$id) return '';
        $instance = $model::find($id);
        return $instance?->name ?? $id;
    }
}