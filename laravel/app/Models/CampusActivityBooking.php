<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CampusActivityBooking extends Model
{
    protected $fillable=['school_id','session_id','student_id','status','cancelled_at'];
    protected $casts=['cancelled_at'=>'datetime'];
    public function session(){return $this->belongsTo(CampusActivitySession::class,'session_id');}
    public function student(){return $this->belongsTo(Student::class);}
}
