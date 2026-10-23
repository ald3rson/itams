<?php

namespace App\Filament\Resources\StockResource\Pages;

use App\Filament\Resources\StockResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateStock extends CreateRecord
{
    protected static string $resource = StockResource::class;

    protected function afterCreate(): void
    {
        $bulkSerials = $this->data['bulk_serial_numbers'] ?? '';
        
        if (!empty($bulkSerials)) {
            $serialNumbers = array_filter(
                array_map('trim', explode("\n", $bulkSerials))
            );
            
            $duplicates = [];
            $added = 0;
            
            foreach ($serialNumbers as $serial) {
                if (!empty($serial)) {
                    // Check if serial number already exists
                    $exists = \App\Models\StockSerialNumber::where('serial_number', $serial)->exists();
                    
                    if ($exists) {
                        $duplicates[] = $serial;
                    } else {
                        $this->record->serialNumbers()->create([
                            'serial_number' => $serial,
                            'is_used' => false,
                        ]);
                        $added++;
                    }
                }
            }
            
            // Auto-update quantity based on successfully added serial numbers
            $this->record->update([
                'quantity' => $added
            ]);
            
            // Show notifications
            if ($added > 0) {
                Notification::make()
                    ->success()
                    ->title('Serial Numbers Added')
                    ->body("{$added} serial number(s) added successfully.")
                    ->send();
            }
            
            if (count($duplicates) > 0) {
                Notification::make()
                    ->warning()
                    ->title('Duplicate Serial Numbers Skipped')
                    ->body('The following serial numbers already exist and were skipped: ' . implode(', ', $duplicates))
                    ->persistent()
                    ->send();
            }
        }
    }
}