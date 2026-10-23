<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;

class StockRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_number',
        'received_by',
        'released_by',
        'date_released',
        'status',
        'remarks'
    ];

    protected $casts = [
        'date_released' => 'date'
    ];

    public function items()
    {
        return $this->hasMany(StockRequestItem::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function releaser()
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($request) {
            // Get the authenticated user's division
            $user = Auth::user();
            
            // If we have a user and their division, use it
            // Otherwise, try to get the division from the releaser
            if ($user && $user->division) {
                $division = $user->division;
            } else {
                // Try to get division from the releaser if set
                $releaserId = $request->released_by ?? request()->input('released_by');
                if ($releaserId) {
                    $releaser = User::find($releaserId);
                    $division = $releaser?->division ?? 'ISD';
                } else {
                    $division = 'ISD'; // Default fallback
                }
            }

            // Generate and set the request number
            $request->request_number = static::generateRequestNumber($division);
        });

        // Handle inventory changes when a request is created
        static::created(function ($request) {
            if ($request->status === 'approved') {
                self::processStockDeduction($request);
            }
        });

        // Handle status changes during updates
        static::updating(function ($request) {
            $originalStatus = $request->getOriginal('status');
            $newStatus = $request->status;

            if ($originalStatus !== 'approved' && $newStatus === 'approved') {
                self::processStockDeduction($request);
            } elseif ($originalStatus === 'approved' && $newStatus !== 'approved') {
                self::processStockReturn($request);
            }
        });
    }

    private static function processStockDeduction($request)
    {
        foreach ($request->items as $item) {
            if ($item->stock_id) {
                $stock = $item->stock;
                if ($stock->quantity < $item->quantity) {
                    throw new \Exception("Insufficient quantity for {$stock->name}. Available: {$stock->quantity}, Requested: {$item->quantity}");
                }
                $stock->decrement('quantity', $item->quantity);
            }
        }
    }

    private static function processStockReturn($request)
    {
        foreach ($request->items as $item) {
            if ($item->stock_id) {
                $item->stock->increment('quantity', $item->quantity);
            }
        }
    }

    public static function generateRequestNumber($division)
    {
        $year = now()->year;
        $prefix = "REQ-{$division}-{$year}";
        
        $lastRequest = static::where('request_number', 'like', "{$prefix}-%")
            ->orderBy('request_number', 'desc')
            ->first();

        if ($lastRequest) {
            $lastNumber = (int) substr($lastRequest->request_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf('%s-%04d', $prefix, $newNumber);
    }

    // Helper methods for checking request status
    public function canBeEdited()
    {
        return $this->status === 'pending';
    }

    public function getItemsSummary()
    {
        return $this->items->map(function ($item) {
            $stockName = $item->stock->name ?? 'Unknown Item';
            $quantity = $item->quantity;
            $printerInfo = $item->peripheral ? " (Printer: {$item->peripheral->sn})" : '';
            
            return "{$stockName} x {$quantity}{$printerInfo}";
        })->join(', ');
    }
}