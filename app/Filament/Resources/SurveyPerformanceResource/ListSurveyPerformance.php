<?php

namespace App\Filament\Resources\SurveyPerformanceResource\Pages;

use App\Filament\Resources\SurveyPerformanceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSurveyPerformance extends ListRecords
{
    protected static string $resource = SurveyPerformanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No actions needed for this list
        ];
    }
}