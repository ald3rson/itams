<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\SlaSettings;
use App\Models\User;
use App\Notifications\TicketSlaBreachedNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckSlaBreaches extends Command
{
    protected $signature = 'sla:check-breaches';
    protected $description = 'Check for SLA breaches and send notifications';

    public function handle()
    {
        $settings = SlaSettings::getSettings();
        
        if (!$settings->send_sla_notifications) {
            $this->info('SLA notifications are disabled.');
            return;
        }

        $now = Carbon::now('Asia/Manila');
        
        // Check for response time breaches
        $responseBreaches = Ticket::whereNull('first_response_at')
            ->whereNotNull('sla_response_deadline')
            ->where('sla_response_deadline', '<', $now)
            ->whereDoesntHave('status', function($q) {
                $q->whereIn('name', ['Resolved', 'Closed']);
            })
            ->get();

        foreach ($responseBreaches as $ticket) {
            // Notify assigned user and admins
            $usersToNotify = collect();
            
            if ($ticket->assigned_to_id) {
                $usersToNotify->push($ticket->assignee);
            }
            
            // Add ticket admins
            $admins = User::whereHas('roles', function($q) {
                $q->whereIn('name', ['ticket_admin', 'admin', 'super_admin']);
            })->get();
            
            $usersToNotify = $usersToNotify->merge($admins)->unique('id');
            
            foreach ($usersToNotify as $user) {
                $user->notify(new TicketSlaBreachedNotification($ticket, 'response'));
            }
        }

        // Check for resolution time breaches
        $resolutionBreaches = Ticket::whereNull('resolved_at')
            ->whereNotNull('sla_resolution_deadline')
            ->where('sla_resolution_deadline', '<', $now)
            ->whereDoesntHave('status', function($q) {
                $q->whereIn('name', ['Resolved', 'Closed']);
            })
            ->get();

        foreach ($resolutionBreaches as $ticket) {
            // Notify assigned user and admins
            $usersToNotify = collect();
            
            if ($ticket->assigned_to_id) {
                $usersToNotify->push($ticket->assignee);
            }
            
            // Add ticket admins
            $admins = User::whereHas('roles', function($q) {
                $q->whereIn('name', ['ticket_admin', 'admin', 'super_admin']);
            })->get();
            
            $usersToNotify = $usersToNotify->merge($admins)->unique('id');
            
            foreach ($usersToNotify as $user) {
                $user->notify(new TicketSlaBreachedNotification($ticket, 'resolution'));
            }
        }

        $this->info('SLA breach check completed.');
    }
}