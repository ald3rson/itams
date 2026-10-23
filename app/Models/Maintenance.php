<?php

// app/Models/Maintenance.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Maintenance extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'location',
        'activity_type',
        'issues_found',
        'actions_taken',
        'status',
        'created_by'
    ];

    protected $casts = [
        'date' => 'datetime',
        'activity_type' => 'array',
    ];

    public const ACTIVITY_TYPES = [
        'visual_inspection' => 'Visual Inspection',
        'electrical_inspection' => 'Electrical Inspection',
        'functional_testing' => 'Functional Testing',
        'cleaning' => 'Cleaning',
        'others' => 'Others'
    ];

    public const LOCATIONS = [
        'gym' => 'GYM',
        'main_gate' => 'Main Gate',
        'doe_avr' => 'DOE AVR',
        'osec_big_conference' => 'OSEC Big Conference',
    ];

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}