<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientSatisfactionSurvey extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'ticket_id',
        'submitted_by_id',
        'technician_id',
        'is_auto_generated',
        'responsiveness',
        'reliability',
        'access_and_facilities',
        'communication',
        'costs',
        'integrity',
        'assurance',
        'outcome',
        'remarks',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'responsiveness' => 'integer',
        'reliability' => 'integer',
        'access_and_facilities' => 'integer',
        'communication' => 'integer', 
        'costs' => 'integer',
        'integrity' => 'integer',
        'assurance' => 'integer',
        'outcome' => 'integer',
        'is_auto_generated' => 'boolean',
    ];

    /**
     * Get the ticket that the survey is for.
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Get the user who submitted the survey.
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }
    
    /**
     * Get the technician who was evaluated.
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * Calculate the average score for service quality dimensions.
     */
    public function getAverageScore(): float
    {
        $dimensions = [
            $this->responsiveness,
            $this->reliability,
            $this->access_and_facilities,
            $this->communication,
            $this->integrity,
            $this->assurance,
            $this->outcome
        ];

        // If costs is not applicable (0), exclude it from average calculation
        if ($this->costs > 0) {
            $dimensions[] = $this->costs;
        }

        // Filter out any null values
        $dimensions = array_filter($dimensions, function($value) {
            return !is_null($value);
        });

        if (empty($dimensions)) {
            return 0;
        }

        return round(array_sum($dimensions) / count($dimensions), 2);
    }
}