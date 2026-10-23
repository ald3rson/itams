<?php

namespace App\Filament\Resources\StockResource\Pages;

use App\Filament\Resources\StockResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditStock extends EditRecord
{
    protected static string $resource = StockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $bulkSerials = $this->data['bulk_serial_numbers'] ?? '';
        
        if (!empty($bulkSerials)) {
            // Only delete serial numbers that are NOT in use
            $this->record->serialNumbers()->where('is_used', false)->delete();
            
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
                            'is_used' => false
                        ]);
                        $added++;
                    }
                }
            }
            
            // Update quantity to match total serial numbers (including previously used ones)
            $totalSerialNumbers = $this->record->serialNumbers()->count();
            $this->record->update([
                'quantity' => $totalSerialNumbers
            ]);
            
            // Show notifications
            if ($added > 0) {
                Notification::make()
                    ->success()
                    ->title('Serial Numbers Updated')
                    ->body("{$added} new serial number(s) added. Total quantity updated to {$totalSerialNumbers}.")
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