<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AdmissionFollowup extends Model
{
    public const OPEN_STATUSES=['open','contacted','waiting'];
    public const STATUSES=['open','contacted','waiting','closed','converted'];
    protected $fillable=['school_id','contact_message_id','application_id','created_by','owner_id','contact_name','contact_email','contact_phone','interest','source','status','next_followup_on'];
    protected $casts=['next_followup_on'=>'date'];
    public function owner(){return $this->belongsTo(User::class,'owner_id');}
    public function application(){return $this->belongsTo(AdmissionApplication::class,'application_id');}
    public function notes(){return $this->hasMany(AdmissionFollowupNote::class,'followup_id');}
}
