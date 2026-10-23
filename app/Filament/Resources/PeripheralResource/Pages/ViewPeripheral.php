<?php

namespace App\Filament\Resources\PeripheralResource\Pages;

use App\Filament\Resources\PeripheralResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewPeripheral extends ViewRecord
{
    protected static string $resource = PeripheralResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
