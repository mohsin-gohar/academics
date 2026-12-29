<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AdmissionFollowupNote extends Model
{
    protected $fillable=['school_id','followup_id','actor_id','event','note'];
}
