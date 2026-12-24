<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'teacher_id',
        'course_id',
        'day_of_week',
        'start_time',
        'end_time',
        'room',
        'student_ids',
        'status',
        'effective_from',
        'effective_until',
    ];

    protected $casts = ['effective_from' => 'date', 'effective_until' => 'date'];

    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function startLabel(): string
    {
        return \Illuminate\Support\Carbon::parse($this->start_time)->format('H:i');
    }

    public function endLabel(): string
    {
        return \Illuminate\Support\Carbon::parse($this->end_time)->format('H:i');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }
}
