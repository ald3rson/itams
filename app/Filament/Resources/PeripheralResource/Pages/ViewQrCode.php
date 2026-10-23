<?php

namespace App\Filament\Resources\PeripheralResource\Pages;

use App\Filament\Resources\PeripheralResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewQrCode extends ViewRecord
{
    protected static string $resource = PeripheralResource::class;

    protected static string $view = 'filament.resources.peripheral-resource.pages.view-qr-code';

    public function getBreadcrumb(): string
    {
        return '';
    }
}
