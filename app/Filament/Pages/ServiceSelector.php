<?php

namespace App\Filament\Pages;

use App\Models\Peripheral;
use App\Models\Service;
use App\Models\SupportRequest;
use App\Enums\RelationType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\Placeholder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Log;

class ServiceSelector extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationLabel = 'Create Support';
    protected static ?int $navigationSort = 0;
    protected static ?string $title = 'Create Support';
    protected static string $view = 'filament.pages.service-selector';
    
    // Existing device support properties
    public ?string $serviceType = null;
    public ?string $searchQuery = null;
    public ?string $peripheralId = null;
    public ?string $problemDescription = null;
    public ?string $priority = 'medium';
    public ?string $relation_type = null;
    public ?string $owner_id = null;
    public ?string $support_type = 'onsite';
    public ?string $status = null;
    public $date_attended = null;
    public $date_finished = null;
    public ?string $received_by_id = null;
    public ?string $equipment_status = 'PENDING';
    public ?array $hardware_checks = [];
    public ?array $software_checks = [];
    public ?string $system_health = null;
    public ?string $remarks = null;
    public ?string $rts_reason = null;
    public ?array $rts_image = [];
    public ?string $rts_status = 'pending';
    public bool $isDeviceSupportModalOpen = false;
    public ?array $selectedPeripheral = null;
    public ?string $assignee_id = null;
    public $equipment_search = '';
public $searchInProgress = false;
    
    // New borrow equipment properties
    public bool $isBorrowEquipmentModalOpen = false;
    public ?array $selectedEquipment = [];
    public ?string $accessories = null;
    public ?string $purpose = null;
    public ?string $time_duration = null;
    public ?string $location_of_activity = null;
    public $date_requested = null;

    // In processServiceRequest() method for borrow_equipment case, use this property:

    
    // Device Support Modal Functions
    public function openDeviceSupportModal(): void
    {
        \Illuminate\Support\Facades\Log::info('Opening device support modal');
        $this->isDeviceSupportModalOpen = true;
    }

    public function closeDeviceSupportModal(): void
    {
        $this->isDeviceSupportModalOpen = false;
        $this->reset(['searchQuery', 'peripheralId', 'problemDescription', 'priority', 'selectedPeripheral']);
    }
    
    // Borrow Equipment Modal Functions
    public function openBorrowEquipmentModal(): void
    {
        \Illuminate\Support\Facades\Log::info('Opening borrow equipment modal');
        $this->isBorrowEquipmentModalOpen = true;
    }
    
    public function closeBorrowEquipmentModal(): void
    {
        $this->isBorrowEquipmentModalOpen = false;
        $this->reset([
            'selectedEquipment', 
            'accessories', 
            'purpose', 
            'time_duration', 
            'location_of_activity',
            'equipment_search',
            'searchInProgress'
        ]);
    }

    public function mount(): void
    {
        if (auth()->user()->hasRole('panel_user')) {
            $this->redirect(route('filament.admin.pages.dashboard'));
            return;
        }

        $this->relation_type = RelationType::NEW->value;
        $this->owner_id = Auth::id();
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
        $this->date_requested = now()->timezone('Asia/Manila');
        $this->received_by_id = Auth::id();

        $pendingServices = Service::where('owner_id', Auth::id())
            ->where('status', 'open')
            ->count();
            
        if ($pendingServices > 0) {
            Notification::make()
                ->title("You have {$pendingServices} pending service requests")
                ->body('Your previous service requests are still being processed.')
                ->info()
                ->send();
        }
    }

    public static function shouldRegisterNavigation(): bool
    {
        return !auth()->user()->hasRole(['panel_user', 'ticket_admin']);
    }
    
    public function selectServiceType(string $type): void
    {
        $this->serviceType = $type;
        
        if ($type === 'device_support') {
            $this->isDeviceSupportModalOpen = true;
            return;
        }
        
        if ($type === 'borrow_equipment') {
            $this->isBorrowEquipmentModalOpen = true;
            return;
        }
        
        if ($type === 'hybrid_support') {
            $this->redirect(route('filament.admin.resources.support-requests.create') . '?request_type=HYBRID+MEETING+SUPPORT');
        } elseif ($type === 'it_supplies') {
            $this->redirect(route('filament.admin.resources.stock-requests.create'));
        } elseif ($type === 'maintenance') {
            $this->redirect(route('filament.admin.resources.maintenances.create', [
                'data' => ['request_type' => 'LED MAINTENANCE']
            ]));
        }
    }
    
    public function updatedServiceType(): void
    {
        $this->reset([
            'searchQuery', 'peripheralId', 'problemDescription', 'priority',
            'rts_reason', 'rts_image', 'hardware_checks', 'software_checks',
            'system_health', 'remarks', 'selectedEquipment', 'accessories', 
            'purpose', 'time_duration', 'location_of_activity'
        ]);
        
        $this->relation_type = RelationType::NEW->value;
        $this->owner_id = Auth::id();
        $this->support_type = 'onsite';
        $this->status = 'open';
        $this->date_attended = null;
        $this->date_finished = null;
        $this->rts_status = 'pending';
    }
    
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('serviceType'),
                Forms\Components\Hidden::make('relation_type')
                    ->default(RelationType::NEW->value),
                Forms\Components\Hidden::make('owner_id')
                    ->default(Auth::id()),
            ]);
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
    
    public function toggleEquipmentSelection($id): void
    {
        // Find if this equipment is already selected
        $existingIndex = collect($this->selectedEquipment)->search(function ($item) use ($id) {
            return $item['id'] === $id;
        });
        
        if ($existingIndex !== false) {
            // Remove from selected equipment
            $equipment = collect($this->selectedEquipment);
            $equipment->forget($existingIndex);
            $this->selectedEquipment = $equipment->values()->toArray();
        } else {
            // Add to selected equipment
            $peripheral = Peripheral::with(['type', 'brand'])->findOrFail($id);
            
            $this->selectedEquipment[] = [
                'id' => $peripheral->id,
                'sn' => $peripheral->sn,
                'brand' => $peripheral->brand->name ?? 'Unknown',
                'type' => $peripheral->type->name ?? 'Unknown',
            ];
        }
    }
    
    protected function getFormActions(): array
    {
        return [
            Action::make('submit')
                ->label('Submit Request')
                ->submit('processServiceRequest')
                ->color('primary')
                ->disabled(fn () => !$this->peripheralId)
                ->icon('heroicon-o-check')
        ];
    }
    
    public function getAvailableEquipment(): array
    {
        // Get unavailable equipment IDs
        $unavailableEquipmentIds = SupportRequest::query()
            ->whereNotNull('peripheral_id')
            ->where(function ($query) {
                $query->whereNotNull('date_released')
                    ->whereNotNull('released_by_id')
                    ->whereNull('date_returned');
            })
            ->orWhere(function ($query) {
                $query->whereNull('date_released')
                    ->whereNull('date_returned')
                    ->when(auth()->user()->hasRole('panel_user'), function ($q) {
                        $q->where('created_by', '!=', auth()->id());
                    });
            })
            ->pluck('peripheral_id')
            ->unique()
            ->toArray();
        
        // Get available equipment
        return Peripheral::query()
            ->where('service_unit', 1)
            ->whereNotIn('id', $unavailableEquipmentIds)
            ->with(['type', 'brand'])
            ->get()
            ->map(function ($peripheral) {
                return [
                    'id' => $peripheral->id,
                    'sn' => $peripheral->sn,
                    'brand' => $peripheral->brand->name ?? 'Unknown',
                    'type' => $peripheral->type->name ?? 'Unknown',
                    'description' => "{$peripheral->type->name} / {$peripheral->brand->name} / {$peripheral->sn}",
                ];
            })
            ->toArray();
    }
    
    public function searchEquipment(string $query = null): array
    {
        if (!$query || strlen($query) < 3) {
            return [];
        }
        
        $equipment = $this->getAvailableEquipment();
        
        return collect($equipment)
            ->filter(function ($item) use ($query) {
                $searchString = strtolower($item['sn'] . ' ' . $item['brand'] . ' ' . $item['type']);
                return str_contains($searchString, strtolower($query));
            })
            ->values()
            ->toArray();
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
                    if (!$this->rts_reason || strlen($this->rts_reason) < 5) {
                        Notification::make()
                            ->title('Return reason required')
                            ->body('Please provide a detailed reason for returning this device')
                            ->danger()
                            ->persistent()
                            ->send();
                        throw new Halt();
                    }
                    
                    if (empty($this->rts_image)) {
                        Notification::make()
                            ->title('Images required')
                            ->body('Please upload at least one image of the device being returned')
                            ->danger()
                            ->persistent()
                            ->send();
                        throw new Halt();
                    }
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
                // In the service creation section of the processServiceRequest method:
                $service->assignee_id = $this->assignee_id;
                $service->created_by = Auth::id();

                if (!in_array($this->relation_type, [RelationType::PMS->value, RelationType::RTS->value])) {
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
                
                if ($this->relation_type === RelationType::RTS->value) {
                    $superAdmins = \App\Models\User::role('super_admin')->get();
                    foreach ($superAdmins as $admin) {
                        Notification::make()
                            ->title('New RTS Request')
                            ->body("A new Return to Store request has been submitted (Job Order: {$service->job_order_no})")
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('view')
                                    ->label('View Request')
                                    ->url(route('filament.admin.resources.peripherals.view', ['record' => $peripheral->token])),
                            ])
                            ->sendToDatabase($admin);
                    }
                } else {
                    $superAdmins = \App\Models\User::role('super_admin')->get();
                    foreach ($superAdmins as $admin) {
                        Notification::make()
                            ->title('New service request')
                            ->body("A new service request has been submitted for {$peripheral->brand->name} {$peripheral->sn}")
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('view')
                                    ->label('View Request')
                                    ->url(route('filament.admin.resources.peripherals.view', ['record' => $peripheral->token])),
                            ])
                            ->sendToDatabase($admin);
                    }
                }
                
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
                    'system_health', 'remarks'
                ]);
                
                $this->redirect("service-selector");
            } else if ($this->serviceType === 'borrow_equipment') {
                // Process borrow equipment request
                if (empty($this->selectedEquipment)) {
                    Notification::make()
                        ->title('No equipment selected')
                        ->body('Please select at least one equipment item to borrow')
                        ->danger()
                        ->persistent()
                        ->send();
                    throw new Halt();
                }
                
                if (empty($this->purpose) || strlen($this->purpose) < 3) {
                    Notification::make()
                        ->title('Purpose required')
                        ->body('Please provide the title/purpose of the event')
                        ->danger()
                        ->persistent()
                        ->send();
                    throw new Halt();
                }
                
                if (empty($this->time_duration)) {
                    Notification::make()
                        ->title('Time duration required')
                        ->body('Please specify how long you need to borrow the equipment')
                        ->danger()
                        ->persistent()
                        ->send();
                    throw new Halt();
                }
                
                if (empty($this->location_of_activity)) {
                    Notification::make()
                        ->title('Location required')
                        ->body('Please specify where the equipment will be used')
                        ->danger()
                        ->persistent()
                        ->send();
                    throw new Halt();
                }
                
                // Create a new support request
                $supportRequest = new SupportRequest();
                $supportRequest->request_type = 'BORROW ICT EQUIPMENT';
                $supportRequest->created_by = Auth::id();
                $supportRequest->accessories = $this->accessories;
                $supportRequest->purpose = $this->purpose;
                $supportRequest->time_duration = $this->time_duration;
                $supportRequest->location_of_activity = $this->location_of_activity;
                $supportRequest->date = $this->date_requested ?? now()->timezone('Asia/Manila');
                $supportRequest->received_by_id = Auth::id();
                $supportRequest->equipment_status = 'PENDING';
                $supportRequest->received_by_id = $this->received_by_id ?? Auth::id();
                $supportRequest->save();
                
                // Attach the selected peripherals to the support request
                $peripheralIds = collect($this->selectedEquipment)->pluck('id')->toArray();
                $supportRequest->peripherals()->attach($peripheralIds);
                
                // Notify super admins about the new request
                $superAdmins = \App\Models\User::role('super_admin')->get();
                foreach ($superAdmins as $admin) {
                    Notification::make()
                        ->title('New Equipment Borrow Request')
                        ->body("A new equipment borrow request has been submitted (Control #: {$supportRequest->control_number})")
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('view')
                                ->label('View Request')
                                ->url(route('filament.admin.resources.support-requests.edit', ['record' => $supportRequest->id])),
                        ])
                        ->sendToDatabase($admin);
                }
                
                Notification::make()
                    ->title('Equipment borrow request submitted successfully')
                    ->body("Your request has been submitted with Control #: {$supportRequest->control_number}")
                    ->success()
                    ->persistent()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('view')
                            ->label('View Your Request')
                            ->url(route('filament.admin.resources.support-requests.edit', ['record' => $supportRequest->id])),
                    ])
                    ->send();
                
                $this->reset([
                    'serviceType', 'selectedEquipment', 'accessories', 'purpose', 
                    'time_duration', 'location_of_activity'
                ]);
                
                $this->redirect("service-selector");
            } else if ($this->serviceType === 'hybrid_support') {
                $this->redirect(route('filament.admin.resources.support-requests.create', [
                    'data' => ['request_type' => 'HYBRID MEETING SUPPORT']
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
    
    public function createAnyway(): void
    {
        try {
            $peripheral = Peripheral::findOrFail($this->peripheralId);
            
            $service = new Service();
            $service->peripheral_id = $peripheral->id;
            $service->owner_id = $this->owner_id ?? Auth::id();
            $service->problem = $this->problemDescription;
            $service->priority = $this->priority ?? 'medium';
            $service->status = auth()->user()->hasRole('panel_user') ? 'open' : 'completed';
            $service->support_type = $this->support_type ?? 'onsite';
            $service->relation_type = $this->relation_type;
            $service->created_by = Auth::id();

            if ($this->relation_type === RelationType::PMS->value) {
                $service->hardware_checks = $this->hardware_checks;
                $service->software_checks = $this->software_checks;
                $service->system_health = $this->system_health;
                $service->remarks = $this->remarks;
            }
            
            $service->save();
            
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
            
            $this->reset(['serviceType', 'searchQuery', 'peripheralId', 'problemDescription', 'priority']);
            
            $this->redirect("service-selector");
        } catch (\Exception $e) {
            Log::error('Error in createAnyway: ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
                'peripheral_id' => $this->peripheralId ?? 'null',
            ]);
            
            Notification::make()
                ->title('Error creating service request')
                ->body("An error occurred: {$e->getMessage()}")
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function updatedEquipmentSearch($value)
    {
        if (empty($value)) {
            $this->searchInProgress = false;
            return;
        }
        
        if (strlen($value) >= 3) {
            $this->searchInProgress = true;
        } else {
            $this->searchInProgress = false;
        }
    }
    public function getDeviceFormFields(): array
    {
        $fields = [];
        
        if (!$this->peripheralId) {
            $fields[] = TextInput::make('searchQuery')
                ->label('Search by Serial Number or Owner Name')
                ->placeholder('Enter at least 3 characters to search')
                ->helperText('You can search by serial number, device name, or owner name')
                ->live(debounce: 500);
            $fields[] = Placeholder::make('searchResults')
                ->content(function (Forms\Get $get) {
                    $query = $get('searchQuery');
                    
                    if (!$query || strlen($query) < 3) {
                        return new \Illuminate\Support\HtmlString('
                            <div class="p-4 rounded-lg bg-gray-50 text-center">
                                <p class="text-sm text-gray-500">Enter at least 3 characters to search by serial number or owner name</p>
                            </div>
                        ');
                    }
                    
                    // First, search for matching users by encrypted name
                    $matchingUserIds = User::searchByName($query)->pluck('id')->toArray();
                    
                    // Then search peripherals
                    $results = Peripheral::query()
                        ->where(function($query) use ($get) {
                            $searchTerm = $get('searchQuery');
                            $query->where('sn', 'like', "%{$searchTerm}%")
                                ->orWhere('computer_name', 'like', "%{$searchTerm}%");
                        })
                        ->orWhereHas('services', function ($query) use ($matchingUserIds) {
                            if (!empty($matchingUserIds)) {
                                $query->whereIn('owner_id', $matchingUserIds);
                            }
                        })
                        ->with(['type', 'brand', 'services' => function($query) {
                            $query->latest()->with('user');
                        }])
                        ->limit(10)
                        ->get();
                    
                    if ($results->isEmpty()) {
                        return new \Illuminate\Support\HtmlString('
                            <div class="p-4 rounded-lg bg-gray-50 text-center">
                                <h3 class="mt-2 text-sm font-medium text-gray-900">No devices found</h3>
                                <p class="mt-1 text-sm text-gray-500">Try a different search term or contact IT support if you need help finding your device</p>
                            </div>
                        ');
                    }
                    
                    $html = '<div class="space-y-2 mb-4">';
                    foreach ($results as $peripheral) {
                        $latestService = $peripheral->services->first();
                        $ownerName = $latestService?->user?->name ?? 'N/A';
                        
                        $html .= '
                            <div class="p-2 border border-gray-200 rounded-lg cursor-pointer transition hover:border-primary-500 hover:shadow-md" wire:click="selectPeripheral(\'' . $peripheral->id . '\')">
                                <div class="flex justify-between items-center space-x-2">
                                    <div class="flex-grow">
                                        <div class="font-medium text-gray-900 text-sm">' . htmlspecialchars($peripheral->sn) . '</div>
                                        <div class="text-xs text-gray-600">' . htmlspecialchars($peripheral->brand->name ?? 'Unknown') . ' - ' . htmlspecialchars($peripheral->type->name ?? 'Unknown') . '</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs font-medium text-gray-900">Owner</div>
                                        <div class="text-xs text-gray-600">' . htmlspecialchars($ownerName) . '</div>
                                    </div>
                                </div>
                            </div>
                        ';
                    }
                    $html .= '</div>';
                    
                    return new \Illuminate\Support\HtmlString($html);
                });   
            
        } else {
            $fields[] = Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\Select::make('relation_type')
                        ->label('Service Type')
                        ->options(\App\Enums\RelationType::getKeyValues())
                        ->default(RelationType::NEW->value)
                        ->required()
                        ->reactive(),
                        
                    Forms\Components\Select::make('owner_id')
                        ->label('Current User')
                        ->options(function() {
                            return \App\Models\User::all()->pluck('name', 'id');
                        })
                        ->searchable()
                        ->default(fn () => Auth::id())
                        ->required(),
                ]);
            
            $fields[] = Forms\Components\Section::make('PMS Checklist')
                ->schema([
                    Forms\Components\Group::make()
                        ->label('Hardware')
                        ->schema([
                            Forms\Components\CheckboxList::make('hardware_checks')
                                ->label('Hardware Maintenance')
                                ->options([
                                    'cleaning' => 'Physical Cleaning',
                                    'components' => 'Component Check',
                                    'thermal' => 'Thermal Management',
                                ])
                                ->columns(3),
                        ]),

                    Forms\Components\Group::make()
                        ->label('Software')
                        ->schema([
                            Forms\Components\CheckboxList::make('software_checks')
                                ->label('Software Updates')
                                ->options([
                                    'windows' => 'Windows Update',
                                    'office365' => 'Office 365',
                                    'antivirus' => 'Antivirus',
                                    'ninjaone' => 'NinjaOne Agent',
                                ])
                                ->columns(4),
                        ]),

                    Forms\Components\Group::make()
                        ->label('System Status')
                        ->schema([
                            Forms\Components\Select::make('system_health')
                                ->label('Overall Health')
                                ->options([
                                    'good' => 'Good',
                                    'fair' => 'Fair',
                                    'poor' => 'Poor',
                                ])
                                ->required(),
                            Forms\Components\Textarea::make('remarks')
                                ->label('Additional Remarks')
                                ->rows(2),
                        ])
                        ->columns(2),
                ])
                ->visible(fn () => $this->relation_type === RelationType::PMS->value)
                ->columnSpan('full');
                
            $fields[] = Forms\Components\Section::make('Return to Store (RTS) Details')
                ->schema([
                    Forms\Components\Textarea::make('rts_reason')
                        ->label('Reason for Return')
                        ->helperText('Please provide a detailed reason why this device is being returned to the store')
                        ->required()
                        ->rows(3),
                        
                    Forms\Components\FileUpload::make('rts_image')
                        ->label('Image of the Device')
                        ->helperText('Please upload a photo showing the current condition of the device')
                        ->image()
                        ->disk('public')
                        ->directory('rts-images')
                        ->visibility('public')
                        ->required()
                        ->downloadable()
                        ->acceptedFileTypes(['image/jpeg', 'image/png']),
                        
                    Forms\Components\Hidden::make('rts_status')
                        ->default('pending'),
                ])
                ->visible(fn () => $this->relation_type === RelationType::RTS->value)
                ->columnSpan('full');
            
            $fields[] = Forms\Components\Textarea::make('problemDescription')
                ->label('Problem Description')
                ->placeholder('Please provide details about the problem you\'re experiencing with this device')
                ->helperText('Be specific to help our technicians diagnose and resolve your issue faster')
                ->required()
                ->rows(3)
                ->maxLength(1000)
                ->visible(fn () => !in_array($this->relation_type, [
                    RelationType::PMS->value,
                    RelationType::RTS->value
                ]));
            
            $fields[] = Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\Select::make('priority')
                        ->label('Priority')
                        ->options([
                            'low' => 'Low - Not urgent, can wait',
                            'medium' => 'Medium - Normal priority',
                            'high' => 'High - Urgent issue affecting work',
                        ])
                        ->default('medium')
                        ->required(),
                        
                    Forms\Components\Select::make('support_type')
                        ->label('Support Type')
                        ->options([
                            'onsite' => 'Onsite',
                            'remote' => 'Remote',
                            'pullout' => 'Pull-Out',
                        ])
                        ->default('onsite')
                        ->required(),
                ]);
            
            if (!auth()->user()->hasRole('panel_user')) {
                $fields[] = Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\DateTimePicker::make('date_attended')
                            ->native(false)
                            ->label('Date Attended')
                            ->default(now()->timezone('Asia/Manila')),
                            
                        Forms\Components\DateTimePicker::make('date_finished')
                            ->native(false)
                            ->label('Date Finished')
                            ->default(now()->timezone('Asia/Manila')->addMinutes(30)),
                    ]);
                    
                $fields[] = Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'open' => 'Open',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                    ])
                    ->default(function () {
                        return auth()->user()->hasRole('panel_user') ? 'open' : 'completed';
                    });
                
                    // Inside the getDeviceFormFields() method, add this code after the status field
                $fields[] = Forms\Components\Select::make('assignee_id')
                    ->label('Assign To')
                    ->relationship('assignee', 'name', function ($query) {
                        // Filter for only technician and super_admin roles
                        $query->whereHas('roles', function ($q) {
                            $q->whereIn('name', ['technician', 'super_admin']);
                        });
                    })
                    ->searchable()
                    ->preload()
                    ->placeholder('Select staff member to handle this request')
                    ->default(function () {
                        // Get the current authenticated user
                        $user = auth()->user();
                        
                        // Check if the current user has the technician or super_admin role
                        if ($user->hasRole(['technician', 'super_admin'])) {
                            return $user->id;
                        }
                        
                        return null; // No default if user doesn't have the required role
                    })
                    ->visible(fn () => auth()->user()->hasRole(['technician', 'super_admin']))
                    ->hidden(fn () => auth()->user()->hasRole('panel_user'));
                
            }
        }
        
        return $fields;
    }
    
    public function getBorrowEquipmentFormFields(): array
    {
        $fields = [];
        
        // Equipment Selection Section
        $fields[] = Forms\Components\Section::make('Select Equipment')
            ->schema([
                Forms\Components\TextInput::make('equipment_search')
                    ->label('Search Equipment')
                    ->placeholder('Enter at least 3 characters to search')
                    ->helperText('You can search by serial number, brand, or equipment type')
                    ->reactive()
                    ->afterStateUpdated(function ($state) {
                        $this->equipment_search_results = $this->searchEquipment($state);
                    }),
                    
                Forms\Components\Placeholder::make('equipment_search_results')
                    ->label('Available Equipment')
                    ->content(function () {
                        if (!isset($this->equipment_search) || strlen($this->equipment_search) < 3) {
                            // If no search term, display all available equipment
                            $availableEquipment = $this->getAvailableEquipment();
                            
                            if (empty($availableEquipment)) {
                                return new \Illuminate\Support\HtmlString('
                                    <div class="p-4 rounded-lg bg-gray-50 text-center">
                                        <p class="text-sm text-gray-500">No equipment is currently available for borrowing</p>
                                    </div>
                                ');
                            }
                            
                            $html = '<div class="space-y-2 mb-4 max-h-80 overflow-y-auto">';
                            foreach ($availableEquipment as $equipment) {
                                // Check if this equipment is selected
                                $isSelected = collect($this->selectedEquipment)->contains('id', $equipment['id']);
                                $selectionClass = $isSelected ? 'border-primary-500 bg-primary-50' : 'border-gray-200';
                                
                                $html .= '
                                    <div class="p-2 border ' . $selectionClass . ' rounded-lg cursor-pointer transition hover:border-primary-500 hover:shadow-md" wire:click="toggleEquipmentSelection(\'' . $equipment['id'] . '\')">
                                        <div class="flex justify-between items-center space-x-2">
                                            <div class="flex-grow">
                                                <div class="font-medium text-gray-900 text-sm">' . htmlspecialchars($equipment['type']) . ' - ' . htmlspecialchars($equipment['brand']) . '</div>
                                                <div class="text-xs text-gray-600">SN: ' . htmlspecialchars($equipment['sn']) . '</div>
                                            </div>
                                            <div class="text-right">
                                                ' . ($isSelected ? '<svg class="h-5 w-5 text-primary-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>' : '') . '
                                            </div>
                                        </div>
                                    </div>
                                ';
                            }
                            $html .= '</div>';
                            
                            return new \Illuminate\Support\HtmlString($html);
                        } else {
                            // Display search results
                            $searchResults = $this->searchEquipment($this->equipment_search);
                            
                            if (empty($searchResults)) {
                                return new \Illuminate\Support\HtmlString('
                                    <div class="p-4 rounded-lg bg-gray-50 text-center">
                                        <p class="text-sm text-gray-500">No equipment found matching your search criteria</p>
                                    </div>
                                ');
                            }
                            
                            $html = '<div class="space-y-2 mb-4 max-h-80 overflow-y-auto">';
                            foreach ($searchResults as $equipment) {
                                // Check if this equipment is selected
                                $isSelected = collect($this->selectedEquipment)->contains('id', $equipment['id']);
                                $selectionClass = $isSelected ? 'border-primary-500 bg-primary-50' : 'border-gray-200';
                                
                                $html .= '
                                    <div class="p-2 border ' . $selectionClass . ' rounded-lg cursor-pointer transition hover:border-primary-500 hover:shadow-md" wire:click="toggleEquipmentSelection(\'' . $equipment['id'] . '\')">
                                        <div class="flex justify-between items-center space-x-2">
                                            <div class="flex-grow">
                                                <div class="font-medium text-gray-900 text-sm">' . htmlspecialchars($equipment['type']) . ' - ' . htmlspecialchars($equipment['brand']) . '</div>
                                                <div class="text-xs text-gray-600">SN: ' . htmlspecialchars($equipment['sn']) . '</div>
                                            </div>
                                            <div class="text-right">
                                                ' . ($isSelected ? '<svg class="h-5 w-5 text-primary-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>' : '') . '
                                            </div>
                                        </div>
                                    </div>
                                ';
                            }
                            $html .= '</div>';
                            
                            return new \Illuminate\Support\HtmlString($html);
                        }
                    }),
                
                Forms\Components\Placeholder::make('selected_equipment_summary')
                    ->label('Selected Equipment')
                    ->content(function () {
                        if (empty($this->selectedEquipment)) {
                            return new \Illuminate\Support\HtmlString('
                                <div class="p-4 rounded-lg bg-gray-50 text-center">
                                    <p class="text-sm text-gray-500">No equipment selected yet</p>
                                </div>
                            ');
                        }
                        
                        $html = '<div class="space-y-2 mb-4">';
                        foreach ($this->selectedEquipment as $equipment) {
                            $html .= '
                                <div class="p-2 border border-primary-200 bg-primary-50 rounded-lg flex justify-between">
                                    <div>
                                        <div class="font-medium text-gray-900 text-sm">' . htmlspecialchars($equipment['type']) . ' - ' . htmlspecialchars($equipment['brand']) . '</div>
                                        <div class="text-xs text-gray-600">SN: ' . htmlspecialchars($equipment['sn']) . '</div>
                                    </div>
                                    <button type="button" class="text-gray-400 hover:text-gray-500" wire:click="toggleEquipmentSelection(\'' . $equipment['id'] . '\')">
                                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            ';
                        }
                        $html .= '</div>';
                        
                        return new \Illuminate\Support\HtmlString($html);
                    }),
            ]);
            
        // Request Details Section
        $fields[] = Forms\Components\Section::make('Request Details')
            ->schema([
                Forms\Components\TextInput::make('accessories')
                    ->label('Other Accessories')
                    ->placeholder('List any additional accessories needed')
                    ->helperText('Optional: Specify any other items not listed above'),
                    
                Forms\Components\TextInput::make('purpose')
                    ->label('Title of Event')
                    ->placeholder('Enter the purpose or event title')
                    ->helperText('Required: Provide the name or purpose of the event')
                    ->required(),
                    
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('time_duration')
                            ->label('Time/Duration')
                            ->options([
                                // Hours
                                '1 HOUR' => '1 HOUR',
                                '2 HOURS' => '2 HOURS',
                                '3 HOURS' => '3 HOURS',
                                '4 HOURS' => '4 HOURS',
                                '5 HOURS' => '5 HOURS',
                                '6 HOURS' => '6 HOURS',
                                '7 HOURS' => '7 HOURS',
                                '8 HOURS' => '8 HOURS',
                                // Days
                                '1 DAY' => '1 DAY', 
                                '2 DAYS' => '2 DAYS',
                                '3 DAYS' => '3 DAYS',
                                '4 DAYS' => '4 DAYS',
                                '5 DAYS' => '5 DAYS',
                                // Weeks
                                '1 WEEK' => '1 WEEK',
                                '2 WEEKS' => '2 WEEKS',
                                '3 WEEKS' => '3 WEEKS',
                                // Months
                                '1 MONTH' => '1 MONTH',
                                '2 MONTHS' => '2 MONTHS',
                                '3 MONTHS' => '3 MONTHS'
                            ])
                            ->placeholder('Select duration')
                            ->searchable()
                            ->required(),
                            
                        Forms\Components\TextInput::make('location_of_activity')
                            ->label('Location of Activity')
                            ->placeholder('Where will the equipment be used?')
                            ->required(),
                    ]),
                    
                Forms\Components\DatePicker::make('date_requested')
                    ->label('Date Requested')
                    ->default(now()->timezone('Asia/Manila'))
                    ->required(),
                
                Forms\Components\Select::make('received_by_id')
                    ->label('Requested By')
                    ->searchable()
                    ->relationship('receivedBy', 'name')
                    ->default(fn () => Auth::id())
                    ->visible(fn () => !auth()->user()->hasRole('panel_user'))
                    ->required(),
            ]);
            
        return $fields;
    }
}