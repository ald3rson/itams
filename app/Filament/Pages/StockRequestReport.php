<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use App\Models\StockRequest;
use App\Models\StockRequestItem;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Filters\SelectFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Tables\Actions\ActionGroup;

class StockRequestReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public $isSubmitted = false;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static ?string $navigationLabel = 'Stock Report';
    protected static string $view = 'filament.pages.stock-request-report';
    protected static ?string $navigationGroup = 'Report Generation';
    protected static ?int $navigationSort = 7;

    public $dateFrom           = null;
    public $dateTo             = null;
    public $selectedCategories = [];
    public $drSearch           = null; // Comma-separated DR# search e.g. "DR#35238, DR#35373"

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_StockRequestReport');
    }

    public function mount()
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Search Filters')
                    ->schema([
                        Grid::make(5)
                            ->schema([
                                DatePicker::make('dateFrom')
                                    ->label('')
                                    ->native(false)
                                    ->placeholder('Select start date'),

                                DatePicker::make('dateTo')
                                    ->label('')
                                    ->native(false)
                                    ->placeholder('Select end date'),

                                Select::make('selectedCategories')
                                    ->label('')
                                    ->multiple()
                                    ->options([
                                        'ink_toner'   => 'Ink Toner',
                                        'imaging_kit' => 'Imaging Kit',
                                        'ssd'         => 'SSD',
                                        'ram'         => 'RAM',
                                        'laptop'      => 'Laptop',
                                        'desktop'     => 'Desktop',
                                    ])
                                    ->searchable()
                                    ->placeholder('Select categories'),

                                TextInput::make('drSearch')
                                    ->label(' ')
                                    ->placeholder('DR# e.g. DR#35238, DR#35373'),

                                Actions::make([
                                    Actions\Action::make('search')
                                        ->label('Search')
                                        ->submit('search')
                                        ->extraAttributes([
                                            'class' => 'w-full',
                                        ])
                                ])
                                ->alignEnd()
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
                TextColumn::make('stockRequest.request_number')
                    ->label('Request Number')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('stockRequest.receiver.name')
                    ->label('Received By')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('stockRequest.receiver.bureau')
                    ->label('Bureau')
                    ->sortable(),

                TextColumn::make('stockRequest.receiver.division')
                    ->label('Division')
                    ->sortable(),

                TextColumn::make('stock.name')
                    ->label('Item')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label('Quantity')
                    ->alignCenter(),

                TextColumn::make('serialNumber.serial_number')
                    ->label('Serial Number')
                    ->searchable()
                    ->default('N/A'),

                TextColumn::make('stock.category')
                    ->label('Category')
                    ->formatStateUsing(fn (string $state): string => match($state) {
                        'ink_toner'   => 'Ink Toner',
                        'imaging_kit' => 'Imaging Kit',
                        'ssd'         => 'SSD',
                        'ram'         => 'RAM',
                        'laptop'      => 'Laptop',
                        'desktop'     => 'Desktop',
                        default       => $state,
                    }),

                TextColumn::make('stockRequest.date_released')
                    ->label('Date Released')
                    ->date()
                    ->sortable(),

                TextColumn::make('stockRequest.status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match($state) {
                        'pending'  => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default    => 'gray',
                    }),
            ])
            ->defaultSort('stock_requests.date_released', 'desc')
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
                    TableAction::make('excelToners')
                        ->label('Excel (Toners)')
                        ->icon('heroicon-m-beaker')
                        ->action('generateExcelToners')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                ])
                ->label('Export')
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('gray')
                ->size('sm')
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending'  => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->where('stock_requests.status', $data['value']);
                        }
                    }),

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
            ]);
    }

    public function getTableQuery(): Builder
    {
        if (!$this->isSubmitted) {
            return StockRequestItem::query()->whereRaw('1 = 0');
        }

        $query = StockRequestItem::query()
            ->with([
                'stockRequest.receiver',
                'stock',
                'serialNumber',
                'peripheral'
            ])
            ->join('stock_requests', 'stock_request_items.stock_request_id', '=', 'stock_requests.id')
            ->join('users', 'stock_requests.received_by', '=', 'users.id')
            ->select('stock_request_items.*')
            ->where('stock_requests.status', 'approved');

        // Apply date filters
        if ($this->dateFrom) {
            $query->whereDate('stock_requests.date_released', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('stock_requests.date_released', '<=', $this->dateTo);
        }

        // Apply category filter
        if (!empty($this->selectedCategories)) {
            $query->whereHas('stock', function ($q) {
                $q->whereIn('category', $this->selectedCategories);
            });
        }

        // Apply DR# search — supports comma-separated values e.g. "DR#35238, DR#35373"
        if (!empty($this->drSearch)) {
            $terms = $this->parseDrTerms($this->drSearch);
            if (!empty($terms)) {
                $query->whereHas('stock', function ($q) use ($terms) {
                    $q->where(function ($q2) use ($terms) {
                        foreach ($terms as $term) {
                            $q2->orWhere('name', 'like', "%{$term}%");
                        }
                    });
                });
            }
        }

        // Default ordering
        $query->orderBy('stock_requests.date_released', 'desc')
              ->orderBy('stock_requests.request_number', 'desc');

        return $query;
    }

    public function search()
    {
        $data = $this->form->getState();
        $this->dateFrom           = $data['dateFrom'] ?? null;
        $this->dateTo             = $data['dateTo'] ?? null;
        $this->selectedCategories = $data['selectedCategories'] ?? [];
        $this->drSearch           = $data['drSearch'] ?? null;
        $this->isSubmitted        = true;

        $this->table->query($this->getTableQuery());
    }

    public function generatePdf()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        $data = $query->get();

        $categoryLabels = $this->getCategoryLabels();

        $pdf = Pdf::loadView('pdfs.stock-request-report', [
            'data'               => $data,
            'dateFrom'           => $this->dateFrom,
            'dateTo'             => $this->dateTo,
            'selectedCategories' => $categoryLabels,
            'drSearch'           => $this->drSearch,
            'startingNumber'     => 1,
        ])->setPaper('a4', 'landscape')
            ->setOption('margin-top', 10)
            ->setOption('margin-right', 10)
            ->setOption('margin-bottom', 10)
            ->setOption('margin-left', 10);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'stock-request-report.pdf');
    }

    public function generateExcel()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);

        return Excel::download(new \App\Exports\StockRequestReportExport(
            query: $query,
            dateFrom: $this->dateFrom,
            dateTo: $this->dateTo,
            selectedCategories: $this->getCategoryLabels()
        ), 'stock-request-report.xlsx');
    }

    public function generateExcelToners()
    {
        $requestQuery = StockRequest::query()
            ->with(['receiver', 'items.stock', 'items.serialNumber', 'items.peripheral'])
            ->where('status', $this->tableFilters['status']['value'] ?? 'approved');

        // Apply date filters
        if ($this->dateFrom) {
            $requestQuery->whereDate('date_released', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $requestQuery->whereDate('date_released', '<=', $this->dateTo);
        }

        // Apply category filter
        if (!empty($this->selectedCategories)) {
            $requestQuery->whereHas('items.stock', function ($q) {
                $q->whereIn('category', $this->selectedCategories);
            });
        }

        // Apply bureau filter from table
        $bureauValues = $this->tableFilters['bureau']['values'] ?? [];
        if (!empty($bureauValues)) {
            $requestQuery->whereHas('receiver', function ($q) use ($bureauValues) {
                $q->whereIn('bureau', $bureauValues);
            });
        }

        // Apply DR# search — supports comma-separated values e.g. "DR#35238, DR#35373"
        if (!empty($this->drSearch)) {
            $terms = $this->parseDrTerms($this->drSearch);
            if (!empty($terms)) {
                $requestQuery->whereHas('items.stock', function ($q) use ($terms) {
                    $q->where(function ($q2) use ($terms) {
                        foreach ($terms as $term) {
                            $q2->orWhere('name', 'like', "%{$term}%");
                        }
                    });
                });
            }
        }

        return Excel::download(new \App\Exports\StockRequestTonersExport(
            query: $requestQuery,
            dateFrom: $this->dateFrom,
            dateTo: $this->dateTo,
            selectedCategories: $this->getCategoryLabels(),
            itemSearch: $this->drSearch ?? null,
            selectedCategories_raw: $this->selectedCategories
        ), 'stock-request-toners-report.xlsx');
    }

    protected function applyFiltersAndSorting($query)
    {
        // Apply status filter
        $statusValue = $this->tableFilters['status']['value'] ?? null;
        if ($statusValue) {
            $query->where('stock_requests.status', $statusValue);
        }

        // Apply bureau filter
        $bureauValues = $this->tableFilters['bureau']['values'] ?? [];
        if (!empty($bureauValues)) {
            $query->whereIn('users.bureau', $bureauValues);
        }

        // Apply current sorting
        if ($this->tableSortColumn) {
            $query->orderBy($this->tableSortColumn, $this->tableSortDirection ?? 'desc');
        }
    }

    /**
     * Parse a comma-separated DR# search string into an array of trimmed terms.
     * e.g. "DR#35238, DR#35373" => ['DR#35238', 'DR#35373']
     */
    protected function parseDrTerms(string $search): array
    {
        return array_values(
            array_filter(
                array_map('trim', explode(',', $search))
            )
        );
    }

    /**
     * Return human-readable category labels joined by comma.
     */
    protected function getCategoryLabels(): string
    {
        return collect($this->selectedCategories)->map(fn ($c) => match($c) {
            'ink_toner'   => 'Ink Toner',
            'imaging_kit' => 'Imaging Kit',
            'ssd'         => 'SSD',
            'ram'         => 'RAM',
            'laptop'      => 'Laptop',
            'desktop'     => 'Desktop',
            default       => $c,
        })->join(', ');
    }
}