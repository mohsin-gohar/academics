<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportVehicle extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'registration_no',
        'model',
        'capacity',
        'driver_id',
        'status',
        'insurance_expiry',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'insurance_expiry' => 'date',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(TransportDriver::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(TransportRoute::class, 'vehicle_id');
    }

    public function fuelRecords(): HasMany
    {
        // The transport_fuel_records table uses vehicle_id.
        return $this->hasMany(TransportFuelRecord::class, 'vehicle_id');
    }

    public function maintenance(): HasMany
    {
        // The transport_maintenance table uses vehicle_id.
        return $this->hasMany(TransportMaintenance::class, 'vehicle_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
