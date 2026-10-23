<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaSettings extends Model
{
    protected $fillable = [
        'auto_assign_sla',
        'send_sla_notifications',
        'notification_threshold_hours',
        'exclude_weekends',
        'exclude_holidays',
        'use_business_hours',
        'business_start_time',
        'business_end_time',
        'business_days',
    ];

    protected $casts = [
        'auto_assign_sla' => 'boolean',
        'send_sla_notifications' => 'boolean',
        'exclude_weekends' => 'boolean',
        'exclude_holidays' => 'boolean',
        'use_business_hours' => 'boolean',
        'business_days' => 'array',
    ];
    
    // Add mutators to ensure boolean values
    public function setAutoAssignSlaAttribute($value)
    {
        $this->attributes['auto_assign_sla'] = $value ?? false;
    }
    
    public function setSendSlaNotificationsAttribute($value)
    {
        $this->attributes['send_sla_notifications'] = $value ?? false;
    }
    
    public function setExcludeWeekendsAttribute($value)
    {
        $this->attributes['exclude_weekends'] = $value ?? false;
    }
    
    public function setExcludeHolidaysAttribute($value)
    {
        $this->attributes['exclude_holidays'] = $value ?? false;
    }
    
    public function setUseBusinessHoursAttribute($value)
    {
        $this->attributes['use_business_hours'] = $value ?? false;
    }
    
    public static function getSettings()
    {
        return static::firstOrCreate([], [
            'auto_assign_sla' => false,
            'send_sla_notifications' => false,
            'notification_threshold_hours' => 1,
            'exclude_weekends' => false,
            'exclude_holidays' => false,
            'use_business_hours' => false,
            'business_start_time' => '08:00:00',
            'business_end_time' => '17:00:00',
            'business_days' => [1, 2, 3, 4, 5],
        ]);
    }
}