<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'copy_id',
        'member_user_id',
        'issued_by',
        'issued_at',
        'due_date',
        'returned_at',
        'status',
        'fine_amount',
        'fine_paid',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'due_date' => 'date',
        'returned_at' => 'datetime',
        'fine_amount' => 'decimal:2',
        'fine_paid' => 'boolean',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(LibraryCopy::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_user_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public const STATUSES = ['active', 'returned', 'lost'];
}
