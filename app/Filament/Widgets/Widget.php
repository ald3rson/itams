<?php

namespace App\Filament\Widgets;

use App\Models\Peripheral;
use App\Models\Service;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Filament\Facades\Filament;

class Widget extends BaseWidget
{
    protected static ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return !Filament::auth()->user()->hasRole('panel_user');
    }

    protected function getStats(): array
    {
        $peripheralStats = Peripheral::selectRaw('
            SUM(CASE 
                WHEN types.name IN ("Desktop") 
                THEN 1 ELSE 0 END) as desktop_count,
            SUM(CASE 
                WHEN types.name IN ("Laptop") 
                THEN 1 ELSE 0 END) as laptop_count,
            SUM(CASE 
                WHEN types.name IN ("Desktop", "Laptop") 
                THEN 1 ELSE 0 END) as total_computers
        ')
        ->joinSub(
            DB::table('services')
                ->select('peripheral_id', DB::raw('MAX(id) as max_id'))
                ->groupBy('peripheral_id'),
            'latest_services',
            'peripherals.id',
            '=',
            'latest_services.peripheral_id'
        )
        ->join('services', function ($join) {
            $join->on('services.id', '=', 'latest_services.max_id');
        })
        ->leftJoin('types', 'peripherals.type_id', '=', 'types.id')
        ->first();

        $openTickets = Service::where('status', 'open')->count();

        $openTicketsUrl = route('filament.admin.resources.peripherals.index', [
            'tableFilters' => [
                'hasOpenService' => [
                    'isActive' => true,
                ],
            ],
        ]);

        return [
            Stat::make('Total Computers', $peripheralStats->total_computers),
            Stat::make('Desktops', $peripheralStats->desktop_count),
            Stat::make('Laptops', $peripheralStats->laptop_count),
        ];
    }
}