<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_name',
        'school_code',
        'institution_type',
        'currency_code',
        'grading_mode',
        'attendance_mode',
        'certificate_verification_public',
        'subdomain',
        'school_email',
        'school_phone',
        'school_address',
        'motto',
        'website',
        'primary_color',
        'secondary_color',
        'owner_name',
        'status',
        'plan',
        'subscription_plan',
        'trial_ends_at',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'trial_ends_at' => 'datetime',
        'certificate_verification_public' => 'boolean',
    ];

    public function profileLabels(): array
    {
        return \App\Services\InstitutionProfile::labels($this);
    }

    public function currencyCode(): string
    {
        return \App\Services\InstitutionProfile::currency($this);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function adminUser(): HasOne
    {
        return $this->hasOne(User::class)->whereIn('role', ['super_admin', 'school_admin', 'admin']);
    }

    /**
     * Is this school currently accessible (active, not suspended/expired trial)?
     */
    public function isAccessible(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->status === 'suspended' || $this->status === 'disabled') {
            return false;
        }
        if ($this->status === 'trial' && $this->trial_ends_at && $this->trial_ends_at->isPast()) {
            return false;
        }
        return true;
    }

    public function scopeAccessible($query)
    {
        return $query->where('is_active', true)->whereNotIn('status', ['suspended','disabled'])
            ->where(fn ($q) => $q->where('status','!=','trial')->orWhereNull('trial_ends_at')->orWhere('trial_ends_at','>=',now()));
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SchoolSubscription::class);
    }
}
