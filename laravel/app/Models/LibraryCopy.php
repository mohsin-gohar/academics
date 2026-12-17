<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryCopy extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'book_id',
        'copy_code',
        'status',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class);
    }

    public function issues(): HasMany
    {
        // library_issues uses copy_id (not the Eloquent-default library_copy_id).
        return $this->hasMany(LibraryIssue::class, 'copy_id');
    }

    public function activeIssue()
    {
        return $this->hasOne(LibraryIssue::class, 'copy_id')->where('status', 'active');
    }

    public const STATUSES = ['available', 'issued', 'lost', 'damaged'];
}
