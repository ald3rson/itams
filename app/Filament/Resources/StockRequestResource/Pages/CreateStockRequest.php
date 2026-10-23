<?php

namespace App\Filament\Resources\StockRequestResource\Pages;

use App\Filament\Resources\StockRequestResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use App\Models\StockSerialNumber;

class CreateStockRequest extends CreateRecord
{
    protected static string $resource = StockRequestResource::class;

    public function getTitle(): string
    {
        return 'New IT Supply Request';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        // If status is approved, mark serial numbers as used
        if ($this->record->status === 'approved') {
            foreach ($this->record->items as $item) {
                if ($item->serial_number_id) {
                    StockSerialNumber::where('id', $item->serial_number_id)
                        ->update(['is_used' => true]);
                }
            }
        }
    }
}