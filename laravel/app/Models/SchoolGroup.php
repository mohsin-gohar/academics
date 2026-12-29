<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SchoolGroup extends Model
{
    protected $fillable = ['name', 'code'];

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(School::class, 'school_group_branches')->withTimestamps();
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'school_group_managers')->withPivot('granted_by')->withTimestamps();
    }
}
