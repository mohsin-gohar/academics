<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'title',
        'event_type',
        'description',
        'event_date',
        'end_date',
        'is_holiday',
        'is_public',
        'status',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'date',
        'end_date' => 'date',
        'is_holiday' => 'boolean',
        'is_public' => 'boolean',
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
        $today = today()->toDateString();
        return $query->where('status', '!=', 'Cancelled')
            ->where(fn ($q) => $q->whereDate('event_date', '>=', $today)
                ->orWhere(fn ($m) => $m->whereNotNull('end_date')->whereDate('end_date', '>=', $today)));
    }

    public const TYPES = ['Function', 'Holiday', 'Exam', 'Meeting', 'Other'];
    public const STATUSES = ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'];
}
