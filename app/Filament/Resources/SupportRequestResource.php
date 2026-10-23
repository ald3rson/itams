<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupportRequestResource\Pages;
use App\Models\SupportRequest;
use App\Models\Peripheral;
use Filament\Forms;
use Filament\Forms\Form;
use App\Models\User; 
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\Grid;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Filament\Actions\Action;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SupportRequestResource extends Resource
{
    protected static ?string $model = SupportRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    protected static ?string $navigationLabel = 'IT Support';

    protected static ?string $navigationGroup = 'System Management';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return !auth()->user()->hasRole('panel_user');
    }
    
    public static function getModelLabel(): string
    {
        return 'IT Support';
    }

    public static function getPluralModelLabel(): string
    {
        return 'IT Supports';
    }    

    public static function form(Form $form): Form
    {
        $isPanelUser = auth()->user()->hasRole('panel_user');

        return $form
            ->schema([
                Card::make()
                ->schema([
                    Grid::make(2)
                        ->schema([
                            Forms\Components\Select::make('request_type')
                                ->searchable()
                                ->required()
                                ->options([
                                    'BORROW ICT EQUIPMENT' => 'BORROW ICT EQUIPMENT',
                                    'HYBRID MEETING SUPPORT' => 'HYBRID MEETING SUPPORT',
                                ])
                                ->default('BORROW ICT EQUIPMENT'),
                            
                            Forms\Components\Select::make('peripheral_id')
                                ->label('Equipment')
                                ->multiple()
                                ->placeholder('No equipment currently available')
                                ->options(function($record) {
                                    // First get unavailable equipment IDs
                                    $unavailableEquipmentIds = SupportRequest::query()
                                        ->whereNotNull('peripheral_id')  // Add this line
                                        ->where(function ($query) use ($record) {
                                            $query->whereNotNull('date_released')
                                                ->whereNotNull('released_by_id')
                                                ->whereNull('date_returned')
                                                ->when($record, function($q) use ($record) {
                                                    $q->where('id', '!=', $record->id);
                                                });
                                        })
                                        ->orWhere(function ($query) use ($record) {
                                            $query->whereNull('date_released')
                                                ->whereNull('date_returned')
                                                ->when(auth()->user()->hasRole('panel_user'), function ($q) {
                                                    $q->where('created_by', '!=', auth()->id());
                                                })
                                                ->when($record, function($q) use ($record) {
                                                    $q->where('id', '!=', $record->id);
                                                });
                                        })
                                        ->pluck('peripheral_id')
                                        ->unique();
                            
                                    // For edit operations, include currently selected peripherals
                                    if ($record) {
                                        $unavailableEquipmentIds = $unavailableEquipmentIds
                                            ->diff($record->peripherals->pluck('id'));
                                    }
                            
                                    // Get available equipment
                                    return Peripheral::query()
                                        ->where('service_unit', 1)
                                        ->whereNotIn('id', $unavailableEquipmentIds)
                                        ->with(['type', 'brand'])
                                        ->get()
                                        ->mapWithKeys(function ($peripheral) {
                                            $label = "{$peripheral->type->name} / {$peripheral->brand->name} / {$peripheral->sn}";
                                            return [$peripheral->id => $label];
                                        })
                                        ->toArray();
                                })
                                ->preload()
                                ->searchable(),
                        ]),
                    Grid::make(2)
                        ->schema([
                            Forms\Components\TextInput::make('accessories')
                                ->label('Other Accessories')
                                ->placeholder('List any additional accessories here'),
                            
                            Forms\Components\TextInput::make('purpose')
                                ->label('Title of Event')
                                ->required(),
                        ]),
                        
                        Grid::make(2)
                        ->schema([
                            Forms\Components\Select::make('time_duration')
                                ->label('Time/Duration')
                                ->required()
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
                                ->searchable(),
                                
                            Forms\Components\TextInput::make('location_of_activity')
                                ->required(),
                        ]),

                    // Add another Grid::make(2) section after your existing fields
                    Grid::make(2)
                        ->schema([
                            Forms\Components\DatePicker::make('date_released')
                                ->label('Date Requested')
                                ->afterStateHydrated(function ($component, $state) {
                                    if (is_null($state)) {
                                        $component->state(now());
                                    }
                                })
                                ->native(false)
                                ->visible(fn () => auth()->user()->hasRole(['technician', 'super_admin', 'admin']))
                                ->disabled(!auth()->user()->hasRole(['technician', 'super_admin', 'admin'])),

                            Forms\Components\Select::make('received_by_id')
                                ->label('Requested By')
                                ->getSearchResultsUsing(function (string $search) {
                                    if (empty($search)) {
                                        return \App\Models\User::limit(20)->pluck('name', 'id')->toArray();
                                    }
                                    return \App\Models\User::searchByName($search)
                                        ->limit(50)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->getOptionLabelUsing(function ($value) {
                                    return \App\Models\User::find($value)?->name;
                                })
                                ->searchable()
                                ->preload(false)
                                ->default(fn () => auth()->user()->hasRole('panel_user') ? auth()->id() : null)
                                ->visible(fn () => !auth()->user()->hasRole('panel_user'))
                                ->required(),

                            



                        ]),

                    Grid::make(2)
                        ->schema([

                            Forms\Components\DatePicker::make('date_returned')
                                ->native(false)
                                ->afterStateHydrated(function ($component, $state) {
                                    if (is_null($state)) {
                                        $component->state(now());
                                    }
                                })
                                ->visible(function ($record) {
                                    // First check if we're editing an existing record
                                    if ($record === null) {
                                        return false;
                                    }
                                    // For panel users, always hide the date_returned field
                                    if (auth()->user()->hasRole('panel_user')) {
                                        return false;
                                    }
                                    // Check if released_by_id and date_released exist
                                    if ($record->released_by_id === null || $record->date_released === null) {
                                        return false;
                                    }
                                    // For super admins, show the field for existing records
                                    return auth()->user()->hasRole(['technician', 'super_admin', 'admin']);
                                }),

                            Forms\Components\Select::make('returned_by_id')
                                ->label('Returned By')
                                ->getSearchResultsUsing(function (string $search) {
                                    if (empty($search)) {
                                        return \App\Models\User::limit(20)->pluck('name', 'id')->toArray();
                                    }
                                    return \App\Models\User::searchByName($search)
                                        ->limit(50)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->getOptionLabelUsing(function ($value) {
                                    return \App\Models\User::find($value)?->name;
                                })
                                ->searchable()
                                ->preload(false)
                                ->afterStateHydrated(function ($component, $state, $record) {
                                    // Only set the state if the field should be visible and state is null
                                    if (
                                        $record !== null && 
                                        auth()->user()->hasRole(['technician', 'super_admin', 'admin']) &&
                                        $record->released_by_id !== null &&
                                        $record->date_released !== null &&
                                        is_null($state)
                                    ) {
                                        $component->state($record->received_by_id); // Changed to received_by_id
                                    }
                                })
                                ->visible(fn ($record) => 
                                    $record !== null && 
                                    auth()->user()->hasRole(['technician', 'super_admin', 'admin']) &&
                                    $record->released_by_id !== null &&
                                    $record->date_released !== null
                                ),
                        ]),        

                        Grid::make(2)
                        ->schema([

                            Forms\Components\Select::make('released_by_id')
                                ->label('Released By')
                                ->getSearchResultsUsing(function (string $search) {
                                    if (empty($search)) {
                                        return \App\Models\User::limit(20)->pluck('name', 'id')->toArray();
                                    }
                                    return \App\Models\User::searchByName($search)
                                        ->limit(50)
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->getOptionLabelUsing(function ($value) {
                                    return \App\Models\User::find($value)?->name;
                                })
                                ->searchable()
                                ->preload(false)
                                ->default(function () {
                                    if (auth()->user()->hasRole(['technician', 'super_admin', 'admin'])) {
                                        return auth()->id();
                                    }
                                    return null;
                                })
                                ->afterStateHydrated(function ($component, $state) {
                                    if (is_null($state) && auth()->user()->hasRole(['technician', 'super_admin', 'admin'])) {
                                        $component->state(auth()->id());
                                    }
                                })
                                ->visible(!auth()->user()->hasRole('panel_user')),


                        Forms\Components\Select::make('equipment_status')
                        ->label('Status')
                        ->searchable()
                        ->options([
                            'AVAILABLE' => 'AVAILABLE',
                            'IN USE' => 'IN USE',
                            'APPROVED' => 'APPROVED',
                            'WORKING' => 'WORKING',
                            'NEEDS REPAIR' => 'NEEDS REPAIR',
                            'FOR REPLACEMENT' => 'FOR REPLACEMENT',
                            'LOST' => 'LOST',
                            'DAMAGED' => 'DAMAGED'
                        ])
                        ->default(function () {
                            if (auth()->user()->hasRole('panel_user')) {
                                return 'PENDING';
                            }
                            return 'IN USE';
                        })
                        ->disabled(function () {
                            return auth()->user()->hasRole('panel_user');
                        })
                        ->reactive()
                        ->visible(fn () => !auth()->user()->hasRole('panel_user')),

                    ]),

                    Forms\Components\Select::make('return_received_by_id')
                        ->label('Return Received By')
                        ->getSearchResultsUsing(function (string $search) {
                            if (empty($search)) {
                                return \App\Models\User::limit(20)->pluck('name', 'id')->toArray();
                            }
                            return \App\Models\User::searchByName($search)
                                ->limit(50)
                                ->pluck('name', 'id')
                                ->toArray();
                        })
                        ->getOptionLabelUsing(function ($value) {
                            return \App\Models\User::find($value)?->name;
                        })
                        ->searchable()
                        ->preload(false)
                        ->afterStateHydrated(function ($component, $state, $record) {
                            // Only set the state if the field should be visible and state is null
                            if (
                                $record !== null && 
                                auth()->user()->hasRole(['technician', 'super_admin', 'admin']) &&
                                $record->released_by_id !== null &&
                                $record->date_released !== null &&
                                is_null($state)
                            ) {
                                $component->state(auth()->id());
                            }
                        })
                        ->visible(fn ($record) => 
                            $record !== null && 
                            auth()->user()->hasRole(['technician', 'super_admin', 'admin']) &&
                            $record->released_by_id !== null &&
                            $record->date_released !== null
                        ),

                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->defaultSort('control_number', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('control_number')
                    ->label('Control Number')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('date')
                    ->label("Date Req'd")
                    ->date()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('receivedBy.name')
                    ->label('Requested By')
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->received_by_id) {
                            return $record->receivedBy->name;
                        }
                        return 'N/A';
                    })
                    ->sortable()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $userIds = \App\Models\User::searchByName($search)->pluck('id');
                        return $query->whereIn('received_by_id', $userIds);
                    }),
                    
                Tables\Columns\TextColumn::make('location_of_activity')
                    ->label('Location')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('purpose')
                    ->label('Title of Event')
                    ->searchable()
                    ->sortable()
                    ->limit(30)
                    ->tooltip(function ($record) {
                        return $record->purpose;
                    }),

                Tables\Columns\TextColumn::make('peripherals.sn')
                    ->label('Equipment')
                    ->formatStateUsing(function ($record) {
                        return $record->peripherals->map(function ($peripheral) {
                            $brand = $peripheral->brand->name ?? '';
                            $sn = $peripheral->sn ?? '';
                            return "{$brand} - {$sn}";
                        })->join(', ');
                    })
                    ->searchable()
                    ->sortable()
                    ->limit(20)
                    ->tooltip(function ($record) {
                        return $record->peripherals->map(function ($peripheral) {
                            $brand = $peripheral->brand->name ?? '';
                            $sn = $peripheral->sn ?? '';
                            return "{$brand} - {$sn}";
                        })->join(', ');
                    })
                    ->wrap(),

                Tables\Columns\TextColumn::make('time_duration')
                    ->label('Duration')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('equipment_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'AVAILABLE' => 'success',
                        'IN USE' => 'warning',
                        'WORKING' => 'success',
                        'NEEDS REPAIR' => 'warning',
                        'FOR REPLACEMENT' => 'danger',
                        'LOST' => 'danger',
                        'DAMAGED' => 'danger',
                        'PENDING' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('request_type')
                    ->options([
                        'ICT EQUIPMENT' => 'ICT EQUIPMENT',
                        'HYBRID MEETING SUPPORT' => 'HYBRID MEETING SUPPORT',
                    ]),
                Tables\Filters\SelectFilter::make('peripheral')
                    ->relationship('peripheral.type', 'name'),
               
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton()
                ->visible(fn (SupportRequest $record) => 
                    auth()->user()->hasRole('panel_user') ? $record->released_by_id === null : true
                ),
                Tables\Actions\DeleteAction::make()->iconButton()
                    ->visible(fn (SupportRequest $record) => 
                        auth()->user()->hasRole('panel_user') ? $record->released_by_id === null : true
                    ),
                    Tables\Actions\Action::make('download_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->iconButton()
                    ->visible(fn (SupportRequest $record) => 
                        auth()->user()->hasRole('panel_user') ? $record->released_by_id !== null : true
                    )
                    ->action(function (SupportRequest $record) {
                        // Generate QR code as data URL
                        $qrCodeSrc = 'data:image/png;base64,' . base64_encode(
                            QrCode::format('png')
                                ->size(80)
                                ->margin(0)
                                ->generate('https://forms.office.com/r/rAuGKdVDGg')
                        );
                
                        $pdf = Pdf::loadView('pdfs.support-request', [
                            'supportRequest' => $record,
                            'peripherals' => $record->peripherals,
                            'releasedBy' => $record->releasedBy,
                            'receivedBy' => $record->receivedBy,
                            'returnedBy' => $record->returnedBy,
                            'returnReceivedBy' => $record->returnReceivedBy,
                            'qrCodeSrc' => $qrCodeSrc
                        ]);
                
                        return response()->streamDownload(function () use ($pdf) {
                            echo $pdf->output();
                        }, "support-request-{$record->id}.pdf");
                    })
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupportRequests::route('/'),
            'create' => Pages\CreateSupportRequest::route('/create'),
            'edit' => Pages\EditSupportRequest::route('/{record}/edit'),
        ];
    }    

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        
        if (auth()->user()->hasRole('panel_user')) {
            $query->where('created_by', auth()->id());
        }
        
        return $query;
    }

}