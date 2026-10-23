<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaintenanceResource\Pages;
use App\Models\Maintenance;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Tables\Actions\Action;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MaintenanceResource extends Resource
{
    protected static ?string $model = Maintenance::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard';

    protected static ?string $navigationGroup = 'System Management';

    protected static ?int $navigationSort = 99;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\DatePicker::make('date')
                            ->required()
                            ->native(false)
                            ->default(now())
                            ->columnSpan('full'),
                        Forms\Components\Select::make('location')
                            ->options(Maintenance::LOCATIONS)
                            ->native(false)
                            ->required(),
                        Forms\Components\Select::make('activity_type')
                            ->multiple()
                            ->options(Maintenance::ACTIVITY_TYPES)
                            ->native(false)
                            ->required(),
                        Forms\Components\Textarea::make('issues_found')
                            ->columnSpan('full'),
                        Forms\Components\Textarea::make('actions_taken')
                            ->columnSpan('full'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'completed' => 'Completed',
                                'pending' => 'Pending',
                                'failed' => 'Failed',
                            ])
                            ->default('completed')
                            ->required()
                            ->columnSpan('full'),
                        Forms\Components\Hidden::make('created_by')
                            ->default(fn () => Auth::id()),
                    ])
                    ->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('location')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Maintenance::LOCATIONS[$state] ?? $state)
                    ->colors([
                        'primary',
                    ]),
                Tables\Columns\TextColumn::make('activity_type')
                    ->badge()
                    ->formatStateUsing(function ($state) {
                        if (is_string($state)) {
                            return Maintenance::ACTIVITY_TYPES[$state] ?? $state;
                        }
                        return collect($state)
                            ->map(fn ($type) => Maintenance::ACTIVITY_TYPES[$type] ?? $type)
                            ->join(', ');
                    }),
                Tables\Columns\TextColumn::make('technician.name')
                    ->label('Technician')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('technician.bureau')
                    ->label('Bureau')
                    ->searchable(),
                Tables\Columns\TextColumn::make('technician.division')
                    ->label('Division')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'completed',
                        'warning' => 'pending',
                        'danger' => 'failed',
                    ]),
            ])
            ->filters([
                Tables\Filters\Filter::make('date')
                    ->form([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    }),
                Tables\Filters\SelectFilter::make('location')
                    ->options(Maintenance::LOCATIONS),
                Tables\Filters\SelectFilter::make('activity_type')
                    ->options(Maintenance::ACTIVITY_TYPES),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'completed' => 'Completed',
                        'pending' => 'Pending',
                        'failed' => 'Failed',
                    ]),
                Tables\Filters\SelectFilter::make('bureau')
                    ->label('Bureau')
                    ->options(function () {
                        return User::whereNotNull('bureau')
                            ->distinct()
                            ->pluck('bureau', 'bureau');
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (filled($data['value'])) {
                            return $query->whereHas('technician', function (Builder $query) use ($data) {
                                $query->where('bureau', $data['value']);
                            });
                        }
                        return $query;
                    }),
                Tables\Filters\SelectFilter::make('division')
                    ->label('Division')
                    ->options(function () {
                        return User::whereNotNull('division')
                            ->distinct()
                            ->pluck('division', 'division');
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (filled($data['value'])) {
                            return $query->whereHas('technician', function (Builder $query) use ($data) {
                                $query->where('division', $data['value']);
                            });
                        }
                        return $query;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
                Tables\Actions\Action::make('export_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function ($record) {
                        $qrCode = QrCode::size(300)
                            ->format('png')
                            ->generate($record->id);
                            
                        $qrCodeBase64 = 'data:image/png;base64,' . base64_encode($qrCode);
                        
                        $pdf = Pdf::loadView('pdfs.maintenance-log', [
                            'maintenance' => $record,
                            'qrCodeSrc' => $qrCodeBase64
                        ]);
                        
                        return response()->streamDownload(function () use ($pdf) {
                            echo $pdf->output();
                        }, 'maintenance-log.pdf');
                    })
                    ->iconButton(),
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
            'index' => Pages\ListMaintenances::route('/'),
            'create' => Pages\CreateMaintenance::route('/create'),
            'edit' => Pages\EditMaintenance::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        
        if (!auth()->user()->hasRole(['super_admin', 'admin'])) {
            $query->whereHas('technician', function ($query) {
                $query->where('bureau', auth()->user()->bureau)
                      ->where('division', auth()->user()->division);
            });
        }
        
        return $query;
    }
}