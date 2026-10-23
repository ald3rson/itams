<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Issp extends Model
{
    protected $fillable = [
        'name',
        'description',
        'year',
        'created_by',
    ];

    protected $casts = [
        'year' => 'integer',
    ];

    public function peripherals(): HasMany
    {
        return $this->hasMany(Peripheral::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}