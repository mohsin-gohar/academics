<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'category_id',
        'author_id',
        'title',
        'isbn',
        'publisher',
        'published_year',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LibraryCategory::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(LibraryAuthor::class);
    }

    public function copies(): HasMany
    {
        // The library_copies table uses book_id, not library_book_id.
        return $this->hasMany(LibraryCopy::class, 'book_id');
    }
}
