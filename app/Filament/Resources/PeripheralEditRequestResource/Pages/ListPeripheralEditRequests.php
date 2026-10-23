<?php

namespace App\Filament\Resources\PeripheralEditRequestResource\Pages;
use App\Filament\Resources\PeripheralEditRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListPeripheralEditRequests extends ListRecords
{
    protected static string $resource = PeripheralEditRequestResource::class;
    
    protected function getHeaderActions(): array
    {
        return [
            // Remove CreateAction since requests are created automatically
        ];
    }
}