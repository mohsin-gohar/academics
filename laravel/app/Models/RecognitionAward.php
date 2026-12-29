<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class RecognitionAward extends Model
{
    protected $fillable=['school_id','badge_id','student_id','awarded_by','period_start','points','badge_name','kind','revoked_at'];
    protected $casts=['period_start'=>'date','points'=>'integer','revoked_at'=>'datetime'];
    public function student(){return $this->belongsTo(Student::class);}
}
