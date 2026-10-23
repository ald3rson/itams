<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PMSSchedule extends Model
{
    protected $table = 'pms_schedules';
    
    protected $fillable = [
        'bureau',
        'start_date',
        'end_date',
        'year'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'year' => 'integer',
    ];
}