<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportRoute extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'route_name',
        'start_point',
        'end_point',
        'vehicle_id',
        'driver_id',
        'fee_amount',
    ];

    protected $casts = [
        'fee_amount' => 'decimal:2',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(TransportVehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(TransportDriver::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TransportStop::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(TransportAllocation::class);
    }

    public function activeAllocationCount(): int
    {
        return $this->allocations()->where('status', 'active')->count();
    }
}
