<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CourseLearningResource extends Model
{
    protected $fillable=['school_id','course_id','created_by','title','kind','content','is_active'];
    protected $casts=['is_active'=>'boolean'];
}
