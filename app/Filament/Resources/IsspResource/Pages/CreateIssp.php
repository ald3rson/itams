<?php

namespace App\Filament\Resources\IsspResource\Pages;

use App\Filament\Resources\IsspResource;
use Filament\Resources\Pages\CreateRecord;

class CreateIssp extends CreateRecord
{
    protected static string $resource = IsspResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}