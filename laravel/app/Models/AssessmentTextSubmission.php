<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentTextSubmission extends Model
{
    protected $fillable = ['school_id','assessment_id','student_id','answer','submitted_at','released_at'];
    protected $casts = ['submitted_at'=>'datetime','released_at'=>'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
