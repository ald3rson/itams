<?php
namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use App\Models\Ticket;
use Filament\Notifications\Notification;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;
    
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->modalWidth('6xl')
                ->modalHeading('Create Ticket')
                ->createAnother(false)
                ->using(function (array $data, string $model): Ticket {
                    // Create the ticket
                    $ticket = $model::create($data);
                    
                    // Send only database notifications, no UI notification
                    TicketResource::sendTicketCreatedNotifications($ticket);
                    
                    return $ticket;
                })
                ->successNotification(function(Ticket $record): Notification {
                    return Notification::make()
                        ->title('Ticket Created Successfully')
                        ->body("Your ticket has been submitted with Job Order: #{$record->job_order_no}")
                        ->success();
                }),
        ];
    }
}