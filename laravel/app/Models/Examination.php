<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examination extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'class_id',
        'subject_id',
        'exam_date',
        'title',
        'max_marks',
        'status',
        'created_by',
        'roster_frozen_at',
        'academic_term_id',
        'publication_policy',
    ];

    protected $casts = ['publication_policy' => 'array'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'exam_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'exam_id');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'Scheduled');
    }
}
