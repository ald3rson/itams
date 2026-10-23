<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncidentResource\Pages;
use App\Models\Ticket;
use Filament\Forms;
use Filament\Forms\Form;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Filament\Resources\IncidentResource\RelationManagers;
use Illuminate\Support\Facades\DB;


class IncidentResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';
    
    protected static ?string $navigationGroup = 'Ticketing System';
    
    protected static ?string $navigationLabel = 'Incidents';
    
    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Incident';
    
    protected static ?string $pluralModelLabel = 'Incidents';

    protected static ?string $createButtonLabel = 'New Incident';

    public static function getGloballySearchResultTitle(Model $record): string
    {
        return "Incident #{$record->job_order_no}";
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->whereHas('type', function (Builder $query) {
                $query->where('name', 'Incident');
            });
        
        // If user is super_admin, they can see all tickets
        if (auth()->user()->hasRole(['super_admin'])) {
            return $query;
        }
        
        // If user is admin or ticket_admin, filter by their section
        if (auth()->user()->hasRole(['admin', 'ticket_admin'])) {
            $userSection = auth()->user()->section;
            
            // If ticket_admin has no section specified, allow them to see all tickets (like super_admin)
            if (auth()->user()->hasRole('ticket_admin') && empty($userSection)) {
                return $query;
            }
            
            $sectionCategories = [];
            
            // Map section to appropriate categories
            if ($userSection === 'CSS') {
                $sectionCategories = ['hardware', 'software'];
            } elseif ($userSection === 'NS') {
                $sectionCategories = ['network', 'email'];
            } elseif ($userSection === 'IS') {
                $sectionCategories = ['account', 'system'];
            } elseif ($userSection === 'DB') {
                $sectionCategories = ['database'];
            }
            
            return $query->where(function ($query) use ($sectionCategories) {
                // Admin/ticket_admin can see tickets from their section categories
                $query->whereHas('category', function ($categoryQuery) use ($sectionCategories) {
                    $categoryQuery->whereIn(DB::raw('LOWER(name)'), $sectionCategories);
                })
                // Admin/ticket_admin can also see tickets they created or are assigned to
                ->orWhere('created_by_id', auth()->id())
                ->orWhere('requested_by_id', auth()->id())
                ->orWhere('assigned_to_id', auth()->id());
            });
        }
        
        // For panel users - they can only see tickets they created or are assigned to
        if (static::isPanelUser()) {
            $query->where(function ($query) {
                $query->where('created_by_id', auth()->id())
                    ->orWhere('requested_by_id', auth()->id())
                    ->orWhere('assigned_to_id', auth()->id());
            });
        }
        
        return $query;
    }

    protected static function isPanelUser(): bool
    {
        return auth()->user()->hasRole('panel_user');
    }
    
    protected static function isAdminUser(): bool
    {
        return auth()->user()->hasRole(['super_admin', 'admin', 'ticket_admin']);
    }
    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                    Forms\Components\Section::make('Incident Details')
                    ->schema([
                        Forms\Components\TextInput::make('job_order_no')
                            ->label('Job Order #')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($record, $livewire) => 
                                $record && $record->job_order_no && 
                                $livewire instanceof \Filament\Resources\Pages\ViewRecord // Only show on view page, not edit page
                            ),   
                        // Hidden field for ticket type - automatically set to Incident (ID 1)
                        Forms\Components\Hidden::make('ticket_type_id')
                            ->default(1),
                        
                        // For panel users (2 columns)
                        Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\Select::make('ticket_category_id')
                                ->label('Category')
                                ->options(function () {
                                    return \App\Models\TicketCategory::where('ticket_type_id', 1)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Forms\Set $set) => $set('ticket_subcategory_id', null))
                                ->disabled(fn ($record) => $record && (!$record->status || $record->status->name !== 'New')),
                            
                            Forms\Components\Select::make('ticket_subcategory_id')
                                ->label('Subcategory')
                                ->options(function (Forms\Get $get) {
                                    $categoryId = $get('ticket_category_id');
                                    
                                    if (!$categoryId) {
                                        return [];
                                    }
                                    
                                    return \App\Models\TicketSubcategory::where('ticket_category_id', $categoryId)
                                        ->where('active', true)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state) {
                                    // If a subcategory is selected, get its priority
                                    if ($state) {
                                        $subcategory = \App\Models\TicketSubcategory::find($state);
                                        if ($subcategory && $subcategory->ticket_priority_id) {
                                            $set('ticket_priority_id', $subcategory->ticket_priority_id);
                                            
                                            // ADD THIS: Calculate SLA deadlines after priority is set
                                            $tempRecord = new \stdClass();
                                            static::calculateSlaDeadlines($tempRecord, $subcategory->ticket_priority_id);
                                            
                                            // Set the calculated values
                                            if (isset($tempRecord->sla_policy_id)) {
                                                $set('sla_policy_id', $tempRecord->sla_policy_id);
                                            }
                                            if (isset($tempRecord->sla_response_deadline)) {
                                                $set('sla_response_deadline', $tempRecord->sla_response_deadline);
                                            }
                                            if (isset($tempRecord->sla_resolution_deadline)) {
                                                $set('sla_resolution_deadline', $tempRecord->sla_resolution_deadline);
                                            }
                                        } else {
                                            // Default to Low priority (ID: 1) if subcategory has no priority
                                            $set('ticket_priority_id', 1);
                                            
                                            // ADD THIS: Calculate SLA for default priority
                                            $tempRecord = new \stdClass();
                                            static::calculateSlaDeadlines($tempRecord, 1);
                                            
                                            // Set the calculated values
                                            if (isset($tempRecord->sla_policy_id)) {
                                                $set('sla_policy_id', $tempRecord->sla_policy_id);
                                            }
                                            if (isset($tempRecord->sla_response_deadline)) {
                                                $set('sla_response_deadline', $tempRecord->sla_response_deadline);
                                            }
                                            if (isset($tempRecord->sla_resolution_deadline)) {
                                                $set('sla_resolution_deadline', $tempRecord->sla_resolution_deadline);
                                            }
                                        }
                                    }
                                }),
                        ])
                        ->disabled(fn ($record) => $record && (!$record->status || $record->status->name !== 'New'))
                        ->visible(fn () => static::isPanelUser()),
    
                        // For admin users (3 columns)
                        Forms\Components\Grid::make(3)
                        ->schema([
                            Forms\Components\Select::make('ticket_category_id')
                                ->label('Category')
                                ->options(function () {
                                    return \App\Models\TicketCategory::where('ticket_type_id', 1)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Forms\Set $set) => $set('ticket_subcategory_id', null))
                                ->disabled(fn ($record) => $record && (!$record->status || $record->status->name !== 'New')),
                            
                            Forms\Components\Select::make('ticket_subcategory_id')
                                ->label('Subcategory')
                                ->options(function (Forms\Get $get) {
                                    $categoryId = $get('ticket_category_id');
                                    
                                    if (!$categoryId) {
                                        return [];
                                    }
                                    
                                    return \App\Models\TicketSubcategory::where('ticket_category_id', $categoryId)
                                        ->where('active', true)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state, $record) {
                                    // If a subcategory is selected, get its priority
                                    if ($state) {
                                        $subcategory = \App\Models\TicketSubcategory::find($state);
                                        if ($subcategory && $subcategory->ticket_priority_id) {
                                            $set('ticket_priority_id', $subcategory->ticket_priority_id);
                                            
                                            // Calculate SLA deadlines after priority is set
                                            $tempRecord = new \stdClass();
                                            static::calculateSlaDeadlines($tempRecord, $subcategory->ticket_priority_id);
                                            
                                            // Set the calculated values
                                            if (isset($tempRecord->sla_policy_id)) {
                                                $set('sla_policy_id', $tempRecord->sla_policy_id);
                                            }
                                            if (isset($tempRecord->sla_response_deadline)) {
                                                $set('sla_response_deadline', $tempRecord->sla_response_deadline);
                                            }
                                            if (isset($tempRecord->sla_resolution_deadline)) {
                                                $set('sla_resolution_deadline', $tempRecord->sla_resolution_deadline);
                                            }
                                        } else {
                                            // Default to Low priority (ID: 1) if subcategory has no priority
                                            $set('ticket_priority_id', 1);
                                            
                                            // Calculate SLA for default priority
                                            $tempRecord = new \stdClass();
                                            static::calculateSlaDeadlines($tempRecord, 1);
                                            
                                            // Set the calculated values
                                            if (isset($tempRecord->sla_policy_id)) {
                                                $set('sla_policy_id', $tempRecord->sla_policy_id);
                                            }
                                            if (isset($tempRecord->sla_response_deadline)) {
                                                $set('sla_response_deadline', $tempRecord->sla_response_deadline);
                                            }
                                            if (isset($tempRecord->sla_resolution_deadline)) {
                                                $set('sla_resolution_deadline', $tempRecord->sla_resolution_deadline);
                                            }
                                        }
                                    }
                                })
                                ->disabled(fn ($record) => $record && (!$record->status || $record->status->name !== 'New')),
                                
                            Forms\Components\Select::make('requested_by_id')
                                ->label('Requested By')
                                ->relationship('requestedBy', 'name')
                                ->searchable()
                                ->preload()
                                ->placeholder('Search for user')
                                ->disabled(fn ($record) => $record && $record->created_at) // Disable if editing an existing ticket
                              // ->helperText(fn ($record) => $record && $record->created_at ? 'Cannot change the requester of an existing ticket' : 'Select the user who requested this ticket'),
                        ])
                        ->visible(fn () => !static::isPanelUser()),
                
                        Forms\Components\Textarea::make('description')
                            ->placeholder('Brief summary of the incident')
                            ->maxLength(255)
                            ->disabled(fn ($record) => $record && (!$record->status || $record->status->name !== 'New')),
    
                        // File upload component for ticket attachments
                        Forms\Components\FileUpload::make('attachments')
                            ->label('Attachments')
                            ->helperText('Upload any screenshots, pictures, or documents related to this ticket')
                            ->disk('local')
                            ->directory('ticket-attachments')
                            //->visibility('public')
                            ->multiple()
                            ->downloadable()
                            ->openable()
                            ->previewable()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf', 'image/gif'])
                            ->maxSize(5120) // 5MB max file size
                            ->reorderable()
                            ->appendFiles()
                            ->columnSpan('full'),
    
                        Forms\Components\Select::make('ticket_priority_id')
                            ->relationship('priority', 'name')
                            ->searchable()
                            ->required()
                            ->preload()
                            ->visible(fn () => !static::isPanelUser())
                            ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state) {
                                if ($state) {
                                    // Calculate SLA deadlines when priority is manually changed
                                    $tempRecord = new \stdClass();
                                    static::calculateSlaDeadlines($tempRecord, $state);
                                    
                                    // Set the calculated values
                                    if (isset($tempRecord->sla_policy_id)) {
                                        $set('sla_policy_id', $tempRecord->sla_policy_id);
                                    }
                                    if (isset($tempRecord->sla_response_deadline)) {
                                        $set('sla_response_deadline', $tempRecord->sla_response_deadline);
                                    }
                                    if (isset($tempRecord->sla_resolution_deadline)) {
                                        $set('sla_resolution_deadline', $tempRecord->sla_resolution_deadline);
                                    }
                                }
                            })
                            ->live(),
                            
                        Forms\Components\Select::make('assigned_to_id')
                            ->label('Assign to')
                            ->searchable()
                            ->options(function (Forms\Get $get, $record) {
                                $categoryId = $get('ticket_category_id');
                                
                                if (!$categoryId) {
                                    return [];
                                }
                                
                                // Get the category name
                                $category = \App\Models\TicketCategory::find($categoryId);
                                if (!$category) {
                                    return [];
                                }
                                
                                $categoryName = strtolower($category->name);
                                
                                // Filter users based on category
                                $query = \App\Models\User::query();
                                
                                // If the form is for an existing record, always include the current assignee
                                // regardless of section to prevent clearing reassigned users
                                if ($record && $record->assigned_to_id) {
                                    $currentAssignee = \App\Models\User::find($record->assigned_to_id);
                                }
                                
                                // For hardware or software categories, filter to CSS section of ITMS bureau
                                if (in_array($categoryName, ['hardware', 'software'])) {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'CSS');
                                }
                                // For network and email categories, filter to NS section of ITMS bureau
                                elseif (in_array($categoryName, ['network', 'email'])) {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'NS');
                                }
                                // For account and system categories, filter to IS section of ITMS bureau
                                elseif (in_array($categoryName, ['account', 'information system'])) {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'IS');
                                }
                                // For database category, filter to DB section of ITMS bureau
                                elseif ($categoryName === 'database') {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'DB');
                                }
                                else {
                                    // Add a fallback for unmatched categories
                                    return [];
                                }
                                
                                // Get the filtered users
                                $results = $query->pluck('name', 'id')->toArray();
                                
                                // Add the current assignee if they're not already in the results
                                if (isset($currentAssignee) && !array_key_exists($currentAssignee->id, $results)) {
                                    $results[$currentAssignee->id] = $currentAssignee->name . ' (Reassigned)';
                                }
                                
                                return $results;
                            })
                            ->live()
                            ->afterStateHydrated(function (Forms\Get $get, Forms\Set $set, $state, $record) {
                                // Disable the auto-clearing of reassigned users
                                // This prevents clearing valid reassignments
                                if ($record && $state) {
                                    // We'll keep the assigned user regardless of category
                                    return;
                                }
                                
                                // Original validation logic for new tickets
                                if ($state) {
                                    $categoryId = $get('ticket_category_id');
                                    if ($categoryId) {
                                        $category = \App\Models\TicketCategory::find($categoryId);
                                        if ($category) {
                                            $categoryName = strtolower($category->name);
                                            $user = \App\Models\User::find($state);
                                            
                                            $isValid = false;
                                            if ($user && $user->bureau === 'ITMS') {
                                                if (in_array($categoryName, ['hardware', 'software']) && $user->section === 'CSS') {
                                                    $isValid = true;
                                                } elseif (in_array($categoryName, ['network', 'email']) && $user->section === 'NS') {
                                                    $isValid = true;
                                                } elseif (in_array($categoryName, ['account', 'information system']) && $user->section === 'IS') {
                                                    $isValid = true;
                                                } elseif ($categoryName === 'database' && $user->section === 'DB') {
                                                    $isValid = true;
                                                }
                                            }
                                            
                                            if (!$isValid) {
                                                $set('assigned_to_id', null);
                                            }
                                        }
                                    }
                                }
                            })
                            ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state, $record) {
                                // Set first_response_at if assigning for the first time
                                if ($state && !$get('first_response_at')) {
                                    $currentTime = \Carbon\Carbon::now('Asia/Manila');
                                    $set('first_response_at', $currentTime);
                                    
                                    // If this is an existing record, update it in the database
                                    if ($record) {
                                        $record->update(['first_response_at' => $currentTime]);
                                    }
                                }
                            })
                            ->visible(fn () => !static::isPanelUser()),

                        Forms\Components\Select::make('ticket_status_id')
                            ->relationship('status', 'name')
                            ->searchable()
                            ->required()
                            ->preload()
                            ->visible(fn () => !static::isPanelUser())
                            ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state, $record) {
                                // Set first_response_at if changing from "New" status
                                if ($state && !$get('first_response_at')) {
                                    $currentStatusId = $record?->ticket_status_id;
                                    $newStatus = \App\Models\TicketStatus::where('name', 'New')->first();
                                    
                                    if ($currentStatusId == $newStatus->id && $state != $newStatus->id) {
                                        $currentTime = \Carbon\Carbon::now('Asia/Manila');
                                        $set('first_response_at', $currentTime);
                                        
                                        // If this is an existing record, update it in the database
                                        if ($record) {
                                            $record->update(['first_response_at' => $currentTime]);
                                        }
                                    }
                                }
                                
                                $resolvedStatuses = \App\Models\TicketStatus::whereIn('name', ['Resolved', 'Closed'])
                                    ->pluck('id')
                                    ->toArray();
                                    
                                if (in_array($state, $resolvedStatuses)) {
                                    $currentTime = now();
                                    $set('resolved_at', $currentTime);
                                    
                                    if ($record) {
                                        $record->update(['resolved_at' => $currentTime]);
                                    }
                                } elseif (!is_null($get('resolved_at'))) {
                                    $set('resolved_at', null);
                                    
                                    if ($record) {
                                        $record->update(['resolved_at' => null]);
                                    }
                                }
                            }),
                            
                            
                        Forms\Components\DateTimePicker::make('resolved_at')
                            ->label('Resolved Date/Time')
                            ->visible(fn ($record) => !static::isPanelUser() && $record && $record->status && in_array($record->status->name, ['Resolved', 'Closed'])),
                            
                        Forms\Components\Hidden::make('created_by_id')
                            ->default(fn () => \Illuminate\Support\Facades\Auth::id()),
                    ])->columns(1),
                    
                    Forms\Components\Hidden::make('sla_policy_id'),
                    Forms\Components\Hidden::make('sla_response_deadline'),
                    Forms\Components\Hidden::make('sla_resolution_deadline'),
                    Forms\Components\Hidden::make('first_response_at'),
            ]);
    }
    
    public static function table(Table $table): Table
    {
        $isPanelUser = static::isPanelUser();
        
        $table = $table
            ->defaultSort('job_order_no', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('job_order_no')
                    ->label('Job Order #')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user_name')
                    ->label('User')
                    ->state(function (Ticket $record): string {
                        // Prioritize showing the requester if available
                        if ($record->requestedBy) {
                            return $record->requestedBy->name;
                        }
                        
                        // Fall back to creator if no requester
                        if ($record->creator) {
                            return $record->creator->name;
                        }
                        
                        return 'Unknown';
                    })
                    ->visible(fn(): bool => !static::isPanelUser())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        // Get user IDs that match the encrypted search
                        $userIds = \App\Models\User::searchByName($search)->pluck('id');
                        
                        return $query->where(function ($query) use ($userIds) {
                            $query->whereIn('requested_by_id', $userIds)
                                ->orWhereIn('created_by_id', $userIds);
                        });
                    }),
                Tables\Columns\TextColumn::make('description')
                    ->searchable()
                    ->limit(50),
                    Tables\Columns\TextColumn::make('classification')
                    ->label('Category')
                    ->state(function (Ticket $record): string {
                        $parts = [];
                        if ($record->category) {
                            $parts[] = $record->category->name;
                        }
                        if ($record->subcategory) {
                            $parts[] = $record->subcategory->name;
                        }
                        return implode(' > ', $parts);
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('type', fn(Builder $q) => $q->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('category', fn(Builder $q) => $q->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('subcategory', fn(Builder $q) => $q->where('name', 'like', "%{$search}%"));
                    }),
                Tables\Columns\TextColumn::make('assignee.name')
                    ->label('Assigned To')
                    ->formatStateUsing(function ($state): string {
                        if (!$state) {
                            return '—'; // Em dash for unassigned
                        }
                        // Get initials from name (e.g., "John Doe" -> "JD")
                        return collect(explode(' ', $state))
                            ->map(fn($part) => substr($part, 0, 1))
                            ->join('');
                    })
                    ->tooltip(function (Ticket $record): string {
                        return $record->assignee ? $record->assignee->name : 'Unassigned';
                    })
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('m/d/y h:i A')
                    ->label('Created At')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('resolved_at')
                    ->dateTime('m/d/y h:i A') 
                    ->label('Resolved At')
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status.name')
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
                Tables\Columns\TextColumn::make('sla_status')
                    ->label('SLA Status')
                    ->state(function (Ticket $record): string {
                        // If no SLA deadline is set, return N/A
                        if (!$record->sla_resolution_deadline) {
                            return 'N/A';
                        }
                        
                        // For resolved or closed tickets, check if they were resolved within SLA
                        if (in_array($record->status->name ?? '', ['Resolved', 'Closed']) && $record->resolved_at) {
                            if ($record->resolved_at <= $record->sla_resolution_deadline) {
                                return 'Met';
                            }
                            return 'Breached';
                        }
                        
                        // For open tickets, check current status
                        $now = \Carbon\Carbon::now('Asia/Manila');
                        
                        // Check if response SLA is breached (if not responded yet)
                        if (!$record->first_response_at && $record->sla_response_deadline && $now > $record->sla_response_deadline) {
                            return 'Response Overdue';
                        }
                        
                        // Check if resolution SLA is breached
                        if ($now > $record->sla_resolution_deadline) {
                            return 'Resolution Overdue';
                        }
                        
                        // If we're still within SLA, show time remaining
                        $hoursRemaining = $now->diffInHours($record->sla_resolution_deadline, false);
                        
                        if ($hoursRemaining <= 1) {
                            return 'Due Soon';
                        }
                        
                        return 'On Track';
                    })
                    ->badge()
                    ->color(function (string $state): string {
                        return match ($state) {
                            'Met' => 'success',
                            'On Track' => 'info',
                            'Due Soon' => 'warning',
                            'Response Overdue', 'Resolution Overdue', 'Breached' => 'danger',
                            'N/A' => 'gray',
                            default => 'gray',
                        };
                    })
                    ->tooltip(function (Ticket $record): ?string {
                        if (!$record->sla_resolution_deadline) {
                            return 'No SLA deadline set';
                        }
                        
                        $responseDeadline = $record->sla_response_deadline ? 
                            $record->sla_response_deadline->format('M d, Y h:i A') : 
                            'N/A';
                        
                        $resolutionDeadline = $record->sla_resolution_deadline->format('M d, Y h:i A');
                        
                        $firstResponse = $record->first_response_at ? 
                            $record->first_response_at->format('M d, Y h:i A') : 
                            'Not yet responded';
                        
                        return "Response Due: {$responseDeadline}\nResolution Due: {$resolutionDeadline}\nFirst Response: {$firstResponse}";
                    })
                    ->visible(fn () => !static::isPanelUser()),
                
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->relationship('status', 'name'),
                Tables\Filters\SelectFilter::make('priority')
                    ->relationship('priority', 'name'),
                Tables\Filters\Filter::make('resolved')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('resolved_at'))
                    ->label('Resolved Tickets')
                    ->toggle()
                    ->visible(fn () => !$isPanelUser),
                Tables\Filters\Filter::make('unresolved')
                    ->query(fn (Builder $query): Builder => $query->whereNull('resolved_at'))
                    ->label('Unresolved Tickets')
                    ->toggle()
                    ->visible(fn () => !$isPanelUser),
            ])
            ->actions([
            //    Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make()->iconButton()
                        ->url(fn (Ticket $record): string => static::getUrl('edit', ['record' => $record]))
                        ->tooltip('Edit this ticket'),
                    Tables\Actions\Action::make('downloadPDF')->iconButton()
                        ->label('Download')
                        ->icon('heroicon-o-document-text')
                        ->tooltip('Download ticket as PDF')
                        ->action(fn (Ticket $record) => static::generateTicketPDF($record)),
                    Tables\Actions\Action::make('resolveTicket')->iconButton()
                        ->label('Resolve')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->tooltip('Mark ticket as resolved')
                        ->action(function (Ticket $record): void {
                            // Get the "Resolved" status ID
                            $resolvedStatus = \App\Models\TicketStatus::where('name', 'Resolved')->first();
                            
                            if ($resolvedStatus) {
                                $record->update([
                                    'ticket_status_id' => $resolvedStatus->id,
                                    'resolved_at' => now(),
                                ]);
                                
                                // Add a system comment indicating who resolved the ticket
                                $record->comments()->create([
                                    'content' => 'Ticket was marked as resolved by ' . Auth::user()->name . '.',
                                    'created_by_id' => Auth::id(),
                                    'is_system_generated' => true,
                                ]);
                                
                                // Notify the ticket creator
                                if ($record->created_by_id && $record->created_by_id != Auth::id()) {
                                    $creator = \App\Models\User::find($record->created_by_id);
                                    
                                    if ($creator) {
                                        $creator->notify(new \App\Notifications\TicketNotification(
                                            $record->id,
                                            $record->job_order_no,
                                            'Your Ticket Has Been Resolved',
                                            "Your ticket #{$record->job_order_no} has been resolved. Please close the ticket. If not closed within 3 days, it will be deemed approved.",
                                            route('filament.admin.resources.' . 
                                                ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                '.view', ['record' => $record->id])
                                        ));
                                    }
                                }
                                
                                // Notify the requester if they exist and are different from the creator and resolver
                                if ($record->requested_by_id && 
                                    $record->requested_by_id != Auth::id() && 
                                    $record->requested_by_id != $record->created_by_id) {
                                    
                                    $requester = \App\Models\User::find($record->requested_by_id);
                                    
                                    if ($requester) {
                                        $requester->notify(new \App\Notifications\TicketNotification(
                                            $record->id,
                                            $record->job_order_no,
                                            'Requested Ticket Has Been Resolved',
                                            "Ticket #{$record->job_order_no} that you requested has been resolved. Please close the ticket. If not closed within 3 days, it will be deemed approved.",
                                            route('filament.admin.resources.' . 
                                                ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                '.view', ['record' => $record->id])
                                        ));
                                    }
                                }
                                
                                // Show success notification to the resolver
                                Notification::make()
                                    ->title('Ticket resolved successfully')
                                    ->success()
                                    ->send();
                            }
                        })
                        ->requiresConfirmation()
                        ->modalHeading('Resolve Ticket')
                        ->modalDescription('Are you sure you want to mark this ticket as resolved? The requester will be notified.')
                        ->modalSubmitActionLabel('Yes, resolve ticket')
                        ->visible(fn (Ticket $record): bool => 
                            // Only show for admins or the assigned technician
                            (!static::isPanelUser() || $record->assigned_to_id === Auth::id()) && 
                            // Only show for tickets that aren't already resolved or closed
                            !in_array($record->status->name ?? '', ['Resolved', 'Closed'])
                    ),
                    Tables\Actions\Action::make('escalate')->iconButton()
                    ->tooltip('Escalate ticket to another user')
                    ->action(function (Ticket $record, array $data): void {
                        // Create the escalation record
                        $escalation = $record->escalate(
                            Auth::user(),
                            \App\Models\User::find($data['escalated_to_id']),
                            $data['reason']
                        );
                        
                        // Update the ticket's assigned_to_id to the escalated person
                        $record->update([
                            'assigned_to_id' => $data['escalated_to_id']
                        ]);
                        
                        // Add a system comment about the reassignment
                        $record->comments()->create([
                            'content' => 'Ticket was escalated and reassigned to ' . $escalation->escalatedTo->name . ' by ' . Auth::user()->name . '. Reason: ' . $data['reason'],
                            'created_by_id' => Auth::id(),
                            'is_system_generated' => true,
                        ]);
                        
                        // Send notification to the person the ticket was escalated to
                        \App\Models\User::find($data['escalated_to_id'])->notify(new \App\Notifications\TicketNotification(
                            $record->id,
                            $record->job_order_no,
                            'Ticket Escalated to You',
                            "Ticket #{$record->job_order_no} has been escalated to you by " . Auth::user()->name . ". Reason: " . $data['reason'],
                            route('filament.admin.resources.' . 
                                ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                '.view', ['record' => $record->id])
                        ));
                            
                        // Show a success notification to the current user
                        Notification::make()
                            ->title('Ticket escalated successfully')
                            ->success()
                            ->send();
                    })
                    ->form([
                        Forms\Components\Select::make('escalated_to_id')
                            ->label('Escalate To')
                            ->options(function () {
                                // Get the current user's bureau and section
                                $currentUser = Auth::user();
                                $bureau = $currentUser->bureau;
                                $section = $currentUser->section;
                                
                                // Only show users from the same bureau and section
                                return \App\Models\User::where('bureau', $bureau)
                                    ->where('section', $section)
                                    ->where('id', '!=', $currentUser->id) // Don't escalate to yourself
                                    ->pluck('name', 'id');
                            })
                            ->required()
                            ->searchable(),
                            
                        Forms\Components\Textarea::make('reason')
                            ->label('Reason for Escalation')
                            ->required(),
                    ])
                    ->color('warning')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->visible(fn (Ticket $record): bool => 
                        $record->assigned_to_id === Auth::id() && 
                        !$record->hasActiveEscalation() &&
                        !in_array($record->status->name ?? '', ['Resolved', 'Closed'])
                    ),
                    Tables\Actions\Action::make('approve')
                        ->tooltip('Approve this ticket')
                        ->action(function (Ticket $record, array $data): void {
                            $record->approvals()
                                ->whereNull('responded_at')
                                ->update([
                                    'approved_by_id' => Auth::id(),
                                    'responded_at' => now(),
                                    'is_approved' => true,
                                    'response_notes' => $data['notes'] ?? null,
                                ]);
                        })
                        ->form([
                            Forms\Components\Textarea::make('notes')
                                ->label('Approval Notes')
                                ->required(false),
                        ])
                        ->color('success')
                        ->icon('heroicon-o-check')
                        ->visible(fn (Ticket $record): bool => 
                            $record->requires_approval && 
                            $record->isPendingApproval() && 
                            static::canApproveTickets()
                        ),
                    Tables\Actions\Action::make('reassign')
                        ->iconButton()
                        ->tooltip('Reassign ticket to another section')
                        ->form([
                            Forms\Components\Select::make('section')
                                ->label('Section')
                                ->options(function () {
                                    // Get the current user's section
                                    $currentUserSection = Auth::user()->section;
                                    
                                    // Define all available sections
                                    $allSections = [
                                        'CSS' => 'Computer Service Section',
                                        'NS' => 'Network Section',
                                        'IS' => 'IS Section',
                                        'DB' => 'Database Section'
                                    ];
                                    
                                    // Remove the current user's section from the options
                                    if (isset($allSections[$currentUserSection])) {
                                        unset($allSections[$currentUserSection]);
                                    }
                                    
                                    return $allSections;
                                })
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('reassigned_to_id', null)),
                                
                            Forms\Components\Select::make('reassigned_to_id')
                                ->label('Reassign To')
                                ->options(function (Get $get) {
                                    $section = $get('section');
                                    
                                    if (!$section) {
                                        return [];
                                    }
                                    
                                    return \App\Models\User::where('bureau', 'ITMS')
                                        ->where('section', $section)
                                        ->where('id', '!=', Auth::id())
                                        ->pluck('name', 'id');
                                })
                                ->required()
                                ->searchable()
                                ->visible(fn (Get $get): bool => (bool) $get('section')),
                                
                            Forms\Components\Textarea::make('reason')
                                ->label('Reason for Reassignment')
                                ->helperText('Explain why this ticket is being reassigned')
                                ->required(),
                        ])
                        ->action(function (Ticket $record, array $data): void {
                            $reassignedTo = \App\Models\User::find($data['reassigned_to_id']);
                            
                            $record->reassign(
                                Auth::user(),
                                $reassignedTo,
                                $data['reason']
                            );
                            
                            // Send notification to the new assignee using Filament's notification system
                            $reassignedTo->notify(new \App\Notifications\TicketNotification(
                                $record->id,
                                $record->job_order_no,
                                'Ticket Reassigned to You',
                                "You have been assigned ticket #{$record->job_order_no}: {$record->description}",
                                route('filament.admin.resources.incidents.view', ['record' => $record->id])
                            ));
                                
                            // Show a success notification to the current user
                            Notification::make()
                                ->title('Ticket reassigned successfully')
                                ->success()
                                ->send();
                        })
                        ->color('info')
                        ->icon('heroicon-o-arrows-right-left')
                        ->visible(fn (Ticket $record): bool => 
                            $record->assigned_to_id === Auth::id() && 
                            !in_array($record->status->name ?? '', ['Resolved', 'Closed'])
                    ),
                Tables\Actions\Action::make('closeTicket')
                    ->label('Close Ticket')
                    ->iconButton()
                    ->icon('heroicon-o-lock-closed')
                    ->tooltip('Close ticket and provide feedback')
                    ->color('success')
                    ->form([
                        // Service Quality Dimensions section
                        Forms\Components\Section::make('Service Quality Dimensions')
                            ->description('Please rate your experience with our service')
                            ->schema([
                                Forms\Components\Radio::make('responsiveness')
                                    ->label('SQD1: I spent an acceptable amount of time to complete my transaction')
                                    ->helperText('Responsiveness')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                                    
                                Forms\Components\Radio::make('reliability')
                                    ->label('SQD2: The office accurately informed and followed the transaction\'s requirements and steps')
                                    ->helperText('Reliability')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                                    
                                Forms\Components\Radio::make('accessAndFacilities')
                                    ->label('SQD3: My online transaction (including steps and payment) was simple and convenient')
                                    ->helperText('Access and Facilities')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                                    
                                Forms\Components\Radio::make('communication')
                                    ->label('SQD4: I easily found information about my transaction from the office or its website')
                                    ->helperText('Communication')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                                    
                                Forms\Components\Radio::make('costs')
                                    ->label('SQD5: I paid an acceptable amount of fees for my transaction')
                                    ->helperText('Costs')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                                    
                                Forms\Components\Radio::make('integrity')
                                    ->label('SQD6: I am confident my online transaction was secure')
                                    ->helperText('Integrity')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                                    
                                Forms\Components\Radio::make('assurance')
                                    ->label('SQD7: The office\'s online support was available, or (if asked questions) online support was quick to respond')
                                    ->helperText('Assurance')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                                    
                                Forms\Components\Radio::make('outcome')
                                    ->label('SQD8: I got what I needed from the government office')
                                    ->helperText('Outcome')
                                    ->options([
                                        1 => 'Strongly Disagree',
                                        2 => 'Disagree',
                                        3 => 'Neutral',
                                        4 => 'Agree',
                                        5 => 'Strongly Agree',
                                        0 => 'N/A'
                                    ])
                                    ->required()
                                    ->inline()
                                    ->live(),
                            ]),
                            
                            Forms\Components\Textarea::make('remarks')
                                ->label('Remarks')
                                ->placeholder('Please provide any additional feedback or comments')
                                ->rows(3)
                                ->required(function (Get $get): bool {
                                    // Check if any of the dimensions has a rating of 1 (Strongly Disagree)
                                    $dimensions = [
                                        'responsiveness', 
                                        'reliability', 
                                        'accessAndFacilities', 
                                        'communication', 
                                        'costs', 
                                        'integrity', 
                                        'assurance', 
                                        'outcome'
                                    ];
                                    
                                    foreach ($dimensions as $dimension) {
                                        if ((int) $get($dimension) === 1) {
                                            return true;
                                        }
                                    }
                                    
                                    return false;
                                })
                                ->helperText(function (Get $get): string {
                                    // Check if any of the dimensions has a rating of 1 (Strongly Disagree)
                                    $dimensions = [
                                        'responsiveness', 
                                        'reliability', 
                                        'accessAndFacilities', 
                                        'communication', 
                                        'costs', 
                                        'integrity', 
                                        'assurance', 
                                        'outcome'
                                    ];
                                    
                                    foreach ($dimensions as $dimension) {
                                        if ((int) $get($dimension) === 1) {
                                            return 'Remarks are required when providing a "Strongly Disagree" rating';
                                        }
                                    }
                                    return '';
                                }),
                    ])
                    ->action(function (Ticket $record, array $data): void {
                        // Get the "Closed" status ID
                        $closedStatus = \App\Models\TicketStatus::where('name', 'Closed')->first();
                        
                        if ($closedStatus) {
                            // 1. Close the ticket
                            $record->update([
                                'ticket_status_id' => $closedStatus->id,
                                'resolved_at' => now(),
                            ]);
                            
                            // 2. Create and store the survey response
                            \App\Models\ClientSatisfactionSurvey::create([
                                'ticket_id' => $record->id,
                                'submitted_by_id' => Auth::id(),
                                'technician_id' => $record->assigned_to_id,
                                'is_auto_generated' => false,
                                'responsiveness' => $data['responsiveness'],
                                'reliability' => $data['reliability'],
                                'access_and_facilities' => $data['accessAndFacilities'],
                                'communication' => $data['communication'],
                                'costs' => $data['costs'],
                                'integrity' => $data['integrity'],
                                'assurance' => $data['assurance'],
                                'outcome' => $data['outcome'],
                                'remarks' => $data['remarks'] ?? null,
                            ]);
                            
                            // 3. Add a system comment indicating the ticket was closed by the user
                            $closingUserRole = Auth::id() === $record->created_by_id ? 'creator' : 
                                (Auth::id() === $record->requested_by_id ? 'requester' : 'user');
                            
                            $commentMessage = match ($closingUserRole) {
                                'creator' => 'Ticket was closed by the creator.',
                                'requester' => 'Ticket was closed by the requester.',
                                default => 'Ticket was closed by ' . Auth::user()->name . '.'
                            };
                            
                            $record->comments()->create([
                                'content' => $commentMessage,
                                'created_by_id' => Auth::id(),
                                'is_system_generated' => true,
                            ]);
                            
                            // 4. Send notifications to relevant parties
                            // Notify the assignee if there is one and they're not the one closing the ticket
                            if ($record->assigned_to_id && $record->assigned_to_id !== Auth::id()) {
                                $record->assignee->notify(new \App\Notifications\TicketNotification(
                                    $record->id,
                                    $record->job_order_no,
                                    'Ticket Closed',
                                    "Ticket #{$record->job_order_no} has been closed by " . 
                                        (Auth::id() === $record->created_by_id ? 'the creator' : 
                                        (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name)) . ".",
                                    route('filament.admin.resources.' . 
                                        ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                        '.view', ['record' => $record->id])
                                ));
                            }
                            
                            // Notify the creator if they're not the one closing the ticket and not the assignee
                            if ($record->created_by_id && 
                                $record->created_by_id !== Auth::id() && 
                                $record->created_by_id !== $record->assigned_to_id) {
                                
                                $creator = \App\Models\User::find($record->created_by_id);
                                
                                if ($creator) {
                                    $creator->notify(new \App\Notifications\TicketNotification(
                                        $record->id,
                                        $record->job_order_no,
                                        'Your Ticket Has Been Closed',
                                        "Ticket #{$record->job_order_no} has been closed by " . 
                                            (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name) . ".",
                                        route('filament.admin.resources.' . 
                                            ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                            '.view', ['record' => $record->id])
                                    ));
                                }
                            }
                            
                            // Notify the requester if they're not the one closing the ticket and not the creator or assignee
                            if ($record->requested_by_id && 
                                $record->requested_by_id !== Auth::id() && 
                                $record->requested_by_id !== $record->created_by_id &&
                                $record->requested_by_id !== $record->assigned_to_id) {
                                
                                $requester = \App\Models\User::find($record->requested_by_id);
                                
                                if ($requester) {
                                    $requester->notify(new \App\Notifications\TicketNotification(
                                        $record->id,
                                        $record->job_order_no,
                                        'Requested Ticket Has Been Closed',
                                        "Ticket #{$record->job_order_no} that you requested has been closed by " . 
                                            (Auth::id() === $record->created_by_id ? 'the creator' : Auth::user()->name) . ".",
                                        route('filament.admin.resources.' . 
                                            ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                            '.view', ['record' => $record->id])
                                    ));
                                }
                            }

                            // Find all ticket admins
                            $ticketAdmins = \App\Models\User::whereHas('roles', function ($query) {
                                $query->where('name', 'ticket_admin');
                            })->get();

                            // Notify all ticket admins about the ticket closure
                            foreach ($ticketAdmins as $admin) {
                                // Skip if the admin is the one who closed the ticket
                                if ($admin->id === Auth::id()) {
                                    continue;
                                }
                                
                                $admin->notify(new \App\Notifications\TicketNotification(
                                    $record->id,
                                    $record->job_order_no,
                                    'Ticket Closed',
                                    "Ticket #{$record->job_order_no} has been closed by " . 
                                        (Auth::id() === $record->created_by_id ? 'the creator' : 
                                        (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name)) . 
                                        ". Satisfaction survey has been submitted.",
                                    route('filament.admin.resources.' . 
                                        ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                        '.view', ['record' => $record->id])
                                ));
                            }

                            // Notify the assigned technician if needed
                            if ($record->assigned_to_id && 
                                $record->assigned_to_id !== Auth::id() && 
                                !$ticketAdmins->contains('id', $record->assigned_to_id)) {
                                    
                                $technician = \App\Models\User::find($record->assigned_to_id);
                                
                                if ($technician) {
                                    $technician->notify(new \App\Notifications\TicketNotification(
                                        $record->id,
                                        $record->job_order_no,
                                        'Ticket You Handled Has Been Closed',
                                        "Ticket #{$record->job_order_no} that was assigned to you has been closed by " . 
                                            (Auth::id() === $record->created_by_id ? 'the creator' : 
                                            (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name)) . 
                                            ". A satisfaction survey has been submitted for this ticket.",
                                        route('filament.admin.resources.' . 
                                            ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                            '.view', ['record' => $record->id])
                                    ));
                                }
                            }
                            
                            // 5. Show success notification to the user who closed the ticket
                            Notification::make()
                                ->title('Ticket closed successfully')
                                ->success()
                                ->body('Thank you for your feedback!')
                                ->send();
                        }
                    })
                    ->modalWidth('6xl') // Set to maximum width
                    ->modalHeading('Close Ticket & Provide Feedback')
                    ->modalDescription(fn (Ticket $record) => 
                        'Please take a moment to rate your experience with this ticket (#' . $record->job_order_no . ') ' . 
                        (
                            $record->assignee 
                                ? 'handled by ' . $record->assignee->name . ' (' . ($record->assignee->section ?? 'Support') . ')'
                                : ''
                        ) . '.'
                    )
                    ->modalSubmitActionLabel('Submit & Close Ticket')
                    ->visible(fn (Ticket $record): bool => 
                    (
                        (static::isPanelUser() && $record->created_by_id === Auth::id()) || 
                        (static::isPanelUser() && $record->requested_by_id === Auth::id())
                    ) && 
                    ($record->status->name ?? '') !== 'Closed'
                    ),
                ]);
           // ]);
    
        // Only add bulk actions if not a panel user
        if (!$isPanelUser) {
            $table->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('downloadBulkPDF')
                        ->label('Download Tickets PDF')
                        ->icon('heroicon-o-document-duplicate')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            return static::generateBulkTicketsPDF($records);
                        })
                ]),
            ]);
        }
    
        return $table;
    }

    public static function generateTicketPDF(Ticket $ticket)
    {
        $pdf = PDF::loadView('filament.resources.ticket-resource.pages.ticket-report', [
            'ticket' => $ticket,
            'comments' => $ticket->comments()->with('creator')->get(),
            'escalations' => $ticket->escalations()->with(['escalatedBy', 'escalatedTo'])->get(),
        ]);
        
        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "ticket-{$ticket->job_order_no}.pdf");
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\CommentsRelationManager::class,
            RelationManagers\EscalationsRelationManager::class,
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIncidents::route('/'),
            'create' => Pages\CreateIncident::route('/create'),
            'view' => Pages\ViewIncident::route('/{record}'),
            'edit' => Pages\EditIncident::route('/{record}/edit'),
        ];
    }

    public static function sendTicketCreatedNotifications(Ticket $ticket): void
    {
        $notifiedUserIds = [];
        
        // Get the ticket category to determine which section should be notified
        $categoryId = $ticket->ticket_category_id;
        $section = null;
        
        if ($categoryId) {
            $category = \App\Models\TicketCategory::find($categoryId);
            if ($category) {
                $categoryName = strtolower($category->name);
                
                // Determine section based on category
                if (in_array($categoryName, ['hardware', 'software'])) {
                    $section = 'CSS';
                } elseif (in_array($categoryName, ['network', 'email'])) {
                    $section = 'NS';
                } elseif (in_array($categoryName, ['account', 'information system'])) {
                    $section = 'IS';
                } elseif ($categoryName === 'database') {
                    $section = 'DB';
                }
            }
        }
        
        // Generate ticket URL once for reuse
        $ticketUrl = route('filament.admin.resources.incidents.view', ['record' => $ticket->id]);
        
        // First, always notify the creator regardless of role
        if ($ticket->created_by_id && $ticket->created_by_id !== auth()->id()) {
            $creator = User::find($ticket->created_by_id);
            
            if ($creator) {
                // Send email+database notification
                $creator->notify(new \App\Notifications\TicketNotification(
                    $ticket->id,
                    $ticket->job_order_no,
                    'Ticket Created Successfully',
                    "Your ticket has been submitted with Job Order: #{$ticket->job_order_no}",
                    $ticketUrl
                ));
                
                // Mark this user as notified
                $notifiedUserIds[] = $creator->id;
            }
        }
        
        // Handle special case: if the authenticated user created the ticket, also notify them
        if ($ticket->created_by_id === auth()->id()) {
            $creator = User::find(auth()->id());
            
            if ($creator) {
                // Send email+database notification
                $creator->notify(new \App\Notifications\TicketNotification(
                    $ticket->id,
                    $ticket->job_order_no,
                    'Ticket Created Successfully',
                    "Your ticket has been submitted with Job Order: #{$ticket->job_order_no}",
                    $ticketUrl
                ));
                
                // Mark this user as notified
                $notifiedUserIds[] = $creator->id;
            }
        }
        
        // Get admin users from the specific section
        $adminQuery = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['ticket_admin', 'super_admin']);
        });
        
        // If we have a specific section, filter admins by that section
        if ($section) {
            $adminQuery->where(function($query) use ($section) {
                // Include admins from the specified section
                $query->where('section', $section)
                    // Or include super_admins regardless of section
                    ->orWhereHas('roles', function ($roleQuery) {
                        $roleQuery->where('name', 'super_admin');
                    });
            });
        }
        
        $adminUsers = $adminQuery->get()->unique('id');
        
        // Notify admin users
        foreach ($adminUsers as $admin) {
            // Skip if already notified
            if (in_array($admin->id, $notifiedUserIds)) {
                continue;
            }
            
            // Send email+database notification using your custom class
            $admin->notify(new \App\Notifications\TicketNotification(
                $ticket->id,
                $ticket->job_order_no,
                'New Ticket Created',
                "A new ticket has been submitted (#{$ticket->job_order_no}): {$ticket->description}",
                $ticketUrl
            ));
            
            // Mark this user as notified
            $notifiedUserIds[] = $admin->id;
        }
        
        // Notify the assignee if exists and not already notified
        if ($ticket->assigned_to_id && !in_array($ticket->assigned_to_id, $notifiedUserIds)) {
            $assignee = User::find($ticket->assigned_to_id);
            
            if ($assignee) {
                // Send email+database notification
                $assignee->notify(new \App\Notifications\TicketNotification(
                    $ticket->id,
                    $ticket->job_order_no,
                    'Ticket Assigned',
                    "You have been assigned ticket #{$ticket->job_order_no}: {$ticket->description}",
                    $ticketUrl
                ));
                
                // Mark this user as notified
                $notifiedUserIds[] = $assignee->id;
            }
        }

        // Notify the requester if exists and not already notified
        if ($ticket->requested_by_id && !in_array($ticket->requested_by_id, $notifiedUserIds)) {
            $requester = User::find($ticket->requested_by_id);

            if ($requester) {
                // Send email+database notification
                $requester->notify(new \App\Notifications\TicketNotification(
                    $ticket->id,
                    $ticket->job_order_no,
                    'Ticket Created For You',
                    "A ticket has been submitted on your behalf with Job Order: #{$ticket->job_order_no}",
                    $ticketUrl
                ));
            }
        }
    }

    public static function calculateSlaDeadlines($record, $priorityId)
    {
        // Check if automatic SLA assignment is enabled
        $settings = \App\Models\SlaSettings::getSettings();
        
        if (!$settings->auto_assign_sla) {
            return;
        }
        
        if (!$priorityId) {
            return;
        }
        
        // Find applicable SLA policy for this priority
        $slaPolicy = \App\Models\SlaPolicy::where('ticket_priority_id', $priorityId)
            ->where('is_active', true)
            ->first();
        
        if (!$slaPolicy) {
            return;
        }
        
        // Set SLA policy ID
        $record->sla_policy_id = $slaPolicy->id;
        
        // Calculate deadlines
        $now = \Carbon\Carbon::now('Asia/Manila');
        
        if ($settings->use_business_hours) {
            $responseDeadline = self::calculateBusinessHoursDeadline($now, $slaPolicy->response_time_hours, $settings);
            $resolutionDeadline = self::calculateBusinessHoursDeadline($now, $slaPolicy->resolution_time_hours, $settings);
        } else {
            $responseDeadline = self::calculateStandardDeadline($now, $slaPolicy->response_time_hours, $settings);
            $resolutionDeadline = self::calculateStandardDeadline($now, $slaPolicy->resolution_time_hours, $settings);
        }
        
        $record->sla_response_deadline = $responseDeadline;
        $record->sla_resolution_deadline = $resolutionDeadline;
    }

    protected static function calculateBusinessHoursDeadline($startTime, $hours, $settings)
    {
        $deadline = $startTime->copy();
        $remainingMinutes = $hours * 60; // Convert hours to minutes for precision
        
        // Parse business hours
        $businessStart = \Carbon\Carbon::parse($settings->business_start_time, 'Asia/Manila');
        $businessEnd = \Carbon\Carbon::parse($settings->business_end_time, 'Asia/Manila');
        $businessDays = $settings->business_days;
        
        while ($remainingMinutes > 0) {
            // Check if current day is a business day
            if (!in_array($deadline->dayOfWeek, $businessDays)) {
                // Move to next day at business start time
                $deadline->addDay()->setTimeFrom($businessStart);
                continue;
            }
            
            // Check if it's a holiday
            if ($settings->exclude_holidays && self::isHoliday($deadline)) {
                // Move to next day at business start time
                $deadline->addDay()->setTimeFrom($businessStart);
                continue;
            }
            
            // If we're before business hours, move to business start
            if ($deadline->lt($deadline->copy()->setTimeFrom($businessStart))) {
                $deadline->setTimeFrom($businessStart);
            }
            
            // If we're after business hours, move to next business day
            if ($deadline->gte($deadline->copy()->setTimeFrom($businessEnd))) {
                $deadline->addDay()->setTimeFrom($businessStart);
                continue;
            }
            
            // Calculate minutes until end of business day
            $minutesUntilEndOfDay = $deadline->diffInMinutes($deadline->copy()->setTimeFrom($businessEnd));
            
            if ($remainingMinutes <= $minutesUntilEndOfDay) {
                // We can finish within this business day
                $deadline->addMinutes($remainingMinutes);
                $remainingMinutes = 0;
            } else {
                // Move to next business day
                $remainingMinutes -= $minutesUntilEndOfDay;
                $deadline->addDay()->setTimeFrom($businessStart);
            }
        }
        
        return $deadline;
    }

    protected static function calculateStandardDeadline($startTime, $hours, $settings)
    {
        $deadline = $startTime->copy();
        $remainingHours = $hours;
        
        while ($remainingHours > 0) {
            $deadline->addHour();
            
            // Skip weekends if enabled
            if ($settings->exclude_weekends && $deadline->isWeekend()) {
                continue;
            }
            
            // Skip holidays if enabled
            if ($settings->exclude_holidays && self::isHoliday($deadline)) {
                continue;
            }
            
            $remainingHours--;
        }
        
        return $deadline;
    }

    protected static function isHoliday($date)
    {
        // Convert the date to a Carbon instance if it isn't already
        $checkDate = \Carbon\Carbon::parse($date);
        
        // Check for holidays on this specific date
        $hasHoliday = \App\Models\Holiday::where('is_active', true)
            ->where(function ($query) use ($checkDate) {
                // Check for exact date match
                $query->whereDate('date', $checkDate->format('Y-m-d'))
                    // Or for recurring holidays (matching month and day only)
                    ->orWhere(function ($q) use ($checkDate) {
                        $q->where('is_recurring', true)
                          ->whereMonth('date', $checkDate->month)
                          ->whereDay('date', $checkDate->day);
                    });
            })
            ->exists();
        
        return $hasHoliday;
    }

}