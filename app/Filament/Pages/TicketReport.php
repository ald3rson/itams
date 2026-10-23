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
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\TicketStatus;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\Action as TableAction;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TicketReportExport;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Filters\SelectFilter;
use Filament\Notifications\Notification;

class TicketReport extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public $isSubmitted = false;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Ticket History';
    protected static string $view = 'filament.pages.ticket-report';
    protected static ?string $navigationGroup = 'Report Generation';

    protected static ?int $navigationSort = 2;

    public $startDate;
    public $endDate;
    public $selectedTypes = [];
    public $selectedStatuses = [];
    public $selectedCategories = [];

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_TicketReport');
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
                        Grid::make(4) 
                            ->schema([
                                DatePicker::make('startDate')
                                    ->label('')
                                    ->placeholder('Date From')
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar'),
                                DatePicker::make('endDate')
                                    ->label('')
                                    ->placeholder('Date To')
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar'),
                                Select::make('selectedTypes')
                                    ->label('')
                                    ->multiple()
                                    ->options(TicketType::pluck('name', 'id'))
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
                TextColumn::make('job_order_no')
                    ->label('Job Order #')
                    ->sortable(),
                TextColumn::make('description')
                    ->limit(50),
                TextColumn::make('classification')
                    ->label('Classification')
                    ->state(function (Ticket $record): string {
                        $parts = [];
                        if ($record->type) {
                            $parts[] = $record->type->name;
                        }
                        if ($record->category) {
                            $parts[] = $record->category->name;
                        }
                        if ($record->subcategory) {
                            $parts[] = $record->subcategory->name;
                        }
                        return implode(' > ', $parts);
                    }),
                TextColumn::make('status.name')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'New' => 'info',
                        'Open' => 'primary',
                        'In Progress' => 'warning',
                        'Waiting on Client' => 'danger',
                        'Resolved' => 'success',
                        'Closed' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('assignee.name')
                    ->label('Assigned To')
                    ->formatStateUsing(function ($state): string {
                        if (!$state) {
                            return '—'; // Em dash for unassigned
                        }
                        return $state;
                    })
                    ->placeholder('—'),
                TextColumn::make('creator.name')
                    ->label('Created By'),
                TextColumn::make('created_at')
                    ->dateTime('m/d/Y h:i A')
                    ->label('Created')
                    ->sortable(),
                TextColumn::make('resolved_at')
                    ->dateTime('m/d/Y h:i A')
                    ->label('Resolved')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->label('Category')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->relationship('status', 'name')
                    ->label('Status')
                    ->searchable()
                    ->preload(),
            ])
            ->headerActions([
                ActionGroup::make([
                    TableAction::make('pdf')
                        ->label('Generate PDF')
                        ->icon('heroicon-m-document')
                        ->action('generatePdf')
                        ->color('danger')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                    TableAction::make('excel')
                        ->label('Export to Excel')
                        ->icon('heroicon-m-table-cells')
                        ->action('generateExcel')
                        ->color('success')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                ])
                ->label('Export')
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('gray')
            ])
            ->searchable(false); // Disable the search field
    }

    public function generateExcel()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        
        return Excel::download(new TicketReportExport(
            query: $query,
            startDate: $this->startDate,
            endDate: $this->endDate,
            selectedTypes: $this->getSelectedTypeNames(),
            selectedStatuses: $this->getSelectedStatusNames(),
            selectedCategories: $this->getSelectedCategoryNames()
        ), 'ticket-report.xlsx');
    }

    protected function getSelectedTypeNames(): string
    {
        return TicketType::whereIn('id', $this->selectedTypes)->pluck('name')->join(', ');
    }
    
    protected function getSelectedStatusNames(): string
    {
        return TicketStatus::whereIn('id', $this->selectedStatuses)->pluck('name')->join(', ');
    }
    
    protected function getSelectedCategoryNames(): string
    {
        return TicketCategory::whereIn('id', $this->selectedCategories)->pluck('name')->join(', ');
    }

    public function search()
    {
        $data = $this->form->getState();
        
        // Set values from form
        $this->startDate = $data['startDate'] ?? null;
        $this->endDate = $data['endDate'] ?? null;
        $this->selectedTypes = $data['selectedTypes'] ?? [];
        $this->selectedCategories = $data['selectedCategories'] ?? [];
        
        // Set flag that search has been performed
        $this->isSubmitted = true;
        
        // Explicitly refresh the table data
        $this->table->query($this->getTableQuery());
        
        // Count tickets to debug
        $ticketCount = $this->getTableQuery()->count();
        \Illuminate\Support\Facades\Log::info('Tickets found: ' . $ticketCount);
        
        if ($ticketCount === 0) {
            // Show notification if no tickets found
            Notification::make()
                ->title('No tickets found')
                ->body('No tickets match your search criteria. Try broadening your search.')
                ->warning()
                ->send();
        }
        
        // Force a re-render of the component
        $this->dispatch('refresh');
    }

    public function getTableQuery(): Builder
    {
        if (!$this->isSubmitted) {
            return Ticket::query()->whereRaw('1 = 0');
        }
        
        $query = Ticket::query()
            ->with(['type', 'category', 'subcategory', 'status', 'assignee', 'creator']);
        
        // Date filter
        if ($this->startDate && $this->endDate) {
            $query->whereBetween('created_at', [
                Carbon::parse($this->startDate)->startOfDay(),
                Carbon::parse($this->endDate)->endOfDay(),
            ]);
        } elseif ($this->startDate) {
            $query->where('created_at', '>=', Carbon::parse($this->startDate)->startOfDay());
        } elseif ($this->endDate) {
            $query->where('created_at', '<=', Carbon::parse($this->endDate)->endOfDay());
        }
        
        // Apply other filters if they're not empty
        if (!empty($this->selectedTypes)) {
            $query->whereIn('ticket_type_id', $this->selectedTypes);
        }
        if (!empty($this->selectedCategories)) {
            $query->whereIn('ticket_category_id', $this->selectedCategories);
        }
        
        // If user is super_admin, they can see all tickets
        if (auth()->user()->hasRole(['super_admin'])) {
            return $query->latest('created_at');
        }
        
        // If user is panel_user, they can only see tickets they created, requested, or are assigned to
        if (auth()->user()->hasRole('panel_user')) {
            $query->where(function ($subQuery) {
                $subQuery->where('created_by_id', auth()->id())
                    ->orWhere('requested_by_id', auth()->id())
                    ->orWhere('assigned_to_id', auth()->id());
            });
            
            return $query->latest('created_at');
        }
        
        // Section-based filtering for ticket_admin and admin
        if (auth()->user()->hasRole(['admin', 'ticket_admin'])) {
            $userSection = auth()->user()->section;
            
            // If ticket_admin has no section specified, allow them to see all tickets (like super_admin)
            if (auth()->user()->hasRole('ticket_admin') && empty($userSection)) {
                return $query->latest('created_at');
            }
            
            $sectionCategories = [];
            
            // Map section to appropriate categories
            if ($userSection === 'CSS') {
                $sectionCategories = ['hardware', 'software'];
            } elseif ($userSection === 'NS') {
                $sectionCategories = ['network', 'email'];
            } elseif ($userSection === 'IS') {
                $sectionCategories = ['account', 'system', 'information system'];
            } elseif ($userSection === 'DB') {
                $sectionCategories = ['database'];
            }
            
            // Filter by section categories
            $query->where(function ($subQuery) use ($sectionCategories) {
                // Admin can see tickets from their section categories
                $subQuery->whereHas('category', function ($categoryQuery) use ($sectionCategories) {
                    $categoryQuery->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(name)'), $sectionCategories);
                })
                // Admin can also see tickets they created, requested, or are assigned to
                ->orWhere('created_by_id', auth()->id())
                ->orWhere('requested_by_id', auth()->id())
                ->orWhere('assigned_to_id', auth()->id());
            });
        }
        
        return $query->latest('created_at');
    }

    public function generatePdf()
    {
        $query = $this->getTableQuery();
        $this->applyFiltersAndSorting($query);
        $tickets = $query->get();
    
        $pdf = Pdf::loadView('pdfs.ticket-report', [
            'tickets' => $tickets,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'selectedTypes' => $this->getSelectedTypeNames(),
            'selectedStatuses' => $this->getSelectedStatusNames(),
            'selectedCategories' => $this->getSelectedCategoryNames(),
            'generatedBy' => auth()->user()->name,
            'generatedAt' => now()->format('F d, Y h:i A'),
        ])->setPaper('a4', 'landscape');
    
        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'ticket-report.pdf');
    }

    protected function applyFiltersAndSorting($query)
    {
        // Just apply sorting, skip filters to avoid errors
        if ($this->table->getSortColumn()) {
            $query->orderBy($this->table->getSortColumn(), $this->table->getSortDirection());
        }
    }
}