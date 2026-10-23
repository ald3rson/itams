<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Notifications\TicketEscalatedNotification;
use Illuminate\Support\Facades\Storage;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'description',
        'attachments',
        'ticket_status_id',
        'ticket_priority_id',
        'ticket_category_id',
        'ticket_type_id',
        'created_by_id',
        'requested_by_id',
        'assigned_to_id',
        'sla_policy_id',
        'sla_response_deadline',
        'sla_resolution_deadline',
        'first_response_at',
        'job_order_no',
        'resolved_at'
    ];

    protected $casts = [
        'attachments' => 'array',
        'resolved_at' => 'datetime',
        'sla_response_deadline' => 'datetime',
        'sla_resolution_deadline' => 'datetime',
        'first_response_at' => 'datetime',
    ];

    public function status(): BelongsTo
    {
        return $this->belongsTo(TicketStatus::class, 'ticket_status_id');
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(TicketPriority::class, 'ticket_priority_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(TicketEscalation::class);
    }

    public function hasActiveEscalation(): bool
    {
        return $this->escalations()->whereNull('resolved_at')->exists();
    }

    public function subcategory()
    {
        return $this->belongsTo(TicketSubcategory::class, 'ticket_subcategory_id');
    }
    
    public function escalate(User $escalatedBy, User $escalatedTo, string $reason): TicketEscalation
    {
        $escalation = $this->escalations()->create([
            'escalated_by_id' => $escalatedBy->id,
            'escalated_to_id' => $escalatedTo->id,
            'reason' => $reason,
        ]);
        
        // Send notification to the user it was escalated to
        $escalatedTo->notify(new TicketEscalatedNotification($escalation));
        
        return $escalation;
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }
    
    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(SlaPolicy::class);
    }

    public function applySlaPolicy(?SlaPolicy $policy = null): void
    {
        if (!$policy) {
            // Try to find a matching SLA policy based on priority
            $policy = SlaPolicy::where('ticket_priority_id', $this->ticket_priority_id)
                ->where('is_active', true)
                ->first();
        }
        
        if ($policy) {
            $this->sla_policy_id = $policy->id;
            $this->sla_response_deadline = $policy->calculateResponseDeadline($this->created_at);
            $this->sla_resolution_deadline = $policy->calculateResolutionDeadline($this->created_at);
            $this->save();
        }
    }

    public function recordFirstResponse(): void
    {
        if (!$this->first_response_at) {
            $this->first_response_at = now();
            $this->save();
        }
    }

    public function isSlaResponseBreached(): bool
    {
        if (!$this->sla_response_deadline) {
            return false;
        }
        
        return !$this->first_response_at && now() > $this->sla_response_deadline;
    }

    public function isSlaResolutionBreached(): bool
    {
        if (!$this->sla_resolution_deadline) {
            return false;
        }
        
        $resolvedStatus = TicketStatus::where('name', 'Resolved')->orWhere('name', 'Closed')->pluck('id')->toArray();
        return !in_array($this->ticket_status_id, $resolvedStatus) && now() > $this->sla_resolution_deadline;
    }

    public function type()
    {
        return $this->belongsTo(TicketType::class, 'ticket_type_id');
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($ticket) {
            if (!$ticket->ticket_status_id) {
                $ticket->ticket_status_id = \App\Models\TicketStatus::where('name', 'New')->first()?->id;
            }
            
            if (!$ticket->ticket_priority_id) {
                $ticket->ticket_priority_id = \App\Models\TicketPriority::where('name', 'Medium')->first()?->id;
            }
            
            // Generate job order number in format YYYY-#####
            $latestTicket = static::latest()->first();
            $year = date('Y');
            
            if ($latestTicket && $latestTicket->job_order_no) {
                $latestJobOrderNo = $latestTicket->job_order_no;
                $latestNumber = intval(substr($latestJobOrderNo, -5));
                $nextNumber = $latestNumber + 1;
            } else {
                $nextNumber = 1;
            }
            
            $ticket->job_order_no = $year . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });

        static::deleting(function ($ticket) {
            // Check if it has attachments
            if (!empty($ticket->attachments)) {
                // Delete each attachment from storage
                foreach ($ticket->attachments as $path) {
                    Storage::disk('public')->delete($path);
                }
            }
        });
    }

    public function reassign(User $reassignedBy, User $reassignedTo, string $reason): void
    {
        $previousAssignee = $this->assignee;
        
        // Update the ticket assignee
        $this->assigned_to_id = $reassignedTo->id;
        $this->save();
        
        // Record the reassignment in the comments
        $this->comments()->create([
            'content' => "Ticket reassigned from {$previousAssignee->name} to {$reassignedTo->name} by {$reassignedBy->name}. Reason: {$reason}",
            'created_by_id' => $reassignedBy->id,
            'user_id' => $reassignedBy->id,
            'is_system_generated' => true,
        ]);
    }

    public function surveys()
    {
        return $this->hasMany(\App\Models\ClientSatisfactionSurvey::class);
    }

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->timezone('Asia/Manila')->format('Y-m-d H:i:s');
    }

}