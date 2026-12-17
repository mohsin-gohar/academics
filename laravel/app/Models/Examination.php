<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examination extends Model
{
    use BelongsToSchool;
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
    ];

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

    public function grades(): HasMany
    {
        // The grades table uses exam_id, not examination_id.
        return $this->hasMany(Grade::class, 'exam_id');
    }

    public function results(): HasMany
    {
        // The results table uses exam_id, not examination_id.
        return $this->hasMany(Result::class, 'exam_id');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'Scheduled');
    }
}
