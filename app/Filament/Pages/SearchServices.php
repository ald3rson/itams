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
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\Action as TableAction;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Enums\RelationType;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ServiceReportExport;
use Filament\Tables\Actions\ActionGroup;
use App\Models\Peripheral;
use Illuminate\Support\Facades\Auth;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;
use App\Exports\ServiceReportSummaryByBureauDivision;

class SearchServices extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public $isSubmitted = true;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Service Requests';
    protected static string $view = 'filament.pages.search-services';
    protected static ?string $title = 'Service Requests';
    protected static ?int $navigationSort = 5;
    public $startDate;
    public $endDate;
    public $selectedRelationTypes = [];
    
    public bool $isCreateSupportModalOpen = false;
    public bool $isDeviceSupportModalOpen = false;
    public ?array $selectedPeripheral = null;
    public ?string $serviceType = null;
    public ?string $searchQuery = null;
    public ?string $peripheralId = null;
    public ?string $problemDescription = null;
    public ?string $priority = 'medium';
    public ?string $relation_type = null;
    public ?string $owner_id = null;
    public ?string $support_type = 'onsite';
    public ?string $status = 'open';
    public $date_attended = null;
    public $date_finished = null;
    public ?array $hardware_checks = [];
    public ?array $software_checks = [];
    public ?string $system_health = null;
    public ?string $remarks = null;
    public ?string $rts_reason = null;
    public ?array $rts_image = [];
    public ?string $rts_status = 'pending';
    public ?string $assignee_id = null;
    public ?string $statusFilter = null;
    public ?string $new_owner_id = null;
    public $userDevices = [];

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_SearchServices');
    }

    protected static function isPanelUser(): bool
    {
        return auth()->check() && auth()->user()->hasRole('panel_user');
    }

    public function mount() 
    { 
        abort_unless(auth()->user()->can('page_SearchServices'), 403);
        $this->form->fill(); 
        $this->assignee_id = null;
    }

    private function getInitials(string $name): string
    {
        if ($name === 'N/A') {
            return 'N/A';
        }
        
        $words = explode(' ', $name);
        $initials = '';
        
        foreach ($words as $word) {
            $initials .= strtoupper(substr($word, 0, 1));
        }
        
        return $initials;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make()
                    ->schema([
                        Grid::make(5) 
                            ->schema([
                                DatePicker::make('startDate')
                                    ->label('')
                                    ->required()
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar')
                                    ->default(Carbon::now()),
                                DatePicker::make('endDate')
                                    ->label('')
                                    ->required()
                                    ->native(false)
                                    ->prefixIcon('heroicon-m-calendar')
                                    ->default(Carbon::now()),
                                Select::make('selectedRelationTypes')
                                    ->label('')
                                    ->multiple()
                                    ->options([
                                        RelationType::NEW->value => 'NEW',
                                        RelationType::PMS->value => 'PMS',
                                        'SUPPORT_SERVICES' => 'Support Services'
                                    ])
                                    ->searchable()
                                    ->placeholder('Select Services')
                                    ->afterStateUpdated(function ($state) {
                                        if (in_array('SUPPORT_SERVICES', $state)) {
                                            // Remove 'SUPPORT_SERVICES' from the state
                                            $key = array_search('SUPPORT_SERVICES', $state);
                                            unset($state[$key]);
                                            
                                            // Get all support services
                                            $supportServices = [
                                                RelationType::HWBattery->value,
                                                RelationType::HWBIOS->value,
                                                RelationType::HWDesktop->value,
                                                RelationType::HWFormat->value,
                                                RelationType::HWSSD->value,
                                                RelationType::HWKiosk->value,
                                                RelationType::HWLaptop->value,
                                                RelationType::HWMemory->value,
                                                RelationType::HWMonitor->value,
                                                RelationType::SWAntivirus->value,
                                                RelationType::SWRename->value,
                                                RelationType::SWApplication->value,
                                                RelationType::SWBios->value,
                                                RelationType::SWDesktop->value,
                                                RelationType::SWDomain->value,
                                                RelationType::SWFiles->value,
                                                RelationType::SWFileSharing->value,
                                                RelationType::SWHRIPS->value,
                                                RelationType::SWInternet->value,
                                                RelationType::SWLaptop->value,
                                                RelationType::SWO365->value,
                                                RelationType::SWOS->value,
                                                RelationType::SWPrinter->value,
                                                RelationType::SWScanner->value,
                                                RelationType::SWSophos->value,
                                                RelationType::SWAdministrator->value,
                                                RelationType::OtherAssistance->value,
                                                RelationType::OtherBackupFiles->value,
                                                RelationType::OtherNetwork->value,
                                            ];
                                            
                                            // Merge existing selections with support services
                                            $state = array_merge(
                                                array_values(array_filter($state, fn($item) => $item !== 'SUPPORT_SERVICES')),
                                                $supportServices
                                            );
                                            
                                            $this->selectedRelationTypes = $state;
                                        }
                                    }),
                                Select::make('statusFilter')
                                    ->label('')
                                    ->options([
                                        'all' => 'All Statuses',
                                        'open' => 'Open',
                                        'in_progress' => 'In Progress',
                                        'completed' => 'Completed'
                                    ])
                                    ->default('all')
                                    ->placeholder('Select Status'),
                                Actions::make([
                                    Actions\Action::make('search')
                                        ->label('Search')
                                        ->submit('search')
                                        ->extraAttributes([
                                            'class' => 'w-full justify-center',
                                        ])
                                ])->columnSpan([
                                    'default' => 1,
                                    'sm' => 1,
                                    'md' => 1,
                                    'lg' => 1,
                                    'xl' => 1,
                                    '2xl' => 1,
                                ])
                            ])
                    ])
            ]);
    }

    public function table(Table $table): Table
    {
        $query = $this->getTableQuery();
        $this->recordCount = $query->count();

        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('job_order_no')
                    ->color('primary'),
                TextColumn::make('service_dates')
                    ->label('Dates')
                    ->getStateUsing(function (Service $record): string {
                        $attended = $record->date_attended ? Carbon::parse($record->date_attended)->format('g:i A') : 'N/A';
                        $finished = $record->date_finished ? Carbon::parse($record->date_finished)->format('g:i A') : 'N/A';
                        
                        return "{$attended} → {$finished}";
                    })
                    ->tooltip(function (Service $record): string {
                        // Tooltip still shows full date and time
                        $attended = $record->date_attended 
                            ? Carbon::parse($record->date_attended)->format('M d, Y g:i A') 
                            : 'Not attended yet';
                            
                        $finished = $record->date_finished 
                            ? Carbon::parse($record->date_finished)->format('M d, Y g:i A') 
                            : 'Not finished yet';
                            
                        return "Attended: {$attended}\nFinished: {$finished}";
                    }),
                TextColumn::make('user.bureau')
                    ->label('Bureau')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('user.division')->label('Division'),
                TextColumn::make('user.name')->label('User'),
                TextColumn::make('problem')
                    ->label('Problem')
                    ->limit(30)
                    ->tooltip(function (Service $record): ?string {
                        return strlen($record->problem) > 30 ? $record->problem : null;
                    }),
                TextColumn::make('software_checks_windows')
                    ->label('Windows Update')
                    ->visible(fn () => in_array(RelationType::PMS->value, $this->selectedRelationTypes))
                    ->state(function (Service $record): string {
                        return in_array('windows', $record->software_checks ?? []) ? 'Updated' : 'Not Checked';
                    })
                    ->badge()
                    ->color(fn ($state) => $state === 'Updated' ? 'success' : 'gray'),
                TextColumn::make('software_checks_office')
                    ->label('Office 365')
                    ->visible(fn () => in_array(RelationType::PMS->value, $this->selectedRelationTypes))
                    ->state(function (Service $record): string {
                        return in_array('office365', $record->software_checks ?? []) ? 'Installed' : 'Not Checked';
                    })
                    ->badge()
                    ->color(fn ($state) => $state === 'Installed' ? 'success' : 'gray'),
                TextColumn::make('software_checks_antivirus')
                    ->label('Antivirus')
                    ->visible(fn () => in_array(RelationType::PMS->value, $this->selectedRelationTypes))
                    ->state(function (Service $record): string {
                        return in_array('antivirus', $record->software_checks ?? []) ? 'Installed' : 'Not Checked';
                    })
                    ->badge()
                    ->color(fn ($state) => $state === 'Installed' ? 'success' : 'gray'),
                TextColumn::make('software_checks_ninja')
                    ->label('NinjaOne Agent')
                    ->visible(fn () => in_array(RelationType::PMS->value, $this->selectedRelationTypes))
                    ->state(function (Service $record): string {
                        return in_array('ninjaone', $record->software_checks ?? []) ? 'Installed' : 'Not Checked';
                    })
                    ->badge()
                    ->color(fn ($state) => $state === 'Installed' ? 'success' : 'gray'),
                TextColumn::make('relation_type')
                    ->formatStateUsing(function ($state, Service $record) {
                        if ($state === RelationType::TRANSFER) {
                            return "TRANSFER: " . ($record->transfer_status ?? 'N/A');
                        }
                        return $state->value;
                    })
                    ->label('Service Type'),
                TextColumn::make('technician')
                    ->label('Technician')
                    ->getStateUsing(function (Service $record): string {
                        // If created by a panel_user and no technician is assigned yet, show empty
                        if (User::find($record->created_by)?->hasRole('panel_user') && !$record->assignee_id) {
                            return '—'; // Em dash to indicate no technician assigned
                        }
                        
                        // Otherwise show the assigned technician or creator's initials
                        $technician = $record->assignee?->name ?? $record->createdBy?->name ?? 'N/A';
                        return $this->getInitials($technician);
                    })
                    ->tooltip(function (Service $record): string {
                        // If created by panel_user and no technician assigned
                        if (User::find($record->created_by)?->hasRole('panel_user') && !$record->assignee_id) {
                            return "Created by: " . ($record->createdBy?->name ?? 'N/A') . "\nNo technician assigned yet";
                        }
                        
                        $assigneeName = $record->assignee?->name ?? 'N/A';
                        $createdByName = $record->createdBy?->name ?? 'N/A';
                        
                        // If assignee and creator are the same person or there's no assignee
                        if (!$record->assignee_id || $record->assignee_id === $record->created_by) {
                            return "Technician: {$assigneeName}";
                        }
                        
                        // If assignee is different from creator
                        return "Technician: {$assigneeName}\nCreated by: {$createdByName}";
                    }),
                TextColumn::make('combined_status')
                    ->label('Status')
                    ->getStateUsing(function (Service $record): string {
                        if ($record->relation_type === RelationType::TRANSFER) {
                            return "Transfer: " . ucfirst($record->transfer_status ?? 'N/A');
                        }
                        return ucfirst($record->status ?? 'N/A');
                    })
                    ->color(function (Service $record): string {
                        if ($record->relation_type === RelationType::TRANSFER) {
                            return match($record->transfer_status) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'gray'
                            };
                        }
                        return match($record->status) {
                            'open' => 'danger',
                            'in_progress' => 'warning',
                            'completed' => 'success',
                            default => 'gray'
                        };
                    }),
            ])
            ->when($this->recordCount > 20, function($table) {
                return $table->paginated([20, 50, 100])
                            ->defaultPaginationPageOption(20);
            }, function($table) {
                return $table->paginated(false); // No pagination for <= 20 records
            })
            ->recordUrl(function (Service $record): string {
                $peripheral = $record->peripheral;
                if (!$peripheral) {
                    return '#'; 
                }
                return route('filament.admin.resources.peripherals.edit', [
                    'record' => $peripheral->token,
                    'activeRelationManager' => 'services',
                ]);
            })
            ->headerActions([
                TableAction::make('create_support')
                    ->label('Create Support')
                    ->action(function () {
                        // Initialize all required properties
                        $this->serviceType = 'device_support';
                        $this->relation_type = null;
                        $this->owner_id = Auth::id();
                        $this->support_type = 'onsite';
                        $this->status = 'open';
                        $this->date_attended = null;
                        $this->date_finished = null;
                        $this->hardware_checks = [];
                        $this->software_checks = [];
                        $this->system_health = null;
                        $this->remarks = null;
                        $this->rts_reason = null;
                        $this->rts_image = [];
                        $this->rts_status = 'pending';
                        $this->selectedPeripheral = null;
                        if (auth()->user()->hasRole('panel_user')) {
                            $this->loadUserDevices();
                        }
                        $this->isDeviceSupportModalOpen = true;
                    })
                    ->color('primary')
                    ->size('sm'),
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
                    TableAction::make('summary')
                        ->label('Summary')
                        ->icon('heroicon-m-chart-bar')
                        ->action('generateSummary')
                        ->disabled(fn () => !$this->isSubmitted || $this->table->getRecords()->count() === 0),
                ])
                ->label('Export')
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('gray')
                ->size('sm')
            ])
            ->actions([
                // No actions needed as we're making the entire row clickable
            ]);
    }

    public function loadUserDevices()
    {
        $userId = auth()->id();
        
        // Get all peripherals assigned to the current user
        $query = Peripheral::query()
            ->with(['type', 'brand', 'services' => function($query) {
                $query->latest()->with('user');
            }])
            ->whereHas('services', function ($query) use ($userId) {
                $query->where('owner_id', $userId);
            })
            ->limit(10);
            
        $this->userDevices = $query->get()->map(function($peripheral) {
            $latestService = $peripheral->services->first();
            $ownerName = $latestService?->user?->name ?? 'N/A';
            $isCurrentUserOwner = $latestService && $latestService->owner_id === auth()->id();
            
            return [
                'id' => $peripheral->id,
                'sn' => $peripheral->sn,
                'brand' => $peripheral->brand->name ?? 'Unknown',
                'type' => $peripheral->type->name ?? 'Unknown',
                'owner' => $ownerName,
                'isCurrentUserOwner' => $isCurrentUserOwner,
            ];
        })->toArray();
    }

    public function generateSummary()
    {
        $query = $this->getTableQuery();
        $data = $query->with(['user'])->get();
        
        return Excel::download(
            new ServiceReportSummaryByBureauDivision(
                data: $data,
                startDate: $this->startDate,
                endDate: $this->endDate
            ), 
            'services-summary-bureau-division.xlsx'
        );
    }

    public function generatePdf()
    {
        // Get the query with all necessary filters applied
        $query = $this->getTableQuery();
        
        // Apply sorting from the table if any
        if ($this->table->getSortColumn()) {
            $query->orderBy(
                $this->table->getSortColumn(), 
                $this->table->getSortDirection()
            );
        }

        // Fetch all records with their relationships
        $data = $query->with(['user', 'peripheral', 'createdBy', 'assignee'])->get();

        $selectedRelationTypeNames = collect($this->selectedRelationTypes)
            ->map(function ($type) {
                return RelationType::from($type)->value;
            })
            ->join(', ');

        $pdf = Pdf::loadView('pdfs.services-report', [
            'data' => $data,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'selectedRelationTypes' => $selectedRelationTypeNames,
            'startingNumber' => 1,
        ])->setPaper('a4', 'landscape')
        ->setOption('margin-top', 10)
        ->setOption('margin-right', 10)
        ->setOption('margin-bottom', 10)
        ->setOption('margin-left', 10);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'services-report.pdf');
    }

    public function generateExcel()
    {
        // Get the query with filters applied
        $query = $this->getTableQuery();
        
        // Apply sorting from the table if any
        if ($this->table->getSortColumn()) {
            $query->orderBy(
                $this->table->getSortColumn(), 
                $this->table->getSortDirection()
            );
        }
        
        return Excel::download(new ServiceReportExport(
            query: $query,
            startDate: $this->startDate,
            endDate: $this->endDate,
            selectedRelationTypes: $this->selectedRelationTypes
        ), 'services-report.xlsx');
    }

    // Support services property
    protected $supportServices = [
        'HW.Battery', 'HW.BIOS', 'HW.Desktop', 'HW.Format', 'HW.SSD', 'HW.Kiosk', 
        'HW.Laptop', 'HW.Memory', 'HW.Monitor', 'SW.Antivirus', 'SW.Rename', 
        'SW.Application', 'SW.Bios', 'SW.Desktop', 'SW.Domain', 'SW.Files', 
        'SW.FileSharing', 'SW.HRIPS', 'SW.Internet', 'SW.Laptop', 'SW.O365', 
        'SW.OS', 'SW.Printer', 'SW.Scanner', 'SW.Sophos', 'SW.Administrator',
        'Other.Assistance', 'Other.BackupFiles', 'Other.Network'
    ];
    
    public function refreshRecordCount()
    {
        $this->recordCount = $this->getTableQuery()->count();
    }

    public function search()
    {
        $data = $this->form->getState();
        $this->startDate = $data['startDate'];
        $this->endDate = $data['endDate'];
        $this->statusFilter = $data['statusFilter'] ?? 'all';
        $this->refreshRecordCount();
        
        // Check if any support services are selected
        $hasAnySupportService = !empty(array_intersect(
            $data['selectedRelationTypes'] ?? [], 
            $this->supportServices
        ));
        
        if ($hasAnySupportService) {
            // Replace all support services with single SUPPORT_SERVICES entry
            $this->selectedRelationTypes = array_values(array_filter(
                $data['selectedRelationTypes'] ?? [],
                fn($type) => !in_array($type, $this->supportServices)
            ));
            $this->selectedRelationTypes[] = 'SUPPORT_SERVICES';
        } else {
            $this->selectedRelationTypes = $data['selectedRelationTypes'] ?? [];
        }
        
        $this->isSubmitted = true;
        $this->table->query($this->getTableQuery());
    }



    public function getTableQuery(): Builder
    {
        if (!$this->isSubmitted) {
            return Service::query()->whereRaw('1 = 0');
        }
    
        $query = Service::query()
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('created_at', [
                    Carbon::parse($this->startDate)->startOfDay(),
                    Carbon::parse($this->endDate)->endOfDay(),
                ]);
            })
            ->when(!empty($this->selectedRelationTypes), function ($query) {
                if (in_array('SUPPORT_SERVICES', $this->selectedRelationTypes)) {
                    $query->where(function($q) {
                        $q->whereIn('relation_type', $this->supportServices)
                        ->orWhereIn('relation_type', array_diff($this->selectedRelationTypes, ['SUPPORT_SERVICES']));
                    });
                } else {
                    $query->whereIn('relation_type', $this->selectedRelationTypes);
                }
            })
            ->when($this->statusFilter && $this->statusFilter !== 'all', function ($query) {
                $query->where('status', $this->statusFilter);
            });
    
        // Filter by owner_id for panel users
        if (self::isPanelUser()) {
            $query->where('owner_id', auth()->id());
        }
    
        // sorting by created_at in descending order (newest first)
        $query->orderBy('created_at', 'desc');
    
        return $query;
    }

    public function openCreateSupportModal(): void
    {
        $this->isCreateSupportModalOpen = true;
    }
    
    public function closeCreateSupportModal(): void
    {
        $this->isCreateSupportModalOpen = false;
        $this->serviceType = null;
    }
    
    public function selectServiceType(string $type): void
    {
        $this->serviceType = $type;
        
        if ($type === 'device_support') {
            // Handle device support selection
            // Either open a nested modal or update the current one
            return;
        }
        
        // Handle other service types as in the ServiceSelector class
        if ($type === 'borrow_equipment') {
            $this->redirect(route('filament.admin.resources.support-requests.create', [
                'data' => ['request_type' => 'BORROW ICT EQUIPMENT']
            ]));
        } elseif ($type === 'hybrid_support') {
            $this->redirect(route('filament.admin.resources.support-requests.create') . '?request_type=HYBRID+MEETING+SUPPORT');
        } elseif ($type === 'it_supplies') {
            $this->redirect(route('filament.admin.resources.stock-requests.create'));
        } elseif ($type === 'maintenance') {
            $this->redirect(route('filament.admin.resources.maintenances.create', [
                'data' => ['request_type' => 'LED MAINTENANCE']
            ]));
        }
    }    

    public function closeDeviceSupportModal(): void
    {
        $this->isDeviceSupportModalOpen = false;
        $this->reset(['searchQuery', 'peripheralId', 'problemDescription', 'priority', 'selectedPeripheral']);
    }

    public function selectPeripheral($id): void
    {
        if (empty($id)) {
            $this->peripheralId = null;
            $this->selectedPeripheral = null;
            return;
        }
        
        $this->peripheralId = $id;
        
        $peripheral = Peripheral::with(['services' => function($query) {
            $query->latest()->with('user');
        }])->findOrFail($id);
        
        $this->selectedPeripheral = [
            'id' => $peripheral->id,
            'sn' => $peripheral->sn,
            'brand' => $peripheral->brand->name ?? 'Unknown',
            'type' => $peripheral->type->name ?? 'Unknown',
            'owner' => $peripheral->services->first()?->user?->name ?? 'N/A',
        ];
        
        $lastService = $peripheral->services->first();
        $this->owner_id = $lastService ? $lastService->owner_id : Auth::id();
        $this->date_attended = null;
        $this->date_finished = null;
    }

    public function processServiceRequest(): void
    {
        try {
            Log::info('Starting processServiceRequest method');
            
            if (!$this->serviceType) {
                Notification::make()
                    ->title('Please select a service type')
                    ->body('You need to select one of the service types: Device Support, Borrow Equipment, Hybrid Support, IT Supplies, or Maintenance')
                    ->danger()
                    ->persistent()
                    ->send();
                throw new Halt();
            }
            if ($this->serviceType === 'device_support') {
                if (!$this->peripheralId) {
                    Notification::make()
                        ->title('No device selected')
                        ->body('Please search for and select a device that needs support')
                        ->danger()
                        ->persistent()
                        ->send();
                    throw new Halt();
                }
                if (auth()->user()->hasRole('panel_user')) {
                    $peripheral = Peripheral::with(['services' => function($query) {
                        $query->latest();
                    }])->findOrFail($this->peripheralId);
                    
                    $latestService = $peripheral->services->first();
                    if (!$latestService || $latestService->owner_id !== auth()->id()) {
                        Notification::make()
                            ->title('Access denied')
                            ->body('You can only create support requests for devices assigned to you')
                            ->danger()
                            ->persistent()
                            ->send();
                        throw new Halt();
                    }
                }
                
                if (!in_array($this->relation_type, [RelationType::PMS->value, RelationType::RTS->value]) && 
                    (!$this->problemDescription || strlen($this->problemDescription) < 5)) {
                    Notification::make()
                        ->title('Problem description required')
                        ->body('Please provide a detailed description of the issue (at least 5 characters)')
                        ->danger()
                        ->persistent()
                        ->send();
                    throw new Halt();
                }
                
                if ($this->relation_type === RelationType::RTS->value) {
                    
                }
                
                if ($this->relation_type === RelationType::PMS->value) {
                    if (empty($this->hardware_checks) && empty($this->software_checks)) {
                        Notification::make()
                            ->title('Checks required')
                            ->body('Please select at least one hardware or software check item')
                            ->danger()
                            ->persistent()
                            ->send();
                        throw new Halt();
                    }
                    
                    if (!$this->system_health) {
                        Notification::make()
                            ->title('System health evaluation required')
                            ->body('Please provide an overall health assessment for this device')
                            ->danger()
                            ->persistent()
                            ->send();
                        throw new Halt();
                    }
                }
                
                $peripheral = Peripheral::findOrFail($this->peripheralId);
                
                $existingOpenService = Service::where('peripheral_id', $peripheral->id)
                    ->where('status', 'open')
                    ->first();
                    
                if ($existingOpenService) {
                    Notification::make()
                        ->title('Existing service request found')
                        ->body("This device already has an open service request (Job Order: {$existingOpenService->job_order_no})")
                        ->warning()
                        ->persistent()
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('view')
                                ->label('View Existing Request')
                                ->url(route('filament.admin.resources.peripherals.view', ['record' => $peripheral->token])),
                            \Filament\Notifications\Actions\Action::make('proceed')
                                ->label('Create New Request Anyway')
                                ->close()
                                ->dispatch('create-anyway'),
                        ])
                        ->send();
                    throw new Halt();
                }

                $service = new Service();
                $service->peripheral_id = $peripheral->id;
                $service->owner_id = $this->owner_id ?? Auth::id();
                $service->priority = $this->priority ?? 'medium';
                $service->status = auth()->user()->hasRole('panel_user') ? 'open' : ($this->status ?? 'open');
                $service->support_type = $this->support_type ?? 'onsite';
                $service->relation_type = $this->relation_type;
                $service->created_by = Auth::id();
                $service->assignee_id = $this->assignee_id;

                if ($this->relation_type === RelationType::RTS->value) {
                    $service->problem = 'FOR RTS'; // Auto-populate with "FOR RTS"
                } elseif (!in_array($this->relation_type, [RelationType::PMS->value])) {
                    $service->problem = $this->problemDescription;
                }

                if ($this->relation_type === RelationType::PMS->value) {
                    $service->hardware_checks = $this->hardware_checks;
                    $service->software_checks = $this->software_checks;
                    $service->system_health = $this->system_health;
                    $service->remarks = $this->remarks;
                }
                
                if ($this->relation_type === RelationType::RTS->value) {
                    $service->rts_reason = $this->rts_reason;
                    $service->rts_image = $this->rts_image ? [$this->rts_image] : [];
                    $service->rts_status = 'pending';
                }
                
                if (!auth()->user()->hasRole('panel_user')) {
                    if ($this->date_attended) {
                        $service->date_attended = $this->date_attended;
                    }
                    
                    if ($this->date_finished) {
                        $service->date_finished = $this->date_finished;
                    }
                }
                
                $service->save();

                $deviceInfo = $peripheral->brand->name ?? 'Device';
                $deviceInfo .= ' ' . $peripheral->sn;
                $notifiedUserIds = [];

                // Handle owner notification
                if ($service->owner_id && $service->owner_id !== Auth::id()) {
                    $owner = User::find($service->owner_id);
                    if ($owner) {
                        $this->sendServiceNotification(
                            $owner,
                            $service,
                            $peripheral,
                            'New Service Request',
                            "A new service request (#{$service->job_order_no}) has been created for your {$deviceInfo}."
                        );
                        $notifiedUserIds[] = $owner->id;
                    }
                }

                // Handle assignee notification
                if ($service->assignee_id && $service->assignee_id !== Auth::id()) {
                    $assignee = User::find($service->assignee_id);
                    if ($assignee && !in_array($assignee->id, $notifiedUserIds)) {
                        $this->sendServiceNotification(
                            $assignee,
                            $service,
                            $peripheral,
                            'New Service Assignment',
                            "You have been assigned to service request #{$service->job_order_no} for {$deviceInfo}."
                        );
                        $notifiedUserIds[] = $assignee->id;
                    }
                }

                // Only for RTS requests, we still need to notify super admins
                if ($this->relation_type === RelationType::RTS->value) {
                    $superAdmins = \App\Models\User::role('super_admin')->get();
                    foreach ($superAdmins as $admin) {
                        // Skip if this admin has already received a notification
                        if (in_array($admin->id, $notifiedUserIds)) {
                            continue;
                        }
                        
                        Notification::make()
                            ->title('New RTS Request')
                            ->body("A new Return to Store request has been submitted (Job Order: {$service->job_order_no})")
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('view')
                                    ->label('View Request')
                                    ->url(route('filament.admin.resources.peripherals.view', ['record' => $peripheral->token])),
                            ])
                            ->sendToDatabase($admin);
                        
                        $notifiedUserIds[] = $admin->id;
                    }
                }
                
                // Show success notification to the current user
                Notification::make()
                    ->title('Service request submitted successfully')
                    ->body("Your service request has been submitted with Job Order: {$service->job_order_no}")
                    ->success()
                    ->persistent()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('view')
                            ->label('View Your Request')
                            ->url(route('filament.admin.resources.peripherals.view', ['record' => $peripheral->token])),
                    ])
                    ->send();
                
                $this->reset([
                    'serviceType', 'searchQuery', 'peripheralId', 'problemDescription', 'priority',
                    'rts_reason', 'rts_image', 'hardware_checks', 'software_checks',
                    'system_health', 'remarks', 'assignee_id'
                ]);
                
                $this->redirect("search-services");
            } else if ($this->serviceType === 'hybrid_support') {
                $this->redirect(route('filament.admin.resources.support-requests.create', [
                    'data' => ['request_type' => 'HYBRID MEETING SUPPORT']
                ]));
            } else if ($this->serviceType === 'borrow_equipment') {
                $this->redirect(route('filament.admin.resources.support-requests.create', [
                    'data' => ['request_type' => 'BORROW ICT EQUIPMENT']
                ]));
            } else if ($this->serviceType === 'it_supplies') {
                $this->redirect(route('filament.admin.resources.stock-requests.create'));
            } else if ($this->serviceType === 'maintenance') {
                $this->redirect(route('filament.admin.resources.maintenances.create'));
            }
        } catch (Halt $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error in processServiceRequest: ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
                'peripheral_id' => $this->peripheralId ?? 'null',
                'service_type' => $this->serviceType ?? 'null',
                'problemDescription' => $this->problemDescription ?? 'null',
                'owner_id' => $this->owner_id ?? 'null',
                'relation_type' => $this->relation_type ?? 'null',
            ]);
            
            Notification::make()
                ->title('Error creating service request')
                ->body("An error occurred: {$e->getMessage()}")
                ->danger()
                ->persistent()
                ->send();
            throw new Halt();
        }
    }

    protected function sendServiceNotification(User $user, Service $service, Peripheral $peripheral, string $title, string $body): void
    {
        // Use Filament's built-in notification system for database notifications
        Notification::make()
            ->title($title)
            ->body($body)
            ->actions([
                \Filament\Notifications\Actions\Action::make('view')
                    ->label('View Request')
                    ->url(route('filament.admin.resources.peripherals.view', ['record' => $peripheral->token])),
            ])
            ->sendToDatabase($user);
        
        // Also send a flash notification if it's the current user
        if ($user->id === auth()->id()) {
            Notification::make()
                ->title($title)
                ->body($body)
                ->actions([
                    \Filament\Notifications\Actions\Action::make('view')
                        ->label('View Request') 
                        ->url(route('filament.admin.resources.peripherals.view', ['record' => $peripheral->token]))
                        ->markAsRead(),
                ])
                ->send();
        }
    }
}