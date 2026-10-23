<?php

namespace App\Filament\Resources\IsspResource\Pages;

use App\Filament\Resources\IsspResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListIssps extends ListRecords
{
    protected static string $resource = IsspResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
