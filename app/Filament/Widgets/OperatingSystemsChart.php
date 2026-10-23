<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Peripheral;
use Illuminate\Support\Facades\DB;
use Filament\Facades\Filament;

class OperatingSystemsChart extends ChartWidget
{
    protected static ?string $heading = 'Operating Systems Usage';
    
    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return !Filament::auth()->user()->hasRole('panel_user');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $data = Peripheral::selectRaw('
            SUM(CASE WHEN osystems.name LIKE "%Windows 7%" THEN 1 ELSE 0 END) as windows_7_count,
            SUM(CASE WHEN osystems.name LIKE "%Windows 8%" OR osystems.name LIKE "%Windows 8.1%" THEN 1 ELSE 0 END) as windows_8_count,
            SUM(CASE WHEN osystems.name LIKE "%Windows 10%" THEN 1 ELSE 0 END) as windows_10_count,
            SUM(CASE WHEN osystems.name LIKE "%Windows 11%" THEN 1 ELSE 0 END) as windows_11_count,
            SUM(CASE WHEN osystems.name LIKE "%macOS%" THEN 1 ELSE 0 END) as macos_count,
            SUM(CASE WHEN osystems.name IS NULL OR (osystems.name NOT LIKE "%Windows%" AND osystems.name NOT LIKE "%macOS%") THEN 1 ELSE 0 END) as other_count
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
        ->leftJoin('osystems', 'peripherals.osystem_id', '=', 'osystems.id')
        ->leftJoin('types', 'peripherals.type_id', '=', 'types.id')
        ->whereIn('types.name', ["Desktop","Laptop"])
        ->first()
        ->toArray();

        $total = array_sum($data);

        $labels = [
            'Windows 7', 'Windows 8/8.1', 'Windows 10', 'Windows 11', 'macOS', 'Others'
        ];

        return [
            'datasets' => [
                [
                    'data' => array_values($data),
                    'backgroundColor' => [
                        'rgb(255, 99, 132)',
                        'rgb(54, 162, 235)',
                        'rgb(255, 205, 86)',
                        'rgb(75, 192, 192)',
                        'rgb(153, 102, 255)',
                        'rgb(255, 159, 64)',
                    ],
                    'datalabels' => [
                        'color' => '#ffffff',
                        'formatter' => function ($value) use ($total) {
                            return $value > 0 ? round(($value / $total) * 100, 1) . '%' : '';
                        },
                    ],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'right',
                ],
                'tooltip' => [
                    'enabled' => true,
                ],
                'datalabels' => [
                    'display' => true,
                    'color' => 'white',
                    'font' => [
                        'weight' => 'bold',
                    ],
                    'padding' => 6,
                ],
            ],
            'layout' => [
                'padding' => 20,
            ],
            'elements' => [
                'arc' => [
                    'borderWidth' => 0,
                ],
            ],
        ];
    }

    protected function getHeight(): int
    {
        return 300;
    }
}