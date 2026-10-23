<?php

namespace App\Filament\Resources\SlaSettingsResource\Pages;

use App\Filament\Resources\SlaSettingsResource;
use App\Models\SlaSettings;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSlaSettings extends EditRecord
{
    protected static string $resource = SlaSettingsResource::class;

    public function mount(int | string $record = null): void
    {
        // Always get the singleton settings instance
        $this->record = SlaSettings::getSettings();
        
        // Ensure boolean values are set properly
        $this->form->fill([
            'auto_assign_sla' => $this->record->auto_assign_sla ?? false,
            'send_sla_notifications' => $this->record->send_sla_notifications ?? false,
            'exclude_weekends' => $this->record->exclude_weekends ?? false,
            'exclude_holidays' => $this->record->exclude_holidays ?? false,
            'use_business_hours' => $this->record->use_business_hours ?? false,
            'notification_threshold_hours' => $this->record->notification_threshold_hours ?? 1,
            'business_start_time' => $this->record->business_start_time ?? '08:00:00',
            'business_end_time' => $this->record->business_end_time ?? '17:00:00',
            'business_days' => $this->record->business_days ?? [1, 2, 3, 4, 5],
        ]);
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Ensure boolean values are not null
        $data['auto_assign_sla'] = $data['auto_assign_sla'] ?? false;
        $data['send_sla_notifications'] = $data['send_sla_notifications'] ?? false;
        $data['exclude_weekends'] = $data['exclude_weekends'] ?? false;
        $data['exclude_holidays'] = $data['exclude_holidays'] ?? false;
        $data['use_business_hours'] = $data['use_business_hours'] ?? false;
        
        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}