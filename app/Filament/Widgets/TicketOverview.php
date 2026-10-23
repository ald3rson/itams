<?php
namespace App\Filament\Widgets;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class TicketOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();
        $canSeeAllTickets = $user && ($user->hasRole('super_admin') || $user->hasRole('admin') || $user->hasRole('ticket_admin'));
        $ticketDescription = $canSeeAllTickets ? 'All system tickets' : 'Your tickets';
        
        return [
            Stat::make('Total Tickets', $this->getTicketQuery()->count())
                ->description($ticketDescription)
                ->descriptionIcon('heroicon-m-ticket')
                ->color('primary'),
                
            Stat::make('Open Tickets', $this->getTicketQuery()->whereHas('status', fn ($query) =>
                $query->whereIn('name', ['New', 'Open', 'In Progress', 'Waiting on Client'])
            )->count())
                ->description('Tickets requiring attention')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('danger'),
                
            Stat::make('Resolved This Week', $this->getTicketQuery()->whereHas('status', fn ($query) =>
                $query->whereIn('name', ['Resolved', 'Closed'])
            )->whereBetween('updated_at', [now()->startOfWeek(), now()->endOfWeek()])->count())
                ->description('Tickets closed this week')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('success'),
        ];
    }
    
    protected function getTicketQuery(): Builder
    {
        $query = Ticket::query();
        
        // Get current user
        $user = auth()->user();
        
        // Check if user has a role that can see all tickets
        $canSeeAllTickets = $user && ($user->hasRole('super_admin') || $user->hasRole('admin') || $user->hasRole('ticket_admin'));
        
        // If user is not an admin role, filter tickets to only show their own
        if (!$canSeeAllTickets) {
            $query->where(function($query) use ($user) {
                $query->where('created_by_id', $user->id)
                      ->orWhere('requested_by_id', $user->id)
                      ->orWhere('assigned_to_id', $user->id);
            });
        }
        
        return $query;
    }
}