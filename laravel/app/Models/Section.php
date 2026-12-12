<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_id',
        'section_code',
        'section_name',
        'capacity',
        'room',
        'schedule',
    ];

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
