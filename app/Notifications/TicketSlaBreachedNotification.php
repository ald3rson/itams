<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketSlaBreachedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected Ticket $ticket;
    protected string $breachType;

    /**
     * Create a new notification instance.
     */
    public function __construct(Ticket $ticket, string $breachType = 'response')
    {
        $this->ticket = $ticket;
        $this->breachType = $breachType;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Determine the correct route based on ticket type
        $ticketUrl = $this->ticket->type->name === 'Incident' 
            ? route('filament.admin.resources.incidents.view', ['record' => $this->ticket->id])
            : route('filament.admin.resources.service-requests.view', ['record' => $this->ticket->id]);

        $breachTypeText = $this->breachType === 'response' ? 'response time' : 'resolution time';

        return (new MailMessage)
            ->subject("SLA Breach Alert: Ticket #{$this->ticket->job_order_no}")
            ->line("The {$breachTypeText} SLA for ticket #{$this->ticket->job_order_no} has been breached.")
            ->line("Ticket: {$this->ticket->description}")
            ->line("Priority: {$this->ticket->priority->name}")
            ->action('View Ticket', $ticketUrl)
            ->line('Please address this ticket as soon as possible.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'ticket_job_order_no' => $this->ticket->job_order_no,
            'ticket_description' => $this->ticket->description,
            'breach_type' => $this->breachType,
            'priority' => $this->ticket->priority->name,
        ];
    }
}