<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Enums\RelationType;

class SupportRequest extends Model
{
   use HasFactory;
   
   protected $fillable = [
       'control_number',
       'service_id',
       'peripheral_id',
       'peripheral_ids',
       'accessories',
       'date',
       'purpose',
       'time_duration',
       'location_of_activity',
       'request_type',
       'date_released',
       'released_by_id',
       'received_by_id',
       'date_returned',
       'returned_by_id',
       'return_received_by_id',
       'equipment_status',
       'created_by',
       'admin_updated_by'
   ];

   protected $casts = [
       'date' => 'date',
       'date_released' => 'date',
       'date_returned' => 'date',
   ];

   public function peripherals(): BelongsToMany
   {
       return $this->belongsToMany(Peripheral::class, 'peripheral_support_request')
           ->withTimestamps();
   }

   public function service(): BelongsTo
   {
       return $this->belongsTo(Service::class, 'service_id');
   }

   public function peripheral(): BelongsTo
   {
       return $this->belongsTo(Peripheral::class, 'peripheral_id');
   }

   public function createdBy(): BelongsTo
   {
       return $this->belongsTo(User::class, 'created_by');
   }

   public function releasedBy(): BelongsTo
   {
       return $this->belongsTo(User::class, 'released_by_id');
   }

   public function receivedBy(): BelongsTo
   {
       return $this->belongsTo(User::class, 'received_by_id');
   }

   public function returnedBy(): BelongsTo
   {
       return $this->belongsTo(User::class, 'returned_by_id');
   }

   public function returnReceivedBy(): BelongsTo
   {
       return $this->belongsTo(User::class, 'return_received_by_id');
   }

   protected static function boot()
   {
       parent::boot();
       
       static::creating(function ($request) {
           $request->date = now();
           $request->created_by = auth()->id();

        if (auth()->user()->hasRole('panel_user')) {
                $request->equipment_status = 'PENDING';
            }

        if (auth()->user()->hasRole('panel_user')) {
            $request->received_by_id = auth()->id();
        }
        

           $user = User::find(auth()->id());
           $division = $user->division ?? 'DIV';
           $year = date('Y');
           
           $lastRecord = static::where('control_number', 'like', "%-{$year}-%")
            ->orderBy('id', 'desc')
            ->first();
               
           $sequence = (!$lastRecord || (date('m-d') === '01-01')) ? 1 : ((int) substr($lastRecord->control_number, -5) + 1);
           $request->control_number = sprintf('%s-%s-%05d', $division, $year, $sequence);
       });

       static::updating(function ($request) {
        // if ($request->isDirty('date_released') && $request->date_released !== null) {
        //     $request->equipment_status = 'IN USE';
        // }
        
        if ($request->isDirty('date_returned') && $request->date_returned !== null) {
            // Status will be set manually by admin when equipment is returned
            $request->admin_updated_by = auth()->id();
        }
    });
       
       
       static::created(function ($request) {
           if (!empty($request->peripheral_id)) {
               $peripheralIds = is_array($request->peripheral_id)
                   ? $request->peripheral_id
                   : [$request->peripheral_id];
                   
               $request->peripherals()->sync($peripheralIds);
           }
       });
   
       static::deleting(function ($request) {
           $mainService = Service::find($request->service_id);
           if ($mainService) {
               Service::where('created_at', $mainService->created_at)
                   ->where('relation_type', RelationType::SUPPORT_REQUEST)
                   ->delete();
           }
       });
   }
}