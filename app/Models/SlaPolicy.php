<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SlaPolicy extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'ticket_priority_id',
        'response_time_hours',
        'resolution_time_hours',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function priority(): BelongsTo
    {
        return $this->belongsTo(TicketPriority::class, 'ticket_priority_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function calculateResponseDeadline(\DateTime $startTime): \DateTime
    {
        return (clone $startTime)->modify("+{$this->response_time_hours} hours");
    }

    public function calculateResolutionDeadline(\DateTime $startTime): \DateTime
    {
        return (clone $startTime)->modify("+{$this->resolution_time_hours} hours");
    }
}