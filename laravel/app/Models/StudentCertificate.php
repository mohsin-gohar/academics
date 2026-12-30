<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentCertificate extends Model
{
    use HasFactory;

    public const TYPES = [
        'completion' => 'Course / Program Completion',
        'graduation' => 'Degree / Graduation Certificate',
        'merit' => 'Merit / Distinction Award',
        'character' => 'Character Certificate',
        'bonafide' => 'Bonafide / Enrollment Certificate',
        'transfer' => 'Transfer / Leaving Certificate',
    ];

    protected $fillable = [
        'school_id',
        'student_id',
        'program_id',
        'certificate_type',
        'certificate_number',
        'verification_code',
        'title',
        'description',
        'issue_date',
        'status',
        'revoked_reason',
        'revoked_at',
        'issued_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'revoked_at' => 'datetime',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(AcademicProgram::class, 'program_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
