<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceRequestResource\Pages;
use App\Models\Ticket;
use Filament\Forms;
use Filament\Forms\Form;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use App\Filament\Resources\ServiceRequestResource\RelationManagers;

class ServiceRequestResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    
    protected static ?string $navigationGroup = 'Ticketing System';
    
    protected static ?string $navigationLabel = 'Service Requests';
    
    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Service Request';
    
    protected static ?string $pluralModelLabel = 'Service Requests';

    protected static ?string $createButtonLabel = 'New Service Request';

    public static function getGloballySearchResultTitle(Model $record): string
    {
        return "Service Request #{$record->job_order_no}";
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->whereHas('type', function (Builder $query) {
                $query->where('name', 'Service Request');
            });
        
        if (auth()->user()->hasRole(['super_admin', 'admin', 'ticket_admin'])) {
            return $query;
        }
        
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
                Forms\Components\Section::make('Service Request Details')
                    ->schema([
                        Forms\Components\TextInput::make('job_order_no')
                            ->label('Job Order #')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($record, $livewire) => 
                                $record && $record->job_order_no && 
                                $livewire instanceof \Filament\Resources\Pages\ViewRecord
                            ),
                        Forms\Components\Hidden::make('ticket_type_id')
                            ->default(2),
    
                        // For panel users (2 columns)
                        Forms\Components\Grid::make(2)
                        ->schema([
                            // Keep existing category and subcategory fields
                            Forms\Components\Select::make('ticket_category_id')
                                ->label('Category')
                                ->options(function () {
                                    return \App\Models\TicketCategory::where('ticket_type_id', 2)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Forms\Set $set) => $set('ticket_subcategory_id', null)),
                            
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
                                // Keep the hidden priority logic to maintain data integrity
                                ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, ?string $state) {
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
                                }),
                        ])
                        ->visible(fn () => static::isPanelUser()),
    
                        // For admin users (3 columns)
                        Forms\Components\Grid::make(3)
                        ->schema([
                            // Keep existing fields but similar changes as above
                            Forms\Components\Select::make('ticket_category_id')
                                ->label('Category')
                                ->options(function () {
                                    return \App\Models\TicketCategory::where('ticket_type_id', 2)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Forms\Set $set) => $set('ticket_subcategory_id', null)),
                            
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
                                }),
                                
                            Forms\Components\Select::make('requested_by_id')
                                ->label('Requested By')
                                ->relationship('requestedBy', 'name')
                                ->searchable()
                                ->preload()
                                ->placeholder('Search for user')
                                ->disabled(fn ($record) => $record && $record->created_at)
                        ])
                        ->visible(fn () => !static::isPanelUser()),
    
                        Forms\Components\Textarea::make('description')
                            ->placeholder('Brief summary of the service request') 
                            ->maxLength(255)
                            ->disabled(fn ($record) => static::isPanelUser() && $record),
    
                        Forms\Components\FileUpload::make('attachments')
                            ->label('Attachments')
                            ->helperText('Upload any screenshots, pictures, or documents related to this request')
                            ->disk('local')
                            ->directory('ticket-attachments')
                            //->visibility('public')
                            ->multiple()
                            ->downloadable()
                            ->openable()
                            ->previewable()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf', 'image/gif'])
                            ->maxSize(5120)
                            ->reorderable()
                            ->appendFiles()
                            ->columnSpan('full'),
    
                        Forms\Components\Select::make('assigned_to_id')
                            ->label('Assign to')
                            ->searchable()
                            ->options(function (Forms\Get $get) {
                                $categoryId = $get('ticket_category_id');
                                
                                if (!$categoryId) {
                                    return [];
                                }
                                
                                $category = \App\Models\TicketCategory::find($categoryId);
                                if (!$category) {
                                    return [];
                                }
                                
                                $categoryName = strtolower($category->name);
                                
                                $query = \App\Models\User::query();
                                
                                if (in_array($categoryName, ['hardware', 'software'])) {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'CSS');
                                }
                                elseif (in_array($categoryName, ['network', 'email'])) {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'NS');
                                }
                                elseif (in_array($categoryName, ['account', 'system'])) {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'IS');
                                }
                                elseif ($categoryName === 'database') {
                                    $query->where('bureau', 'ITMS')
                                          ->where('section', 'DB');
                                }
                                else {
                                    return [];
                                }
                                
                                return $query->pluck('name', 'id')->toArray();
                            })
                            ->live()
                            ->afterStateHydrated(function (Forms\Get $get, Forms\Set $set, $state) {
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
                                                } elseif (in_array($categoryName, ['account', 'system']) && $user->section === 'IS') {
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
                        
                        // Add hidden field for priority to ensure it's still set by the subcategory selection
                        Forms\Components\Hidden::make('ticket_priority_id')
                            ->default(1),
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
            Tables\Actions\ActionGroup::make([
                Tables\Actions\EditAction::make()
                    ->url(fn (Ticket $record): string => static::getUrl('edit', ['record' => $record])),
                Tables\Actions\Action::make('downloadPDF')
                    ->label('Download')
                    ->icon('heroicon-o-document-text')
                    ->action(fn (Ticket $record) => TicketResource::generateTicketPDF($record)),
                Tables\Actions\Action::make('resolveTicket')
                    ->label('Resolve')
                    ->icon('heroicon-o-check')
                    ->color('success')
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
                                    Notification::make()
                                        ->title('Your Ticket Has Been Resolved')
                                        ->body("Your ticket #{$record->job_order_no} has been resolved. Please close the ticket. If not closed within 3 days, it will be deemed approved.")
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('view')
                                                ->label('View Ticket')
                                                ->url(route('filament.admin.resources.' . 
                                                    ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                    '.view', ['record' => $record->id])),
                                        ])
                                        ->sendToDatabase($creator);
                                }
                            }
                            
                            // Notify the requester if they exist and are different from the creator and resolver
                            if ($record->requested_by_id && 
                                $record->requested_by_id != Auth::id() && 
                                $record->requested_by_id != $record->created_by_id) {
                                
                                $requester = \App\Models\User::find($record->requested_by_id);
                                
                                if ($requester) {
                                    Notification::make()
                                        ->title('Requested Ticket Has Been Resolved')
                                        ->body("Ticket #{$record->job_order_no} that you requested has been resolved. If you need further assistance, please contact support.")
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('view')
                                                ->label('View Ticket')
                                                ->url(route('filament.admin.resources.' . 
                                                    ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                    '.view', ['record' => $record->id])),
                                        ])
                                        ->sendToDatabase($requester);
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
                Tables\Actions\Action::make('closeTicket')
                    ->label('Close Ticket')
                    ->icon('heroicon-o-check-circle')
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
                                Notification::make()
                                    ->title('Ticket Closed')
                                    ->body("Ticket #{$record->job_order_no} has been closed by " . 
                                        (Auth::id() === $record->created_by_id ? 'the creator' : 
                                        (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name)) . ".")
                                    ->actions([
                                        \Filament\Notifications\Actions\Action::make('view')
                                            ->label('View Ticket')
                                            ->url(route('filament.admin.resources.' . 
                                                ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                '.view', ['record' => $record->id])),
                                    ])
                                    ->sendToDatabase($record->assignee);
                            }
                            
                            // Notify the creator if they're not the one closing the ticket and not the assignee
                            if ($record->created_by_id && 
                                $record->created_by_id !== Auth::id() && 
                                $record->created_by_id !== $record->assigned_to_id) {
                                
                                $creator = \App\Models\User::find($record->created_by_id);
                                
                                if ($creator) {
                                    Notification::make()
                                        ->title('Your Ticket Has Been Closed')
                                        ->body("Ticket #{$record->job_order_no} has been closed by " . 
                                            (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name) . ".")
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('view')
                                                ->label('View Ticket')
                                                ->url(route('filament.admin.resources.' . 
                                                    ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                    '.view', ['record' => $record->id])),
                                        ])
                                        ->sendToDatabase($creator);
                                }
                            }
                            
                            // Notify the requester if they're not the one closing the ticket and not the creator or assignee
                            if ($record->requested_by_id && 
                                $record->requested_by_id !== Auth::id() && 
                                $record->requested_by_id !== $record->created_by_id &&
                                $record->requested_by_id !== $record->assigned_to_id) {
                                
                                $requester = \App\Models\User::find($record->requested_by_id);
                                
                                if ($requester) {
                                    Notification::make()
                                        ->title('Requested Ticket Has Been Closed')
                                        ->body("Ticket #{$record->job_order_no} that you requested has been closed by " . 
                                            (Auth::id() === $record->created_by_id ? 'the creator' : Auth::user()->name) . ".")
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('view')
                                                ->label('View Ticket')
                                                ->url(route('filament.admin.resources.' . 
                                                    ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                    '.view', ['record' => $record->id])),
                                        ])
                                        ->sendToDatabase($requester);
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
                                
                                Notification::make()
                                    ->title('Ticket Closed')
                                    ->body("Ticket #{$record->job_order_no} has been closed by " . 
                                        (Auth::id() === $record->created_by_id ? 'the creator' : 
                                        (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name)) . 
                                        ". Satisfaction survey has been submitted.")
                                    ->actions([
                                        \Filament\Notifications\Actions\Action::make('view')
                                            ->label('View Ticket')
                                            ->url(route('filament.admin.resources.' . 
                                                ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                '.view', ['record' => $record->id])),
                                    ])
                                    ->sendToDatabase($admin);
                            }

                            // Make sure the assigned technician is notified if they weren't already
                            if ($record->assigned_to_id && 
                                $record->assigned_to_id !== Auth::id() && 
                                !$ticketAdmins->contains('id', $record->assigned_to_id)) {
                                    
                                $technician = \App\Models\User::find($record->assigned_to_id);
                                
                                if ($technician) {
                                    Notification::make()
                                        ->title('Ticket You Handled Has Been Closed')
                                        ->body("Ticket #{$record->job_order_no} that was assigned to you has been closed by " . 
                                            (Auth::id() === $record->created_by_id ? 'the creator' : 
                                            (Auth::id() === $record->requested_by_id ? 'the requester' : Auth::user()->name)) . 
                                            ". A satisfaction survey has been submitted for this ticket.")
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('view')
                                                ->label('View Ticket')
                                                ->url(route('filament.admin.resources.' . 
                                                    ($record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                    '.view', ['record' => $record->id])),
                                        ])
                                        ->sendToDatabase($technician);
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
            ])
        ]);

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
            'index' => Pages\ListServiceRequests::route('/'),
            'create' => Pages\CreateServiceRequest::route('/create'),
            'view' => Pages\ViewServiceRequest::route('/{record}'),
            'edit' => Pages\EditServiceRequest::route('/{record}/edit'), // Add this line
        ];
    }
    
    public static function sendTicketCreatedNotifications(Ticket $ticket): void
    {
        $notifiedUserIds = [];
        
        $adminUsers = User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['ticket_admin', 'super_admin']);
        })->get()->unique('id'); 
        
        foreach ($adminUsers as $admin) {
            if ($admin->id === auth()->id()) {
                continue;
            }
            
            Notification::make()
                ->title('New Ticket Created')
                ->body("A new ticket has been submitted (#{$ticket->job_order_no}): {$ticket->description}")
                ->actions([
                    \Filament\Notifications\Actions\Action::make('view')
                        ->label('View Ticket')
                        ->url(route('filament.admin.resources.service-requests.view', ['record' => $ticket->id])),
                ])
                ->sendToDatabase($admin);
            
            // Mark this user as notified
            $notifiedUserIds[] = $admin->id;
        }
        
        if ($ticket->assigned_to_id && 
            !in_array($ticket->assigned_to_id, $notifiedUserIds) && 
            $ticket->assigned_to_id !== auth()->id()) {
            
            $assignee = User::find($ticket->assigned_to_id);
            
            if ($assignee) {
                Notification::make()
                    ->title('Ticket Assigned')
                    ->body("You have been assigned ticket #{$ticket->job_order_no}: {$ticket->description}")
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('view')
                            ->label('View Ticket')
                            ->url(route('filament.admin.resources.service-requests.view', ['record' => $ticket->id])),
                    ])
                    ->sendToDatabase($assignee);
                
                // Mark this user as notified
                $notifiedUserIds[] = $assignee->id;
            }
        }
        
        // Notify the creator if they're not a panel user and haven't been notified already
        if (!static::isPanelUser() && 
            $ticket->created_by_id && 
            !in_array($ticket->created_by_id, $notifiedUserIds) && 
            $ticket->created_by_id !== auth()->id()) {
            
            $creator = User::find($ticket->created_by_id);
            
            if ($creator) {
                Notification::make()
                    ->title('Ticket Created Successfully')
                    ->body("Your ticket has been submitted with Job Order: #{$ticket->job_order_no}")
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('view')
                            ->label('View Ticket')
                            ->url(route('filament.admin.resources.service-requests.view', ['record' => $ticket->id])),
                    ])
                    ->sendToDatabase($creator);
            }
        }

        if ($ticket->requested_by_id && 
            !in_array($ticket->requested_by_id, $notifiedUserIds) && 
            $ticket->requested_by_id !== auth()->id()) {

            $requester = User::find($ticket->requested_by_id);

            if ($requester) {
                Notification::make()
                    ->title('Ticket Created For You')
                    ->body("A ticket has been submitted on your behalf with Job Order: #{$ticket->job_order_no}")
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('view')
                            ->label('View Ticket')
                            ->url(route('filament.admin.resources.service-requests.view', ['record' => $ticket->id])),
                    ])
                    ->sendToDatabase($requester);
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

    public static function generateBulkTicketsPDF(\Illuminate\Database\Eloquent\Collection $tickets)
    {
        $pdf = PDF::loadView('filament.resources.ticket-resource.pages.bulk-tickets-report', [
            'tickets' => $tickets,
        ]);
        
        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "bulk-tickets-report.pdf");
    }
}