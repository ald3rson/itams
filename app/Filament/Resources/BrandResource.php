<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BrandResource\Pages;
use App\Filament\Resources\BrandResource\RelationManagers;
use App\Models\Brand;
use App\Models\Type;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BrandResource extends Resource
{
    protected static ?string $model = Brand::class;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'System Management';
    protected static ?string $navigationLabel = 'Brands';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Brand Information')
                    ->description('Enter the basic information about the brand')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Brand Name'),
                        Forms\Components\TextInput::make('description')
                            ->required()
                            ->maxLength(255),
                    ])->columns(2),

                Forms\Components\Section::make('Default Specifications')
                    ->description('Set default specifications for this brand. These will auto-populate when creating new devices.')
                    ->schema([
                        Forms\Components\Select::make('default_type_id')
                            ->relationship('defaultType', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->label('Default Type')
                            ->live() // Make it reactive
                            ->columnSpanFull(),
                        
                        // Fields visible only for Laptop/Desktop types
                        Forms\Components\Select::make('default_osystem_id')
                            ->relationship('defaultOsystem', 'name')
                            ->searchable()
                            ->preload()
                            ->label('Default Operating System')
                            ->visible(fn (Get $get): bool => static::shouldShowAdditionalFields($get('default_type_id'))),
                        
                        Forms\Components\Select::make('default_processor_id')
                            ->relationship('defaultProcessor', 'name')
                            ->searchable()
                            ->preload()
                            ->label('Default Processor')
                            ->visible(fn (Get $get): bool => static::shouldShowAdditionalFields($get('default_type_id'))),
                        
                        Forms\Components\Select::make('default_scapacity_id')
                            ->relationship('defaultScapacity', 'name')
                            ->searchable()
                            ->preload()
                            ->label('Default Storage Type')
                            ->visible(fn (Get $get): bool => static::shouldShowAdditionalFields($get('default_type_id'))),
                        
                        Forms\Components\Select::make('default_rcapacity_id')
                            ->relationship('defaultRcapacity', 'name')
                            ->searchable()
                            ->preload()
                            ->label('Default RAM Capacity')
                            ->visible(fn (Get $get): bool => static::shouldShowAdditionalFields($get('default_type_id'))),
                        
                        Forms\Components\TextInput::make('default_patch')
                            ->label('Default Patch Version')
                            ->placeholder('e.g., 22H2')
                            ->visible(fn (Get $get): bool => static::shouldShowAdditionalFields($get('default_type_id'))),
                        
                        Forms\Components\TextInput::make('default_domain')
                            ->label('Default Domain')
                            ->placeholder('e.g., company.local, domain.com')
                            ->rules(['nullable', 'string', 'max:255'])
                            ->visible(fn (Get $get): bool => static::shouldShowAdditionalFields($get('default_type_id'))),
                        
                        Forms\Components\TextInput::make('default_endpoint_protection')
                            ->label('Default Endpoint Protection')
                            ->placeholder('e.g., Sophos, Windows Defender, McAfee')
                            ->rules(['nullable', 'string', 'max:255'])
                            ->visible(fn (Get $get): bool => static::shouldShowAdditionalFields($get('default_type_id'))),
                        
                        // Always visible field
                        Forms\Components\Select::make('default_year_acquired')
                            ->options(function () {
                                $currentYear = now()->year;
                                return collect(range($currentYear, $currentYear - 20))
                                    ->mapWithKeys(fn ($year) => [$year => $year])
                                    ->toArray();
                            })
                            ->required()
                            ->searchable()
                            ->label('Default Year Acquired')
                            ->default(now()->year)
                            ->columnSpan(function (Get $get): int {
                                // If additional fields are not shown, make this field span full width
                                return static::shouldShowAdditionalFields($get('default_type_id')) ? 1 : 2;
                            }),
                    ])->columns(2),

                Forms\Components\Hidden::make('created_by')
                    ->default(auth()->user()->id),
            ]);
    }

    /**
     * Determine if additional fields should be shown based on the selected type
     */
    private static function shouldShowAdditionalFields($typeId): bool
    {
        if (!$typeId) {
            return false; // Hide fields if no type is selected
        }

        $typeName = Type::find($typeId)?->name;
        
        // Show additional fields only for Laptop and Desktop
        return in_array($typeName, ['Laptop', 'Desktop']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Brand Name'),
                Tables\Columns\TextColumn::make('description')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }
                        return $state;
                    }),
                Tables\Columns\TextColumn::make('defaultType.name')
                    ->label('Default Type')
                    ->sortable(),
                Tables\Columns\TextColumn::make('defaultOsystem.name')
                    ->label('Default OS')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('defaultProcessor.name')
                    ->label('Default Processor')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('defaultScapacity.name')
                    ->label('Default Storage')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('defaultRcapacity.name')
                    ->label('Default RAM')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('default_patch')
                    ->label('Default Patch')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->searchable(),
                Tables\Columns\TextColumn::make('default_domain')
                    ->label('Default Domain')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->placeholder('No domain set'),
                Tables\Columns\TextColumn::make('default_endpoint_protection')
                    ->label('Default Endpoint Protection')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->placeholder('No endpoint protection set'),
                Tables\Columns\TextColumn::make('default_year_acquired')
                    ->label('Default Year')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->iconButton(),
                Tables\Actions\EditAction::make()->iconButton(),
                //Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    //Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBrands::route('/'),
        ];
    }
}