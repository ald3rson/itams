<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SlaSettingsResource\Pages;
use App\Models\SlaSettings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SlaSettingsResource extends Resource
{
    protected static ?string $model = SlaSettings::class;
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Administration';
    protected static ?string $navigationLabel = 'SLA Settings';
    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Automation Settings')
                    ->description('Configure automatic SLA features')
                    ->schema([
                        Forms\Components\Toggle::make('auto_assign_sla')
                            ->label('Automatic SLA Assignment')
                            ->helperText('Automatically assign SLA deadlines when tickets are created')
                            ->default(false) // Add default value
                            ->required() // Make it required
                            ->live(),
                        
                        Forms\Components\Toggle::make('send_sla_notifications')
                            ->label('SLA Notifications')
                            ->helperText('Send notifications when SLA deadlines are approaching')
                            ->default(false) // Add default value
                            ->required() // Make it required
                            ->live(),
                        
                        Forms\Components\TextInput::make('notification_threshold_hours')
                            ->label('Notification Threshold (Hours)')
                            ->helperText('How many hours before SLA breach should notifications be sent?')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(24)
                            ->default(1) // Add default value
                            ->required()
                            ->visible(fn (Forms\Get $get) => $get('send_sla_notifications')),
                    ]),
                
                Forms\Components\Section::make('Business Hours Settings')
                    ->description('Configure business hours for SLA calculations')
                    ->schema([
                        Forms\Components\Toggle::make('use_business_hours')
                            ->label('Use Business Hours')
                            ->helperText('Only count time during business hours for SLA calculations')
                            ->default(false) // Add default value
                            ->required() // Make it required
                            ->live(),
                        
                        Forms\Components\TimePicker::make('business_start_time')
                            ->label('Business Start Time')
                            ->default('08:00')
                            ->required()
                            ->visible(fn (Forms\Get $get) => $get('use_business_hours')),
                        
                        Forms\Components\TimePicker::make('business_end_time')
                            ->label('Business End Time')
                            ->default('17:00')
                            ->required()
                            ->visible(fn (Forms\Get $get) => $get('use_business_hours')),
                        
                        Forms\Components\CheckboxList::make('business_days')
                            ->label('Business Days')
                            ->options([
                                1 => 'Monday',
                                2 => 'Tuesday',
                                3 => 'Wednesday',
                                4 => 'Thursday',
                                5 => 'Friday',
                                6 => 'Saturday',
                                0 => 'Sunday',
                            ])
                            ->default([1, 2, 3, 4, 5])
                            ->required()
                            ->columns(3)
                            ->visible(fn (Forms\Get $get) => $get('use_business_hours')),
                    ]),
                
                Forms\Components\Section::make('Time Calculation Settings')
                    ->description('Configure how SLA time is calculated')
                    ->schema([
                        Forms\Components\Toggle::make('exclude_weekends')
                            ->label('Exclude Weekends')
                            ->helperText('Don\'t count weekends when calculating SLA deadlines')
                            ->default(false) // Add default value
                            ->required() // Make it required
                            ->visible(fn (Forms\Get $get) => !$get('use_business_hours')),
                        
                        Forms\Components\Toggle::make('exclude_holidays')
                            ->label('Exclude Holidays')
                            ->helperText('Don\'t count holidays when calculating SLA deadlines')
                            ->default(false) // Add default value
                            ->required(), // Make it required
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('auto_assign_sla')
                    ->label('Auto Assign SLA')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Enabled' : 'Disabled')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                
                Tables\Columns\TextColumn::make('send_sla_notifications')
                    ->label('Notifications')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Enabled' : 'Disabled')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                
                Tables\Columns\TextColumn::make('use_business_hours')
                    ->label('Business Hours')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Enabled' : 'Disabled')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\EditSlaSettings::route('/'),
        ];
    }
}