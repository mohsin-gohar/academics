<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CareerProfile extends Model
{
    protected $fillable=['school_id','student_id','headline','skills','education','projects','experience'];
}
