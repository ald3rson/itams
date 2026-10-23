<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeripheralEditRequest extends Model
{
    protected $fillable = [
        'peripheral_id', 'requested_by', 'field_name', 
        'old_value', 'new_value', 'status', 'rejection_reason'
    ];

    public function peripheral()
    {
        return $this->belongsTo(Peripheral::class);
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approve()
    {
        $this->update(['status' => 'approved']);
        $this->peripheral->update([$this->field_name => $this->new_value]);
    }

    public function reject($reason)
    {
        $this->update(['status' => 'rejected', 'rejection_reason' => $reason]);
    }
}