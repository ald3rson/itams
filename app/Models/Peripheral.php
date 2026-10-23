<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Models\Type;
use App\Models\Brand;
use App\Models\Osystem;
use App\Models\Scapacity;
use App\Models\Rcapacity;
use App\Models\Processor;
use App\Models\Service;
use App\Models\Issp;
use Illuminate\Support\Str;

class Peripheral extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'type_id',
        'sn',
        'brand_id',
        'service_unit',
        'osystem_id',
        'processor_id',
        'scapacity_id',
        'rcapacity_id',
        'created_by',
        'qr_code',
        'computer_name',
        'endpoint_protection',
        'remarks',
        'token',
        'ip_config',
        'domain', // Added domain field
        'year_acquired',
        'patch',
    ];
    
    protected $casts = [
        'service_unit' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(Type::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function osystem(): BelongsTo
    {
        return $this->belongsTo(Osystem::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(Processor::class);
    }

    public function scapacity(): BelongsTo
    {
        return $this->belongsTo(Scapacity::class);
    }

    public function rcapacity(): BelongsTo
    {
        return $this->belongsTo(Rcapacity::class);
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($peripheral) {
            if (empty($peripheral->sn)) {
                $peripheral->sn = 'NO-SN-' . Str::random(8);
            }
            // Generate token
            $peripheral->token = Str::random(32);
            // Set default values for fields if they're not set
            if (!$peripheral->osystem_id) {
                $peripheral->osystem_id = static::getNoneOptionId('Osystem');
            }
            if (!$peripheral->processor_id) {
                $peripheral->processor_id = static::getNoneOptionId('Processor');
            }
            if (!$peripheral->scapacity_id) {
                $peripheral->scapacity_id = static::getNoneOptionId('Scapacity');
            }
            if (!$peripheral->rcapacity_id) {
                $peripheral->rcapacity_id = static::getNoneOptionId('Rcapacity');
            }
        });
    }

    public function getSnAttribute($value)
    {
        return $value ?? 'NO-SN';
    }

    private static function getNoneOptionId($model): int
    {
        $modelClass = "App\\Models\\$model";
        $noneOption = $modelClass::firstOrCreate(['name' => 'None']);
        return $noneOption->id;
    }

    public function getRouteKeyName()
    {
        return 'token';
    }

    public function scopeWithFullDetails($query)
    {
        return $query->with([
            'type',
            'brand',
            'osystem',
            'processor',
            'scapacity',
            'rcapacity'
        ]);
    }

    public function editRequests()
    {
        return $this->hasMany(PeripheralEditRequest::class);
    }

    public function pendingEditRequests()
    {
        return $this->hasMany(PeripheralEditRequest::class)->where('status', 'pending');
    }

    public function issp(): BelongsTo
    {
        return $this->belongsTo(Issp::class);
    }
}