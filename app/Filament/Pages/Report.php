<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use App\Models\User;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Tables\Actions\Action as TableAction;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReportExport;
use Filament\Tables\Actions\ActionGroup;


class Report extends Page implements HasForms, HasTable, HasActions
{
    use InteractsWithForms;
    use InteractsWithTable;
    use InteractsWithActions;

    public $isSubmitted = false;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Division Report';
    protected static string $view = 'filament.pages.report';

    protected static ?string $navigationGroup = 'Report Generation';
    
    protected static ?int $navigationSort = 4;  

    public $startDate, $endDate, $selectedBureau;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_Report');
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
        $placeholder = auth()->user()->hasRole('panel_user') ? 'Search Serial Number' : 'Search';
    
        return $form
            ->schema([
                Section::make('Search')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                DatePicker::make('startDate')
                                    ->label('')
                                    ->placeholder('Start Date')
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar')
                                    ->default(Carbon::now()),
                                DatePicker::make('endDate')
                                    ->label('')
                                    ->placeholder('End Date')
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar')
                                    ->default(Carbon::now()),
                                Select::make('selectedBureau')
                                    ->label('')
                                    ->placeholder($placeholder)
                                    ->searchable()
                                    ->getSearchResultsUsing(function (string $search) {
                                        return $this->getSearchResults($search);
                                    })
                                    ->required(),
                                Actions::make([
                                    Actions\Action::make('submit')
                                        ->label('Submit')
                                        ->submit('submit')
                                        ->extraAttributes([
                                            'class' => 'w-full justify-center',
                                        ])
                                ])
                            ])
                    ])
            ]);
    }

    protected function getSearchResults(string $search): array
    {
        if (empty($search)) {
            return [];
        }
    
        $results = collect();
    
        if (auth()->user()->hasRole('panel_user')) {
            // For panel users, only show their own peripherals' serial numbers
            $results = $results->merge(Service::where('owner_id', auth()->id())
                ->whereHas('peripheral', function ($query) use ($search) {
                    $query->where('sn', 'like', "%{$search}%");
                })
                ->with('peripheral')
                ->get()
                ->pluck('peripheral.sn', 'peripheral.sn'));
        } else {
            // For other users, keep the existing search options
            $results = $results->merge(User::where('bureau', 'like', "%{$search}%")->pluck('bureau', 'bureau'));
            $results = $results->merge(User::where('name', 'like', "%{$search}%")->pluck('name', 'name'));
            $results = $results->merge(User::where('division', 'like', "%{$search}%")->pluck('division', 'division'));
            $results = $results->merge(Service::whereHas('peripheral', function ($query) use ($search) {
                $query->where('sn', 'like', "%{$search}%");
            })->with('peripheral')->get()->pluck('peripheral.sn', 'peripheral.sn'));
            $results = $results->merge(Service::whereHas('peripheral.brand', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })->with('peripheral.brand')->get()->pluck('peripheral.brand.name', 'peripheral.brand.name'));
            $results = $results->merge(Service::whereHas('peripheral.osystem', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%");
            })->with('peripheral.osystem')->get()->pluck('peripheral.osystem.name', 'peripheral.osystem.name'));
        }
    
        return $results->unique()->toArray();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('user.name')->sortable()->label('User'),
                TextColumn::make('user.bureau')->sortable()->label('Bureau'),
                TextColumn::make('user.division')->sortable()->label('Division'),
                TextColumn::make('peripheral.type.name')->sortable()->label('Peripheral Type'),
                TextColumn::make('peripheral.sn')->sortable()->label('Serial Number'),
                TextColumn::make('peripheral.brand.name')->sortable()->label('Brand'),
                TextColumn::make('peripheral.osystem.name')->sortable()->label('Operating System'),
                TextColumn::make('peripheral.ip_config')
                    ->label('IP Address')
                    ->formatStateUsing(function ($state) {
                        return $state === 'dhcp' ? 'DHCP' : $state;
                    })
                    ->sortable(),
            ])
            ->defaultSort('user.name', 'asc')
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
                ])
                ->label('Export')
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('gray')
                ->size('sm')
            ]);
    }

    public function getTableQuery(): Builder
    {
        if (!$this->isSubmitted) {
            return Service::query()->whereRaw('1 = 0'); // This will always return an empty result set
        }

        return Service::query()
            ->select('services.*')
            ->join('peripherals', 'services.peripheral_id', '=', 'peripherals.id')
            ->joinSub(
                Service::select('peripheral_id', DB::raw('MAX(created_at) as latest_service'))
                    ->groupBy('peripheral_id'),
                'latest_services',
                function ($join) {
                    $join->on('services.peripheral_id', '=', 'latest_services.peripheral_id')
                        ->on('services.created_at', '=', 'latest_services.latest_service');
                }
            )
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('services.created_at', [
                    Carbon::parse($this->startDate)->startOfDay(),
                    Carbon::parse($this->endDate)->endOfDay(),
                ]);
            })
            ->when($this->selectedBureau, function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->whereHas('user', function ($userQuery) {
                        $userQuery->where('bureau', 'like', "%{$this->selectedBureau}%")
                            ->orWhere('name', 'like', "%{$this->selectedBureau}%")
                            ->orWhere('division', 'like', "%{$this->selectedBureau}%");
                    })
                    ->orWhereHas('peripheral', function ($peripheralQuery) {
                        $peripheralQuery->where('sn', 'like', "%{$this->selectedBureau}%")
                            ->orWhereHas('brand', function ($brandQuery) {
                                $brandQuery->where('name', 'like', "%{$this->selectedBureau}%");
                            })
                            ->orWhereHas('osystem', function ($osQuery) {
                                $osQuery->where('name', 'like', "%{$this->selectedBureau}%");
                            });
                    });
                });
            });

            if (auth()->user()->hasRole('panel_user')) {
                $query->where('services.owner_id', auth()->id());
            }
    }

    public function submit()
    {
        $data = $this->form->getState();
        $this->startDate = $data['startDate'];
        $this->endDate = $data['endDate'];
        $this->selectedBureau = $data['selectedBureau'];
        $this->isSubmitted = true;
        
        // Refresh the table data
        $this->table->query($this->getTableQuery());
    }

    public function generatePdf()
    {
        // Get the base query without pagination
        $query = $this->getTableQuery();

        // Apply any additional filters or sorting from the table
        $this->applyFiltersAndSorting($query);

        // Fetch all records
        $data = $query->with(['user', 'peripheral.type', 'peripheral.brand', 'peripheral.osystem'])->get();

        $pdf = Pdf::loadView('pdfs.report', [
            'data' => $data,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'selectedBureau' => $this->selectedBureau,
            'startingNumber' => 1,
        ])->setPaper('a4', 'landscape')
        ->setOption('margin-top', 10)
        ->setOption('margin-right', 10)
        ->setOption('margin-bottom', 10)
        ->setOption('margin-left', 10);

        
        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'report.pdf');
    }

    protected function applyFiltersAndSorting($query)
    {
        // Apply any active filters
        foreach ($this->table->getFilters() as $filter) {
            if ($filter->isActive()) {
                $filter->apply($query, $filter->getState());
            }
        }

        // Apply current sorting
        if ($this->table->getSortColumn()) {
            $query->orderBy($this->table->getSortColumn(), $this->table->getSortDirection());
        }
    }

    public function generateExcel()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        
        return Excel::download(new ReportExport(
            query: $query,
            startDate: $this->startDate,
            endDate: $this->endDate,
            selectedBureau: $this->selectedBureau
        ), 'division-report.xlsx');
    }
}