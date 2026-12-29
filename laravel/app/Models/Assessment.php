<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'course_id',
        'title',
        'assessment_type',
        'max_marks',
        'weight',
        'due_date',
        'description',
        'created_by',
        'accepts_text_submissions',
    ];

    protected $casts = [
        'max_marks' => 'decimal:2',
        'weight' => 'decimal:2',
        'due_date' => 'date',
        'accepts_text_submissions' => 'boolean',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function textSubmissions(): HasMany
    {
        return $this->hasMany(AssessmentTextSubmission::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(StudentMark::class);
    }
}
