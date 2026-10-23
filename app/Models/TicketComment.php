<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketComment extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'ticket_id', 
        'content', 
        'is_private',
        'is_system_generated',
        'created_by_id'  // This should replace 'user_id' to match your Ticket model
    ];
    
    protected $casts = [
        'is_private' => 'boolean',
        'is_system_generated' => 'boolean',
    ];
    
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
    
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}