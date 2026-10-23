<?php
namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Log;

class CreateTicket extends CreateRecord
{
    protected static string $resource = TicketResource::class;

    // Disable the default notification
    protected function getCreatedNotificationTitle(): ?string
    {
        return null; // Return null to disable the default notification
    }

    // Override the getRedirectUrl method to specify where to redirect after creation
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    // Custom notification that includes database notifications
    protected function afterCreate(): void
    {
        try {
            // Get the newly created ticket
            $ticket = $this->record;
            
            // Send database notifications to admins, assignee, etc.
            TicketResource::sendTicketCreatedNotifications($ticket);
            
            // Log successful notification
            Log::info("Ticket created notifications sent", [
                'ticket_id' => $ticket->id,
                'job_order_no' => $ticket->job_order_no
            ]);
            
            // This UI notification will be handled by the sendTicketCreatedNotifications method
            // No need to send it here again
        } catch (\Exception $e) {
            // Log any errors
            Log::error("Error sending ticket notifications: " . $e->getMessage(), [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Still show a UI notification
            Notification::make()
                ->title('Ticket Created')
                ->body('Ticket ' . $ticket->job_order_no . ' has been created successfully, but there was an error sending notifications.')
                ->success()
                ->send();
        }
    }

    // Change the create button label to "Submit"
    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Submit');
    }

    // Remove the "Create and create another" button
    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()
            ->hidden();
    }
}