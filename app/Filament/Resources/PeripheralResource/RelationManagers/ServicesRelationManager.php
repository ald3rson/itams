<?php

namespace App\Filament\Resources\PeripheralResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Enums\RelationType;
use Filament\Tables\Actions\Action;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class ServicesRelationManager extends RelationManager
{
    protected static string $relationship = 'services';

    public function form(Form $form): Form
    {
        $lastService = Service::where('peripheral_id', $this->ownerRecord->id)->orderByDesc('id')->first();
        $isNewService = !$lastService;
        $isPanelUser = auth()->user()->hasRole('panel_user');
    
        return $form
            ->schema([
                Forms\Components\TextInput::make('job_order_no')
                    ->label('Job Order No.')
                    ->disabled()
                    ->hidden(true)
                    ->dehydrated(false),
                Forms\Components\Select::make('relation_type')
                    ->searchable()
                    ->preload()
                    ->options(function () use ($isNewService, $isPanelUser) {
                        $options = RelationType::getKeyValues();
                        if ($isPanelUser) {
                            // Only show RTS and TRANSFER options for panel users
                            return array_filter($options, function ($key) {
                                return in_array($key, [RelationType::RTS->value, RelationType::TRANSFER->value]);
                            }, ARRAY_FILTER_USE_KEY);
                        } else {
                            return array_filter($options, function ($key) use ($isNewService) {
                                return $isNewService || $key !== RelationType::NEW->value;
                            }, ARRAY_FILTER_USE_KEY);
                        }
                    })
                    ->label('Service Type')
                    ->columnSpan(2)
                    ->default(function () use ($isPanelUser, $isNewService) {
                        if ($isPanelUser) {
                            return null; // No default for panel users - they must select
                        } elseif ($isNewService) {
                            return RelationType::NEW->value;
                        }
                        return null;
                    })
                    ->reactive()
                    ->afterStateUpdated(function ($state, Forms\Set $set) use ($isPanelUser) {
                            // Remove the empty string check since we're not using it anymore
                            // Auto-populate problem field with "FOR RTS" when RTS is selected
                            if ($state === RelationType::RTS->value) {
                                $set('problem', 'FOR RTS');
                            } else {
                                // Clear the problem field when switching away from RTS
                                $set('problem', '');
                            }
                        }),

                Forms\Components\Section::make('PMS Checklist')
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
                                    ->rows(1),
                            ])
                            ->columns(2),
                    ])
                    ->visible(fn (Forms\Get $get) => $get('relation_type') === RelationType::PMS->value)
                    ->columnSpan('full'),

                Forms\Components\Section::make('Return to Store (RTS) Details')
                    ->schema([
                        Forms\Components\Textarea::make('rts_reason')
                            ->label('Reason for Return')
                            ->helperText('Please provide a detailed reason why this device is being returned to the store')
                            ->required()
                            ->rows(1),
                        Forms\Components\FileUpload::make('rts_image')
                            ->label('Device Documentation')
                            ->helperText('Please upload photos of the device or any relevant PDF documentation')
                            ->disk('local')
                            ->directory('rts-documents')
                            //->visibility('public')
                            //->required()
                            ->downloadable()
                            ->openable()
                            ->previewable()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                            ->maxSize(5120),
                            
                        Forms\Components\Hidden::make('rts_status')
                            ->default('pending'),
                    ])
                    ->visible(fn (Forms\Get $get) => $get('relation_type') === RelationType::RTS->value)
                    ->columnSpan('full'),

                Forms\Components\DateTimePicker::make('date_attended')
                    ->label('Date Attended')
                    ->default(now()->timezone('Asia/Manila'))
                    ->columnSpan(1)
                    ->hidden(fn (Forms\Get $get) => in_array($get('relation_type'), [RelationType::TRANSFER->value, RelationType::RTS->value]) || $isNewService || $isPanelUser),
                Forms\Components\DateTimePicker::make('date_finished')
                    ->label('Date Finished')
                    ->default(now()->timezone('Asia/Manila')->addMinutes(10))
                    ->columnSpan(1)
                    ->hidden(fn (Forms\Get $get) => in_array($get('relation_type'), [RelationType::TRANSFER->value, RelationType::RTS->value]) || $isNewService || $isPanelUser),
                Forms\Components\Select::make('owner_id')
                    ->label('Current User')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->options(function () {
                        return \App\Models\User::all()->mapWithKeys(function ($user) {
                            try {
                                $decryptedName = \Illuminate\Support\Facades\Crypt::decryptString($user->getRawOriginal('name'));
                                return [$user->id => $decryptedName];
                            } catch (\Exception $e) {
                                return [$user->id => $user->getRawOriginal('name')];
                            }
                        });
                    })
                    ->default(function () use ($lastService, $isPanelUser) {
                        if ($isPanelUser) {
                            return auth()->id();
                        }
                        return $lastService ? $lastService->owner_id : null;
                    })
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')
                            ->required(),
                        Forms\Components\TextInput::make('email')
                            ->required()
                            ->email()
                            ->unique('users', 'email'),
                        Forms\Components\TextInput::make('bureau'),
                        Forms\Components\TextInput::make('division'),
                        Forms\Components\Hidden::make('created_by')
                            ->default(auth()->user()->id),
                    ])
                    ->label('Current User')
                    ->columnSpan(function (Forms\Get $get) use ($isNewService) {
                        $isSuperAdmin = auth()->user()->hasRole('super_admin');
                        $relationType = $get('relation_type');
                        
                        if ($isSuperAdmin && empty($relationType)) {
                            return 1;
                        }
                        
                        // Use columnSpan 2 for new services or RTS relation type
                        if ($isNewService || in_array($relationType, [RelationType::RTS->value])) {
                            return 2;
                        }
                        
                        return 1;
                    })
                    ->disabled(fn (Forms\Get $get) => $get('relation_type') === RelationType::TRANSFER->value || $isPanelUser)
                    ->hidden(fn (Forms\Get $get) => false),
                Forms\Components\Hidden::make('owner_id')
                    ->default(fn () => $isPanelUser ? auth()->id() : null)
                    ->visible(fn (Forms\Get $get) => false),
                Forms\Components\Select::make('new_owner_id')
                    ->label('New User')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->options(function () {
                        return \App\Models\User::all()->mapWithKeys(function ($user) {
                            try {
                                $decryptedName = \Illuminate\Support\Facades\Crypt::decryptString($user->getRawOriginal('name'));
                                return [$user->id => $decryptedName];
                            } catch (\Exception $e) {
                                return [$user->id => $user->getRawOriginal('name')];
                            }
                        });
                    })
                    ->columnSpan(1)
                    ->visible(fn (Forms\Get $get) => $get('relation_type') === RelationType::TRANSFER->value),
                Forms\Components\Select::make('priority')
                    ->default('medium')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                    ])
                    ->label('Priority')
                    ->columnSpan(1)
                    ->hidden(fn (Forms\Get $get) => in_array($get('relation_type'), [RelationType::TRANSFER->value, RelationType::RTS->value]) || $isNewService || $isPanelUser),
                Forms\Components\TextInput::make('problem')
                    ->label('Problem')
                    ->columnSpan(function (Forms\Get $get) {
                        $isSuperAdmin = auth()->user()->hasRole('super_admin');
                        $relationType = $get('relation_type');
                        
                        if ($isSuperAdmin && empty($relationType)) {
                            return 1;
                        }
                        
                        return $relationType === RelationType::RTS->value ? 2 : 1;
                    })
                    ->hidden(fn (Forms\Get $get) => in_array($get('relation_type'), [
                        RelationType::TRANSFER->value, 
                        RelationType::PMS->value
                    ]) || $isNewService),
                Forms\Components\Select::make('assignee_id')
                    ->relationship('assignee', 'name', function ($query) {
                        $query->whereHas('roles', function ($q) {
                            $q->whereIn('name', ['technician', 'super_admin', 'admin']);
                        });
                    })
                    ->label('Assign To')
                    ->searchable()
                    ->preload()
                    ->placeholder('Select staff member to handle this request')
                    ->default(function () {
                        // Get the current authenticated user
                        $user = auth()->user();
                        
                        // Check if the current user has the technician or super_admin role
                        if ($user->hasRole(['technician', 'super_admin', 'admin'])) {
                            return $user->id;
                        }
                        
                        return null; // No default if user doesn't have the required role
                    })
                    ->columnSpan(1)
                    ->visible(fn () => auth()->user()->hasRole(['technician', 'super_admin', 'admin']))
                    ->hidden(fn (Forms\Get $get) => in_array($get('relation_type'), [RelationType::TRANSFER->value, RelationType::RTS->value]) || $isNewService || $isPanelUser),
                Forms\Components\Select::make('support_type')
                    ->default('onsite')
                    ->options([
                        'onsite' => 'Onsite',
                        'remote' => 'Remote',
                        'pullout' => 'Pull-Out',
                    ])
                    ->label('Support Type')
                    ->columnSpan(1)
                    ->hidden(fn (Forms\Get $get) => in_array($get('relation_type'), [RelationType::TRANSFER->value, RelationType::RTS->value]) || $isNewService || $isPanelUser),
                Forms\Components\Select::make('status')
                    ->options([
                        'open' => 'Open',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                    ])
                    ->default(function () use ($isPanelUser) {
                        return $isPanelUser ? 'open' : 'completed';
                    })
                    ->hidden(fn (Forms\Get $get) => in_array($get('relation_type'), [RelationType::TRANSFER->value, RelationType::RTS->value]) || $isNewService || $isPanelUser)
                    ->columnSpan(1),
                Forms\Components\Hidden::make('created_by')
                    ->default(auth()->user()->id),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->recordAction(null)
            ->recordUrl(null) 
            ->columns([
                Tables\Columns\TextColumn::make('job_order_no')->label('Job Order No.'),
                Tables\Columns\TextColumn::make('relation_type')->label('Service Type'),
                Tables\Columns\TextColumn::make('bureau_division')
                    ->label('Bureau-Division')
                    ->getStateUsing(function (Service $record) {
                        $user = $record->newOwner ?? $record->user;
                        
                        if (!$user) return 'N/A';
                        
                        $bureau = $user->bureau ?? '';
                        $division = $user->division ?? '';
                        
                        if (empty($bureau) && empty($division)) {
                            return 'N/A';
                        }
                        
                        if (empty($bureau)) {
                            return $division;
                        }
                        
                        if (empty($division)) {
                            return $bureau;
                        }
                        
                        return "{$bureau} - {$division}";
                    })
                    ->limit(25),
                Tables\Columns\TextColumn::make('user.name'),
                //Tables\Columns\TextColumn::make('priority')->label('Priority'),
                Tables\Columns\TextColumn::make('problem')->label('Problem'),
                Tables\Columns\TextColumn::make('combined_status')
                ->label('Status')
                ->getStateUsing(function (Service $record): string {
                    if ($record->relation_type === RelationType::TRANSFER) {
                        return "Transfer: " . ucfirst($record->transfer_status);
                    } elseif ($record->relation_type === RelationType::PMS) {
                        $bureau = $record->newOwner?->bureau ?? $record->user?->bureau;
                        
                        if ($bureau) {
                            $schedule = \App\Models\PMSSchedule::where('bureau', $bureau)
                                ->where(function ($query) {
                                    $currentYear = now()->year;
                                    $query->where('year', $currentYear)
                                          ->orWhere('year', $currentYear + 1);
                                })
                                ->orderBy('start_date')
                                ->first();
                            
                            if ($schedule) {
                                // Check if there's a PMS service in this period
                                $hasPMSService = Service::where('peripheral_id', $record->peripheral_id)
                                    ->where('relation_type', RelationType::PMS)
                                    ->whereBetween('created_at', [$schedule->start_date, $schedule->end_date])
                                    ->exists();
            
                                if ($hasPMSService) {
                                    return 'Completed';
                                }
            
                                $now = now();
                                $status = 'Upcoming';
                                
                                if ($now->between($schedule->start_date, $schedule->end_date)) {
                                    $status = 'Due Now';
                                } elseif ($now->gt($schedule->end_date)) {
                                    $status = 'Overdue';
                                }
                                
                                return sprintf(
                                    '%s (%s - %s)',
                                    $status,
                                    $schedule->start_date->format('M d, Y'),
                                    $schedule->end_date->format('M d, Y')
                                );
                            }
                        }
                    }
                    return ucfirst($record->status);
                })
                ->color(function (Service $record): string {
                    if ($record->relation_type === RelationType::PMS) {
                        $bureau = $record->newOwner?->bureau ?? $record->user?->bureau;
                        
                        if ($bureau) {
                            $schedule = \App\Models\PMSSchedule::where('bureau', $bureau)
                                ->where(function ($query) {
                                    $currentYear = now()->year;
                                    $query->where('year', $currentYear)
                                          ->orWhere('year', $currentYear + 1);
                                })
                                ->orderBy('start_date')
                                ->first();
                            
                            if ($schedule) {
                                // Check if there's a PMS service in this period
                                $hasPMSService = Service::where('peripheral_id', $record->peripheral_id)
                                    ->where('relation_type', RelationType::PMS)
                                    ->whereBetween('created_at', [$schedule->start_date, $schedule->end_date])
                                    ->exists();
            
                                if ($hasPMSService) {
                                    return 'success'; // Green for completed
                                }
            
                                $now = now();
                                
                                if ($now->between($schedule->start_date, $schedule->end_date)) {
                                    return 'warning';
                                } elseif ($now->gt($schedule->end_date)) {
                                    return 'danger';
                                }
                                
                                return 'success';
                            }
                        }
                    }
                    return match($record->status) {
                        'open' => 'danger',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        default => 'gray'
                    };
                }),
                Tables\Columns\TextColumn::make('assignee.name')
                    ->label('Assigned To')
                    ->formatStateUsing(function ($state) {
                        if (!$state) return 'Unassigned';
                        
                        // Split the name into words
                        $nameParts = explode(' ', trim($state));
                        $initials = '';
                        
                        foreach ($nameParts as $part) {
                            if (!empty($part)) {
                                $initials .= strtoupper($part[0]);
                            }
                        }
                        
                        return $initials;
                    })
                    ->tooltip(fn ($record) => $record->assignee?->name ?? 'Unassigned')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('date_finished'),
                
                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->formatStateUsing(function ($state) {
                        if (!$state) return 'N/A';
                        
                        // Split the name into words
                        $nameParts = explode(' ', trim($state));
                        $initials = '';
                        
                        foreach ($nameParts as $part) {
                            if (!empty($part)) {
                                $initials .= strtoupper($part[0]);
                            }
                        }
                        
                        return $initials;
                    })
                    ->tooltip(fn ($record) => $record->createdBy?->name ?? 'N/A')
                    ->alignCenter(),
            ])
            ->filters([
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                ->after(function (Service $service) {
                    if ($service->relation_type === RelationType::TRANSFER) {
                        $service->update([
                            'transfer_status' => 'pending',
                        ]);
            
                        // Notify the new owner
                        $newOwner = User::find($service->new_owner_id);
                        if ($newOwner) {
                            Notification::make()
                                ->title('New Transfer Request')
                                ->body("A new transfer request has been submitted for service #{$service->job_order_no}")
                                ->sendToDatabase($newOwner);
                        }

                        // Notify super_admin users
                        $superAdmins = User::role('super_admin')->get();
                        foreach ($superAdmins as $superAdmin) {
                            Notification::make()
                                ->title('New Transfer Request')
                                ->body("A new transfer request has been submitted for service #{$service->job_order_no}")
                                ->sendToDatabase($superAdmin);
                        }
                    }
                    if ($service->relation_type === RelationType::RTS) {
                        // Update status to pending
                        $service->update([
                            'rts_status' => 'pending',
                        ]);
            
                        // Notify super_admin users
                        $superAdmins = User::role('super_admin')->get();
                        foreach ($superAdmins as $superAdmin) {
                            Notification::make()
                                ->title('New RTS Request')
                                ->body("A new Return to Store request has been submitted (Job Order: {$service->job_order_no})")
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('view')
                                        ->label('View Request')
                                        ->url(route('filament.admin.resources.peripherals.view', ['record' => $service->peripheral->token])),
                                ])
                                ->sendToDatabase($superAdmin);
                        }
                    }
                    if ($service->relation_type !== RelationType::TRANSFER && $service->relation_type !== RelationType::RTS) {
                        // Get all technicians/staff who could be assigned 
                        $potentialAssignees = User::role(['super_admin', 'technician', 'admin'])->get();
                        
                        foreach ($potentialAssignees as $assignee) {
                            Notification::make()
                                ->title('New Service Request')
                                ->body("A new service request #{$service->job_order_no} has been created and needs assignment")
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('view')
                                        ->label('View Request')
                                        ->url(route('filament.admin.resources.peripherals.view', ['record' => $service->peripheral->token])),
                                ])
                                ->sendToDatabase($assignee);
                        }
                    }
                }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->iconButton()
                    ->visible(fn () => !Auth::user()->hasRole('panel_user'))
                    ->mutateRecordDataUsing(function (array $data): array {
                        // Log what's happening with rts_image
                        \Illuminate\Support\Facades\Log::info('Edit RTS Image data:', [
                            'rts_image' => $data['rts_image'] ?? null,
                        ]);
                        return $data;
                    })
                    ->after(function (Service $service) {
                        if (Auth::user()->hasRole(['admin', 'super_admin'])) {
                            $service->update(['admin_updated_by' => Auth::id()]);
                        }
                    }),
                Action::make('generatePdf')
                    ->label('Generate PDF')
                    ->icon('heroicon-o-document-text')
                    ->action(fn (?Service $record) => $record ? $this->generatePdf($record) : null)
                    ->iconButton()
                    ->visible(fn (?Service $record): bool => $record && $record->relation_type !== RelationType::PMS && $record->relation_type !== RelationType::TRANSFER),
                Action::make('generateTransferForm')
                    ->label('Generate Transfer Form')
                    ->icon('heroicon-o-arrow-path')
                    ->action(fn (?Service $record) => $record ? $this->generateTransferForm($record) : null)
                    ->visible(fn (?Service $record): bool => $record && $record->relation_type === RelationType::TRANSFER)
                    ->iconButton(),
                Action::make('generatePMSReport')
                    ->label('Generate PMS Report')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->action(fn (?Service $record) => $record ? $this->generatePMSReport($record) : null)
                    ->visible(fn (?Service $record): bool => $record && $record->relation_type === RelationType::PMS)
                    ->iconButton(),
                Tables\Actions\DeleteAction::make()
                    ->iconButton()
                    ->visible(fn () => !Auth::user()->hasRole('panel_user')),
                Action::make('approve_transfer')
                    ->label('Approve Transfer')
                    ->icon('heroicon-o-check')
                    ->action(fn (?Service $record) => $record ? $this->approveTransfer($record) : null)
                    ->visible(fn (?Service $record): bool => 
                        $record && 
                        $record->relation_type === RelationType::TRANSFER && 
                        $record->transfer_status === 'pending' &&
                        ($record->new_owner_id === auth()->id() || Auth::user()->hasRole('super_admin'))
                    )
                    ->iconButton()
                    ->requiresConfirmation()
                    ->modalHeading('Approve Transfer')
                    ->modalDescription('Are you sure you want to approve this transfer? This action cannot be undone.')
                    ->modalSubmitActionLabel('Yes, approve transfer'),
                Action::make('reject_transfer')
                    ->label('Reject Transfer')
                    ->icon('heroicon-o-x-mark')
                    ->action(fn (?Service $record) => $record ? $this->rejectTransfer($record) : null)
                    ->visible(fn (?Service $record): bool => 
                        $record && 
                        $record->relation_type === RelationType::TRANSFER && 
                        $record->transfer_status === 'pending' &&
                        ($record->new_owner_id === auth()->id() || Auth::user()->hasRole('super_admin'))
                    )
                    ->iconButton()
                    ->requiresConfirmation()
                    ->modalHeading('Reject Transfer')
                    ->modalDescription('Are you sure you want to reject this transfer? This action cannot be undone.')
                    ->modalSubmitActionLabel('Yes, reject transfer'),
                    Action::make('approve_rts')
                    ->label('Approve RTS')
                    ->icon('heroicon-o-check')
                    ->action(fn (?Service $record) => $record ? $this->approveRTS($record) : null)
                    ->visible(fn (?Service $record): bool => 
                        $record && 
                        $record->relation_type === RelationType::RTS && 
                        $record->rts_status === 'pending' &&
                        Auth::user()->hasRole('super_admin')
                    )
                    ->iconButton()
                    ->requiresConfirmation()
                    ->modalHeading('Approve Return to Store')
                    ->modalDescription('Are you sure you want to approve this Return to Store request?')
                    ->modalSubmitActionLabel('Yes, approve return'),
                
                Action::make('reject_rts')
                    ->label('Reject RTS')
                    ->icon('heroicon-o-x-mark')
                    ->action(fn (?Service $record) => $record ? $this->rejectRTS($record) : null)
                    ->visible(fn (?Service $record): bool => 
                        $record && 
                        $record->relation_type === RelationType::RTS && 
                        $record->rts_status === 'pending' &&
                        Auth::user()->hasRole('super_admin')
                    )
                    ->iconButton()
                    ->requiresConfirmation()
                    ->modalHeading('Reject Return to Store')
                    ->modalDescription('Are you sure you want to reject this Return to Store request?')
                    ->modalSubmitActionLabel('Yes, reject return'),
                Action::make('assign')
                    ->label('Assign')
                    ->icon('heroicon-o-user-plus')
                    ->form([
                        Forms\Components\Select::make('assignee_id')
                            ->label('Assign To')
                            ->relationship('assignee', 'name', function ($query) {
                                // Filter for only technician and super_admin roles
                                $query->whereHas('roles', function ($q) {
                                    $q->whereIn('name', ['technician', 'super_admin', 'admin']);
                                });
                            })
                            ->searchable()
                            ->preload()
                            ->default(function () {
                                // Get the current authenticated user
                                $user = auth()->user();
                                
                                if ($user->hasRole(['technician', 'super_admin', 'admin'])) {
                                    return $user->id;
                                }
                                
                                return null; // No default if user doesn't have the required role
                            })
                            ->required(),
                    ])
                    ->action(function (Service $record, array $data): void {
                        $record->update(['assignee_id' => $data['assignee_id']]);
                        
                        // Optional: Send notification to the assignee
                        $assignee = User::find($data['assignee_id']);
                        if ($assignee) {
                            Notification::make()
                                ->title('New Assignment')
                                ->body("You have been assigned service request #{$record->job_order_no}")
                                ->sendToDatabase($assignee);
                        }
                    })
                    ->visible(fn (Service $record): bool => 
                        // Show only if user has required role
                        auth()->user()->hasRole(['technician', 'super_admin', 'admin']) && 
                        // AND service is unassigned (no assignee_id)
                        $record->assignee_id === null &&
                        // AND status is open or in_progress
                        in_array($record->status, ['open', 'in_progress']) &&
                        // AND not any of these service types
                        !in_array($record->relation_type, [RelationType::TRANSFER->value, RelationType::RTS->value])
                    )
                    ->iconButton(),

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
        }

    public function generatePdf(Service $service)
    {
        $url = 'https://forms.office.com/r/rAuGKdVDGg';
        $qrCode = base64_encode(
            QrCode::format('png')
                ->size(300)
                ->margin(2)
                ->errorCorrection('L')
                ->generate($url)
        );
        $qrCodeSrc = 'data:image/png;base64,' . $qrCode;

        $pdf = PDF::loadView('filament.resources.peripheral-resource.pages.service-report', [
            'service' => $service,
            'peripheral' => $service->peripheral,
            'user' => $service->user,
            'qrCodeSrc' => $qrCodeSrc
        ]);

        // Set orientation to landscape and paper size to A5
        $pdf->setPaper('A5', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "service-report-{$service->id}.pdf");
    }

    public function generateTransferForm(Service $service)
    {
        $qrCode = base64_encode(QrCode::format('png')->size(50)->generate('https://forms.office.com/r/rAuGKdVDGg'));
        $qrCodeSrc = 'data:image/png;base64,' . $qrCode;
    
        $newUser = User::find($service->new_owner_id);
    
        $pdf = PDF::loadView('filament.resources.peripheral-resource.pages.transfer-request-form', [
            'service' => $service,
            'peripheral' => $service->peripheral, 
            'qrCodeSrc' => $qrCodeSrc,
            'newUser' => $newUser,
            'transferStatus' => ucfirst($service->transfer_status) // Capitalize the first letter
        ]);
    
        // Set orientation to landscape and paper size to A5
        $pdf->setPaper('A5', 'landscape');
    
        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "transfer-request-form-{$service->id}.pdf");
    }

public function generatePMSReport(Service $service)
{
    $url = 'https://forms.office.com/r/rAuGKdVDGg';
    $qrCode = base64_encode(
        QrCode::format('png')
            ->size(300)
            ->margin(2)
            ->errorCorrection('L')
            ->generate($url)
    );
    $qrCodeSrc = 'data:image/png;base64,' . $qrCode;
    
    $pdf = PDF::loadView('filament.resources.peripheral-resource.pages.preventive-maintenance-report', [
        'service' => $service,
        'peripheral' => $service->peripheral,
        'qrCodeSrc' => $qrCodeSrc
    ]);

    $pdf->setPaper('A4', 'portrait');

    return response()->streamDownload(function () use ($pdf) {
        echo $pdf->output();
    }, "preventive-maintenance-report-{$service->id}.pdf");
}

    protected function approveTransfer(?Service $service)
    {
        if (!$service) {
            Notification::make()
                ->title('Error')
                ->body('Service not found')
                ->danger()
                ->send();
            return;
        }
    
        // Check if the current user is the new owner or a super_admin
        if (auth()->id() !== $service->new_owner_id && !Auth::user()->hasRole('super_admin')) {
            Notification::make()
                ->title('Error')
                ->body('You are not authorized to approve this transfer')
                ->danger()
                ->send();
            return;
        }
    
        $previousOwnerId = $service->owner_id;
        
        $service->update([
            'transfer_status' => 'approved',
            'owner_id' => $service->new_owner_id,  // Update the owner to the new owner
        ]);
    
        // Notify the previous owner and the new owner
        $previousOwner = User::find($previousOwnerId);
        $newOwner = User::find($service->owner_id);  // Now using the updated owner_id

        if ($previousOwner) {
            Notification::make()
                ->title('Transfer Approved')
                ->body("The transfer of service #{$service->job_order_no} has been approved. You are no longer the owner.")
                ->sendToDatabase($previousOwner);
        }

        if ($newOwner) {
            Notification::make()
                ->title('Transfer Approved')
                ->body("You are now the owner of service #{$service->job_order_no}.")
                ->sendToDatabase($newOwner);
        }

        Notification::make()
            ->title('Transfer Approved')
            ->success()
            ->send();
    }
    
    protected function rejectTransfer(?Service $service)
    {
        if (!$service) {
            Notification::make()
                ->title('Error')
                ->body('Service not found')
                ->danger()
                ->send();
            return;
        }
    
        // Check if the current user is the new owner or a super_admin
        if (auth()->id() !== $service->new_owner_id && !Auth::user()->hasRole('super_admin')) {
            Notification::make()
                ->title('Error')
                ->body('You are not authorized to reject this transfer')
                ->danger()
                ->send();
            return;
        }
    
        // Get the user who created the service
        $createdBy = $service->createdBy;
    
        $service->update([
            'transfer_status' => 'rejected',
            'owner_id' => $createdBy->id, // Set the owner back to the user who created the service
        ]);
    
        // Notify the current owner and the potential new owner
        $currentOwner = User::find($createdBy->id); // This is now the same as the creator
        $potentialNewOwner = User::find($service->new_owner_id);
    
        if ($currentOwner) {
            Notification::make()
                ->title('Transfer Rejected')
                ->body("The transfer of service #{$service->job_order_no} has been rejected. You remain the owner.")
                ->sendToDatabase($currentOwner);
        }
    
        if ($potentialNewOwner) {
            Notification::make()
                ->title('Transfer Rejected')
                ->body("The transfer of service #{$service->job_order_no} to you has been rejected.")
                ->sendToDatabase($potentialNewOwner);
        }
    
        Notification::make()
            ->title('Transfer Rejected')
            ->warning()
            ->send();

        // Redirect to the dashboard
        return redirect()->route('filament.admin.pages.dashboard');
    }
    protected function approveRTS(?Service $service)
    {
        if (!$service) {
            Notification::make()
                ->title('Error')
                ->body('Service not found')
                ->danger()
                ->send();
            return;
        }

        // Check if the current user is a super_admin
        if (!Auth::user()->hasRole('super_admin')) {
            Notification::make()
                ->title('Error')
                ->body('You are not authorized to approve RTS requests')
                ->danger()
                ->send();
            return;
        }

        $service->update([
            'rts_status' => 'approved',
            'status' => 'completed', // Mark the service as completed
        ]);

        // // Update the peripheral status to indicate it's back in store
        // $peripheral = $service->peripheral;
        // $peripheral->update([
        //     'service_unit' => true, // Mark as service unit available for reuse
        // ]);

        // Notify the user who submitted the RTS request
        $requestor = User::find($service->created_by);
        if ($requestor) {
            Notification::make()
                ->title('RTS Request Approved')
                ->body("Your Return to Store request #{$service->job_order_no} has been approved.")
                ->sendToDatabase($requestor);
        }

        Notification::make()
            ->title('RTS Request Approved')
            ->success()
            ->send();
    }

    protected function rejectRTS(?Service $service)
    {
        if (!$service) {
            Notification::make()
                ->title('Error')
                ->body('Service not found')
                ->danger()
                ->send();
            return;
        }

        // Check if the current user is a super_admin
        if (!Auth::user()->hasRole('super_admin')) {
            Notification::make()
                ->title('Error')
                ->body('You are not authorized to reject RTS requests')
                ->danger()
                ->send();
            return;
        }

        $service->update([
            'rts_status' => 'rejected',
        ]);

        // Notify the user who submitted the RTS request
        $requestor = User::find($service->created_by);
        if ($requestor) {
            Notification::make()
                ->title('RTS Request Rejected')
                ->body("Your Return to Store request #{$service->job_order_no} has been rejected.")
                ->sendToDatabase($requestor);
        }

        Notification::make()
            ->title('RTS Request Rejected')
            ->warning()
            ->send();
    }
}