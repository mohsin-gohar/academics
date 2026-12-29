<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionApplication extends Model
{
    public const STATUSES = ['submitted', 'under_review', 'accepted', 'rejected', 'withdrawn', 'enrolled'];
    public const TRANSITIONS = [
        'submitted' => ['under_review', 'withdrawn'],
        'under_review' => ['accepted', 'rejected', 'withdrawn'],
        'accepted' => ['withdrawn'],
    ];

    protected $fillable = ['school_id', 'created_by', 'student_id', 'applicant_name', 'applicant_email',
        'guardian_name', 'guardian_phone', 'class_interest', 'status', 'enrolled_on'];
    protected $casts = ['enrolled_on' => 'date'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function editable(): bool
    {
        return in_array($this->status, ['submitted', 'under_review'], true);
    }
}
