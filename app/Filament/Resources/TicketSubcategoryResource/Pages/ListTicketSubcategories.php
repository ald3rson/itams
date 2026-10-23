<?php

namespace App\Filament\Resources\TicketSubcategoryResource\Pages;

use App\Filament\Resources\TicketSubcategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTicketSubcategories extends ListRecords
{
    protected static string $resource = TicketSubcategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
