<?php

namespace App\Filament\Resources\PMSScheduleResource\Pages;

use App\Filament\Resources\PMSScheduleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPMSSchedules extends ListRecords
{
    protected static string $resource = PMSScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}