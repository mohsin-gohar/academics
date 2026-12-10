<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmergencyAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'message',
        'alert_type',
        'effective_date',
        'end_date',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isActiveNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->effective_date && $this->effective_date->isFuture()) {
            return false;
        }
        if ($this->end_date && $this->end_date->isPast()) {
            return false;
        }
        return true;
    }

    public const TYPES = ['Emergency Closure', 'Severe Weather', 'Administrative Off', 'General Alert'];
}
