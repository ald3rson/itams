<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Models\Peripheral;
use App\Enums\RelationType;

class Service extends Model
{
    use HasFactory;

    protected $casts = [
        'relation_type' => RelationType::class,
        'hardware_checks' => 'array',
        'software_checks' => 'array',
        'rts_image' => 'array',
    ];

    protected $fillable = [
        'created_by', 
        'relation_type', 
        'peripheral_id', 
        'owner_id', 
        'admin_updated_by', 
        'hardware_checks',
        'software_checks',
        'system_health',
        'rts_image',
        'rts_reason',
        'rts_status',
        'assignee_id', 

    ];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function peripheral(): BelongsTo
    {
        return $this->belongsTo(Peripheral::class);
    }

    public function newOwner()
    {
        return $this->belongsTo(User::class, 'new_owner_id');
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($service) {
            $latestService = static::latest()->first();
            $year = date('Y');
            
            if ($latestService) {
                $latestJobOrderNo = $latestService->job_order_no;
                $latestNumber = intval(substr($latestJobOrderNo, -5));
                $nextNumber = $latestNumber + 1;
            } else {
                $nextNumber = 1;
            }

            $service->job_order_no = $year . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });
    } 
       
    public static function getPendingTransfersCount()
    {
        $query = static::where('relation_type', RelationType::TRANSFER)
                       ->where('transfer_status', 'pending');
    
        if (!auth()->user()->hasRole('super_admin')) {
            $query->where('new_owner_id', auth()->id());
        }
    
        return $query->count();
    }
    public function getRtsImageUrlsAttribute()
    {
        $images = $this->rts_image;
        
        if (empty($images)) {
            return [];
        }
        
        return collect($images)->map(function ($path) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        })->toArray();
    }
}
