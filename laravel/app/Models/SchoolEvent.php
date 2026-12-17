<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolEvent extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'title',
        'event_type',
        'description',
        'event_date',
        'end_date',
        'is_holiday',
        'status',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'date',
        'end_date' => 'date',
        'is_holiday' => 'boolean',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('event_date', '>=', today())
            ->where('status', '!=', 'Cancelled');
    }

    public const TYPES = ['Function', 'Holiday', 'Exam', 'Meeting', 'Other'];
    public const STATUSES = ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'];
}
