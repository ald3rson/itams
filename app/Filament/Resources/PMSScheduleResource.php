<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PMSScheduleResource\Pages;
use App\Models\PMSSchedule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Filament\Forms\Components\Section;

class PMSScheduleResource extends Resource
{
    protected static ?string $model = PMSSchedule::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar';
    protected static ?string $modelLabel = 'PMS Schedule';
    protected static ?string $navigationLabel = 'PMS Schedule';
    protected static ?string $pluralModelLabel = 'PMS Schedules';
    protected static ?string $navigationGroup = 'System Management';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Schedule Information')
                    ->schema([
                        Forms\Components\Select::make('bureau')
                            ->options([
                                'ERTLS' => 'ERTLS',
                                'AS' => 'AS',
                                'ERDB' => 'ERDB',
                                'EXEC' => 'EXEC',
                                'ITMS' => 'ITMS',
                                'LS' => 'LS',
                                'FS' => 'FS',
                                'EPPB' => 'EPPB',
                                'EUMB' => 'EUMB',
                                'OIMB' => 'OIMB',
                                'LFO' => 'LFO',
                                'REMB' => 'REMB',
                                'EPIMB' => 'EPIMB',
                                'MFO' => 'MFO',
                                'VFO' => 'VFO',
                            ])
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->label('Select Bureau')
                            ->columnSpan(1),

                        Forms\Components\DatePicker::make('start_date')
                            ->label('Start Date')
                            ->default(now())
                            ->required()
                            ->columnSpan(1),

                        Forms\Components\DatePicker::make('end_date')
                            ->label('End Date')
                            ->default(now()->addDays(30))
                            ->required()
                            ->afterOrEqual('start_date')
                            ->columnSpan(1),

                        Forms\Components\Hidden::make('year')
                            ->default(function (Forms\Get $get) {
                                return $get('start_date') 
                                    ? date('Y', strtotime($get('start_date'))) 
                                    : date('Y');
                            })
                    ])
                    ->columns(1)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bureau')
                    ->sortable()
                    ->searchable()
                    ->label('Bureau'),

                Tables\Columns\TextColumn::make('start_date')
                    ->date('M d, Y')
                    ->sortable()
                    ->label('Start Date'),

                Tables\Columns\TextColumn::make('end_date')
                    ->date('M d, Y')
                    ->sortable()
                    ->label('End Date'),

                Tables\Columns\BadgeColumn::make('calculated_status')
                    ->getStateUsing(function ($record) {
                        $now = now();
                        if ($now->between($record->start_date, $record->end_date)) {
                            return 'Due Now';
                        } elseif ($now->gt($record->end_date)) {
                            return 'Overdue';
                        }
                        return 'Upcoming';
                    })
                    ->colors([
                        'warning' => 'Due Now',
                        'success' => 'Upcoming',
                        'danger' => 'Overdue',
                    ])
                    ->label('Status'),

                Tables\Columns\TextColumn::make('year')
                    ->sortable()
                    ->label('Year'),
            ])
            ->defaultSort('start_date', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->iconButton(),
                Tables\Actions\DeleteAction::make()
                    ->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPMSSchedules::route('/'),
            'create' => Pages\CreatePMSSchedule::route('/create'),
            'edit' => Pages\EditPMSSchedule::route('/{record}/edit'),
        ];
    }
}