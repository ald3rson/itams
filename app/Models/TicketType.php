<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    use HasFactory;
    
    protected $fillable = ['name', 'color', 'description', 'order'];
    
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
    
    public function categories(): HasMany
    {
        return $this->hasMany(TicketCategory::class, 'ticket_type_id');
    }
}