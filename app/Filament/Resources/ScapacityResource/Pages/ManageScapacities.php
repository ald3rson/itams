<?php

namespace App\Filament\Resources\ScapacityResource\Pages;

use App\Filament\Resources\ScapacityResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageScapacities extends ManageRecords
{
    protected static string $resource = ScapacityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
