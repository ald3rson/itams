<?php
namespace App\Filament\Resources;

use App\Filament\Resources\TicketSubcategoryResource\Pages;
use App\Models\TicketSubcategory;
use App\Models\TicketCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TicketSubcategoryResource extends Resource
{
    protected static ?string $model = TicketSubcategory::class;
    
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    
    protected static ?string $navigationGroup = 'Administration';
    
    protected static ?string $navigationLabel = 'Subcategories';
    
    protected static ?int $navigationSort = 3;
    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(3)
                    ->schema([
                        Forms\Components\Select::make('ticket_category_id')
                            ->relationship('category', 'name', function (Builder $query) {
                                // Load the ticket type with each category for the option label
                                return $query->with('ticketType');
                            })
                            ->getOptionLabelFromRecordUsing(fn (TicketCategory $record) =>
                                "{$record->ticketType->name} > {$record->name}"
                            )
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Parent Category'),
                            
                        Forms\Components\Select::make('ticket_priority_id')
                            ->relationship('priority', 'name')
                            ->label('Priority')
                            ->searchable()
                            ->preload(),
                            
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                    ]),
                    
                Forms\Components\Textarea::make('description')
                    ->maxLength(65535)
                    ->columnSpanFull(),
                    
                Forms\Components\Toggle::make('active')
                    ->required()
                    ->default(true),
            ]);
    }
    
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('category.ticketType.name')
                    ->label('Ticket Type')
                    ->sortable()
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Parent Category')
                    ->sortable()
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                    
                Tables\Columns\TextColumn::make('priority.name')
                    ->label('Priority')
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color(fn ($record) => $record->priority?->color ?? 'gray'),
                
                // Added active status with Yes/No text instead of boolean icon
                Tables\Columns\TextColumn::make('active')
                    ->label('Active')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                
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
                Tables\Filters\SelectFilter::make('ticket_type')
                    ->relationship('category.ticketType', 'name')
                    ->label('Ticket Type'),
                    
                Tables\Filters\SelectFilter::make('ticket_category_id')
                    ->relationship('category', 'name')
                    ->label('Parent Category'),
                    
                Tables\Filters\SelectFilter::make('ticket_priority_id')
                    ->relationship('priority', 'name')
                    ->label('Priority'),
                    
                Tables\Filters\TernaryFilter::make('active')
                    ->label('Status')
                    ->placeholder('All statuses')
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only')
                    ->default(true),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('toggleActive')
                        ->label('Toggle Active Status')
                        ->icon('heroicon-o-check-circle')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            foreach ($records as $record) {
                                $record->active = !$record->active;
                                $record->save();
                            }
                        }),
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
            'index' => Pages\ListTicketSubcategories::route('/'),
            'create' => Pages\CreateTicketSubcategory::route('/create'),
            'edit' => Pages\EditTicketSubcategory::route('/{record}/edit'),
        ];
    }
}