<?php
namespace App\Filament\Resources\SupportRequestResource\Pages;

use App\Filament\Resources\SupportRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Models\Service;
use App\Enums\RelationType;

class EditSupportRequest extends EditRecord
{
    protected static string $resource = SupportRequestResource::class;
    protected $selectedPeripherals;

    public function getTitle(): string
    {
        return 'Edit IT Support';
    }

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
        $data['peripheral_id'] = $this->record->peripherals()
            ->select('peripherals.id')
            ->pluck('peripherals.id')
            ->toArray();
        
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $selectedPeripherals = isset($data['peripheral_id']) ? (array)$data['peripheral_id'] : [];
        
        // Store for relationship syncing
        $this->selectedPeripherals = $selectedPeripherals;

        if (empty($selectedPeripherals)) {
            // No equipment selected, unset peripheral_id
            unset($data['peripheral_id']);
            return $data;
        }

        // Set peripheral_id to first selected peripheral if equipment is selected
        $data['peripheral_id'] = $selectedPeripherals[0];
        
        return $data;
    }

    protected function afterSave(): void
    {
        // Sync peripherals, which will remove all if empty
        $this->record->peripherals()->sync($this->selectedPeripherals ?? []);
    }
}