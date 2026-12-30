<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicProgram extends Model
{
    use HasFactory;

    public const LEVELS = [
        'k12' => 'K-12 / School Level',
        'intermediate' => 'Intermediate / Higher Secondary',
        'undergraduate' => 'Undergraduate (BS / BA)',
        'postgraduate' => 'Postgraduate (MS / MBA / PhD)',
        'diploma' => 'Diploma / Certification',
        'short_course' => 'Short Course / Coaching Batch',
    ];

    public const STATUSES = ['Active', 'Archived'];

    protected $fillable = [
        'school_id',
        'department_id',
        'program_code',
        'program_name',
        'level',
        'duration_terms',
        'total_credits',
        'status',
        'created_by',
    ];

    protected $casts = [
        'duration_terms' => 'integer',
        'total_credits' => 'integer',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }
}
