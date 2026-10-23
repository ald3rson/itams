<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketCategory extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name', 
        'icon',
        'ticket_type_id' // Add this field
    ];
    
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'ticket_category_id');
    }
    
    public function subcategories(): HasMany
    {
        return $this->hasMany(TicketSubcategory::class, 'ticket_category_id');
    }
    
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class, 'ticket_type_id');
    }
}