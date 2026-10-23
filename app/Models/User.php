<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Filament\Models\Contracts\FilamentUser;
use Spatie\Permission\Traits\HasRoles;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketEscalation;
use Filament\Panel;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, Notifiable, HasPanelShield;

    protected $fillable = [
        'name',
        'email',
        'password',
        'roles',
        'bureau',
        'division',
        'section',
        'position',
        'created_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Encrypt/decrypt the name attribute
    protected function name(): Attribute
    {
        return Attribute::make(
            get: function (?string $value) {
                if (!$value) return null;
                
                try {
                    // Check if it's already decrypted (for safety)
                    if (strlen($value) < 100) {
                        // Likely already decrypted (encrypted strings are much longer)
                        return $value;
                    }
                    return Crypt::decryptString($value);
                } catch (\Exception $e) {
                    // If decryption fails, return the original value
                    return $value;
                }
            },
            set: function (?string $value) {
                if (!$value) return null;
                
                try {
                    // Check if it's already encrypted
                    Crypt::decryptString($value);
                    return $value; // Already encrypted
                } catch (\Exception $e) {
                    // Not encrypted, so encrypt it
                    return Crypt::encryptString($value);
                }
            },
        );
    }

    // Scope for name search (decrypt and compare)
    public function scopeSearchByName($query, $searchTerm)
    {
        if (empty($searchTerm)) {
            return $query;
        }

        // For searches, we need to decrypt and compare
        // Get all users in chunks to avoid memory issues with large datasets
        $userIds = collect();
        
        static::select('id', 'name')->chunk(100, function ($users) use ($searchTerm, &$userIds) {
            $matchingIds = $users->filter(function ($user) use ($searchTerm) {
                try {
                    $decryptedName = $user->name; // This will use the accessor to decrypt
                    return stripos($decryptedName, $searchTerm) !== false;
                } catch (\Exception $e) {
                    // Handle decryption errors gracefully
                    return false;
                }
            })->pluck('id');
            
            $userIds = $userIds->merge($matchingIds);
        });

        return $query->whereIn('id', $userIds->toArray());
    }

    protected static function boot()
    {
        parent::boot();
        
        static::saving(function (Model $user) {
            $existingUser = static::where('email', $user->email)
                ->where('id', '!=', $user->id)
                ->first();
            
            if ($existingUser) {
                throw new \Illuminate\Validation\ValidationException(validator([], []), [
                    'email' => ['The email has already been taken.'],
                ]);
            }
        });
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'owner_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return true; // Or add your custom logic here
    }

    // Tickets created by this user
    public function createdTickets()
    {
        return $this->hasMany(Ticket::class, 'created_by_id');
    }

    // Tickets assigned to this user
    public function assignedTickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to_id');
    }

    // Ticket comments made by this user
    public function ticketComments()
    {
        return $this->hasMany(TicketComment::class);
    }

    // Ticket escalations initiated by this user
    public function initiatedEscalations()
    {
        return $this->hasMany(TicketEscalation::class, 'escalated_by_id');
    }

    // Ticket escalations assigned to this user
    public function receivedEscalations()
    {
        return $this->hasMany(TicketEscalation::class, 'escalated_to_id');
    }

    /**
     * Get the surveys where this user was evaluated.
     */
    public function evaluationSurveys()
    {
        return $this->hasMany(\App\Models\ClientSatisfactionSurvey::class, 'technician_id');
    }

    public function submittedSurveys()
    {
        return $this->hasMany(\App\Models\ClientSatisfactionSurvey::class, 'submitted_by_id');
    }
}