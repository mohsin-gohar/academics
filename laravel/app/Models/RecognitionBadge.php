<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class RecognitionBadge extends Model
{
    protected $fillable=['school_id','created_by','name','kind','criteria','points','is_active'];
    protected $casts=['points'=>'integer','is_active'=>'boolean'];
}
