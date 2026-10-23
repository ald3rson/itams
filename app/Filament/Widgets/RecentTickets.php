<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\IncidentResource;
use App\Filament\Resources\ServiceRequestResource;

class RecentTickets extends BaseWidget
{
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';
    
    protected function getTableHeading(): string
    {
        return 'Recent Tickets';
    }
    
    private static function isPanelUser(): bool
    {
        return auth()->user()->hasRole('panel_user');
    }
    
    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $query = Ticket::query()
                    ->whereHas('status', function (Builder $query) {
                        // Exclude Resolved and Closed tickets
                        $query->whereNotIn('name', ['Resolved', 'Closed']);
                    })
                    ->latest()
                    ->limit(5);
                
                // If user has super_admin, admin, or ticket_admin role, show all tickets
                if (auth()->user()->hasRole(['super_admin', 'admin', 'ticket_admin'])) {
                    return $query;
                }
                
                // If the user is a panel_user, show tickets they created, requested, or are assigned to
                if (static::isPanelUser()) {
                    $user = auth()->user();
                    $query->where(function (Builder $query) use ($user) {
                        $query->where('created_by_id', $user->id)
                            ->orWhere('requested_by_id', $user->id)
                            ->orWhere('assigned_to_id', $user->id);
                    });
                }
                
                return $query;
            })
            ->paginated(false)
            ->searchable(false) // This disables the search field
            ->columns([
                Tables\Columns\TextColumn::make('job_order_no')
                    ->label('Job Order #')
                    ->searchable(),
                Tables\Columns\TextColumn::make('description')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('status.name')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'New' => 'info',
                        'Open' => 'primary',
                        'In Progress' => 'warning',
                        'Waiting on Client' => 'danger',
                        'Resolved' => 'success',
                        'Closed' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('priority.name')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Low' => 'info',
                        'Medium' => 'warning',
                        'High' => 'danger',
                        'Critical' => 'danger',
                        default => 'gray',
                    })
                    ->visible(fn(): bool => !static::isPanelUser()),
                Tables\Columns\TextColumn::make('requestedBy.name')
                    ->label('Requested By')
                    ->visible(fn(): bool => !static::isPanelUser()),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Created By'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->url(fn (Ticket $record): string => 
                        $record->type->name === 'Incident' 
                            ? IncidentResource::getUrl('view', ['record' => $record])
                            : ServiceRequestResource::getUrl('view', ['record' => $record])
                    ),
            ]);
    }
}