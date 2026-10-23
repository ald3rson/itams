<?php

namespace App\Filament\Widgets;

use App\Models\Peripheral;
use Filament\Widgets\TableWidget;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Columns\Summarizers\Sum;
use Illuminate\Support\Facades\DB;
use Filament\Facades\Filament;

class PeripheralCountWidget extends TableWidget
{
    
    public static function canView(): bool
    {
        return !Filament::auth()->user()->hasRole('panel_user');
    }
    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    protected function getTableQuery(): Builder
    {
        return Peripheral::query()
            ->selectRaw('
                COALESCE(users.bureau, "-") as bureau,
                COALESCE(users.division, "-") as division,
                CONCAT(COALESCE(users.bureau, "-"), "-", COALESCE(users.division, "-")) as bureau_division,
                SUM(CASE 
                    WHEN types.name IN ("Desktop") 
                    THEN 1 ELSE 0 END) as desktop_count,
                SUM(CASE 
                    WHEN types.name IN ("Laptop") 
                    THEN 1 ELSE 0 END) as laptop_count,
                SUM(CASE WHEN types.name = "Printer" THEN 1 ELSE 0 END) as printer_count,
                SUM(CASE WHEN types.name NOT IN ("Desktop",
                    "Laptop", "Monitor", "Printer", "Scanner") THEN 1 ELSE 0 END) as other_peripheral_count,
                SUM(CASE WHEN osystems.name LIKE "%Windows 7%" THEN 1 ELSE 0 END) as windows_7_count,
                SUM(CASE WHEN osystems.name LIKE "%Windows 8%" OR osystems.name LIKE "%Windows 8.1%" THEN 1 ELSE 0 END) as windows_8_count,
                SUM(CASE WHEN osystems.name LIKE "%Windows 10%" THEN 1 ELSE 0 END) as windows_10_count,
                SUM(CASE WHEN osystems.name LIKE "%Windows 11%" THEN 1 ELSE 0 END) as windows_11_count,
                SUM(CASE WHEN osystems.name LIKE "%macOS%" THEN 1 ELSE 0 END) as macos_count,
                COUNT(*) as total_peripherals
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
            ->leftJoin('users', 'services.owner_id', '=', 'users.id')
            ->leftJoin('osystems', 'peripherals.osystem_id', '=', 'osystems.id')
            ->leftJoin('types', 'peripherals.type_id', '=', 'types.id')
            ->groupBy(
                DB::raw('COALESCE(users.bureau, "-")'),
                DB::raw('COALESCE(users.division, "-")'),
                DB::raw('CONCAT(COALESCE(users.bureau, "-"), "-", COALESCE(users.division, "-"))')
            );
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('bureau_division')
                ->sortable()
                ->label('Bureau-Division'),
            TextColumn::make('desktop_count')
                ->sortable()
                ->label('Desktops')
                ->summarize(Sum::make()),
            TextColumn::make('laptop_count')
                ->sortable()
                ->label('Laptops')
                ->summarize(Sum::make()),
            TextColumn::make('printer_count')
                ->sortable()
                ->label('Printers')
                ->summarize(Sum::make()),
            TextColumn::make('total_peripherals')
                ->sortable()
                ->label('Total Peripherals')
                ->summarize(Sum::make()),
            TextColumn::make('windows_7_count')
                ->sortable()
                ->label('Windows 7')
                ->summarize(Sum::make()),
            TextColumn::make('windows_8_count')
                ->sortable()
                ->label('Windows 8/8.1')
                ->summarize(Sum::make()),
            TextColumn::make('windows_10_count')
                ->sortable()
                ->label('Windows 10')
                ->summarize(Sum::make()),
            TextColumn::make('windows_11_count')
                ->sortable()
                ->label('Windows 11')
                ->summarize(Sum::make()),
            TextColumn::make('macos_count')
                ->sortable()
                ->label('macOS')
                ->summarize(Sum::make()),
        ];
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    public function getTableRecordKey(Model $record): string
    {
        return $record->bureau_division;
    }
}