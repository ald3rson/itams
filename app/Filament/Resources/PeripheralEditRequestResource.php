<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PeripheralEditRequestResource\Pages\ListPeripheralEditRequests;
use App\Models\PeripheralEditRequest;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;

class PeripheralEditRequestResource extends Resource
{
    protected static ?string $model = PeripheralEditRequest::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-check';
    protected static ?string $navigationGroup = 'System Management';
    protected static ?string $navigationLabel = 'Edit Requests';

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('peripheral.sn')->searchable(),
                Tables\Columns\TextColumn::make('requestedBy.name'),
                Tables\Columns\TextColumn::make('field_name')
                    ->formatStateUsing(fn ($state) => match($state) {
                        'computer_name' => 'Device Name',
                        'sn' => 'Serial Number',
                        'endpoint_protection' => 'Endpoint Protection',
                        'patch' => 'Patch Version',
                        'osystem_id' => 'Operating System',
                        'scapacity_id' => 'Storage Type',
                        'processor_id' => 'Processor',
                        'rcapacity_id' => 'RAM Capacity',
                        'year_acquired' => 'Year Acquired',
                        'ip_config' => 'IP Address',
                        'domain' => 'Domain',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('old_value')->limit(20),
                Tables\Columns\TextColumn::make('new_value')->limit(20),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors(['warning' => 'pending', 'success' => 'approved', 'danger' => 'rejected']),
                Tables\Columns\TextColumn::make('created_at')->dateTime(),
            ])
            ->actions([
                Action::make('approve')
                    ->icon('heroicon-o-check')
                    ->iconButton()
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'pending' &&
                        auth()->user()->hasRole(['super_admin', 'admin']))
                    ->action(function ($record) {
                        $record->approve();
                        Notification::make()->title('Request approved!')->success()->send();
                        
                        // Notify the technician who requested the edit
                        if ($record->requestedBy) {
                            Notification::make()
                                ->title('Your peripheral edit request has been approved')
                                ->body("Your request to update {$record->field_name} for peripheral {$record->peripheral->sn} has been approved by " . auth()->user()->name)
                                ->success()
                                ->sendToDatabase($record->requestedBy);
                        }
                    })
                    ->tooltip('Approve')
                    ->requiresConfirmation(),
                    
                Action::make('reject')
                    ->icon('heroicon-o-x-mark')
                    ->iconButton()
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === 'pending' &&
                        auth()->user()->hasRole(['super_admin', 'admin']))
                    ->form([
                        Forms\Components\Textarea::make('reason')->required(),
                    ])
                    ->tooltip('Reject')
                    ->action(function ($record, $data) {
                        $record->reject($data['reason']);
                        Notification::make()->title('Request rejected!')->warning()->send();
                        
                        // Notify the technician who requested the edit
                        if ($record->requestedBy) {
                            Notification::make()
                                ->title('Your peripheral edit request has been rejected')
                                ->body("Your request to update {$record->field_name} for peripheral {$record->peripheral->sn} has been rejected by " . auth()->user()->name . ". Reason: {$data['reason']}")
                                ->warning()
                                ->sendToDatabase($record->requestedBy);
                        }
                    }),
                    
                Tables\Actions\DeleteAction::make()->iconButton()->tooltip('Delete'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeripheralEditRequests::route('/'),
        ];
    }
}