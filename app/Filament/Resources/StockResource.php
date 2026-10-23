<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockResource\Pages;
use App\Filament\Resources\StockResource\RelationManagers;
use App\Models\Stock;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StockResource extends Resource
{
    protected static ?string $model = Stock::class;
    protected static ?int $navigationSort = 100;  
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'System Management';
    protected static ?string $navigationLabel = 'IT Stocks';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('stock_number'),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('category')
                    ->required()
                    ->options([
                        'ink_toner' => 'Ink Toner',
                        'imaging_kit' => 'Imaging Kit',
                        'ssd' => 'SSD',
                        'ram' => 'RAM',
                        'laptop' => 'Laptop',
                        'desktop' => 'Desktop',
                    ])
                    ->searchable(),
                Forms\Components\TextInput::make('color')
                    ->maxLength(20)
                    ->default(null),
                
                // Remove manual quantity input, or make it readonly/disabled
                Forms\Components\TextInput::make('quantity')
                    ->numeric()
                    ->default(0)
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Quantity will be auto-calculated from serial numbers'),
                
                Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),
                
                Forms\Components\Textarea::make('bulk_serial_numbers')
                    ->label('Bulk Add Serial Numbers')
                    ->placeholder("Paste serial numbers here (one per line):\nSCAH2500532C9\nSCAH2500532C6\nSCAH2500532AC")
                    ->helperText('Paste multiple serial numbers, one per line. Quantity will be calculated automatically.')
                    ->rows(10)
                    ->columnSpanFull()
                    ->dehydrated(false)  // Add this back to prevent saving to database
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if ($record) {
                            $serialNumbers = $record->serialNumbers()
                                ->pluck('serial_number')
                                ->join("\n");
                            $component->state($serialNumbers);
                        }
                    }),
                
                Forms\Components\TextInput::make('unit_cost')
                    ->numeric()
                    ->default(null),
                Forms\Components\TextInput::make('division')
                    ->required()
                    ->maxLength(50),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('stock_number')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('category')
                    ->formatStateUsing(fn (string $state): string => match($state) {
                        'ink_toner' => 'Ink Toner',
                        'imaging_kit' => 'Imaging Kit',
                        'waste_toner_bottle' => 'Wast Toner Bottle',
                        default => $state,
                    })
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('quantity')
                    ->numeric()
                    ->sortable()
                    ->label('Initial Quantity'),
                
                Tables\Columns\TextColumn::make('remaining_stock')
                    ->label('Remaining Stock')
                    ->getStateUsing(function ($record) {
                        $totalRequested = $record->stockRequestItems()
                            ->whereHas('stockRequest', function (Builder $query) {
                                $query->where('status', 'approved');
                            })
                            ->sum('quantity');
                        
                        return $record->quantity - $totalRequested;
                    })
                    ->numeric()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('unit_cost')
                    ->numeric()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->iconButton(),
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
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
            'index' => Pages\ListStocks::route('/'),
            'create' => Pages\CreateStock::route('/create'),
            'view' => Pages\ViewStock::route('/{record}'),
            'edit' => Pages\EditStock::route('/{record}/edit'),
        ];
    }
}