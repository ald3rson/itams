<?php

namespace App\Filament\Resources\OsystemResource\Pages;

use App\Filament\Resources\OsystemResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageOsystems extends ManageRecords
{
    protected static string $resource = OsystemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
