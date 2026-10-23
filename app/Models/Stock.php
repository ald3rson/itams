<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Stock extends Model
{
    use HasFactory;

    // Define stock threshold constants
    const LOW_STOCK_THRESHOLD = 10;   // Warning level for low stock
    const HIGH_STOCK_THRESHOLD = 100; // Level considered as high stock

    protected $fillable = [
        'stock_number',
        'name',
        'category',
        'color',
        'quantity',
        'description',
        'unit_cost',
        'division'
    ];

    // Add these new attributes to be available when accessing the model
    protected $appends = ['stock_status', 'stock_level_message'];

    public function requests()
    {
        return $this->hasMany(StockRequest::class);
    }

    // Enhanced deductStock method with stock level checking
    public function deductStock($quantity)
    {
        if ($this->quantity >= $quantity) {
            $this->decrement('quantity', $quantity);
            
            // Check if this deduction brought us to a low stock level
            if ($this->fresh()->isLowStock()) {
                // You could trigger notifications or logging here
                return ['success' => true, 'warning' => 'Stock is now at a low level'];
            }
            return ['success' => true];
        }
        return ['success' => false, 'error' => 'Insufficient stock'];
    }

    // Method to check if stock is low
    public function isLowStock(): bool
    {
        return $this->quantity <= self::LOW_STOCK_THRESHOLD;
    }

    // Method to check if stock is high
    public function isHighStock(): bool
    {
        return $this->quantity >= self::HIGH_STOCK_THRESHOLD;
    }

    // Method to get remaining stock after a potential deduction
    public function getRemainingStock($requestedQuantity): int
    {
        return max(0, $this->quantity - $requestedQuantity);
    }

    // Accessor to get stock status
    public function getStockStatusAttribute(): string
    {
        if ($this->isLowStock()) {
            return 'low';
        } elseif ($this->isHighStock()) {
            return 'high';
        }
        return 'normal';
    }

    // Accessor to get a human-readable stock level message
    public function getStockLevelMessageAttribute(): string
    {
        return match($this->stock_status) {
            'low' => "Low stock alert! Only {$this->quantity} units remaining",
            'high' => "Healthy stock level: {$this->quantity} units available",
            default => "{$this->quantity} units in stock"
        };
    }

    // Your existing boot method
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($stock) {
            $stock->stock_number = static::generateStockNumber($stock->division);
        });
    }

    // Your existing generateStockNumber method
    public static function generateStockNumber($division)
    {
        $year = now()->year;
        $lastStock = static::where('division', $division)
            ->where('stock_number', 'like', "{$division}-{$year}-%")
            ->orderBy('stock_number', 'desc')
            ->first();

        if ($lastStock) {
            $lastNumber = (int) substr($lastStock->stock_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf('%s-%s-%04d', $division, $year, $newNumber);
    }

    // In Stock.php model
    public function stockRequestItems()
    {
        return $this->hasMany(StockRequestItem::class);
    }

    public function serialNumbers()
    {
        return $this->hasMany(StockSerialNumber::class);
    }

    public function availableSerialNumbers()
    {
        return $this->hasMany(StockSerialNumber::class)->where('is_used', false);
    }
}