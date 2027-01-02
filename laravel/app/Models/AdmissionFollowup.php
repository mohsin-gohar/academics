<?php
namespace App\Models;

use Illuminate\Database\Eloquent\{Builder, Model};

final class AdmissionFollowup extends Model
{
    public const OPEN_STATUSES=['open','contacted','waiting'];
    public const OWNER_ROLES=['school_admin','admin','principal'];
    public const STATUSES=['open','contacted','waiting','closed','converted'];
    protected $fillable=['school_id','contact_message_id','application_id','created_by','owner_id','contact_name','contact_email','contact_phone','interest','source','status','next_followup_on'];
    protected $casts=['next_followup_on'=>'date'];
    public function owner(){return $this->belongsTo(User::class,'owner_id');}
    public function scopeNeedsAssignment(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES)
            ->whereDoesntHave('owner', fn (Builder $q) => $q
                ->whereColumn('users.school_id', 'admission_followups.school_id')
                ->where('is_active', true)->whereIn('role', self::OWNER_ROLES));
    }

    public function hasAvailableOwner(): bool
    {
        return $this->owner && (int) $this->owner->school_id === (int) $this->school_id
            && $this->owner->is_active && in_array($this->owner->role, self::OWNER_ROLES, true);
    }

    public function application(){return $this->belongsTo(AdmissionApplication::class,'application_id');}
    public function notes(){return $this->hasMany(AdmissionFollowupNote::class,'followup_id');}
}
