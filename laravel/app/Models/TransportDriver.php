<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransportDriver extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'user_id',
        'full_name',
        'phone',
        'license_no',
        'license_expiry',
        'status',
    ];

    protected $casts = [
        'license_expiry' => 'date',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(TransportVehicle::class, 'driver_id');
    }

    public function routes(): HasMany
    {
        return $this->hasMany(TransportRoute::class, 'driver_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
