<?php
namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use App\Models\Peripheral;
use App\Models\Brand;
use App\Models\Processor;
use App\Models\Osystem;
use App\Models\Rcapacity;
use App\Models\Type;
use App\Models\Issp;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Filters\SelectFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TypeReportExport;
use App\Exports\TypeReportPMSExport;
use Filament\Tables\Actions\ActionGroup;

class SearchByType extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public $isSubmitted = false;

    protected static ?string $navigationIcon = 'heroicon-o-document-magnifying-glass';
    protected static ?string $navigationLabel = 'Type Report';
    protected static string $view = 'filament.pages.search-by-type';
    protected static ?string $navigationGroup = 'Report Generation';

    protected static ?int $navigationSort = 6;

    public $selectedTypes = [];

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_SearchByType');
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
                Section::make('Search')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('selectedTypes')
                                    ->label('')
                                    ->multiple()
                                    ->options(Type::pluck('name', 'id'))
                                    ->searchable()
                                    ->placeholder('Select Types'),
                                Actions::make([
                                    Actions\Action::make('search')
                                        ->label('Search')
                                        ->submit('search')
                                        ->extraAttributes([
                                            'class' => 'w-full justify-center',
                                        ])
                                ])
                            ])
                    ])
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('name')
                ->getStateUsing(function ($record) {
                    if ($record->user_id) {
                        $user = \App\Models\User::find($record->user_id);
                        return $user ? $user->name : 'N/A';
                    }
                    return 'N/A';
                })
                ->sortable(),
                TextColumn::make('bureau')->sortable(),
                TextColumn::make('division')->sortable(),
                TextColumn::make('brand_name')->label('Brand')->sortable(),
                TextColumn::make('processor_name')->label('Processor')->sortable(),
                TextColumn::make('sn')->label('Serial Number')->searchable(),
                TextColumn::make('year_acquired')->label('Year Acquired')->sortable(),
                TextColumn::make('computer_type')->label('Type')->sortable(),
                TextColumn::make('os_name')->label('Operating System')->sortable(),
                TextColumn::make('ram_name')->label('RAM')->sortable(),
              //  TextColumn::make('issp_name')->label('ISSP')->sortable(),
                TextColumn::make('rts_status')->label('RTS')
                    ->formatStateUsing(function ($state) {
                        if (!empty($state)) {
                            return 'Yes';
                        }
                        return 'No';
                    })
                    ->badge()
                    ->color(fn ($state) => !empty($state) ? 'success' : 'gray'),
            ])
            ->defaultSort('computer_type', 'asc')
            ->headerActions([
                ActionGroup::make([
                    TableAction::make('pdf')
                        ->label('PDF')
                        ->icon('heroicon-m-document')
                        ->action('generatePdf')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                    TableAction::make('excel')
                        ->label('Excel')
                        ->icon('heroicon-m-table-cells')
                        ->action('generateExcel')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                    TableAction::make('excelPMS')
                        ->label('Excel (PMS)')
                        ->icon('heroicon-m-clipboard-document-check')
                        ->action('generateExcelPMS')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                ])
                ->label('Export')
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('gray')
                ->size('sm')
            ])
            ->filters([
                SelectFilter::make('bureau')
                    ->multiple()
                    ->preload()
                    ->options(function () {
                        return \DB::table('users')
                            ->select('bureau')
                            ->distinct()
                            ->whereNotNull('bureau')
                            ->pluck('bureau', 'bureau')
                            ->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereIn('users.bureau', $data['values']);
                        }
                    }),
                SelectFilter::make('brand')
                    ->multiple()
                    ->preload()
                    ->options(function () {
                        return Brand::pluck('name', 'name')->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereIn('brands.name', $data['values']);
                        }
                    }),
                SelectFilter::make('operating_system')
                    ->multiple()
                    ->preload()
                    ->options(function () {
                        return Osystem::pluck('name', 'name')->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereIn('osystems.name', $data['values']);
                        }
                    }),
                SelectFilter::make('year_acquired')
                    ->multiple()
                    ->preload()
                    ->options(function () {
                        return \DB::table('peripherals')
                            ->select('year_acquired')
                            ->distinct()
                            ->whereNotNull('year_acquired')
                            ->orderBy('year_acquired', 'desc')
                            ->pluck('year_acquired', 'year_acquired')
                            ->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereIn('peripherals.year_acquired', $data['values']);
                        }
                    }),
                SelectFilter::make('issp')
                    ->label('ISSP')
                    ->multiple()
                    ->preload()
                    ->options(function () {
                        return Issp::orderBy('name')->pluck('name', 'name')->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereIn('issps.name', $data['values']);
                        }
                    }),
                SelectFilter::make('rts_status')
                    ->label('RTS Status')
                    ->options([
                        'RTS' => 'RTS',
                        'NOT_RTS' => 'Not RTS',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'] ?? null,
                            function (Builder $query, $value): Builder {
                                if ($value === 'RTS') {
                                    return $query->whereNotNull('services.rts_status')
                                                ->where('services.rts_status', '!=', '');
                                } elseif ($value === 'NOT_RTS') {
                                    return $query->where(function ($q) {
                                        $q->whereNull('services.rts_status')
                                          ->orWhere('services.rts_status', '');
                                    });
                                }
                                return $query;
                            }
                        );
                    }),
            ]);
    }

    public function generateExcel()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        
        // Get the selected type names
        $selectedTypeNames = '';
        if (!empty($this->selectedTypes)) {
            $selectedTypeNames = Type::whereIn('id', $this->selectedTypes)->pluck('name')->join(', ');
        }
        
        return Excel::download(new TypeReportExport(
            query: $query,
            startDate: null,
            endDate: null,
            selectedTypes: $selectedTypeNames
        ), 'type-report.xlsx');
    }

    public function generateExcelPMS()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        
        // Get the selected type names
        $selectedTypeNames = '';
        if (!empty($this->selectedTypes)) {
            $selectedTypeNames = Type::whereIn('id', $this->selectedTypes)->pluck('name')->join(', ');
        }
        
        return Excel::download(new TypeReportPMSExport(
            query: $query,
            startDate: null,
            endDate: null,
            selectedTypes: $selectedTypeNames
        ), 'pms-type-report.xlsx');
    }

    public function getTableQuery(): Builder
    {
        if (!$this->isSubmitted) {
            return Peripheral::query()->whereRaw('1 = 0');
        }

        // First, create a subquery to get the latest service ID for each peripheral
        $latestServices = \DB::table('services')
            ->select('peripheral_id', \DB::raw('MAX(id) as latest_service_id'))
            ->groupBy('peripheral_id');

        $query = Peripheral::query()
            ->select([
                'peripherals.id',
                'users.bureau',
                'users.id as user_id',
                'users.division', 
                \DB::raw('COALESCE(brands.name, "N/A") AS brand_name'),
                \DB::raw('COALESCE(processors.name, "N/A") AS processor_name'),
                'peripherals.sn',
                'types.name AS computer_type', // This creates the computer_type column
                'peripherals.year_acquired',
                \DB::raw('COALESCE(osystems.name, "N/A") AS os_name'),
                \DB::raw('COALESCE(rcapacities.name, "N/A") AS ram_name'),
                \DB::raw('COALESCE(scapacities.name, "N/A") AS storage_name'),
                \DB::raw('COALESCE(peripherals.domain, "") AS domain'),
                \DB::raw('COALESCE(issps.name, "N/A") AS issp_name'),
                'services.rts_status AS rts_status'
            ])
            ->joinSub($latestServices, 'latest_services', function ($join) {
                $join->on('peripherals.id', '=', 'latest_services.peripheral_id');
            })
            ->join('services', function ($join) {
                $join->on('services.id', '=', 'latest_services.latest_service_id');
            })
            ->leftJoin('users', 'services.owner_id', '=', 'users.id')
            ->leftJoin('brands', 'peripherals.brand_id', '=', 'brands.id')
            ->leftJoin('processors', 'peripherals.processor_id', '=', 'processors.id')
            ->leftJoin('osystems', 'peripherals.osystem_id', '=', 'osystems.id')
            ->leftJoin('rcapacities', 'peripherals.rcapacity_id', '=', 'rcapacities.id')
            ->leftJoin('scapacities', 'peripherals.scapacity_id', '=', 'scapacities.id')
            ->leftJoin('issps', 'peripherals.issp_id', '=', 'issps.id')
            ->join('types', 'peripherals.type_id', '=', 'types.id');

        if (!empty($this->selectedTypes)) {
            $query->whereIn('types.id', $this->selectedTypes);
        }
            
        return $query->orderBy('users.bureau')
            ->orderBy('users.division')
            ->orderBy('types.name');
    }

    public function search()
    {
        $data = $this->form->getState();
        $this->selectedTypes = $data['selectedTypes'] ?? [];
        $this->isSubmitted = true;
        
        // Refresh the table data
        $this->table->query($this->getTableQuery());
    }

    public function generatePdf()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        $data = $query->get();
    
        $selectedTypeNames = '';
        if (!empty($this->selectedTypes)) {
            $selectedTypeNames = Type::whereIn('id', $this->selectedTypes)->pluck('name')->join(', ');
        }
    
        $pdf = Pdf::loadView('pdfs.type-report', [
            'data' => $data,
            'startDate' => null,
            'endDate' => null,
            'selectedTypes' => $selectedTypeNames,
            'startingNumber' => 1,
        ])->setPaper('a4', 'landscape')
        ->setOption('margin-top', 10)
        ->setOption('margin-right', 10)
        ->setOption('margin-bottom', 10)
        ->setOption('margin-left', 10);
    
        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'type-report.pdf');
    }

    protected function applyFiltersAndSorting($query)
    {
        // Apply any active filters
        foreach ($this->table->getFilters() as $filter) {
            $state = $filter->getState();
            
            // Handle different filter state structures
            if ($state) {
                // For multiple select filters (bureau, brand, etc.)
                if (!empty($state['values'])) {
                    $filter->apply($query, $state);
                }
                // For single select filters (RTS status)
                elseif (!empty($state['value'])) {
                    $filter->apply($query, $state);
                }
            }
        }

        // Apply current sorting
        if ($this->table->getSortColumn()) {
            $query->orderBy($this->table->getSortColumn(), $this->table->getSortDirection());
        }
    }
}