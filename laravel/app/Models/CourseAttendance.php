<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseAttendance extends Model
{
    use HasFactory;

    protected $table = 'course_attendance';

    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    protected $fillable = [
        'school_id',
        'course_id',
        'student_id',
        'session_date',
        'session_label',
        'status',
        'remarks',
        'marked_by',
    ];

    protected $casts = [
        'session_date' => 'date',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
