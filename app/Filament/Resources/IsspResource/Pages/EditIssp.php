<?php

namespace App\Filament\Resources\IsspResource\Pages;

use App\Filament\Resources\IsspResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditIssp extends EditRecord
{
    protected static string $resource = IsspResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
