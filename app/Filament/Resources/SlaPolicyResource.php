<?php
namespace App\Filament\Resources;

use App\Filament\Resources\SlaPolicyResource\Pages;
use App\Models\SlaPolicy;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SlaPolicyResource extends Resource
{
    protected static ?string $model = SlaPolicy::class;
    
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    
    protected static ?string $navigationGroup = 'Administration';
    
    protected static ?string $navigationLabel = 'SLA Policies';
    
    protected static ?int $navigationSort = 6;
    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                    
                Forms\Components\Select::make('ticket_priority_id')
                    ->relationship('priority', 'name')
                    ->required(),
                    
                Forms\Components\TextInput::make('response_time_hours')
                    ->required()
                    ->numeric()
                    ->default(4)
                    ->label('Response Time (Hours)'),
                    
                Forms\Components\TextInput::make('resolution_time_hours')
                    ->required()
                    ->numeric()
                    ->default(24)
                    ->label('Resolution Time (Hours)'),
                    
                Forms\Components\Toggle::make('is_active')
                    ->required()
                    ->default(true),
            ]);
    }
    
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('priority.name')
                    ->badge(),
                    
                Tables\Columns\TextColumn::make('response_time_hours')
                    ->label('Response (Hrs)')
                    ->numeric()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('resolution_time_hours')
                    ->label('Resolution (Hrs)')
                    ->numeric()
                    ->sortable(),
                
                // Changed from IconColumn to TextColumn with text formatting
                Tables\Columns\TextColumn::make('is_active')
                    ->label('Active')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active')
                    ->indicator('Active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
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
            'index' => Pages\ListSlaPolicies::route('/'),
            'create' => Pages\CreateSlaPolicy::route('/create'),
            'edit' => Pages\EditSlaPolicy::route('/{record}/edit'),
        ];
    }
}