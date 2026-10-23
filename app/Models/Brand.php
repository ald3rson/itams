<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'created_by',
        'default_type_id',
        'default_processor_id',
        'default_scapacity_id',
        'default_rcapacity_id',
        'default_year_acquired',
        'default_patch',
        'default_osystem_id',
        'default_domain',
        'default_endpoint_protection',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function defaultType(): BelongsTo
    {
        return $this->belongsTo(Type::class, 'default_type_id');
    }

    public function defaultProcessor(): BelongsTo
    {
        return $this->belongsTo(Processor::class, 'default_processor_id');
    }

    public function defaultScapacity(): BelongsTo
    {
        return $this->belongsTo(Scapacity::class, 'default_scapacity_id');
    }

    public function defaultRcapacity(): BelongsTo
    {
        return $this->belongsTo(Rcapacity::class, 'default_rcapacity_id');
    }

    public function defaultOsystem(): BelongsTo
    {
        return $this->belongsTo(Osystem::class, 'default_osystem_id');
    }
}