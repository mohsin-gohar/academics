<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CareerApplication extends Model
{
    protected $fillable=['school_id','opportunity_id','student_id','profile_snapshot','cover_note','status'];
    protected $casts=['profile_snapshot'=>'array'];
    public function opportunity(){return $this->belongsTo(CareerOpportunity::class);}
    public function student(){return $this->belongsTo(Student::class);}
}
