<?php

namespace App\Filament\Resources\RcapacityResource\Pages;

use App\Filament\Resources\RcapacityResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageRcapacities extends ManageRecords
{
    protected static string $resource = RcapacityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
