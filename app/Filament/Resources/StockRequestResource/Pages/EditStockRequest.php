<?php

namespace App\Filament\Resources\StockRequestResource\Pages;

use App\Filament\Resources\StockRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Models\StockSerialNumber;

class EditStockRequest extends EditRecord
{
    protected static string $resource = StockRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function () {
                    // Release serial numbers BEFORE the request is deleted
                    foreach ($this->record->items as $item) {
                        if ($item->serial_number_id) {
                            StockSerialNumber::where('id', $item->serial_number_id)
                                ->update(['is_used' => false]);
                        }
                    }
                }),
        ];
    }

    public function getTitle(): string
    {
        return 'Edit Request';
    }

    protected function afterSave(): void
    {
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