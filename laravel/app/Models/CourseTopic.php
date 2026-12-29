<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CourseTopic extends Model
{
    protected $fillable=['school_id','course_id','created_by','position','title','objectives','status'];
    public function delivery(){return $this->hasOne(CourseTopicDelivery::class,'course_topic_id');}
    public function course(){return $this->belongsTo(Course::class);}
}
