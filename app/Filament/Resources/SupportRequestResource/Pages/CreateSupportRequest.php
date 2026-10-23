<?php
namespace App\Filament\Resources\SupportRequestResource\Pages;

use App\Filament\Resources\SupportRequestResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\Service;
use App\Enums\RelationType;

class CreateSupportRequest extends CreateRecord
{
    protected static string $resource = SupportRequestResource::class;
    protected $selectedPeripherals;

    public function getTitle(): string
    {
        return 'New IT Support';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Ensure peripheral_id is an array
        $selectedPeripherals = isset($data['peripheral_id']) ? (array)$data['peripheral_id'] : [];
        
        // Store for relationship syncing
        $this->selectedPeripherals = $selectedPeripherals;

        // Set basic data
        $data['created_by'] = auth()->id();
        $data['date'] = now();

        if (empty($selectedPeripherals)) {
            // No equipment selected, no service needed
            unset($data['peripheral_id']);
            return $data;
        }

        // If peripherals are selected, create services
        $firstPeripheralId = $selectedPeripherals[0];

        // Get the last service for first peripheral to find last owner
        $lastService = Service::where('peripheral_id', $firstPeripheralId)
            ->latest()
            ->first();
        
        $lastOwnerId = $lastService ? $lastService->owner_id : auth()->id();

        // Create initial service with last owner
        $service = Service::create([
            'created_by' => auth()->id(),
            'owner_id' => $lastOwnerId,
            'relation_type' => RelationType::SUPPORT_REQUEST,
            'peripheral_id' => $firstPeripheralId
        ]);

        // Create services for additional peripherals
        foreach (array_slice($selectedPeripherals, 1) as $peripheralId) {
            // Get last service for each additional peripheral
            $lastService = Service::where('peripheral_id', $peripheralId)
                ->latest()
                ->first();
            
            $lastOwnerId = $lastService ? $lastService->owner_id : auth()->id();

            Service::create([
                'created_by' => auth()->id(),
                'owner_id' => $lastOwnerId,
                'relation_type' => RelationType::SUPPORT_REQUEST,
                'peripheral_id' => $peripheralId
            ]);
        }

        // Set necessary data
        $data['service_id'] = $service->id;
        $data['peripheral_id'] = $firstPeripheralId;

        return $data;
    }

    protected function afterCreate(): void
    {
        if (!empty($this->selectedPeripherals)) {
            $this->record->peripherals()->sync($this->selectedPeripherals);
        }
    }
}