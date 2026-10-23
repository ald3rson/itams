<?php

namespace App\Filament\Resources\ServiceRequestResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class EscalationsRelationManager extends RelationManager
{
    protected static string $relationship = 'escalations';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('escalated_to_id')
                    ->relationship('escalatedTo', 'name')
                    ->required()
                    ->searchable()
                    ->label('Escalate To'),
                Forms\Components\Textarea::make('reason')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Hidden::make('escalated_by_id')
                    ->default(fn () => Auth::id()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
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
                    ->getStateUsing(fn ($record): bool => $record->resolved_at !== null),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('resolve')
                    ->action(function ($record, array $data): void {
                        $record->markAsResolved($data['resolution_notes']);
                    })
                    ->form([
                        Forms\Components\Textarea::make('resolution_notes')
                            ->label('Resolution Notes')
                            ->required(),
                    ])
                    ->visible(fn ($record): bool => $record->resolved_at === null),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}