<?php

namespace App\Filament\Resources\TicketEscalationResource\Pages;

use App\Filament\Resources\TicketEscalationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTicketEscalation extends EditRecord
{
    protected static string $resource = TicketEscalationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
