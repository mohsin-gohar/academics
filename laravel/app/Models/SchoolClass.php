<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $table = 'classes';

    protected $fillable = [
        'school_id',
        'class_code',
        'class_name',
        'description',
        'capacity',
        'room',
        'status',
        'created_by',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sections(): HasMany
    {
        // The sections table uses class_id, not the convention-derived
        // school_class_id, so the foreign key must be declared explicitly.
        return $this->hasMany(Section::class, 'class_id');
    }

    public function examinations(): HasMany
    {
        // The examinations table uses class_id, not school_class_id.
        return $this->hasMany(Examination::class, 'class_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }
}
