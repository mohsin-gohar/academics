<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CampusTarget extends Model
{
    protected $fillable=['school_id','updated_by','month_start','metric','target'];
    protected $casts=['month_start'=>'date','target'=>'decimal:2'];
}
