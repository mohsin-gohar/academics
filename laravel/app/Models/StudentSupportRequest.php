<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class StudentSupportRequest extends Model
{
    protected $fillable=['school_id','student_id','submitted_by','assigned_to','category','subject','description','status','staff_response','resolved_at'];
    protected $casts=['resolved_at'=>'datetime'];
    public function student(){return $this->belongsTo(Student::class);}
    public function owner(){return $this->belongsTo(User::class,'assigned_to');}
}
