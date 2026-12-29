<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CourseTopicDelivery extends Model
{
    protected $fillable=['school_id','course_topic_id','recorded_by','delivered_on','staff_summary'];
    protected $casts=['delivered_on'=>'date'];
}
