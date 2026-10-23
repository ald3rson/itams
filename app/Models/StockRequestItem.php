<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockRequestItem extends Model
{
    protected $fillable = [
        'stock_request_id',
        'stock_id',
        'serial_number_id',
        'peripheral_id',
        'quantity'
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function stockRequest(): BelongsTo
    {
        return $this->belongsTo(StockRequest::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function peripheral(): BelongsTo
    {
        return $this->belongsTo(Peripheral::class);
    }

    public function serialNumber(): BelongsTo
    {
        return $this->belongsTo(StockSerialNumber::class, 'serial_number_id');
    }

    public function getItemDetailsAttribute(): string
    {
        $details = $this->stock->name . ' (Qty: ' . $this->quantity . ')';
        if ($this->peripheral) {
            $details .= ' - SN: ' . $this->peripheral->sn;
        }
        return $details;
    }

    public function validateQuantity(): bool
    {
        if (!$this->stock) {
            return false;
        }
        return $this->quantity > 0 && $this->quantity <= $this->stock->quantity;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($item) {
            if ($item->quantity < 1) {
                throw new \Exception('Quantity must be greater than zero');
            }
        });

        // Release serial number when item is deleted
        static::deleting(function ($item) {
            if ($item->serial_number_id) {
                \App\Models\StockSerialNumber::where('id', $item->serial_number_id)
                    ->update(['is_used' => false]);
            }
        });
    }
}