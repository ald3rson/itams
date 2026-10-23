<?php

namespace App\Filament\Resources\StockRequestItemResource\Pages;

use App\Filament\Resources\StockRequestItemResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStockRequestItem extends EditRecord
{
    protected static string $resource = StockRequestItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
