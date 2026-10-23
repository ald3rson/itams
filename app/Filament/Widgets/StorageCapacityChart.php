<?php
namespace App\Filament\Widgets;
use Filament\Widgets\ChartWidget;
use App\Models\Peripheral;
use Illuminate\Support\Facades\DB;
use Filament\Facades\Filament;

class StorageCapacityChart extends ChartWidget
{
    protected static ?string $heading = 'Storage Types Distribution';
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
            COALESCE(scapacities.name, "Unknown") as name,
            COUNT(*) as count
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
        ->leftJoin('scapacities', 'peripherals.scapacity_id', '=', 'scapacities.id')
        ->leftJoin('types', 'peripherals.type_id', '=', 'types.id')
        ->whereIn('types.name', ["Desktop", "Laptop"])
        ->groupBy('scapacities.name')
        ->get()
        ->pluck('count', 'name')
        ->toArray();

        $total = array_sum($data);

        // Generate a color palette
        $colors = $this->generateColors(count($data));

        return [
            'datasets' => [
                [
                    'data' => array_values($data),
                    'backgroundColor' => $colors,
                    'datalabels' => [
                        'color' => '#ffffff',
                        'formatter' => function ($value) use ($total) {
                            return $value > 0 ? round(($value / $total) * 100, 1) . '%' : '';
                        },
                    ],
                ],
            ],
            'labels' => array_keys($data),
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
        return 300; // Adjust this value as needed
    }

    private function generateColors(int $count): array
    {
        $colors = [
            'rgb(255, 99, 132)',
            'rgb(54, 162, 235)',
            'rgb(255, 205, 86)',
            'rgb(75, 192, 192)',
            'rgb(153, 102, 255)',
            'rgb(255, 159, 64)',
        ];

        // If we need more colors, generate them
        while (count($colors) < $count) {
            $colors[] = 'rgb(' . rand(0, 255) . ',' . rand(0, 255) . ',' . rand(0, 255) . ')';
        }

        return array_slice($colors, 0, $count);
    }
}