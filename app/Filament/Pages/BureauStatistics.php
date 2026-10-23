<?php
namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use App\Models\Peripheral;
use App\Models\Type;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Actions\ActionGroup;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BureauStatisticsExport;
use Illuminate\Support\Facades\DB;

class BureauStatistics extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $title = 'Statistics';

    public $isSubmitted = false;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Statistics';
    protected static string $view = 'filament.pages.bureau-statistics';
    protected static ?string $navigationGroup = 'Report Generation';

    protected static ?int $navigationSort = 7;

    public $selectedTypes = [];
    public $selectedStatuses = [];
    public $startDate = null;
    public $endDate = null;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_BureauStatistics');
    }

    protected static function isPanelUser(): bool
    {
        return auth()->check() && auth()->user()->hasRole('panel_user');
    }

    public function mount() 
    { 
        $this->form->fill(); 
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Filter Options')
                    ->schema([
                        Grid::make(5)
                            ->schema([
                                Select::make('selectedTypes')
                                    ->label('')
                                    ->multiple()
                                    ->options(Type::pluck('name', 'id'))
                                    ->searchable()
                                    ->placeholder('Select Types (e.g., Desktop, Monitor)')
                                    ->columnSpan(1),
                                Select::make('selectedStatuses')
                                    ->label('')
                                    ->multiple()
                                    ->options([
                                        'PMS' => 'PMS (Preventive Maintenance)',
                                        'RTS' => 'RTS (Return to Store)',
                                        'DOMAIN' => 'Domain (doe.gov.ph)',
                                        'SOPHOS' => 'Endpoint Protection (Sophos)',
                                    ])
                                    ->placeholder('Select Status Types')
                                    ->columnSpan(1),
                                DatePicker::make('startDate')
                                    ->label('')
                                    ->placeholder('Start Date')
                                    ->columnSpan(1),
                                DatePicker::make('endDate')
                                    ->label('')
                                    ->placeholder('End Date')
                                    ->columnSpan(1),
                                Actions::make([
                                    Actions\Action::make('search')
                                        ->label('Generate Report')
                                        ->submit('search')
                                        ->extraAttributes([
                                            'class' => 'w-full justify-center',
                                        ])
                                ])
                                ->columnSpan(1)
                            ])
                    ])
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('bureau')
                    ->label('Division-Bureau')
                    ->sortable()
                    ->formatStateUsing(fn ($record) => 
                        $record->bureau . ($record->division ? ' - ' . $record->division : '')
                    ),
                TextColumn::make('total_users')
                    ->label('Total Users')
                    ->sortable()
                    ->alignCenter()
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Sum::make()
                            ->label('Total')
                            ->numeric()
                    ]),
                TextColumn::make('total_computers')
                    ->label('Total Devices')
                    ->sortable()
                    ->alignCenter()
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Sum::make()
                            ->label('Total')
                            ->numeric()
                    ]),
                TextColumn::make('pms_count')
                    ->label('PMS Count')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('PMS', $this->selectedStatuses ?? []))
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Sum::make()
                            ->label('Total')
                            ->numeric()
                    ]),
                TextColumn::make('pms_percentage')
                    ->label('PMS %')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('PMS', $this->selectedStatuses ?? []))
                    ->formatStateUsing(fn ($state) => number_format($state, 1) . '%')
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Average::make()
                            ->label('Avg')
                            ->numeric(decimalPlaces: 1)
                            ->suffix('%')
                    ]),
                TextColumn::make('rts_count')
                    ->label('RTS Count')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('RTS', $this->selectedStatuses ?? []))
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Sum::make()
                            ->label('Total')
                            ->numeric()
                    ]),
                TextColumn::make('rts_percentage')
                    ->label('RTS %')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('RTS', $this->selectedStatuses ?? []))
                    ->formatStateUsing(fn ($state) => number_format($state, 1) . '%')
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Average::make()
                            ->label('Avg')
                            ->numeric(decimalPlaces: 1)
                            ->suffix('%')
                    ]),
                TextColumn::make('domain_count')
                    ->label('Domain Count')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('DOMAIN', $this->selectedStatuses ?? []))
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Sum::make()
                            ->label('Total')
                            ->numeric()
                    ]),
                TextColumn::make('domain_percentage')
                    ->label('Domain %')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('DOMAIN', $this->selectedStatuses ?? []))
                    ->formatStateUsing(fn ($state) => number_format($state, 1) . '%')
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Average::make()
                            ->label('Avg')
                            ->numeric(decimalPlaces: 1)
                            ->suffix('%')
                    ]),
                TextColumn::make('sophos_count')
                    ->label('Sophos Count')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('SOPHOS', $this->selectedStatuses ?? []))
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Sum::make()
                            ->label('Total')
                            ->numeric()
                    ]),
                TextColumn::make('sophos_percentage')
                    ->label('Sophos %')
                    ->sortable()
                    ->alignCenter()
                    ->visible(fn () => in_array('SOPHOS', $this->selectedStatuses ?? []))
                    ->formatStateUsing(fn ($state) => number_format($state, 1) . '%')
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Average::make()
                            ->label('Avg')
                            ->numeric(decimalPlaces: 1)
                            ->suffix('%')
                    ]),
            ])
            ->defaultSort('bureau', 'asc')
            ->headerActions([
                ActionGroup::make([
                    TableAction::make('excel')
                        ->label('Excel Export')
                        ->icon('heroicon-m-table-cells')
                        ->action('generateExcel')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                ])
                ->label('Export')
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('gray')
                ->size('sm')
            ])
            ->paginated(false);
    }

    public function getTableQuery(): Builder
    {
        if (!$this->isSubmitted) {
            return \App\Models\User::query()->whereRaw('1 = 0');
        }

        // Create a base query that includes all bureaus
        $bureauQuery = DB::table('users')
            ->select([
                'users.bureau',
                'users.division',
                DB::raw('COUNT(DISTINCT users.id) as total_users')
            ])
            ->whereNotNull('users.bureau')
            ->where('users.bureau', '!=', '')
            ->where('users.bureau', '!=', 'Multibiz')
            ->where('users.bureau', '!=', 'EMPC')
            ->groupBy('users.bureau', 'users.division');

        // Build the main query with left joins to preserve all bureaus
        return \App\Models\User::query()
            ->select([
                DB::raw('ROW_NUMBER() OVER (ORDER BY bureau_stats.bureau) as id'),
                'bureau_stats.bureau',
                'bureau_stats.division',
                'bureau_stats.total_users',
                DB::raw('COALESCE(device_stats.total_devices, 0) - COALESCE(device_stats.rts_count, 0) as total_computers'),
                DB::raw('COALESCE(device_stats.pms_count, 0) as pms_count'),
                DB::raw('CASE 
                    WHEN COALESCE(device_stats.total_devices, 0) - COALESCE(device_stats.rts_count, 0) > 0 
                    THEN (COALESCE(device_stats.pms_count, 0) * 100.0 / (device_stats.total_devices - COALESCE(device_stats.rts_count, 0))) 
                    ELSE 0 
                END as pms_percentage'),
                DB::raw('COALESCE(device_stats.rts_count, 0) as rts_count'),
                DB::raw('CASE 
                    WHEN COALESCE(device_stats.total_devices, 0) > 0 
                    THEN (COALESCE(device_stats.rts_count, 0) * 100.0 / device_stats.total_devices) 
                    ELSE 0 
                END as rts_percentage'),
                DB::raw('COALESCE(device_stats.domain_count, 0) as domain_count'),
                DB::raw('CASE 
                    WHEN COALESCE(device_stats.total_devices, 0) - COALESCE(device_stats.rts_count, 0) > 0 
                    THEN (COALESCE(device_stats.domain_count, 0) * 100.0 / (device_stats.total_devices - COALESCE(device_stats.rts_count, 0))) 
                    ELSE 0 
                END as domain_percentage'),
                DB::raw('COALESCE(device_stats.sophos_count, 0) as sophos_count'),
                DB::raw('CASE 
                    WHEN COALESCE(device_stats.total_devices, 0) - COALESCE(device_stats.rts_count, 0) > 0 
                    THEN (COALESCE(device_stats.sophos_count, 0) * 100.0 / (device_stats.total_devices - COALESCE(device_stats.rts_count, 0))) 
                    ELSE 0 
                END as sophos_percentage')
            ])
            ->fromSub($bureauQuery, 'bureau_stats')
            ->leftJoinSub($this->getDeviceStatsQuery(), 'device_stats', function ($join) {
                $join->on('bureau_stats.bureau', '=', 'device_stats.bureau')
                    ->on(DB::raw('COALESCE(bureau_stats.division, "")'), '=', DB::raw('COALESCE(device_stats.division, "")'));
            })
            ->orderBy('bureau_stats.bureau');
    }

    private function getDeviceStatsQuery()
    {
        // First, get the latest service record for each peripheral per user
        $latestServices = DB::table('services')
            ->select([
                'peripheral_id',
                'owner_id',
                DB::raw('MAX(created_at) as latest_created_at')
            ])
            ->groupBy('peripheral_id', 'owner_id');

        $query = DB::table('users')
            ->select([
                'users.bureau',
                'users.division',
                DB::raw('COUNT(DISTINCT peripherals.id) as total_devices'),
                DB::raw('COUNT(DISTINCT CASE 
                    WHEN latest_service.relation_type = "PMS"' . 
                    $this->getDateRangeCondition() . 
                    ' THEN peripherals.id 
                    END) as pms_count'),
                DB::raw('COUNT(DISTINCT CASE 
                    WHEN latest_service.rts_status IS NOT NULL AND latest_service.rts_status != ""' . 
                    $this->getDateRangeCondition() . 
                    ' THEN peripherals.id 
                    END) as rts_count'),
                // Exclude RTS devices from domain count - only count active devices with doe.gov.ph domain
                DB::raw('COUNT(DISTINCT CASE 
                    WHEN peripherals.domain = "doe.gov.ph" 
                    AND (latest_service.rts_status IS NULL OR latest_service.rts_status = "") 
                    THEN peripherals.id 
                    END) as domain_count'),
                // Count devices with Sophos endpoint protection (excluding RTS devices)
                DB::raw('COUNT(DISTINCT CASE 
                    WHEN LOWER(peripherals.endpoint_protection) = "sophos" 
                    AND (latest_service.rts_status IS NULL OR latest_service.rts_status = "") 
                    THEN peripherals.id 
                    END) as sophos_count')
            ])
            ->joinSub($latestServices, 'latest_services', function($join) {
                $join->on('latest_services.owner_id', '=', 'users.id');
            })
            ->join('services as latest_service', function($join) {
                $join->on('latest_service.peripheral_id', '=', 'latest_services.peripheral_id')
                    ->on('latest_service.owner_id', '=', 'latest_services.owner_id')
                    ->on('latest_service.created_at', '=', 'latest_services.latest_created_at');
            })
            ->join('peripherals', 'peripherals.id', '=', 'latest_service.peripheral_id')
            ->whereNotNull('users.bureau')
            ->where('users.bureau', '!=', '')
            ->where('users.bureau', '!=', 'EMPC')
            ->where('users.bureau', '!=', 'Multibiz');

        // Apply device type filter if selected
        if (!empty($this->selectedTypes)) {
            $query->whereIn('peripherals.type_id', $this->selectedTypes);
        }
        
        return $query->groupBy('users.bureau', 'users.division'); 
    }

    private function getDateRangeCondition(): string
    {
        $conditions = [];
        
        if (!empty($this->startDate)) {
            $conditions[] = 'DATE(latest_service.created_at) >= "' . $this->startDate . '"';
        }
        
        if (!empty($this->endDate)) {
            $conditions[] = 'DATE(latest_service.created_at) <= "' . $this->endDate . '"';
        }
        
        if (!empty($conditions)) {
            return ' AND ' . implode(' AND ', $conditions);
        }
        
        return '';
    }

    public function getTableRecordKey($record): string
    {
        return ($record->division ?? 'no-division') . '-' . ($record->bureau ?? $record->id ?? uniqid());
    }

    public function search()
    {
        $data = $this->form->getState();
        $this->selectedTypes = $data['selectedTypes'] ?? [];
        $this->selectedStatuses = $data['selectedStatuses'] ?? [];
        $this->startDate = $data['startDate'] ?? null;
        $this->endDate = $data['endDate'] ?? null;
        $this->isSubmitted = true;
        
        // Validate that at least one status is selected
        if (empty($this->selectedStatuses)) {
            $this->addError('selectedStatuses', 'Please select at least one status type (PMS, RTS, Domain, or Sophos).');
            return;
        }

        // Validate date range
        if (!empty($this->startDate) && !empty($this->endDate)) {
            if ($this->startDate > $this->endDate) {
                $this->addError('endDate', 'End date must be after start date.');
                return;
            }
        }
        
        // Refresh the table data
        $this->table->query($this->getTableQuery());
    }

    public function generateExcel()
    {
        $query = $this->getTableQuery();
        $data = $query->get();
        
        // Get the selected type names
        $selectedTypeNames = '';
        if (!empty($this->selectedTypes)) {
            $selectedTypeNames = Type::whereIn('id', $this->selectedTypes)->pluck('name')->join(', ');
        }
        
        $selectedStatusNames = implode(', ', $this->selectedStatuses);
        
        // Build date range filter description
        $dateRangeFilter = 'All Dates';
        if (!empty($this->startDate) || !empty($this->endDate)) {
            $dateRangeFilter = 'Date Range: ';
            if (!empty($this->startDate) && !empty($this->endDate)) {
                $dateRangeFilter .= "{$this->startDate} to {$this->endDate}";
            } elseif (!empty($this->startDate)) {
                $dateRangeFilter .= "From {$this->startDate}";
            } elseif (!empty($this->endDate)) {
                $dateRangeFilter .= "Until {$this->endDate}";
            }
        }
        
        return Excel::download(new BureauStatisticsExport(
            data: $data,
            selectedTypes: $selectedTypeNames,
            selectedStatuses: $selectedStatusNames . " ({$dateRangeFilter})"
        ), 'bureau-statistics-report.xlsx');
    }
}