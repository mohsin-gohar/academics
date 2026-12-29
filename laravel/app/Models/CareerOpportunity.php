<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CareerOpportunity extends Model
{
    protected $fillable=['school_id','created_by','title','organization','location','description','deadline','status'];
    protected $casts=['deadline'=>'date'];
    public function applications(){return $this->hasMany(CareerApplication::class,'opportunity_id');}
}
