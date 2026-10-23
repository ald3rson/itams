<?php

namespace App\Notifications;

use App\Models\TicketEscalation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketEscalatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected TicketEscalation $escalation;

    /**
     * Create a new notification instance.
     */
    public function __construct(TicketEscalation $escalation)
    {
        $this->escalation = $escalation;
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
        $ticket = $this->escalation->ticket;
        
        // Determine the correct route based on ticket type
        $ticketUrl = $ticket->type->name === 'Incident' 
            ? route('filament.admin.resources.incidents.view', ['record' => $ticket->id])
            : route('filament.admin.resources.service-requests.view', ['record' => $ticket->id]);

        return (new MailMessage)
            ->subject("Ticket #{$ticket->job_order_no} has been escalated to you")
            ->line("Ticket: {$ticket->description}")
            ->line("Escalated by: {$this->escalation->escalatedBy->name}")
            ->line("Reason: {$this->escalation->reason}")
            ->action('View Ticket', $ticketUrl)
            ->line('Please review this ticket at your earliest convenience.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $ticket = $this->escalation->ticket;
        
        return [
            'ticket_id' => $ticket->id,
            'ticket_job_order_no' => $ticket->job_order_no,
            'ticket_description' => $ticket->description,
            'escalated_by' => $this->escalation->escalatedBy->name,
            'reason' => $this->escalation->reason,
            'escalation_id' => $this->escalation->id,
        ];
    }
}