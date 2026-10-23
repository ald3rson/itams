<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use App\Models\Service;
use App\Models\User;
use App\Models\Brand;
use App\Models\Type;
use App\Enums\RelationType;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Tables\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use App\Exports\RTSListExport;

class RTSList extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public $isSubmitted = false;
    
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationLabel = 'RTS List';
    protected static string $view = 'filament.pages.rts-list';
    protected static ?string $navigationGroup = 'Report Generation';
    protected static ?int $navigationSort = 7;

    public $startDate;
    public $endDate;
    public $selectedStatus = [];
    public $selectedAssignees = [];

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_RTSList');
    }

    protected static function isPanelUser(): bool
    {
        return auth()->check() && auth()->user()->hasRole('panel_user');
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    public function getHeaderActions(): array
    {
        return [];
    }

    protected function getFooterWidgets(): array
    {
        return [];
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public function hasTopbar(): bool
    {
        return true;
    }

    public function mount()
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                DatePicker::make('startDate')
                                    ->label('')
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar'),
                                DatePicker::make('endDate')
                                    ->label('')
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar'),
                                Select::make('selectedStatus')
                                    ->label('')
                                    ->multiple()
                                    ->options([
                                        'pending' => 'Pending',
                                        'in_progress' => 'In Progress',
                                        'completed' => 'Completed',
                                        'cancelled' => 'Cancelled',
                                    ])
                                    ->searchable()
                                    ->placeholder('Select Status'),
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
                TextColumn::make('job_order_no')
                    ->label('Job Order No.')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('peripheral.sn')
                    ->label('Serial Number')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Owner')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('bureau_division')
                    ->label('Bureau - Division')
                    ->getStateUsing(function ($record) {
                        $bureau = $record->user->bureau ?? '';
                        $division = $record->user->division ?? '';
                        
                        // Handle cases where one or both might be empty
                        if ($bureau && $division) {
                            return $bureau . ' - ' . $division;
                        } elseif ($bureau) {
                            return $bureau;
                        } elseif ($division) {
                            return $division;
                        } else {
                            return '-';
                        }
                    })
                    ->sortable(false) // Can't sort on computed columns
                    ->searchable(false), // Can't search on computed columns
                TextColumn::make('peripheral.brand.name')
                    ->label('Brand')
                    ->sortable(),
                TextColumn::make('peripheral.type.name')
                    ->label('Type')
                    ->sortable(),
                BadgeColumn::make('rts_status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'primary' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->date('Y-m-d')  // This will format as YYYY-MM-DD
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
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
            ])
            ->actions([
                ViewAction::make()
                    ->modalHeading('RTS Details')
                    ->modalContent(fn ($record) => view('filament.pages.rts-details', ['record' => $record]))
                    ->modalWidth('7xl'),
            ])
            ->filters([
                SelectFilter::make('rts_status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Pending',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->multiple(),
                
                SelectFilter::make('assignee')
                    ->label('Assigned To')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->preload()
                    ->multiple(),

                SelectFilter::make('bureau')
                    ->label('Bureau')
                    ->options(function () {
                        return User::whereNotNull('bureau')
                            ->distinct()
                            ->pluck('bureau', 'bureau')
                            ->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereHas('user', function ($q) use ($data) {
                                $q->whereIn('bureau', $data['values']);
                            });
                        }
                    })
                    ->multiple(),

                SelectFilter::make('brand')
                    ->label('Brand')
                    ->options(function () {
                        return Brand::pluck('name', 'name')->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereHas('peripheral.brand', function ($q) use ($data) {
                                $q->whereIn('name', $data['values']);
                            });
                        }
                    })
                    ->multiple(),

                SelectFilter::make('type')
                    ->label('Computer Type')
                    ->options(function () {
                        return Type::pluck('name', 'name')->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['values'])) {
                            $query->whereHas('peripheral.type', function ($q) use ($data) {
                                $q->whereIn('name', $data['values']);
                            });
                        }
                    })
                    ->multiple(),

                Filter::make('created_at')
                    ->form([
                        DateTimePicker::make('created_from')
                            ->label('Created From'),
                        DateTimePicker::make('created_until')
                            ->label('Created Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ]);
    }

    public function getTableQuery(): Builder
    {
        if (!$this->isSubmitted) {
            return Service::query()->whereRaw('1 = 0'); // Return empty result set when not submitted
        }

        $query = Service::query()
            ->where('relation_type', RelationType::RTS)
            ->with([
                'peripheral.brand',
                'peripheral.type',
                'user',
                'assignee',
                'createdBy'
            ]);

        // Apply search filters
        if ($this->startDate && $this->endDate) {
            $query->whereBetween('created_at', [
                Carbon::parse($this->startDate)->startOfDay(),
                Carbon::parse($this->endDate)->endOfDay(),
            ]);
        }

        if (!empty($this->selectedStatus)) {
            $query->whereIn('rts_status', $this->selectedStatus);
        }

        if (!empty($this->selectedAssignees)) {
            $query->whereIn('assignee_id', $this->selectedAssignees);
        }

        return $query->orderBy('created_at', 'desc');
    }

    public function search()
    {
        $data = $this->form->getState();
        $this->startDate = $data['startDate'] ?? null;
        $this->endDate = $data['endDate'] ?? null;
        $this->selectedStatus = $data['selectedStatus'] ?? [];
        $this->selectedAssignees = $data['selectedAssignees'] ?? [];
        
        $this->isSubmitted = true;
        
        // Refresh the table data
        $this->table->query($this->getTableQuery());
    }

    public function generatePdf()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        $data = $query->get();

        $pdf = Pdf::loadView('pdfs.rts-list', [
            'data' => $data,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'selectedStatus' => $this->selectedStatus,
            'startingNumber' => 1,
        ])->setPaper('a4', 'landscape')
          ->setOption('margin-top', 10)
          ->setOption('margin-right', 10)
          ->setOption('margin-bottom', 10)
          ->setOption('margin-left', 10);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'rts-list-report.pdf');
    }

    public function generateExcel()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        
        return Excel::download(new RTSListExport(
            query: $query,
            startDate: $this->startDate,
            endDate: $this->endDate,
            selectedStatus: $this->selectedStatus
        ), 'rts-list-report.xlsx');
    }

    protected function applyFiltersAndSorting($query)
    {
        // Apply any active filters
        foreach ($this->table->getFilters() as $filter) {
            $state = $filter->getState();
            if ($state && !empty($state['values'])) {
                $filter->apply($query, $state);
            }
        }
        
        // Apply current sorting
        if ($this->table->getSortColumn()) {
            $query->orderBy($this->table->getSortColumn(), $this->table->getSortDirection());
        }
    }
}