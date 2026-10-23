<?php
namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Filament\Notifications\Notification as FilamentNotification;

class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;
    
    public $ticket;
    public $title;
    public $body;
    public $url;
    public $jobOrderNo;
    
    /**
     * Create a new notification instance.
     */
    public function __construct($ticketId, $jobOrderNo, $title, $body, $url)
    {
        $this->ticket = Ticket::find($ticketId);
        $this->jobOrderNo = $jobOrderNo;
        $this->title = $title;
        $this->body = $body;
        $this->url = $url;
    }
    
    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Add 'mail' channel to existing 'database' channel
        return ['database', 'mail'];
    }
    
    /**
     * Get the mail representation of the notification.
     */
    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[Ticket #{$this->jobOrderNo}] {$this->title}")
            ->from('doe.itms.ticketing@gmail.com', 'ITMS Ticketing System')
            ->greeting('Hello!')
            ->line($this->body)
            ->action('View Ticket', $this->url)
            ->line('Thank you for using our ticketing system.')
            ->salutation('Regards, ITMS Team');
    }
    
    /**
     * Get the array representation of the notification for database.
     */
    public function toDatabase(object $notifiable): array
    {
        // Create a Filament notification format
        return FilamentNotification::make()
            ->title($this->title)
            ->body($this->body)
            ->actions([
                \Filament\Notifications\Actions\Action::make('view')
                    ->label('View Ticket')
                    ->url($this->url),
            ])
            ->getDatabaseMessage();
    }
    
    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}