<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PeripheralResource\Pages;
use App\Filament\Resources\PeripheralResource\RelationManagers;
use App\Models\Peripheral;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\Section;
use Filament\Forms\Get;
use Filament\Forms\Set;
use App\Models\Type;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Collection;
use App\Enums\RelationType;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use App\Models\Brand;

class PeripheralResource extends Resource
{
    protected static ?string $model = Peripheral::class;
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';
    protected static ?string $navigationGroup = 'Ticketing System';
    protected static ?int $navigationSort = 4;  

    protected static ?string $slug = 'peripherals';

    protected static ?string $navigationLabel = 'IT Equipments';

    public static function getModelLabel(): string
    {
        return 'IT Equipment';
    }

    public static function getPluralModelLabel(): string
    {
        return 'IT Equipments';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('IT Equipment')
                    ->schema([
                        Forms\Components\Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required(),
                                Forms\Components\TextInput::make('description')
                                    ->required(),
                                Forms\Components\Select::make('default_type_id')
                                    ->relationship('defaultType', 'name')
                                    ->required()
                                    ->label('Default Type'),
                                Forms\Components\Select::make('default_osystem_id')
                                    ->relationship('defaultOsystem', 'name')
                                    ->required()
                                    ->label('Default Operating System'),
                                Forms\Components\Select::make('default_processor_id')
                                    ->relationship('defaultProcessor', 'name')
                                    ->required()
                                    ->label('Default Processor'),
                                Forms\Components\Select::make('default_scapacity_id')
                                    ->relationship('defaultScapacity', 'name')
                                    ->required()
                                    ->label('Default Storage Type'),
                                Forms\Components\Select::make('default_rcapacity_id')
                                    ->relationship('defaultRcapacity', 'name')
                                    ->required()
                                    ->label('Default RAM Capacity'),
                                Forms\Components\Select::make('default_year_acquired')
                                    ->options(function () {
                                        $currentYear = now()->year;
                                        $years = [];
                                        for ($year = $currentYear; $year >= $currentYear - 20; $year--) {
                                            $years[$year] = $year;
                                        }
                                        return $years;
                                    })
                                    ->required()
                                    ->label('Default Year Acquired'),
                                Forms\Components\TextInput::make('default_patch')
                                    ->label('Default Patch Version'),
                                Forms\Components\Hidden::make('created_by')
                                    ->default(auth()->user()->id),
                            ])
                            ->required()
                            ->label('Brand Name')
                            ->disabled(fn () => static::isPanelUser())
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $brand = Brand::find($get('brand_id'));
                                if ($brand) {
                                    $set('type_id', $brand->default_type_id);
                                    $set('processor_id', $brand->default_processor_id);
                                    $set('scapacity_id', $brand->default_scapacity_id);
                                    $set('rcapacity_id', $brand->default_rcapacity_id);
                                    $set('year_acquired', $brand->default_year_acquired);
                                    $set('patch', $brand->default_patch);
                                    $set('osystem_id', $brand->default_osystem_id); 
                                    $set('domain', $brand->default_domain);
                                    $set('endpoint_protection', $brand->default_endpoint_protection);
                                }
                            })
                            ->columnSpanFull(),
    
                        Forms\Components\Grid::make()
                            ->schema([
                                Forms\Components\Select::make('type_id')
                                    ->relationship('type', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->label('Device Type')
                                    ->live()
                                    ->afterStateUpdated(function (Get $get, Set $set) {
                                        if (!static::shouldShowAdditionalFields($get('type_id'))) {
                                            $set('osystem_id', null);
                                            $set('processor_id', null);
                                            $set('scapacity_id', null);
                                            $set('rcapacity_id', null);
                                        }
                                        
                                        // Also clear IP and domain fields if the device type doesn't support them
                                        if (!static::shouldShowIpFields($get('type_id'))) {
                                            $set('ip_config', null);
                                            $set('domain', null);
                                        }
                                    })
                                    ->disabled(fn () => static::isPanelUser())
                                    ->dehydrated(fn ($record) => $record === null)
                                    ->visible(fn (Get $get): bool => filled($get('brand_id'))),
    
                                Forms\Components\TextInput::make('sn')
                                    ->label('Serial Number')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->unique(table: 'peripherals', column: 'sn', ignorable: fn ($record) => $record)
                                    ->required()
                                    ->rules(['required', 'string'])
                                    ->validationMessages([
                                        'unique' => 'This serial number already exists in the database.',
                                    ])
                                    ->visible(fn (Get $get): bool => filled($get('brand_id'))),
    
                                Forms\Components\TextInput::make('computer_name')
                                    ->label('Device Name')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id'))),
    
                                Forms\Components\TextInput::make('endpoint_protection')
                                    ->label('Endpoint Protection')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id')) && static::shouldShowAdditionalFields($get('type_id'))),
    
                                Forms\Components\TextInput::make('patch')
                                    ->label('Patch Version')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id')) && static::shouldShowAdditionalFields($get('type_id'))),
    
                                Forms\Components\Select::make('osystem_id')
                                    ->relationship('osystem', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->label('Operating System')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id')) && static::shouldShowAdditionalFields($get('type_id'))),
    
                                Forms\Components\Select::make('processor_id')
                                    ->relationship('processor', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->required(),
                                        Forms\Components\TextInput::make('description')
                                            ->required(),
                                        Forms\Components\Hidden::make('created_by')
                                            ->default(auth()->user()->id),
                                    ])
                                    ->label('Processor')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id')) && static::shouldShowAdditionalFields($get('type_id'))),
    
                                Forms\Components\Select::make('scapacity_id')
                                    ->relationship('scapacity', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->label('Storage Type')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id')) && static::shouldShowAdditionalFields($get('type_id'))),
    
                                Forms\Components\Select::make('rcapacity_id')
                                    ->relationship('rcapacity', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->label('Ram Capacity')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id')) && static::shouldShowAdditionalFields($get('type_id'))),
    
                                Forms\Components\Select::make('year_acquired')
                                    ->label('Year Acquired')
                                    ->options(function () {
                                        $currentYear = now()->year;
                                        $years = [];
                                        for ($year = $currentYear; $year >= $currentYear - 20; $year--) {
                                            $years[$year] = $year;
                                        }
                                        return $years;
                                    })
                                    ->disabled(fn () => static::isPanelUser())
                                    ->searchable()
                                    ->visible(fn (Get $get): bool => filled($get('brand_id'))),

                                Forms\Components\TextInput::make('ip_config')
                                    ->label('IP Address')
                                    ->visible(fn (Get $get): bool => 
                                        filled($get('brand_id')) && 
                                        static::shouldShowIpFields($get('type_id'))
                                    )
                                    ->placeholder('Enter IP address (optional)')
                                    ->rules(['nullable', 'ip'])
                                    ->disabled(fn () => static::isPanelUser()),

                                Forms\Components\TextInput::make('domain')
                                    ->label('Domain')
                                    ->visible(fn (Get $get): bool => 
                                        filled($get('brand_id')) && 
                                        static::shouldShowIpFields($get('type_id'))
                                    )
                                    ->placeholder('Enter domain name (optional)')
                                    ->rules(['nullable', 'string', 'max:255'])
                                    ->disabled(fn () => static::isPanelUser()),
    
                                Forms\Components\Toggle::make('service_unit')
                                    ->label('Service Unit')
                                    ->default(false)
                                    ->disabled(fn () => static::isPanelUser())
                                    ->inline(false)
                                    ->visible(fn (Get $get): bool => filled($get('brand_id'))),
                                
                                Forms\Components\Select::make('issp_id')
                                    ->relationship('issp', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->required()
                                            ->placeholder('e.g., ITMS ISSP 2024'),
                                        Forms\Components\Textarea::make('description')
                                            ->rows(3),
                                        Forms\Components\Select::make('year')
                                            ->required()
                                            ->options(function () {
                                                $currentYear = now()->year;
                                                $years = [];
                                                for ($year = $currentYear + 1; $year >= $currentYear - 10; $year--) {
                                                    $years[$year] = $year;
                                                }
                                                return $years;
                                            }),
                                        Forms\Components\Hidden::make('created_by')
                                            ->default(auth()->id()),
                                    ])
                                    ->label('ISSP')
                                    ->disabled(fn () => static::isPanelUser())
                                    ->visible(fn (Get $get): bool => filled($get('brand_id'))),

                            ])
                            ->columns(2),
                        
                        Forms\Components\Hidden::make('created_by')
                            ->default(auth()->user()->id),
                    ])->columnSpan(2),
    
                Section::make('QR Code')
                    ->schema([
                        Forms\Components\Placeholder::make('qr_code')
                            ->content(function ($record) {
                                return view('filament.resources.peripheral-resource.pages.view-qr-code', ['record' => $record]);
                            })
                            ->label('QR Code'),
                    ])->columnSpan(1),
            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('current_user')
                    ->label('Current User')
                    ->getStateUsing(function ($record) {
                        $latestService = $record->services()->latest()->first();
                        return $latestService?->newOwner?->name ?? $latestService?->user?->name ?? 'N/A';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        // Get user IDs that match the encrypted search
                        $userIds = \App\Models\User::searchByName($search)->pluck('id');
                        
                        return $query->whereHas('services', function ($query) use ($userIds) {
                            $query->where(function ($query) use ($userIds) {
                                $query->whereIn('new_owner_id', $userIds)
                                    ->orWhereIn('owner_id', $userIds);
                            });
                        });
                    }),
                Tables\Columns\TextColumn::make('current_location')
                    ->label('Bureau/Division')
                    ->getStateUsing(function ($record) {
                        $latestService = $record->services()->latest()->first();
                        $bureau = $latestService?->newOwner?->bureau ?? $latestService?->user?->bureau ?? 'N/A';
                        $division = $latestService?->newOwner?->division ?? $latestService?->user?->division ?? 'N/A';
                        
                        if ($bureau === 'N/A' && $division === 'N/A') {
                            return 'N/A';
                        }
                        
                        return "{$bureau} - {$division}";
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('services', function ($query) use ($search) {
                            $query->where(function ($query) use ($search) {
                                $query->whereHas('newOwner', function ($query) use ($search) {
                                    $query->where('bureau', 'like', "%{$search}%")
                                        ->orWhere('division', 'like', "%{$search}%");
                                })->orWhereHas('user', function ($query) use ($search) {
                                    $query->where('bureau', 'like', "%{$search}%")
                                        ->orWhere('division', 'like', "%{$search}%");
                                });
                            });
                        });
                    }),
                Tables\Columns\TextColumn::make('type.name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('sn')
                    ->searchable(),
                Tables\Columns\TextColumn::make('brand.name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('osystem.name')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('processor.name')
                    ->searchable()->formatStateUsing(function (string $state): string {
                        return Str::limit($state, 15, '...');
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('domain')
                    ->label('Domain')
                    ->searchable()
                    ->placeholder('No domain set')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('pms_status')
                    ->label('PMS Status')
                    ->getStateUsing(function ($record) {
                        // Get bureau info
                        $latestService = $record->services()->latest()->first();
                        $bureau = $latestService?->newOwner?->bureau ?? $latestService?->user?->bureau;
                        
                        if (!$bureau) return 'No Bureau';
                        
                        // Get schedule
                        $schedule = \App\Models\PMSSchedule::where('bureau', $bureau)
                            ->where(function ($query) {
                                $currentYear = now()->year;
                                $query->where('year', $currentYear)
                                    ->orWhere('year', $currentYear + 1);
                            })
                            ->orderBy('start_date')
                            ->first();
                            
                        if (!$schedule) return 'No Schedule';
                        
                        // Get last PMS and check current period
                        $lastPms = $record->services()
                            ->where('relation_type', RelationType::PMS)
                            ->latest()
                            ->first();
                            
                        $hasPMSService = $record->services()
                            ->where('relation_type', RelationType::PMS)
                            ->whereBetween('created_at', [
                                $schedule->start_date,
                                $schedule->end_date
                            ])
                            ->exists();
                            
                        $now = now();
                        
                        // Format last PMS date
                        // $lastPmsDate = $lastPms 
                        //     ? $lastPms->created_at->format('m/d/y')
                        //     : 'None';
                            
                        // Determine status
                        if ($hasPMSService) {
                            return "✓ Done"; // Remove this comment and add: . " ({$lastPmsDate})" to show last date
                        }
                        
                        if ($now->between($schedule->start_date, $schedule->end_date)) {
                            return "⚠ Due {$schedule->start_date->format('m/d')}"; // Add: . " (Last: {$lastPmsDate})" to show last date
                        } 
                        
                        if ($now->gt($schedule->end_date)) {
                            return "⚠ Late {$schedule->start_date->format('m/d')}"; // Add: . " (Last: {$lastPmsDate})" to show last date
                        }
        
                        return "Next: {$schedule->start_date->format('m/d')}"; 
                    })
                    ->color(function ($record) {
                        $latestService = $record->services()->latest()->first();
                        $bureau = $latestService?->newOwner?->bureau ?? $latestService?->user?->bureau;
                        
                        if (!$bureau) return 'gray';
                        
                        $schedule = \App\Models\PMSSchedule::where('bureau', $bureau)
                            ->where(function ($query) {
                                $currentYear = now()->year;
                                $query->where('year', $currentYear)
                                    ->orWhere('year', $currentYear + 1);
                            })
                            ->orderBy('start_date')
                            ->first();
                            
                        if (!$schedule) return 'gray';
                        
                        // Check current period PMS
                        $hasPMSService = $record->services()
                            ->where('relation_type', RelationType::PMS)
                            ->whereBetween('created_at', [
                                $schedule->start_date,
                                $schedule->end_date
                            ])
                            ->exists();
                            
                        if ($hasPMSService) return 'success';
                        
                        $now = now();
                        
                        if ($now->between($schedule->start_date, $schedule->end_date)) {
                            return 'warning';
                        }
                        
                        if ($now->gt($schedule->end_date)) {
                            return 'danger';
                        }
                        
                        return 'success';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('services', function ($query) use ($search) {
                            $query->where(function ($query) use ($search) {
                                $query->whereHas('newOwner', function ($query) use ($search) {
                                    $query->where('bureau', 'like', "%{$search}%");
                                })->orWhereHas('user', function ($query) use ($search) {
                                    $query->where('bureau', 'like', "%{$search}%");
                                });
                            });
                        });
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('obsolescence_status')
                    ->label('Device Age')
                    ->getStateUsing(function ($record) {
                        $age = now()->year - $record->year_acquired;
                        if ($age >= 5) {
                            return "Obsolete ({$age} years)";
                        }
                        return "{$age} year/s";
                    })
                    ->color(function ($record) {
                        $age = now()->year - $record->year_acquired;
                        if ($age >= 7) return 'danger';
                        if ($age >= 5) return 'warning';
                        if ($age >= 4) return 'info';
                        return 'success';
                    })
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy('year_acquired', $direction === 'desc' ? 'asc' : 'desc');
                    }),  
            ])
            ->filters([
                Filter::make('current_user')
                    ->form([
                        Forms\Components\TextInput::make('current_user'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['current_user'], function ($query, $search) {
                            // Get user IDs that match the encrypted search
                            $userIds = \App\Models\User::searchByName($search)->pluck('id');
                            
                            if ($userIds->isEmpty()) {
                                // If no users found, return a query that will return no results
                                return $query->whereRaw('1 = 0');
                            }
                            
                            // Convert collection to array and create proper placeholders
                            $userIdsArray = $userIds->toArray();
                            $placeholders = str_repeat('?,', count($userIdsArray) - 1) . '?';
                            
                            $query->whereRaw("
                                peripherals.id IN (
                                    SELECT DISTINCT s.peripheral_id 
                                    FROM services s
                                    INNER JOIN (
                                        SELECT peripheral_id, MAX(id) as max_id 
                                        FROM services 
                                        GROUP BY peripheral_id
                                    ) latest ON s.id = latest.max_id
                                    WHERE (s.new_owner_id IN ({$placeholders}) OR s.owner_id IN ({$placeholders}))
                                )", array_merge($userIdsArray, $userIdsArray));
                        });
                    }),
                Filter::make('sn')
                    ->label('Serial Number')
                    ->form([
                        Forms\Components\TextInput::make('sn')
                            ->label('Serial Number'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['sn'], function ($query, $search) {
                            $query->where('sn', 'like', "%{$search}%");
                        });
                    }),
                Filter::make('bureau')
                    ->label('Bureau')
                    ->form([
                        Forms\Components\TextInput::make('bureau')
                            ->label('Bureau'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['bureau'], function ($query, $search) {
                            $query->whereRaw('
                                peripherals.id IN (
                                    SELECT DISTINCT s.peripheral_id 
                                    FROM services s
                                    INNER JOIN (
                                        SELECT peripheral_id, MAX(id) as max_id 
                                        FROM services 
                                        GROUP BY peripheral_id
                                    ) latest ON s.id = latest.max_id
                                    LEFT JOIN users u1 ON s.new_owner_id = u1.id
                                    LEFT JOIN users u2 ON s.owner_id = u2.id
                                    WHERE (u1.bureau LIKE ? OR u2.bureau LIKE ?)
                                )', ["%{$search}%", "%{$search}%"]);
                        });
                    }),
                
                Filter::make('division')
                    ->label('Division')
                    ->form([
                        Forms\Components\TextInput::make('division')
                            ->label('Division'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['division'], function ($query, $search) {
                            $query->whereRaw('
                                peripherals.id IN (
                                    SELECT DISTINCT s.peripheral_id 
                                    FROM services s
                                    INNER JOIN (
                                        SELECT peripheral_id, MAX(id) as max_id 
                                        FROM services 
                                        GROUP BY peripheral_id
                                    ) latest ON s.id = latest.max_id
                                    LEFT JOIN users u1 ON s.new_owner_id = u1.id
                                    LEFT JOIN users u2 ON s.owner_id = u2.id
                                    WHERE (u1.division LIKE ? OR u2.division LIKE ?)
                                )', ["%{$search}%", "%{$search}%"]);
                        });
                    }),
                // Filter::make('hasOpenService')
                //     ->label('Has Open Service')
                //     ->query(fn (Builder $query): Builder => $query
                //         ->whereHas('services', fn (Builder $query): Builder => $query
                //             ->where('status', 'open')
                //         )
                // ),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Action::make('generateReport')
                    ->label(fn (Peripheral $record): string => $record->services->last()?->relation_type === RelationType::PMS ? 'Generate PMS Report' : 'Generate Service Report')
                    ->icon(fn (Peripheral $record): string => $record->services->last()?->relation_type === RelationType::PMS ? 'heroicon-o-clipboard-document-check' : 'heroicon-o-document-text')
                    ->action(function (Peripheral $record) {
                        if ($record->services->last()?->relation_type === RelationType::PMS) {
                            return static::generatePMSReport($record);
                        } else {
                            return static::generateServiceReport($record);
                        }
                    })
                    ->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('generateBulkQrCodes')
                        ->label('Generate QR Codes')
                        ->icon('heroicon-o-qr-code')
                        ->action(function (Collection $records) {
                            $qrCodes = $records->map(function ($peripheral) {
                                // Use the route helper to generate the correct URL
                                $qrCode = self::generateQrCodeWithLogo($peripheral->token);
                                return [
                                    'sn' => $peripheral->sn,
                                    'name' => $peripheral->computer_name ?? 'N/A',
                                    'qr_code' => $qrCode
                                ];
                            });
            
                            $pdf = PDF::loadView('filament.resources.peripheral-resource.pages.bulk-qr-codes', [
                                'qrCodes' => $qrCodes,
                            ]);
            
                            return response()->streamDownload(function () use ($pdf) {
                                echo $pdf->output();
                            }, 'bulk-qr-codes.pdf');
                        })
                        ->deselectRecordsAfterCompletion()
                ]),
      
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['services' => function ($query) {
                $query->latest()->with(['newOwner', 'user']);
            }, 'type', 'brand', 'osystem', 'processor', 'scapacity', 'rcapacity']);

        if (auth()->user()->hasRole('panel_user')) {
            $query->whereHas('services', function ($subquery) {
                $subquery->where(function ($q) {
                    $q->where('owner_id', auth()->id())
                      ->orWhere('new_owner_id', auth()->id());
                });
            });
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ServicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        
        return [
            'index' => Pages\ListPeripherals::route('/'),
            'create' => Pages\CreatePeripheral::route('/create'),
            'edit' => Pages\EditPeripheral::route('/{record}/edit'),
            'qrCode' => Pages\ViewQrCode::route('/{record}/qrcode'),
            'view' => Pages\ViewPeripheral::route('/{record}'),
        ];
    }

    private static function shouldShowIpFields($typeId): bool
    {
        if (!$typeId) {
            return false;
        }

        $typeName = Type::find($typeId)?->name;
        return in_array($typeName, ['Laptop', 'Desktop','Printer']);
    }

    private static function shouldShowAdditionalFields($typeId): bool
    {
        if (!$typeId) {
            return true; // Show fields if no type is selected
        }

        $typeName = Type::find($typeId)?->name;
        return !in_array($typeName, ['Monitor', 'Printer', 'Scanner', 'Tablet', 'Projector', 'Others', 'Camera']);
    }

    public static function generateServiceReport(Peripheral $peripheral)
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
        $service = $peripheral->services->last(); // Get the latest service

        $pdf = PDF::loadView('filament.resources.peripheral-resource.pages.service-report', [
            'peripheral' => $peripheral,
            'user' => $peripheral->services->last()->user,
            'service' => $service, // Pass the latest service to the view
            'qrCodeSrc' => $qrCodeSrc
        ]);

        $pdf->setPaper('A5', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "service-report-{$peripheral->id}.pdf");
    }

    public static function generatePMSReport(Peripheral $peripheral)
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
        $service = $peripheral->services->last(); // Get the latest service

        $pdf = PDF::loadView('filament.resources.peripheral-resource.pages.preventive-maintenance-report', [
            'peripheral' => $peripheral,
            'service' => $service, // Pass the latest service to the view
            'qrCodeSrc' => $qrCodeSrc
        ]);

        $pdf->setPaper('A5', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, "preventive-maintenance-report-{$peripheral->id}.pdf");
    }

    private static function isPanelUser(): bool
    {
        return auth()->user()->hasRole('panel_user');
    }

    private static function generateQrCodeWithLogo($peripheralToken)
    {
        // Path to your DOE logo
        $logoPath = public_path('images/doe_logo.png');
    
        // Generate the public URL for the peripheral
        $url = route('public.peripheral.qr-code', ['token' => $peripheralToken]);
    
        // Generate QR code with embedded logo
        $qrCode = QrCode::format('png')
                        ->size(300)
                        ->errorCorrection('H')
                        ->merge($logoPath, 0.3, true)
                        ->generate($url);
    
        // Convert to base64
        return base64_encode($qrCode);
    }

}
