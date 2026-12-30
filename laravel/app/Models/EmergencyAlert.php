<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EmergencyAlert extends Model
{
    public const TYPES = ['Emergency Closure', 'Severe Weather', 'Administrative Off', 'General Alert'];
    public const AUDIENCES = ['all', 'student', 'parent', 'staff'];

    protected $fillable = ['school_id', 'title', 'message', 'alert_type', 'audience', 'effective_date',
        'end_date', 'is_active', 'created_by', 'updated_by', 'revoked_at'];

    protected $casts = ['effective_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean', 'revoked_at' => 'datetime'];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->school_id || ! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        $audiences = ['all'];
        if ($user->isStudent()) {
            $audiences[] = 'student';
        } elseif ($user->isParent()) {
            $audiences[] = 'parent';
        } elseif ($user->isStaff()) {
            $audiences[] = 'staff';
        }

        $date = today()->toDateString();
        return $query->where('school_id', $user->school_id)->where('is_active', true)
            ->whereNull('revoked_at')->whereIn('audience', $audiences)
            ->whereDate('effective_date', '<=', $date)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $date));
    }
}
