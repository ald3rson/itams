<?php

namespace App\Filament\Resources\TicketEscalationResource\Pages;

use App\Filament\Resources\TicketEscalationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTicketEscalations extends ListRecords
{
    protected static string $resource = TicketEscalationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
