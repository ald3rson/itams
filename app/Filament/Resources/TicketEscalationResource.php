<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketEscalationResource\Pages;
use App\Models\TicketEscalation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class TicketEscalationResource extends Resource
{
    protected static ?string $model = TicketEscalation::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-up';
    
    protected static ?string $navigationGroup = 'Administration';
    
    protected static ?string $navigationLabel = 'Escalations';
    
    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('ticket_id')
                    ->relationship('ticket', 'title')
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('escalated_to_id')
                    ->relationship('escalatedTo', 'name')
                    ->required()
                    ->searchable()
                    ->label('Escalate To'),
                Forms\Components\Textarea::make('reason')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\DateTimePicker::make('resolved_at')
                    ->label('Resolved At'),
                Forms\Components\Textarea::make('resolution_notes')
                    ->columnSpanFull(),
                Forms\Components\Hidden::make('escalated_by_id')
                    ->default(fn () => Auth::id()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ticket.title')
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('escalatedBy.name')
                    ->label('Escalated By'),
                Tables\Columns\TextColumn::make('escalatedTo.name')
                    ->label('Escalated To'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('resolved_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\IconColumn::make('resolved_at')
                    ->boolean()
                    ->label('Resolved')
                    ->getStateUsing(fn (TicketEscalation $record): bool => $record->resolved_at !== null),
            ])
            ->filters([
                Tables\Filters\Filter::make('active')
                    ->label('Active Escalations')
                    ->query(fn (Builder $query): Builder => $query->whereNull('resolved_at')),
                Tables\Filters\Filter::make('resolved')
                    ->label('Resolved Escalations')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('resolved_at')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('resolve')
                    ->action(function (TicketEscalation $record, array $data): void {
                        $record->markAsResolved($data['resolution_notes']);
                    })
                    ->form([
                        Forms\Components\Textarea::make('resolution_notes')
                            ->label('Resolution Notes')
                            ->required(),
                    ])
                    ->visible(fn (TicketEscalation $record): bool => $record->resolved_at === null),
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
            'index' => Pages\ListTicketEscalations::route('/'),
            'create' => Pages\CreateTicketEscalation::route('/create'),
            'edit' => Pages\EditTicketEscalation::route('/{record}/edit'),
        ];
    }
}