<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockRequestResource\Pages;
use App\Models\StockRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Support\Colors\Color;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Tables\Actions\Action;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\Stock;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Support\Enums\Alignment;


class StockRequestResource extends Resource
{
    protected static ?string $model = StockRequest::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'IT Supplies Request';
    protected static ?string $navigationGroup = 'System Management';
    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'IT Supply Request';
    }

    public static function getPluralModelLabel(): string
    {
        return 'IT Supplies Request';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('IT Supplies Request')
                ->schema([
                Forms\Components\Repeater::make('items')
                ->relationship()
                ->schema([
                    Forms\Components\Grid::make()
                        ->schema([
                            Forms\Components\Select::make('serial_number_id')
                                ->label('Serial Number')
                                ->searchable()
                                ->live()
                                ->required()
                                ->columnSpan(2)
                                ->options(function () {
                                    return \App\Models\StockSerialNumber::where('is_used', false)
                                        ->with('stock')
                                        ->get()
                                        ->mapWithKeys(function ($serialNumber) {
                                            return [
                                                $serialNumber->id => $serialNumber->stock->name . ' - ' . $serialNumber->serial_number
                                            ];
                                        });
                                })
                                ->getSearchResultsUsing(function (string $search) {
                                    return \App\Models\StockSerialNumber::where('is_used', false)
                                        ->where('serial_number', 'like', "%{$search}%")
                                        ->with('stock')
                                        ->get()
                                        ->mapWithKeys(function ($serialNumber) {
                                            return [
                                                $serialNumber->id => $serialNumber->stock->name . ' - ' . $serialNumber->serial_number
                                            ];
                                        });
                                })
->getOptionLabelUsing(fn ($value): ?string => 
    ($sn = \App\Models\StockSerialNumber::with('stock')->find($value))
        ? $sn->stock->name . ' - ' . $sn->serial_number
        : null
)
                                ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                    if ($state) {
                                        // Automatically set the stock_id based on selected serial number
                                        $serialNumber = \App\Models\StockSerialNumber::find($state);
                                        if ($serialNumber) {
                                            $set('stock_id', $serialNumber->stock_id);
                                        }
                                        $set('quantity', 1);
                                    }
                                    self::updateStockSummary($get, $set);
                                }),

                            Forms\Components\Hidden::make('stock_id'),

                            Forms\Components\TextInput::make('quantity')
                                ->required()
                                ->numeric()
                                ->default(1)
                                ->minValue(1)
                                ->maxValue(1)
                                ->live()
                                ->columnSpan(1)
                                ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                    self::updateStockSummary($get, $set);
                                }),

                            Forms\Components\Select::make('peripheral_id')
                                ->relationship('peripheral', 'sn', fn (Builder $query) => $query->where('type_id', '7'))
                                ->searchable()
                                ->preload()
                                ->columnSpan(2)
                                ->label('Device Serial Number'),
                        ])
                        ->columns(5), // Changed from 7 to 5 since we removed 2 columns
                ])
                ->live()
                ->defaultItems(1)
                ->addAction(fn (Forms\Components\Actions\Action $action) => 
                    $action
                        ->label('')
                        ->icon('heroicon-m-plus')
                        ->color('success')
                        ->size('sm')
                )
                ->columnSpanFull(),

                // Request-level fields
                Forms\Components\Grid::make()
                    ->schema([
                Forms\Components\Select::make('received_by')
                    ->label('Received By')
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
                    ->columnSpan(1),
    
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected'
                            ])
                            ->default('approved')
                            ->required()
                            ->columnSpan(1),
    
                        Forms\Components\Grid::make()
                            ->schema([
                                Forms\Components\DatePicker::make('date_released')
                                    ->required()
                                    ->native(false)
                                    ->default(now())
                                    ->columnSpan(1),
    
                                Forms\Components\TextInput::make('remarks')
                                    ->nullable()
                                    ->columnSpan(1),
                            ])
                            ->columns(2)
                            ->columnSpan(2),
    
                        Forms\Components\Hidden::make('released_by')
                            ->default(Auth::id()),
                    ])
                    ->columns(2),
                ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('request_number')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('items.stock.name')
                    ->label('Requested Items')
                    ->tooltip(function ($record) {
                        return $record->items->map(function ($item) {
                            $stockName = $item->stock->name;
                            $quantity = $item->quantity;
                            $serialNumber = $item->serialNumber ? " [SN: {$item->serialNumber->serial_number}]" : '';
                            $printerSN = $item->peripheral ? " (Device: {$item->peripheral->sn})" : '';
                            return "{$stockName} x {$quantity}{$serialNumber}{$printerSN}";
                        })->join("\n");
                    })
                    ->formatStateUsing(function ($record) {
                        return $record->items->map(function ($item) {
                            return "{$item->stock->name} ({$item->quantity})";
                        })->take(2)->join(', ') . 
                        ($record->items->count() > 2 ? ' ...' : '');
                    }),

                Tables\Columns\TextColumn::make('receiver.name')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $userIds = \App\Models\User::searchByName($search)->pluck('id');
                        return $query->whereIn('received_by', $userIds);
                    })
                    ->sortable()
                    ->label('Received By'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->date()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected'
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->iconButton(),
                Tables\Actions\EditAction::make()->iconButton()
                    ->visible(fn ($record) => $record->status === 'pending'),
                Tables\Actions\DeleteAction::make()->iconButton()
                    ->visible(fn ($record) => $record->status === 'pending'),
                    Action::make('download_pdf')
                    ->label('Download PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function ($record) {
                        $qrCode = base64_encode(QrCode::format('png')
                            ->size(100)
                            ->errorCorrection('H')
                            ->generate($record->request_number));
                        
                        $qrCode = 'data:image/png;base64,' . $qrCode;
                        
                        $pdf = Pdf::loadView('pdfs.stock-request', [
                            'record' => $record,
                            'qrCode' => $qrCode
                        ])
                        ->setPaper('a4', 'landscape');
                        
                        return response()->streamDownload(function () use ($pdf) {
                            echo $pdf->output();
                        }, "stock-request-{$record->request_number}.pdf");
                    })->iconButton()
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockRequests::route('/'),
            'create' => Pages\CreateStockRequest::route('/create'),
            'edit' => Pages\EditStockRequest::route('/{record}/edit'),
        ];
    }

    public static function updateStockSummary(Get $get, Set $set): void
    {
        $items = collect($get('items'))->filter(fn($item) => !empty($item['stock_id']) && !empty($item['quantity']));
        
        $stockSummary = $items->groupBy('stock_id')
            ->map(function ($groupedItems) {
                $stock = Stock::find($groupedItems->first()['stock_id']);
                if (!$stock) return null;
                
                $approvedRequestsQuantity = $stock->stockRequestItems()
                    ->whereHas('stockRequest', function (Builder $query) {
                        $query->where('status', 'approved');
                    })
                    ->sum('quantity');
                
                $actualAvailable = $stock->quantity - $approvedRequestsQuantity;
                $totalRequested = $groupedItems->sum('quantity');
                $remaining = $actualAvailable - $totalRequested;
                
                if ($remaining < 0) {
                    Notification::make()
                        ->danger()
                        ->title('Insufficient Stock')
                        ->body("Not enough {$stock->name} available. Maximum available: {$actualAvailable}")
                        ->persistent()
                        ->send();
                }
                
                return [
                    'name' => $stock->name,
                    'available' => $actualAvailable,
                    'requested' => $totalRequested,
                    'remaining' => $remaining,
                ];
            })
            ->filter();
    }

    public static function generateStockSummary(Get $get): string
    {
        $items = collect($get('items'))->filter(fn($item) => !empty($item['stock_id']));
        if ($items->isEmpty()) {
            return 'No items selected';
        }
    
        $summary = $items->groupBy('stock_id')
            ->map(function ($groupedItems) {
                $stock = Stock::find($groupedItems->first()['stock_id']);
                if (!$stock) return null;
                
                $approvedRequestsQuantity = $stock->stockRequestItems()
                    ->whereHas('stockRequest', function (Builder $query) {
                        $query->where('status', 'approved');
                    })
                    ->sum('quantity');
                
                $actualAvailable = $stock->quantity - $approvedRequestsQuantity;
                $totalRequested = $groupedItems->sum('quantity') ?: 0;
                $remaining = $actualAvailable - $totalRequested;
                
                return [
                    'name' => $stock->name,
                    'available' => $actualAvailable,
                    'requested' => $totalRequested,
                    'remaining' => $remaining,
                ];
            })
            ->filter()
            ->values();
    }
}