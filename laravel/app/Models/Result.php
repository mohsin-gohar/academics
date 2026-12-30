<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'student_id',
        'exam_id',
        'total_marks',
        'grade',
        'rank',
        'comments',
        'published',
        'outcome_status',
    ];

    protected $casts = [
        'total_marks' => 'decimal:2',
        'rank' => 'integer',
        'published' => 'boolean',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class, 'exam_id');
    }
}
